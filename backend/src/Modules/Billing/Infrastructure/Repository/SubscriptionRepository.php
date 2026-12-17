<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Repository;

use App\Modules\Billing\Domain\Entity\Subscription;
use App\Modules\Identity\Domain\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Subscription>
 */
final class SubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscription::class);
    }

    public function findCurrentForUser(User $user): ?Subscription
    {
        /** @var Subscription|null $sub */
        $sub = $this->createQueryBuilder('s')
            ->join('s.plan', 'p')
            ->addSelect('p')
            ->where('s.user = :user')
            ->setParameter('user', $user->getId(), 'uuid')
            ->orderBy('s.updatedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $sub;
    }

    public function findByStripeSubscriptionId(string $stripeSubscriptionId): ?Subscription
    {
        return $this->findOneBy(['stripeSubscriptionId' => $stripeSubscriptionId]);
    }
}
