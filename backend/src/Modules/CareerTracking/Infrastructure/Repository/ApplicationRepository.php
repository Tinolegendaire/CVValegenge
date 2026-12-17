<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Infrastructure\Repository;

use App\Modules\CareerTracking\Domain\Entity\Application;
use App\Modules\Identity\Domain\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Application>
 */
final class ApplicationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Application::class);
    }

    /**
     * @return list<Application>
     */
    public function findAllByUser(User $user, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->join('a.company', 'c')
            ->addSelect('c')
            ->where('a.user = :user')
            ->setParameter('user', $user->getId(), 'uuid')
            ->orderBy('a.updatedAt', 'DESC');

        if ($status !== null && $status !== '') {
            $qb->andWhere('a.status = :status')->setParameter('status', $status);
        }

        /** @var list<Application> $results */
        $results = $qb->getQuery()->getResult();

        return $results;
    }
}
