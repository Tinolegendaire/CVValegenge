<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Domain\Entity;

use App\Modules\CareerTracking\Domain\Enum\ApplicationStatus;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\JobAnalysis\Domain\Entity\JobOffer;
use App\Modules\Resume\Domain\Entity\Resume;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'applications')]
#[ORM\Index(name: 'idx_app_user_status', columns: ['user_id', 'status', 'applied_at'])]
class Application
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Company::class)]
    #[ORM\JoinColumn(name: 'company_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\ManyToOne(targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Resume $resume;

    #[ORM\ManyToOne(targetEntity: JobOffer::class)]
    #[ORM\JoinColumn(name: 'job_offer_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?JobOffer $jobOffer;

    #[ORM\Column(name: 'job_title', length: 160)]
    private string $jobTitle;

    #[ORM\Column(type: Types::STRING, length: 30, enumType: ApplicationStatus::class)]
    private ApplicationStatus $status;

    #[ORM\Column(name: 'applied_at', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $appliedAt;

    #[ORM\Column(name: 'interview_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $interviewAt = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $notes = '';

    /** @var list<array{status: string, changedAt: string, note: string}> */
    #[ORM\Column(name: 'history_json', type: Types::JSON)]
    private array $history = [];

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        User $user,
        Company $company,
        string $jobTitle,
        ?Resume $resume = null,
        ?JobOffer $jobOffer = null,
        ApplicationStatus $status = ApplicationStatus::APPLIED,
        ?\DateTimeImmutable $appliedAt = null,
        ?\DateTimeImmutable $interviewAt = null,
        string $notes = '',
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->company = $company;
        $this->jobTitle = trim($jobTitle);
        $this->resume = $resume;
        $this->jobOffer = $jobOffer;
        $this->status = $status;
        $this->appliedAt = $appliedAt;
        $this->interviewAt = $interviewAt;
        $this->notes = trim($notes);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->history[] = [
            'status' => $status->value,
            'changedAt' => $now->format(\DateTimeInterface::ATOM),
            'note' => 'Candidature créée',
        ];
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getResume(): ?Resume
    {
        return $this->resume;
    }

    public function getJobOffer(): ?JobOffer
    {
        return $this->jobOffer;
    }

    public function getJobTitle(): string
    {
        return $this->jobTitle;
    }

    public function getStatus(): ApplicationStatus
    {
        return $this->status;
    }

    public function getAppliedAt(): ?\DateTimeImmutable
    {
        return $this->appliedAt;
    }

    public function getInterviewAt(): ?\DateTimeImmutable
    {
        return $this->interviewAt;
    }

    public function getNotes(): string
    {
        return $this->notes;
    }

    /** @return list<array{status: string, changedAt: string, note: string}> */
    public function getHistory(): array
    {
        return $this->history;
    }

    public function updateStatus(ApplicationStatus $newStatus, string $note = ''): void
    {
        if ($this->status !== $newStatus) {
            $this->status = $newStatus;
            $this->history[] = [
                'status' => $newStatus->value,
                'changedAt' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
                'note' => trim($note) !== '' ? trim($note) : 'Mise à jour du statut',
            ];
        }
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function updateDetails(
        string $jobTitle,
        ApplicationStatus $status,
        ?\DateTimeImmutable $appliedAt,
        ?\DateTimeImmutable $interviewAt,
        string $notes,
    ): void {
        $this->jobTitle = trim($jobTitle);
        $this->appliedAt = $appliedAt;
        $this->interviewAt = $interviewAt;
        $this->notes = trim($notes);
        $this->updateStatus($status);
    }
}
