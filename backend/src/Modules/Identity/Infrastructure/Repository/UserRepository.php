<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Repository;

use App\Modules\Identity\Domain\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
final class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    public function findByEmailVerificationTokenHash(string $tokenHash): ?User
    {
        return $this->findOneBy(['emailVerificationTokenHash' => $tokenHash]);
    }

    public function findByPasswordResetTokenHash(string $tokenHash): ?User
    {
        return $this->findOneBy(['passwordResetTokenHash' => $tokenHash]);
    }

    /**
     * @return list<User>
     */
    public function searchForAdmin(?string $query, int $limit = 50, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.profile', 'p')
            ->addSelect('p')
            ->orderBy('u.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($query !== null && trim($query) !== '') {
            $term = '%' . mb_strtolower(trim($query)) . '%';
            $qb->andWhere('LOWER(u.email) LIKE :term OR LOWER(p.firstName) LIKE :term OR LOWER(p.lastName) LIKE :term')
               ->setParameter('term', $term);
        }

        /** @var list<User> $results */
        $results = $qb->getQuery()->getResult();

        return $results;
    }
}
