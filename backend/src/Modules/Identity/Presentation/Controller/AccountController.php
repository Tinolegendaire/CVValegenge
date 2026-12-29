<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Controller;

use App\Modules\CareerTracking\Infrastructure\Repository\ApplicationRepository;
use App\Modules\Identity\Application\DTO\ChangePasswordRequest;
use App\Modules\Identity\Application\DTO\UpdateProfileRequest;
use App\Modules\Identity\Application\Message\PurgeDeletedAccountMessage;
use App\Modules\Identity\Domain\Entity\RefreshToken;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Infrastructure\Repository\RefreshTokenRepository;
use App\Modules\Identity\Infrastructure\Security\RefreshTokenManager;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/users/me')]
final class AccountController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly RefreshTokenRepository $refreshTokenRepository,
        private readonly RefreshTokenManager $refreshTokenManager,
        private readonly ResumeRepository $resumeRepository,
        private readonly ApplicationRepository $applicationRepository,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    #[Route('/profile', name: 'api_v1_user_profile_update', methods: ['PUT'])]
    public function updateProfile(
        #[CurrentUser] User $user,
        #[MapRequestPayload] UpdateProfileRequest $dto,
    ): JsonResponse {
        $profile = $user->getProfile();
        if ($profile === null) {
            throw new DomainException('Profil introuvable.', 'PROFILE_NOT_FOUND', 404);
        }

        $profile->update($dto->firstName, $dto->lastName, $dto->locale, $dto->defaultTargetRole, $dto->aiConsent);
        $this->entityManager->flush();

        $this->auditLogger->log('PROFILE_UPDATED', 'UserProfile', $profile->getId()->toRfc4122(), $user->getId());

        return new JsonResponse([
            'firstName' => $profile->getFirstName(),
            'lastName' => $profile->getLastName(),
            'locale' => $profile->getLocale(),
            'defaultTargetRole' => $profile->getDefaultTargetRole(),
            'aiConsent' => $profile->getConsentAiAt() !== null,
        ]);
    }

    #[Route('/password', name: 'api_v1_user_password_change', methods: ['POST'])]
    public function changePassword(
        #[CurrentUser] User $user,
        #[MapRequestPayload] ChangePasswordRequest $dto,
    ): JsonResponse {
        if (!$this->passwordHasher->isPasswordValid($user, $dto->currentPassword)) {
            throw new DomainException('Mot de passe actuel incorrect.', 'INVALID_CURRENT_PASSWORD', 400);
        }

        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $dto->newPassword));
        $this->refreshTokenRepository->revokeAllForUser($user);
        $this->entityManager->flush();

        $this->auditLogger->log('PASSWORD_CHANGED', 'User', $user->getId()->toRfc4122(), $user->getId());

        $response = new JsonResponse(['message' => 'Mot de passe modifié. Toutes vos sessions ont été révoquées.']);
        $response->headers->setCookie($this->refreshTokenManager->buildClearCookie());

        return $response;
    }

    #[Route('/sessions', name: 'api_v1_user_sessions', methods: ['GET'])]
    public function listSessions(#[CurrentUser] User $user): JsonResponse
    {
        $sessions = $this->refreshTokenRepository->findActiveSessionsForUser($user);

        return new JsonResponse([
            'items' => array_map(static fn (RefreshToken $rt): array => [
                'id' => $rt->getId()->toRfc4122(),
                'deviceLabel' => $rt->getDeviceLabel(),
                'createdAt' => $rt->getCreatedAt()->format(\DateTimeInterface::ATOM),
                'expiresAt' => $rt->getExpiresAt()->format(\DateTimeInterface::ATOM),
            ], $sessions),
        ]);
    }

    #[Route('/sessions/{sessionId}', name: 'api_v1_user_session_revoke', methods: ['DELETE'])]
    public function revokeSession(#[CurrentUser] User $user, string $sessionId): JsonResponse
    {
        if (!Uuid::isValid($sessionId)) {
            throw new DomainException('Identifiant de session invalide.', 'INVALID_UUID', 400);
        }

        $token = $this->refreshTokenRepository->find(Uuid::fromString($sessionId));
        if ($token === null || !$token->getUser()->getId()->equals($user->getId())) {
            throw new DomainException('Session introuvable.', 'SESSION_NOT_FOUND', 404);
        }

        $this->refreshTokenRepository->revokeFamily($token->getFamilyId());
        $this->auditLogger->log('SESSION_REVOKED', 'RefreshToken', $sessionId, $user->getId());

        return new JsonResponse(['message' => 'Session révoquée.']);
    }

    #[Route('/gdpr-export', name: 'api_v1_user_gdpr_export', methods: ['GET'])]
    public function exportPersonalData(#[CurrentUser] User $user): JsonResponse
    {
        $resumes = $this->resumeRepository->findAllByUser($user);
        $applications = $this->applicationRepository->findAllByUser($user);

        $exportPayload = [
            'exportedAt' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            'account' => [
                'id' => $user->getId()->toRfc4122(),
                'email' => $user->getEmail(),
                'status' => $user->getStatus()->value,
                'createdAt' => $user->getCreatedAt()->format(\DateTimeInterface::ATOM),
                'profile' => [
                    'firstName' => $user->getProfile()?->getFirstName(),
                    'lastName' => $user->getProfile()?->getLastName(),
                    'locale' => $user->getProfile()?->getLocale(),
                    'consentTermsAt' => $user->getProfile()?->getConsentTermsAt()->format(\DateTimeInterface::ATOM),
                    'consentAiAt' => $user->getProfile()?->getConsentAiAt()?->format(\DateTimeInterface::ATOM),
                ],
            ],
            'resumes' => array_map(static fn ($resume): array => [
                'id' => $resume->getId()->toRfc4122(),
                'title' => $resume->getTitle(),
                'targetRole' => $resume->getTargetRole(),
                'personalInformation' => [
                    'fullName' => $resume->getPersonalInformation()?->getFullName(),
                    'professionalTitle' => $resume->getPersonalInformation()?->getProfessionalTitle(),
                    'email' => $resume->getPersonalInformation()?->getEmail(),
                    'phone' => $resume->getPersonalInformation()?->getPhone(),
                    'city' => $resume->getPersonalInformation()?->getCity(),
                    'country' => $resume->getPersonalInformation()?->getCountry(),
                    'summary' => $resume->getPersonalInformation()?->getSummary(),
                ],
                'experiencesCount' => $resume->getExperiences()->count(),
                'educationsCount' => $resume->getEducations()->count(),
                'skills' => array_map(static fn ($s): string => $s->getName(), $resume->getSkills()->toArray()),
            ], $resumes),
            'applications' => array_map(static fn ($app): array => [
                'company' => $app->getCompany()->getName(),
                'jobTitle' => $app->getJobTitle(),
                'status' => $app->getStatus()->value,
                'appliedAt' => $app->getAppliedAt()?->format('Y-m-d'),
            ], $applications),
        ];

        $this->auditLogger->log('GDPR_DATA_EXPORTED', 'User', $user->getId()->toRfc4122(), $user->getId());

        return new JsonResponse($exportPayload, Response::HTTP_OK, [
            'Content-Disposition' => 'attachment; filename="profilats-gdpr-export.json"',
        ]);
    }

    #[Route('', name: 'api_v1_user_delete_account', methods: ['DELETE'])]
    public function deleteAccount(#[CurrentUser] User $user): JsonResponse
    {
        $userId = $user->getId();
        $user->markDeleted();
        $user->getProfile()?->anonymize();
        $this->refreshTokenRepository->revokeAllForUser($user);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new PurgeDeletedAccountMessage($userId->toRfc4122()));
        $this->auditLogger->log('ACCOUNT_DELETED_GDPR', 'User', $userId->toRfc4122(), $userId);

        $response = new JsonResponse(['message' => 'Votre compte a été supprimé et vos données personnelles anonymisées.']);
        $response->headers->setCookie($this->refreshTokenManager->buildClearCookie());

        return $response;
    }
}
