<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Repository;

use App\Modules\Identity\Domain\Entity\RefreshToken;
use App\Modules\Identity\Domain\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<RefreshToken>
 */
final class RefreshTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RefreshToken::class);
    }

    public function findByTokenHash(string $tokenHash): ?RefreshToken
    {
        return $this->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function revokeFamily(Uuid $familyId): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $this->createQueryBuilder('rt')
            ->update()
            ->set('rt.revokedAt', ':now')
            ->where('rt.familyId = :familyId')
            ->andWhere('rt.revokedAt IS NULL')
            ->setParameter('now', $now)
            ->setParameter('familyId', $familyId, 'uuid')
            ->getQuery()
            ->execute();
    }

    public function revokeAllForUser(User $user): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $this->createQueryBuilder('rt')
            ->update()
            ->set('rt.revokedAt', ':now')
            ->where('rt.user = :user')
            ->andWhere('rt.revokedAt IS NULL')
            ->setParameter('now', $now)
            ->setParameter('user', $user->getId(), 'uuid')
            ->getQuery()
            ->execute();
    }

    /**
     * @return list<RefreshToken>
     */
    public function findActiveSessionsForUser(User $user): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        /** @var list<RefreshToken> $sessions */
        $sessions = $this->createQueryBuilder('rt')
            ->where('rt.user = :user')
            ->andWhere('rt.usedAt IS NULL')
            ->andWhere('rt.revokedAt IS NULL')
            ->andWhere('rt.expiresAt > :now')
            ->setParameter('user', $user->getId(), 'uuid')
            ->setParameter('now', $now)
            ->orderBy('rt.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $sessions;
    }
}
