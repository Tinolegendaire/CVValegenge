<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'projects')]
class Project
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'projects', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(length: 140)]
    private string $name;

    #[ORM\Column(length: 100)]
    private string $role = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $url = null;

    #[ORM\Column(name: 'start_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(name: 'end_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    public function __construct(
        Resume $resume,
        string $name,
        string $role = '',
        ?string $url = null,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null,
        string $description = '',
        int $position = 0,
    ) {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->name = trim($name);
        $this->role = trim($role);
        $this->url = $url !== null && trim($url) !== '' ? trim($url) : null;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->description = trim($description);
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

    public function getRole(): string
    {
        return $this->role;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function getDescription(): string
    {
        return $this->description;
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
        string $role,
        ?string $url,
        ?\DateTimeImmutable $startDate,
        ?\DateTimeImmutable $endDate,
        string $description,
    ): void {
        $this->name = trim($name);
        $this->role = trim($role);
        $this->url = $url !== null && trim($url) !== '' ? trim($url) : null;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->description = trim($description);
    }
}
