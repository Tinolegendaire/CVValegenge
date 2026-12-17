<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use App\Modules\Identity\Domain\Entity\RefreshToken;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Infrastructure\Repository\RefreshTokenRepository;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;

final class RefreshTokenManager
{
    public const COOKIE_NAME = 'profilats_refresh';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RefreshTokenRepository $refreshTokenRepository,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly int $refreshTokenTtlSeconds,
        private readonly string $appSecret,
        private readonly string $appEnv,
    ) {
    }

    /**
     * @return array{plainToken: string, entity: RefreshToken, cookie: Cookie}
     */
    public function issueInitialToken(User $user, Request $request): array
    {
        return $this->createToken($user, Uuid::v7(), $request);
    }

    /**
     * Single-use rotation with reuse detection.
     *
     * @return array{user: User, plainToken: string, cookie: Cookie}
     */
    public function rotate(string $plainToken, Request $request): array
    {
        $hash = $this->hashToken($plainToken);
        $existing = $this->refreshTokenRepository->findByTokenHash($hash);

        if ($existing === null) {
            throw new DomainException('Session de rafraîchissement invalide.', 'INVALID_REFRESH_TOKEN', 401);
        }

        // Reuse detection: if an already-used token is replayed, revoke the entire token family!
        if ($existing->isUsed()) {
            $this->refreshTokenRepository->revokeFamily($existing->getFamilyId());
            $this->auditLogger->log(
                action: 'REFRESH_TOKEN_REUSE_DETECTED',
                resourceType: 'RefreshToken',
                resourceId: $existing->getFamilyId()->toRfc4122(),
                actorUserId: $existing->getUser()->getId(),
                metadata: ['family_revoked' => true],
                severity: 'CRITICAL'
            );

            throw new DomainException('Réutilisation de jeton détectée. Toutes les sessions associées ont été révoquées.', 'TOKEN_REUSE_DETECTED', 401);
        }

        if (!$existing->isUsable()) {
            throw new DomainException('Session expirée ou révoquée.', 'EXPIRED_REFRESH_TOKEN', 401);
        }

        $user = $existing->getUser();
        if (!$user->isActive()) {
            $this->refreshTokenRepository->revokeAllForUser($user);
            throw new DomainException('Compte non actif.', 'ACCOUNT_INACTIVE', 401);
        }

        $existing->markUsed();
        $issued = $this->createToken($user, $existing->getFamilyId(), $request);
        $this->entityManager->flush();

        return [
            'user' => $user,
            'plainToken' => $issued['plainToken'],
            'cookie' => $issued['cookie'],
        ];
    }

    public function revokeFromPlainToken(?string $plainToken): void
    {
        if ($plainToken === null || $plainToken === '') {
            return;
        }

        $existing = $this->refreshTokenRepository->findByTokenHash($this->hashToken($plainToken));
        if ($existing !== null) {
            $this->refreshTokenRepository->revokeFamily($existing->getFamilyId());
        }
    }

    public function buildClearCookie(): Cookie
    {
        return Cookie::create(self::COOKIE_NAME)
            ->withValue('')
            ->withExpires(1)
            ->withPath('/api/v1/auth')
            ->withSecure($this->appEnv === 'prod')
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_STRICT);
    }

    /**
     * @return array{plainToken: string, entity: RefreshToken, cookie: Cookie}
     */
    private function createToken(User $user, Uuid $familyId, Request $request): array
    {
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = $this->hashToken($plainToken);
        $expiresAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->modify(sprintf('+%d seconds', $this->refreshTokenTtlSeconds));

        $userAgent = (string) $request->headers->get('User-Agent', 'Navigateur inconnu');
        $deviceLabel = $this->summarizeUserAgent($userAgent);
        $ipHash = hash_hmac('sha256', $request->getClientIp() ?? 'unknown', $this->appSecret);

        $entity = new RefreshToken($user, $tokenHash, $familyId, $deviceLabel, $ipHash, $expiresAt);
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        $cookie = Cookie::create(self::COOKIE_NAME)
            ->withValue($plainToken)
            ->withExpires($expiresAt)
            ->withPath('/api/v1/auth')
            ->withSecure($this->appEnv === 'prod')
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_STRICT);

        return [
            'plainToken' => $plainToken,
            'entity' => $entity,
            'cookie' => $cookie,
        ];
    }

    private function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    private function summarizeUserAgent(string $ua): string
    {
        $browser = match (true) {
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'Client HTTP',
        };

        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') => 'iOS',
            default => 'OS inconnu',
        };

        return sprintf('%s sur %s', $browser, $os);
    }
}
