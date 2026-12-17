<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain\Exception;

class DomainException extends \DomainException
{
    public function __construct(
        string $message,
        private readonly string $errorCode = 'DOMAIN_ERROR',
        private readonly int $httpStatus = 400,
    ) {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}
