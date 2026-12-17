<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Enum;

enum SubscriptionStatus: string
{
    case ACTIVE = 'ACTIVE';
    case PAST_DUE = 'PAST_DUE';
    case GRACE_PERIOD = 'GRACE_PERIOD';
    case CANCELED = 'CANCELED';
    case EXPIRED = 'EXPIRED';
}
