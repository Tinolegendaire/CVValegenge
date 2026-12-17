<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'stripe_events')]
#[ORM\UniqueConstraint(name: 'uniq_stripe_event_id', columns: ['stripe_event_id'])]
class StripeEvent
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(name: 'stripe_event_id', length: 120)]
    private string $stripeEventId;

    #[ORM\Column(name: 'event_type', length: 100)]
    private string $eventType;

    #[ORM\Column(name: 'stripe_created_at', type: Types::INTEGER)]
    private int $stripeCreatedAt;

    #[ORM\Column(length: 24)]
    private string $status;

    #[ORM\Column(name: 'processed_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $processedAt;

    public function __construct(string $stripeEventId, string $eventType, int $stripeCreatedAt, string $status = 'PROCESSED')
    {
        $this->id = Uuid::v7();
        $this->stripeEventId = $stripeEventId;
        $this->eventType = $eventType;
        $this->stripeCreatedAt = $stripeCreatedAt;
        $this->status = $status;
        $this->processedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getStripeEventId(): string
    {
        return $this->stripeEventId;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function getStripeCreatedAt(): int
    {
        return $this->stripeCreatedAt;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getProcessedAt(): \DateTimeImmutable
    {
        return $this->processedAt;
    }
}
