<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enum;

enum AccountStatus: string
{
    case PENDING_VERIFICATION = 'PENDING_VERIFICATION';
    case ACTIVE = 'ACTIVE';
    case SUSPENDED = 'SUSPENDED';
    case DELETED = 'DELETED';
}
