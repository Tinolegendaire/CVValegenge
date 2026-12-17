<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'usage_quotas')]
#[ORM\UniqueConstraint(name: 'uniq_user_metric_period', columns: ['user_id', 'metric', 'period_key'])]
class UsageQuota
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 40)]
    private string $metric;

    #[ORM\Column(name: 'period_key', length: 20)]
    private string $periodKey;

    #[ORM\Column(name: 'used_count', type: Types::INTEGER)]
    private int $usedCount = 0;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(User $user, string $metric, string $periodKey)
    {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->metric = $metric;
        $this->periodKey = $periodKey;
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

    public function getMetric(): string
    {
        return $this->metric;
    }

    public function getPeriodKey(): string
    {
        return $this->periodKey;
    }

    public function getUsedCount(): int
    {
        return $this->usedCount;
    }

    public function increment(): void
    {
        $this->usedCount++;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function decrement(): void
    {
        if ($this->usedCount > 0) {
            $this->usedCount--;
            $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }
    }
}
