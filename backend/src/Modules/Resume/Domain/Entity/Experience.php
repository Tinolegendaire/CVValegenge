<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'experiences')]
#[ORM\Index(name: 'idx_exp_resume_date', columns: ['resume_id', 'start_date'])]
class Experience
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'experiences', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(name: 'job_title', length: 140)]
    private string $jobTitle;

    #[ORM\Column(name: 'company_name', length: 140)]
    private string $companyName;

    #[ORM\Column(length: 120)]
    private string $location = '';

    #[ORM\Column(name: 'start_date', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $startDate;

    #[ORM\Column(name: 'end_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(name: 'is_current', type: Types::BOOLEAN)]
    private bool $isCurrent = false;

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    /** @var list<string> */
    #[ORM\Column(name: 'achievements_json', type: Types::JSON)]
    private array $achievements = [];

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    public function __construct(
        Resume $resume,
        string $jobTitle,
        string $companyName,
        \DateTimeImmutable $startDate,
        ?\DateTimeImmutable $endDate = null,
        bool $isCurrent = false,
        string $location = '',
        string $description = '',
        array $achievements = [],
        int $position = 0,
    ) {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->jobTitle = trim($jobTitle);
        $this->companyName = trim($companyName);
        $this->startDate = $startDate;
        $this->isCurrent = $isCurrent;
        $this->endDate = $isCurrent ? null : $endDate;
        $this->location = trim($location);
        $this->description = trim($description);
        $this->achievements = array_values(array_filter(array_map('trim', $achievements), static fn (string $s): bool => $s !== ''));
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

    public function getJobTitle(): string
    {
        return $this->jobTitle;
    }

    public function getCompanyName(): string
    {
        return $this->companyName;
    }

    public function getLocation(): string
    {
        return $this->location;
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

    /** @return list<string> */
    public function getAchievements(): array
    {
        return $this->achievements;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    /**
     * @param list<string> $achievements
     */
    public function update(
        string $jobTitle,
        string $companyName,
        \DateTimeImmutable $startDate,
        ?\DateTimeImmutable $endDate,
        bool $isCurrent,
        string $location,
        string $description,
        array $achievements,
    ): void {
        $this->jobTitle = trim($jobTitle);
        $this->companyName = trim($companyName);
        $this->startDate = $startDate;
        $this->isCurrent = $isCurrent;
        $this->endDate = $isCurrent ? null : $endDate;
        $this->location = trim($location);
        $this->description = trim($description);
        $this->achievements = array_values(array_filter(array_map('trim', $achievements), static fn (string $s): bool => $s !== ''));
    }
}
