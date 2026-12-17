<?php

declare(strict_types=1);

namespace App\Modules\Shared\Infrastructure\Audit;

use App\Modules\Shared\Domain\Entity\AuditLog;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;

final class DoctrineAuditLogger implements AuditLoggerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
        private readonly LoggerInterface $securityAuditLogger,
        private readonly string $appSecret,
    ) {
    }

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
    ): void {
        $request = $this->requestStack->getCurrentRequest();
        $clientIp = $request?->getClientIp() ?? 'cli';
        $ipHash = hash_hmac('sha256', $clientIp, $this->appSecret);

        $sanitizedMetadata = [];
        foreach ($metadata as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $sanitizedMetadata[(string) $key] = $value;
            }
        }

        $auditLog = new AuditLog(
            actorUserId: $actorUserId,
            targetUserId: $targetUserId,
            action: $action,
            resourceType: $resourceType,
            resourceId: $resourceId,
            ipHash: $ipHash,
            metadata: $sanitizedMetadata,
            severity: $severity,
        );

        $this->entityManager->persist($auditLog);
        $this->entityManager->flush();

        $this->securityAuditLogger->info('audit_event', [
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'actor_id' => $actorUserId?->toRfc4122(),
            'severity' => $severity,
        ]);
    }
}
