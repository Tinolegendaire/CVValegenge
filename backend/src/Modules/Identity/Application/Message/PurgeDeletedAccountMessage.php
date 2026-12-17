<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Message;

final readonly class PurgeDeletedAccountMessage
{
    public function __construct(
        public string $userId,
    ) {
    }
}
