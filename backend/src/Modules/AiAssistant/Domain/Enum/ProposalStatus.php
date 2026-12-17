<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Domain\Enum;

enum ProposalStatus: string
{
    case PENDING = 'PENDING';
    case ACCEPTED = 'ACCEPTED';
    case MODIFIED = 'MODIFIED';
    case REJECTED = 'REJECTED';
}
