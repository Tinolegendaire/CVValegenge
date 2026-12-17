<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Entity;

use App\Modules\Billing\Domain\Enum\SubscriptionStatus;
use App\Modules\Identity\Domain\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'subscriptions')]
#[ORM\Index(name: 'idx_sub_user_status', columns: ['user_id', 'status'])]
#[ORM\Index(name: 'idx_sub_stripe_id', columns: ['stripe_subscription_id'])]
class Subscription
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Plan::class)]
    #[ORM\JoinColumn(name: 'plan_id', referencedColumnName: 'id', nullable: false)]
    private Plan $plan;

    #[ORM\Column(name: 'stripe_customer_id', length: 120, nullable: true)]
    private ?string $stripeCustomerId = null;

    #[ORM\Column(name: 'stripe_subscription_id', length: 120, nullable: true)]
    private ?string $stripeSubscriptionId = null;

    #[ORM\Column(name: 'billing_interval', length: 16)]
    private string $billingInterval = 'monthly';

    #[ORM\Column(type: Types::STRING, length: 24, enumType: SubscriptionStatus::class)]
    private SubscriptionStatus $status;

    #[ORM\Column(name: 'starts_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column(name: 'ends_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column(name: 'grace_period_ends_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $gracePeriodEndsAt = null;

    #[ORM\Column(name: 'cancel_at_period_end', type: Types::BOOLEAN)]
    private bool $cancelAtPeriodEnd = false;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        User $user,
        Plan $plan,
        SubscriptionStatus $status = SubscriptionStatus::ACTIVE,
        \DateTimeImmutable $startsAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ?\DateTimeImmutable $endsAt = null,
        string $billingInterval = 'monthly',
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->plan = $plan;
        $this->status = $status;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
        $this->billingInterval = $billingInterval;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getPlan(): Plan
    {
        return $this->plan;
    }

    public function getStripeCustomerId(): ?string
    {
        return $this->stripeCustomerId;
    }

    public function getStripeSubscriptionId(): ?string
    {
        return $this->stripeSubscriptionId;
    }

    public function getBillingInterval(): string
    {
        return $this->billingInterval;
    }

    public function getStatus(): SubscriptionStatus
    {
        return $this->status;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): ?\DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function getGracePeriodEndsAt(): ?\DateTimeImmutable
    {
        return $this->gracePeriodEndsAt;
    }

    public function isCancelAtPeriodEnd(): bool
    {
        return $this->cancelAtPeriodEnd;
    }

    public function isEffectivelyActive(): bool
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        if ($this->status === SubscriptionStatus::ACTIVE) {
            return $this->endsAt === null || $this->endsAt > $now;
        }

        if ($this->status === SubscriptionStatus::GRACE_PERIOD && $this->gracePeriodEndsAt !== null) {
            return $this->gracePeriodEndsAt > $now;
        }

        return false;
    }

    public function activatePaidPlan(
        Plan $plan,
        string $billingInterval,
        ?string $stripeCustomerId,
        ?string $stripeSubscriptionId,
        \DateTimeImmutable $endsAt,
    ): void {
        $this->plan = $plan;
        $this->billingInterval = $billingInterval;
        $this->stripeCustomerId = $stripeCustomerId;
        $this->stripeSubscriptionId = $stripeSubscriptionId;
        $this->status = SubscriptionStatus::ACTIVE;
        $this->startsAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->endsAt = $endsAt;
        $this->gracePeriodEndsAt = null;
        $this->cancelAtPeriodEnd = false;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function enterGracePeriod(\DateTimeImmutable $graceEndsAt): void
    {
        $this->status = SubscriptionStatus::GRACE_PERIOD;
        $this->gracePeriodEndsAt = $graceEndsAt;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function scheduleCancellation(): void
    {
        $this->cancelAtPeriodEnd = true;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function downgradeToFree(Plan $freePlan): void
    {
        $this->plan = $freePlan;
        $this->status = SubscriptionStatus::ACTIVE;
        $this->stripeSubscriptionId = null;
        $this->endsAt = null;
        $this->gracePeriodEndsAt = null;
        $this->cancelAtPeriodEnd = false;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function expire(): void
    {
        $this->status = SubscriptionStatus::EXPIRED;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
