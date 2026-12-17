<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Domain\Entity;

use App\Modules\AiAssistant\Domain\Enum\ProposalStatus;
use App\Modules\Resume\Domain\Entity\Resume;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'ai_proposals')]
#[ORM\Index(name: 'idx_proposal_resume_status', columns: ['resume_id', 'status'])]
class AIProposal
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: AIRequest::class)]
    #[ORM\JoinColumn(name: 'ai_request_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private AIRequest $aiRequest;

    #[ORM\ManyToOne(targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(name: 'target_section', length: 50)]
    private string $targetSection;

    #[ORM\Column(name: 'target_entity_id', type: 'uuid', nullable: true)]
    private ?Uuid $targetEntityId;

    #[ORM\Column(name: 'original_content', type: Types::TEXT)]
    private string $originalContent;

    #[ORM\Column(name: 'proposed_content', type: Types::TEXT)]
    private string $proposedContent;

    #[ORM\Column(name: 'rationale', length: 255)]
    private string $rationale;

    #[ORM\Column(name: 'user_modified_content', type: Types::TEXT, nullable: true)]
    private ?string $userModifiedContent = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: ProposalStatus::class)]
    private ProposalStatus $status = ProposalStatus::PENDING;

    #[ORM\Column(name: 'resolved_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        AIRequest $aiRequest,
        Resume $resume,
        string $targetSection,
        ?Uuid $targetEntityId,
        string $originalContent,
        string $proposedContent,
        string $rationale,
    ) {
        $this->id = Uuid::v7();
        $this->aiRequest = $aiRequest;
        $this->resume = $resume;
        $this->targetSection = $targetSection;
        $this->targetEntityId = $targetEntityId;
        $this->originalContent = $originalContent;
        $this->proposedContent = $proposedContent;
        $this->rationale = mb_substr($rationale, 0, 255);
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getAiRequest(): AIRequest
    {
        return $this->aiRequest;
    }

    public function getResume(): Resume
    {
        return $this->resume;
    }

    public function getTargetSection(): string
    {
        return $this->targetSection;
    }

    public function getTargetEntityId(): ?Uuid
    {
        return $this->targetEntityId;
    }

    public function getOriginalContent(): string
    {
        return $this->originalContent;
    }

    public function getProposedContent(): string
    {
        return $this->proposedContent;
    }

    public function getRationale(): string
    {
        return $this->rationale;
    }

    public function getUserModifiedContent(): ?string
    {
        return $this->userModifiedContent;
    }

    public function getStatus(): ProposalStatus
    {
        return $this->status;
    }

    public function accept(): string
    {
        $this->status = ProposalStatus::ACCEPTED;
        $this->resolvedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this->proposedContent;
    }

    public function modifyAndAccept(string $modifiedText): string
    {
        $this->status = ProposalStatus::MODIFIED;
        $this->userModifiedContent = trim($modifiedText);
        $this->resolvedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this->userModifiedContent;
    }

    public function reject(): void
    {
        $this->status = ProposalStatus::REJECTED;
        $this->resolvedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
