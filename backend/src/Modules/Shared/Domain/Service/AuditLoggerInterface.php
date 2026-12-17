<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain\Service;

use Symfony\Component\Uid\Uuid;

interface AuditLoggerInterface
{
    /**
     * @param array<string, scalar|null> $metadata
     */
    public function log(
        string $action,
        string $resourceType,
        ?string $resourceId = null,
        ?Uuid $actorUserId = null,
        ?Uuid $targetUserId = null,
        array $metadata = [],
        string $severity = 'INFO',
    ): void;
}
