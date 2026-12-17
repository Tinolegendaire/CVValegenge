<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Domain\Entity\Resume;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'ai_requests')]
#[ORM\Index(name: 'idx_ai_req_user_created', columns: ['user_id', 'created_at'])]
class AIRequest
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

    #[ORM\Column(name: 'request_type', length: 60)]
    private string $requestType;

    #[ORM\Column(name: 'provider_name', length: 40)]
    private string $providerName;

    #[ORM\Column(name: 'model_name', length: 80)]
    private string $modelName;

    #[ORM\Column(length: 30)]
    private string $status;

    #[ORM\Column(name: 'tokens_in', type: Types::INTEGER)]
    private int $tokensIn = 0;

    #[ORM\Column(name: 'tokens_out', type: Types::INTEGER)]
    private int $tokensOut = 0;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        User $user,
        ?Resume $resume,
        string $requestType,
        string $providerName,
        string $modelName,
        string $status = 'COMPLETED',
        int $tokensIn = 0,
        int $tokensOut = 0,
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->resume = $resume;
        $this->requestType = $requestType;
        $this->providerName = $providerName;
        $this->modelName = $modelName;
        $this->status = $status;
        $this->tokensIn = $tokensIn;
        $this->tokensOut = $tokensOut;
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

    public function getResume(): ?Resume
    {
        return $this->resume;
    }

    public function getRequestType(): string
    {
        return $this->requestType;
    }

    public function getProviderName(): string
    {
        return $this->providerName;
    }

    public function getModelName(): string
    {
        return $this->modelName;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getTokensIn(): int
    {
        return $this->tokensIn;
    }

    public function getTokensOut(): int
    {
        return $this->tokensOut;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
