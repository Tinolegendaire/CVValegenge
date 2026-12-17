<?php

declare(strict_types=1);

namespace App\Modules\Resume\Infrastructure\Repository;

use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Domain\Entity\Resume;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Resume>
 */
final class ResumeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Resume::class);
    }

    /**
     * @return list<Resume>
     */
    public function findAllByUser(User $user): array
    {
        /** @var list<Resume> $results */
        $results = $this->createQueryBuilder('r')
            ->leftJoin('r.template', 't')
            ->addSelect('t')
            ->where('r.user = :user')
            ->setParameter('user', $user->getId(), 'uuid')
            ->orderBy('r.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $results;
    }

    public function countByUser(User $user): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.user = :user')
            ->setParameter('user', $user->getId(), 'uuid')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
