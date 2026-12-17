<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'payments')]
#[ORM\UniqueConstraint(name: 'uniq_payment_intent', columns: ['stripe_payment_intent_id'])]
#[ORM\Index(name: 'idx_payment_user_paid', columns: ['user_id', 'paid_at'])]
class Payment
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $user;

    #[ORM\ManyToOne(targetEntity: Subscription::class)]
    #[ORM\JoinColumn(name: 'subscription_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Subscription $subscription;

    #[ORM\Column(name: 'stripe_payment_intent_id', length: 120)]
    private string $stripePaymentIntentId;

    #[ORM\Column(name: 'stripe_session_id', length: 160, nullable: true)]
    private ?string $stripeSessionId;

    #[ORM\Column(name: 'amount_cents', type: Types::INTEGER)]
    private int $amountCents;

    #[ORM\Column(length: 3)]
    private string $currency;

    #[ORM\Column(length: 24)]
    private string $status;

    #[ORM\Column(name: 'paid_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $paidAt;

    public function __construct(
        ?User $user,
        ?Subscription $subscription,
        string $stripePaymentIntentId,
        ?string $stripeSessionId,
        int $amountCents,
        string $currency,
        string $status = 'PAID',
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->subscription = $subscription;
        $this->stripePaymentIntentId = $stripePaymentIntentId;
        $this->stripeSessionId = $stripeSessionId;
        $this->amountCents = $amountCents;
        $this->currency = strtoupper($currency);
        $this->status = strtoupper($status);
        $this->paidAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getSubscription(): ?Subscription
    {
        return $this->subscription;
    }

    public function getStripePaymentIntentId(): string
    {
        return $this->stripePaymentIntentId;
    }

    public function getStripeSessionId(): ?string
    {
        return $this->stripeSessionId;
    }

    public function getAmountCents(): int
    {
        return $this->amountCents;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getPaidAt(): \DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function markRefunded(): void
    {
        $this->status = 'REFUNDED';
    }
}
