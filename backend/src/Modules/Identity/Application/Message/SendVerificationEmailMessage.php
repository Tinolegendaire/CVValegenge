<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Message;

final readonly class SendVerificationEmailMessage
{
    public function __construct(
        public string $userId,
        public string $email,
        public string $plainToken,
        public string $locale,
    ) {
    }
}
