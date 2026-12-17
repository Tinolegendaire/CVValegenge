<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain\Exception;

final class UnauthorizedActionException extends DomainException
{
    public function __construct(string $message = 'Action non autorisée.')
    {
        parent::__construct($message, 'FORBIDDEN', 403);
    }
}
