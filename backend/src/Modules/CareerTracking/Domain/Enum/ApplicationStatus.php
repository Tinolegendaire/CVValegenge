<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Domain\Enum;

enum ApplicationStatus: string
{
    case DRAFT = 'DRAFT';
    case APPLIED = 'APPLIED';
    case SCREENING = 'SCREENING';
    case INTERVIEW = 'INTERVIEW';
    case OFFER = 'OFFER';
    case REJECTED = 'REJECTED';
    case WITHDRAWN = 'WITHDRAWN';
}
