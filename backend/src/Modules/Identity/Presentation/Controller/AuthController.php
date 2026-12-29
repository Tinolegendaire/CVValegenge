<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Controller;

use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\Identity\Application\DTO\LoginRequest;
use App\Modules\Identity\Application\DTO\RegisterRequest;
use App\Modules\Identity\Application\DTO\ResetPasswordRequest;
use App\Modules\Identity\Application\Message\SendPasswordResetEmailMessage;
use App\Modules\Identity\Application\Message\SendVerificationEmailMessage;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Domain\Entity\UserProfile;
use App\Modules\Identity\Domain\Enum\AccountStatus;
use App\Modules\Identity\Infrastructure\Repository\RefreshTokenRepository;
use App\Modules\Identity\Infrastructure\Repository\UserRepository;
use App\Modules\Identity\Infrastructure\Security\JwtTokenManager;
use App\Modules\Identity\Infrastructure\Security\RefreshTokenManager;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly RefreshTokenRepository $refreshTokenRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly JwtTokenManager $jwtTokenManager,
        private readonly RefreshTokenManager $refreshTokenManager,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly ResumeRepository $resumeRepository,
        private readonly MessageBusInterface $messageBus,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly RateLimiterFactoryInterface $loginAttemptLimiter,
        private readonly RateLimiterFactoryInterface $registrationLimiter,
        private readonly RateLimiterFactoryInterface $passwordResetLimiter,
        private readonly string $frontendUrl,
        private readonly string $appSecret,
    ) {
    }

    #[Route('/register', name: 'api_v1_auth_register', methods: ['POST'])]
    public function register(
        #[MapRequestPayload] RegisterRequest $dto,
        Request $request,
    ): JsonResponse {
        $limiter = $this->registrationLimiter->create($request->getClientIp() ?? 'unknown');
        if (!$limiter->consume(1)->isAccepted()) {
            throw new DomainException('Trop de tentatives d\'inscription. Veuillez réessayer plus tard.', 'RATE_LIMIT_EXCEEDED', 429);
        }

        $normalizedEmail = mb_strtolower(trim($dto->email));
        $existing = $this->userRepository->findByEmail($normalizedEmail);

        if ($existing !== null) {
            // Anti-enumeration: identical generic 202 response without creating duplicate
            return new JsonResponse([
                'message' => 'Si cette adresse est admissible, un e-mail de confirmation vient d\'être envoyé.',
            ], Response::HTTP_ACCEPTED);
        }

        $user = new User($normalizedEmail);
        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $dto->password));

        $plainToken = bin2hex(random_bytes(32));
        $user->issueEmailVerificationToken(
            hash('sha256', $plainToken),
            (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('+24 hours')
        );

        $profile = new UserProfile($user, $dto->firstName, $dto->lastName, $dto->locale, $dto->aiConsent);
        $user->setProfile($profile);

        $this->entityManager->persist($user);
        $this->subscriptionQuotaService->createDefaultFreeSubscription($user);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new SendVerificationEmailMessage(
            $user->getId()->toRfc4122(),
            $user->getEmail(),
            $plainToken,
            $profile->getLocale()
        ));

        $this->auditLogger->log('USER_REGISTERED', 'User', $user->getId()->toRfc4122(), $user->getId());

        return new JsonResponse([
            'message' => 'Si cette adresse est admissible, un e-mail de confirmation vient d\'être envoyé.',
        ], Response::HTTP_ACCEPTED);
    }

    #[Route('/verify-email', name: 'api_v1_auth_verify_email', methods: ['POST'])]
    public function verifyEmail(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        $token = is_array($payload) && is_string($payload['token'] ?? null) ? trim($payload['token']) : '';

        if ($token === '') {
            throw new DomainException('Jeton de vérification invalide ou expiré.', 'INVALID_VERIFICATION_TOKEN', 400);
        }

        $tokenHash = hash('sha256', $token);
        $user = $this->userRepository->findByEmailVerificationTokenHash($tokenHash);

        if ($user === null || !$user->isEmailVerificationTokenValid($tokenHash)) {
            throw new DomainException('Jeton de vérification invalide ou expiré.', 'INVALID_VERIFICATION_TOKEN', 400);
        }

        $user->verifyEmail();
        $this->entityManager->flush();
        $this->auditLogger->log('EMAIL_VERIFIED', 'User', $user->getId()->toRfc4122(), $user->getId());

        return new JsonResponse(['message' => 'Adresse e-mail confirmée. Vous pouvez désormais vous connecter.']);
    }

    #[Route('/login', name: 'api_v1_auth_login', methods: ['POST'])]
    public function login(
        #[MapRequestPayload] LoginRequest $dto,
        Request $request,
    ): JsonResponse {
        $normalizedEmail = mb_strtolower(trim($dto->email));
        $ip = $request->getClientIp() ?? 'unknown';
        $throttleKey = hash_hmac('sha256', $ip . '|' . $normalizedEmail, $this->appSecret);

        $limiter = $this->loginAttemptLimiter->create($throttleKey);
        $limit = $limiter->consume(1);

        if (!$limit->isAccepted()) {
            $this->auditLogger->log(
                action: 'LOGIN_LOCKED_OUT',
                resourceType: 'Auth',
                metadata: ['retry_after_seconds' => $limit->getRetryAfter()->getTimestamp() - time()],
                severity: 'WARNING'
            );

            throw new DomainException(
                'Trop de tentatives infructueuses. Compte temporairement bloqué pendant 15 minutes.',
                'LOGIN_THROTTLED',
                Response::HTTP_TOO_MANY_REQUESTS
            );
        }

        $user = $this->userRepository->findByEmail($normalizedEmail);

        if ($user === null || !$this->passwordHasher->isPasswordValid($user, $dto->password)) {
            // Constant-time mitigation: waste hash check if user not found
            if ($user === null) {
                password_verify($dto->password, '$argon2id$v=19$m=65536,t=4,p=1$AAAAAAAAAAAAAAAAAAAAAA$AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA');
            }

            $this->auditLogger->log('LOGIN_FAILED', 'Auth', null, $user?->getId(), severity: 'WARNING');
            throw new DomainException('Identifiants invalides.', 'INVALID_CREDENTIALS', Response::HTTP_UNAUTHORIZED);
        }

        if ($user->getStatus() !== AccountStatus::ACTIVE) {
            throw new DomainException('Identifiants invalides ou compte non actif.', 'INVALID_CREDENTIALS', Response::HTTP_UNAUTHORIZED);
        }

        $limiter->reset();

        $accessToken = $this->jwtTokenManager->createAccessToken($user);
        $refreshData = $this->refreshTokenManager->issueInitialToken($user, $request);

        $this->auditLogger->log('LOGIN_SUCCESS', 'User', $user->getId()->toRfc4122(), $user->getId());

        $response = new JsonResponse([
            'accessToken' => $accessToken,
            'expiresIn' => $this->jwtTokenManager->getAccessTtlSeconds(),
            'user' => $this->serializeUserContext($user),
        ]);
        $response->headers->setCookie($refreshData['cookie']);

        return $response;
    }

    #[Route('/refresh', name: 'api_v1_auth_refresh', methods: ['POST'])]
    public function refresh(Request $request): JsonResponse
    {
        $this->assertSameOriginAjax($request);

        $plainRefresh = $request->cookies->get(RefreshTokenManager::COOKIE_NAME);
        if (!is_string($plainRefresh) || $plainRefresh === '') {
            throw new DomainException('Aucune session active.', 'NO_REFRESH_TOKEN', Response::HTTP_UNAUTHORIZED);
        }

        $rotated = $this->refreshTokenManager->rotate($plainRefresh, $request);
        $accessToken = $this->jwtTokenManager->createAccessToken($rotated['user']);

        $response = new JsonResponse([
            'accessToken' => $accessToken,
            'expiresIn' => $this->jwtTokenManager->getAccessTtlSeconds(),
            'user' => $this->serializeUserContext($rotated['user']),
        ]);
        $response->headers->setCookie($rotated['cookie']);

        return $response;
    }

    #[Route('/logout', name: 'api_v1_auth_logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $this->assertSameOriginAjax($request);

        $plainRefresh = $request->cookies->get(RefreshTokenManager::COOKIE_NAME);
        $this->refreshTokenManager->revokeFromPlainToken(is_string($plainRefresh) ? $plainRefresh : null);

        $response = new JsonResponse(['message' => 'Déconnexion effectuée.']);
        $response->headers->setCookie($this->refreshTokenManager->buildClearCookie());

        return $response;
    }

    #[Route('/forgot-password', name: 'api_v1_auth_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request): JsonResponse
    {
        $limiter = $this->passwordResetLimiter->create($request->getClientIp() ?? 'unknown');
        if (!$limiter->consume(1)->isAccepted()) {
            throw new DomainException('Trop de demandes. Veuillez patienter.', 'RATE_LIMIT_EXCEEDED', 429);
        }

        $payload = json_decode($request->getContent(), true);
        $email = is_array($payload) && is_string($payload['email'] ?? null) ? mb_strtolower(trim($payload['email'])) : '';

        if ($email !== '') {
            $user = $this->userRepository->findByEmail($email);
            if ($user !== null && $user->isActive()) {
                $plainToken = bin2hex(random_bytes(32));
                $user->issuePasswordResetToken(
                    hash('sha256', $plainToken),
                    (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('+30 minutes')
                );
                $this->entityManager->flush();

                $this->messageBus->dispatch(new SendPasswordResetEmailMessage(
                    $user->getEmail(),
                    $plainToken,
                    $user->getProfile()?->getLocale() ?? 'fr'
                ));
                $this->auditLogger->log('PASSWORD_RESET_REQUESTED', 'User', $user->getId()->toRfc4122(), $user->getId());
            }
        }

        return new JsonResponse([
            'message' => 'Si un compte actif correspond à cette adresse, un lien de réinitialisation a été envoyé.',
        ]);
    }

    #[Route('/reset-password', name: 'api_v1_auth_reset_password', methods: ['POST'])]
    public function resetPassword(#[MapRequestPayload] ResetPasswordRequest $dto): JsonResponse
    {
        $tokenHash = hash('sha256', trim($dto->token));
        $user = $this->userRepository->findByPasswordResetTokenHash($tokenHash);

        if ($user === null || !$user->isPasswordResetTokenValid($tokenHash)) {
            throw new DomainException('Jeton de réinitialisation invalide ou expiré.', 'INVALID_RESET_TOKEN', 400);
        }

        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $dto->newPassword));
        $user->clearPasswordResetToken();
        $this->refreshTokenRepository->revokeAllForUser($user);
        $this->entityManager->flush();

        $this->auditLogger->log('PASSWORD_RESET_COMPLETED', 'User', $user->getId()->toRfc4122(), $user->getId());

        $response = new JsonResponse(['message' => 'Mot de passe réinitialisé avec succès.']);
        $response->headers->setCookie($this->refreshTokenManager->buildClearCookie());

        return $response;
    }

    #[Route('/me', name: 'api_v1_auth_me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse($this->serializeUserContext($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUserContext(User $user): array
    {
        $plan = $this->subscriptionQuotaService->getActivePlan($user);
        $subscription = $this->subscriptionQuotaService->getCurrentSubscription($user);
        $resumeCount = $this->resumeRepository->countByUser($user);

        return [
            'id' => $user->getId()->toRfc4122(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'status' => $user->getStatus()->value,
            'profile' => [
                'firstName' => $user->getProfile()?->getFirstName() ?? '',
                'lastName' => $user->getProfile()?->getLastName() ?? '',
                'locale' => $user->getProfile()?->getLocale() ?? 'fr',
                'defaultTargetRole' => $user->getProfile()?->getDefaultTargetRole(),
                'aiConsent' => $user->getProfile()?->getConsentAiAt() !== null,
            ],
            'subscription' => [
                'planCode' => $plan->getCode()->value,
                'planName' => $plan->getName(),
                'status' => $subscription?->getStatus()->value ?? 'ACTIVE',
                'endsAt' => $subscription?->getEndsAt()?->format(\DateTimeInterface::ATOM),
                'cancelAtPeriodEnd' => $subscription?->isCancelAtPeriodEnd() ?? false,
                'features' => $plan->getFeatures(),
                'quotas' => $this->subscriptionQuotaService->getUsageSummary($user, $resumeCount),
            ],
        ];
    }

    private function assertSameOriginAjax(Request $request): void
    {
        if ($request->headers->get('X-Requested-With') !== 'XMLHttpRequest') {
            throw new DomainException('En-tête CSRF manquant.', 'CSRF_VALIDATION_FAILED', Response::HTTP_FORBIDDEN);
        }

        $origin = $request->headers->get('Origin');
        if ($origin !== null) {
            $allowedHost = parse_url($this->frontendUrl, PHP_URL_HOST);
            $originHost = parse_url($origin, PHP_URL_HOST);
            $loopback = ['localhost', '127.0.0.1'];
            $sameLoopback = is_string($allowedHost) && is_string($originHost)
                && in_array($allowedHost, $loopback, true)
                && in_array($originHost, $loopback, true);

            if ($allowedHost !== null && $originHost !== $allowedHost && !$sameLoopback) {
                throw new DomainException('Origine non autorisée.', 'ORIGIN_FORBIDDEN', Response::HTTP_FORBIDDEN);
            }
        }
    }
}
