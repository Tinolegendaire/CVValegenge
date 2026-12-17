<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use App\Modules\JobAnalysis\Domain\Entity\JobOffer;
use App\Modules\Resume\Domain\Entity\Resume;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'cover_letters')]
#[ORM\Index(name: 'idx_cover_letter_user', columns: ['user_id', 'updated_at'])]
class CoverLetter
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Resume $resume;

    #[ORM\ManyToOne(targetEntity: JobOffer::class)]
    #[ORM\JoinColumn(name: 'job_offer_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?JobOffer $jobOffer;

    #[ORM\ManyToOne(targetEntity: Application::class)]
    #[ORM\JoinColumn(name: 'application_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Application $application;

    #[ORM\Column(length: 160)]
    private string $title;

    #[ORM\Column(type: Types::TEXT)]
    private string $content;

    #[ORM\Column(length: 40)]
    private string $tone = 'FORMAL';

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        User $user,
        string $title,
        string $content,
        ?Resume $resume = null,
        ?JobOffer $jobOffer = null,
        ?Application $application = null,
        string $tone = 'FORMAL',
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->title = trim($title);
        $this->content = trim($content);
        $this->resume = $resume;
        $this->jobOffer = $jobOffer;
        $this->application = $application;
        $this->tone = $tone;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getResume(): ?Resume
    {
        return $this->resume;
    }

    public function getJobOffer(): ?JobOffer
    {
        return $this->jobOffer;
    }

    public function getApplication(): ?Application
    {
        return $this->application;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getTone(): string
    {
        return $this->tone;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function update(string $title, string $content, string $tone): void
    {
        $this->title = trim($title);
        $this->content = trim($content);
        $this->tone = $tone;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
