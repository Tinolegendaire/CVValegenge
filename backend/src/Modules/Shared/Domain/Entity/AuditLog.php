<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'audit_logs')]
#[ORM\Index(name: 'idx_audit_action_created', columns: ['action', 'created_at'])]
#[ORM\Index(name: 'idx_audit_actor', columns: ['actor_user_id'])]
#[ORM\Index(name: 'idx_audit_target', columns: ['target_user_id'])]
class AuditLog
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(name: 'actor_user_id', type: 'uuid', nullable: true)]
    private ?Uuid $actorUserId;

    #[ORM\Column(name: 'target_user_id', type: 'uuid', nullable: true)]
    private ?Uuid $targetUserId;

    #[ORM\Column(length: 100)]
    private string $action;

    #[ORM\Column(name: 'resource_type', length: 80)]
    private string $resourceType;

    #[ORM\Column(name: 'resource_id', length: 64, nullable: true)]
    private ?string $resourceId;

    #[ORM\Column(name: 'ip_hash', length: 64)]
    private string $ipHash;

    /** @var array<string, scalar|null> */
    #[ORM\Column(name: 'metadata_json', type: Types::JSON)]
    private array $metadata;

    #[ORM\Column(length: 20)]
    private string $severity;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, scalar|null> $metadata Strictly non-PII technical metadata
     */
    public function __construct(
        ?Uuid $actorUserId,
        ?Uuid $targetUserId,
        string $action,
        string $resourceType,
        ?string $resourceId,
        string $ipHash,
        array $metadata = [],
        string $severity = 'INFO',
    ) {
        $this->id = Uuid::v7();
        $this->actorUserId = $actorUserId;
        $this->targetUserId = $targetUserId;
        $this->action = $action;
        $this->resourceType = $resourceType;
        $this->resourceId = $resourceId;
        $this->ipHash = $ipHash;
        $this->metadata = $metadata;
        $this->severity = $severity;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getActorUserId(): ?Uuid
    {
        return $this->actorUserId;
    }

    public function getTargetUserId(): ?Uuid
    {
        return $this->targetUserId;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getResourceType(): string
    {
        return $this->resourceType;
    }

    public function getResourceId(): ?string
    {
        return $this->resourceId;
    }

    public function getIpHash(): string
    {
        return $this->ipHash;
    }

    /** @return array<string, scalar|null> */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getSeverity(): string
    {
        return $this->severity;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
