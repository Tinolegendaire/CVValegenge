<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'resume_versions')]
#[ORM\UniqueConstraint(name: 'uniq_resume_version_number', columns: ['resume_id', 'version_number'])]
class ResumeVersion
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'versions', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(name: 'version_number', type: Types::INTEGER)]
    private int $versionNumber;

    #[ORM\Column(length: 120)]
    private string $label;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'snapshot_json', type: Types::JSON)]
    private array $snapshot;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $snapshot
     */
    public function __construct(Resume $resume, int $versionNumber, string $label, array $snapshot)
    {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->versionNumber = $versionNumber;
        $this->label = $label;
        $this->snapshot = $snapshot;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getResume(): Resume
    {
        return $this->resume;
    }

    public function getVersionNumber(): int
    {
        return $this->versionNumber;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /** @return array<string, mixed> */
    public function getSnapshot(): array
    {
        return $this->snapshot;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
