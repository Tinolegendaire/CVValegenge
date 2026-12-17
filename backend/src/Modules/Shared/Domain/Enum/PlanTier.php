<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain\Enum;

enum PlanTier: string
{
    case FREE = 'FREE';
    case PRO = 'PRO';
    case PREMIUM = 'PREMIUM';

    public function rank(): int
    {
        return match ($this) {
            self::FREE => 0,
            self::PRO => 1,
            self::PREMIUM => 2,
        };
    }

    public function allows(self $requiredTier): bool
    {
        return $this->rank() >= $requiredTier->rank();
    }
}
