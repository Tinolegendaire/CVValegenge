<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'educations')]
#[ORM\Index(name: 'idx_edu_resume_date', columns: ['resume_id', 'start_date'])]
class Education
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'educations', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(length: 140)]
    private string $degree;

    #[ORM\Column(length: 140)]
    private string $institution;

    #[ORM\Column(name: 'field_of_study', length: 140)]
    private string $fieldOfStudy = '';

    #[ORM\Column(name: 'start_date', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $startDate;

    #[ORM\Column(name: 'end_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(name: 'is_current', type: Types::BOOLEAN)]
    private bool $isCurrent = false;

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    public function __construct(
        Resume $resume,
        string $degree,
        string $institution,
        \DateTimeImmutable $startDate,
        ?\DateTimeImmutable $endDate = null,
        bool $isCurrent = false,
        string $fieldOfStudy = '',
        string $description = '',
        int $position = 0,
    ) {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->degree = trim($degree);
        $this->institution = trim($institution);
        $this->startDate = $startDate;
        $this->isCurrent = $isCurrent;
        $this->endDate = $isCurrent ? null : $endDate;
        $this->fieldOfStudy = trim($fieldOfStudy);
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

    public function getDegree(): string
    {
        return $this->degree;
    }

    public function getInstitution(): string
    {
        return $this->institution;
    }

    public function getFieldOfStudy(): string
    {
        return $this->fieldOfStudy;
    }

    public function getStartDate(): \DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function isCurrent(): bool
    {
        return $this->isCurrent;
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
        string $degree,
        string $institution,
        \DateTimeImmutable $startDate,
        ?\DateTimeImmutable $endDate,
        bool $isCurrent,
        string $fieldOfStudy,
        string $description,
    ): void {
        $this->degree = trim($degree);
        $this->institution = trim($institution);
        $this->startDate = $startDate;
        $this->isCurrent = $isCurrent;
        $this->endDate = $isCurrent ? null : $endDate;
        $this->fieldOfStudy = trim($fieldOfStudy);
        $this->description = trim($description);
    }
}
