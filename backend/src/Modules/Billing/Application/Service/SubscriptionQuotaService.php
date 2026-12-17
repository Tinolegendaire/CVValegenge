<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Service;

use App\Modules\Billing\Domain\Entity\Plan;
use App\Modules\Billing\Domain\Entity\Subscription;
use App\Modules\Billing\Domain\Entity\UsageQuota;
use App\Modules\Billing\Domain\Enum\SubscriptionStatus;
use App\Modules\Billing\Infrastructure\Repository\PlanRepository;
use App\Modules\Billing\Infrastructure\Repository\SubscriptionRepository;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Shared\Domain\Enum\PlanTier;
use App\Modules\Shared\Domain\Exception\QuotaExceededException;
use App\Modules\Shared\Domain\Exception\UnauthorizedActionException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class SubscriptionQuotaService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly PlanRepository $planRepository,
    ) {
    }

    public function getActivePlan(User $user): Plan
    {
        $subscription = $this->subscriptionRepository->findCurrentForUser($user);
        if ($subscription !== null && $subscription->isEffectivelyActive()) {
            return $subscription->getPlan();
        }

        $freePlan = $this->planRepository->findByTier(PlanTier::FREE);
        if ($freePlan === null) {
            throw new \RuntimeException('Le plan FREE doit être initialisé en base de données.');
        }

        if ($subscription !== null && !$subscription->isEffectivelyActive() && $subscription->getPlan()->getCode() !== PlanTier::FREE) {
            $subscription->downgradeToFree($freePlan);
            $this->entityManager->flush();
        }

        return $freePlan;
    }

    public function getCurrentSubscription(User $user): ?Subscription
    {
        return $this->subscriptionRepository->findCurrentForUser($user);
    }

    public function assertFeatureAccess(User $user, string $featureKey): void
    {
        $plan = $this->getActivePlan($user);
        if (!$plan->hasFeature($featureKey)) {
            throw new UnauthorizedActionException(
                sprintf('Votre forfait actuel (%s) ne donne pas accès à cette fonctionnalité (%s).', $plan->getName(), $featureKey)
            );
        }
    }

    public function assertTierAccess(User $user, PlanTier $requiredTier): void
    {
        $plan = $this->getActivePlan($user);
        if (!$plan->getCode()->allows($requiredTier)) {
            throw new UnauthorizedActionException(
                sprintf('Cette fonctionnalité nécessite le forfait %s ou supérieur.', $requiredTier->value)
            );
        }
    }

    /**
     * Atomically checks and consumes 1 unit of quota under pessimistic row lock to prevent race conditions.
     */
    public function consumeQuota(User $user, string $metric, bool $monthly = true): void
    {
        $plan = $this->getActivePlan($user);
        $limit = $plan->getQuotaLimit($metric);
        $periodKey = $monthly
            ? (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m')
            : 'LIFETIME';

        $this->entityManager->wrapInTransaction(function () use ($user, $metric, $periodKey, $limit): void {
            $repo = $this->entityManager->getRepository(UsageQuota::class);
            $quota = $repo->findOneBy([
                'user' => $user,
                'metric' => $metric,
                'periodKey' => $periodKey,
            ]);

            if ($quota === null) {
                $quota = new UsageQuota($user, $metric, $periodKey);
                $this->entityManager->persist($quota);
                $this->entityManager->flush();
            }

            $lockedQuota = $this->entityManager->find(UsageQuota::class, $quota->getId(), LockMode::PESSIMISTIC_WRITE);
            if (!$lockedQuota instanceof UsageQuota) {
                throw new \RuntimeException('Impossible de verrouiller le compteur de quota.');
            }

            if ($lockedQuota->getUsedCount() >= $limit) {
                throw new QuotaExceededException($metric, $limit);
            }

            $lockedQuota->increment();
        });
    }

    public function releaseQuota(User $user, string $metric, bool $monthly = true): void
    {
        $periodKey = $monthly
            ? (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m')
            : 'LIFETIME';

        $quota = $this->entityManager->getRepository(UsageQuota::class)->findOneBy([
            'user' => $user,
            'metric' => $metric,
            'periodKey' => $periodKey,
        ]);

        if ($quota instanceof UsageQuota) {
            $quota->decrement();
            $this->entityManager->flush();
        }
    }

    /**
     * @return array<string, array{used: int, limit: int}>
     */
    public function getUsageSummary(User $user, int $activeResumesCount): array
    {
        $plan = $this->getActivePlan($user);
        $periodKey = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m');

        $rows = $this->entityManager->getRepository(UsageQuota::class)->findBy([
            'user' => $user,
            'periodKey' => $periodKey,
        ]);

        $usageByMetric = [];
        foreach ($rows as $row) {
            $usageByMetric[$row->getMetric()] = $row->getUsedCount();
        }

        $summary = [];
        foreach ($plan->getQuotas() as $metric => $limit) {
            $used = $metric === 'RESUMES'
                ? $activeResumesCount
                : ($usageByMetric[$metric] ?? 0);

            $summary[$metric] = [
                'used' => $used,
                'limit' => $limit,
            ];
        }

        return $summary;
    }

    public function createDefaultFreeSubscription(User $user): Subscription
    {
        $freePlan = $this->planRepository->findByTier(PlanTier::FREE);
        if ($freePlan === null) {
            throw new \RuntimeException('Plan FREE manquant.');
        }

        $subscription = new Subscription($user, $freePlan, SubscriptionStatus::ACTIVE);
        $this->entityManager->persist($subscription);

        return $subscription;
    }
}
