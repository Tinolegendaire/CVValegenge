<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Repository;

use App\Modules\Billing\Domain\Entity\Plan;
use App\Modules\Shared\Domain\Enum\PlanTier;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Plan>
 */
final class PlanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Plan::class);
    }

    public function findByTier(PlanTier $tier): ?Plan
    {
        return $this->findOneBy(['code' => $tier]);
    }

    /**
     * @return list<Plan>
     */
    public function findAllActive(): array
    {
        /** @var list<Plan> $plans */
        $plans = $this->createQueryBuilder('p')
            ->where('p.isActive = true')
            ->orderBy('p.priceMonthlyCents', 'ASC')
            ->getQuery()
            ->getResult();

        return $plans;
    }
}
