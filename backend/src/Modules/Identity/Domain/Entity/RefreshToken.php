<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'refresh_tokens')]
#[ORM\UniqueConstraint(name: 'uniq_refresh_token_hash', columns: ['token_hash'])]
#[ORM\Index(name: 'idx_refresh_family', columns: ['family_id'])]
#[ORM\Index(name: 'idx_refresh_expires', columns: ['expires_at'])]
class RefreshToken
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'token_hash', length: 64)]
    private string $tokenHash;

    #[ORM\Column(name: 'family_id', type: 'uuid')]
    private Uuid $familyId;

    #[ORM\Column(name: 'device_label', length: 120)]
    private string $deviceLabel;

    #[ORM\Column(name: 'ip_hash', length: 64)]
    private string $ipHash;

    #[ORM\Column(name: 'used_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $usedAt = null;

    #[ORM\Column(name: 'revoked_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    #[ORM\Column(name: 'expires_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        User $user,
        string $tokenHash,
        Uuid $familyId,
        string $deviceLabel,
        string $ipHash,
        \DateTimeImmutable $expiresAt,
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->tokenHash = $tokenHash;
        $this->familyId = $familyId;
        $this->deviceLabel = mb_substr($deviceLabel, 0, 120);
        $this->ipHash = $ipHash;
        $this->expiresAt = $expiresAt;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getFamilyId(): Uuid
    {
        return $this->familyId;
    }

    public function getDeviceLabel(): string
    {
        return $this->deviceLabel;
    }

    public function isUsed(): bool
    {
        return $this->usedAt !== null;
    }

    public function isRevoked(): bool
    {
        return $this->revokedAt !== null;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt <= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function isUsable(): bool
    {
        return !$this->isUsed() && !$this->isRevoked() && !$this->isExpired();
    }

    public function markUsed(): void
    {
        $this->usedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function revoke(): void
    {
        if ($this->revokedAt === null) {
            $this->revokedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
