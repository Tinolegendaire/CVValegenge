<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain\Exception;

final class QuotaExceededException extends DomainException
{
    public function __construct(string $metric, int $limit)
    {
        parent::__construct(
            sprintf('Quota atteint pour la métrique "%s" (limite : %d). Veuillez mettre à niveau votre forfait.', $metric, $limit),
            'QUOTA_EXCEEDED',
            403
        );
    }
}
