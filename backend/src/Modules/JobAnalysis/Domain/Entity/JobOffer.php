<?php

declare(strict_types=1);

namespace App\Modules\JobAnalysis\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'job_offers')]
#[ORM\Index(name: 'idx_job_offer_user', columns: ['user_id', 'created_at'])]
class JobOffer
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 160)]
    private string $title;

    #[ORM\Column(name: 'company_name', length: 140)]
    private string $companyName = '';

    #[ORM\Column(name: 'raw_text', type: Types::TEXT)]
    private string $rawText;

    #[ORM\Column(name: 'source_url', length: 500, nullable: true)]
    private ?string $sourceUrl = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        User $user,
        string $title,
        string $rawText,
        string $companyName = '',
        ?string $sourceUrl = null,
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->title = trim($title);
        $this->rawText = trim($rawText);
        $this->companyName = trim($companyName);
        $this->sourceUrl = $sourceUrl !== null && trim($sourceUrl) !== '' ? trim($sourceUrl) : null;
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

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getCompanyName(): string
    {
        return $this->companyName;
    }

    public function getRawText(): string
    {
        return $this->rawText;
    }

    public function getSourceUrl(): ?string
    {
        return $this->sourceUrl;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
