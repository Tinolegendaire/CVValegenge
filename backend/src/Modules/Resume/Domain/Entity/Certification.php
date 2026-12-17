<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'certifications')]
class Certification
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'certifications', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(length: 140)]
    private string $name;

    #[ORM\Column(length: 120)]
    private string $issuer;

    #[ORM\Column(name: 'issued_at', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $issuedAt = null;

    #[ORM\Column(name: 'expires_at', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(name: 'credential_id', length: 100, nullable: true)]
    private ?string $credentialId = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    public function __construct(
        Resume $resume,
        string $name,
        string $issuer,
        ?\DateTimeImmutable $issuedAt = null,
        ?\DateTimeImmutable $expiresAt = null,
        ?string $credentialId = null,
        int $position = 0,
    ) {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->name = trim($name);
        $this->issuer = trim($issuer);
        $this->issuedAt = $issuedAt;
        $this->expiresAt = $expiresAt;
        $this->credentialId = $credentialId !== null && trim($credentialId) !== '' ? trim($credentialId) : null;
        $this->position = $position;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getResume(): Resume
    {
        return $this->resume;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getIssuer(): string
    {
        return $this->issuer;
    }

    public function getIssuedAt(): ?\DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getCredentialId(): ?string
    {
        return $this->credentialId;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function update(
        string $name,
        string $issuer,
        ?\DateTimeImmutable $issuedAt,
        ?\DateTimeImmutable $expiresAt,
        ?string $credentialId,
    ): void {
        $this->name = trim($name);
        $this->issuer = trim($issuer);
        $this->issuedAt = $issuedAt;
        $this->expiresAt = $expiresAt;
        $this->credentialId = $credentialId !== null && trim($credentialId) !== '' ? trim($credentialId) : null;
    }
}
