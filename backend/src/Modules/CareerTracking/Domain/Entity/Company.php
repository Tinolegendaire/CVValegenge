<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'companies')]
#[ORM\UniqueConstraint(name: 'uniq_company_user_name', columns: ['user_id', 'name'])]
class Company
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 140)]
    private string $name;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $industry = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $notes = '';

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, string $name, ?string $website = null, ?string $industry = null, string $notes = '')
    {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->name = trim($name);
        $this->website = $website !== null && trim($website) !== '' ? trim($website) : null;
        $this->industry = $industry !== null && trim($industry) !== '' ? trim($industry) : null;
        $this->notes = trim($notes);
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

    public function getName(): string
    {
        return $this->name;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function getIndustry(): ?string
    {
        return $this->industry;
    }

    public function getNotes(): string
    {
        return $this->notes;
    }

    public function update(string $name, ?string $website, ?string $industry, string $notes): void
    {
        $this->name = trim($name);
        $this->website = $website !== null && trim($website) !== '' ? trim($website) : null;
        $this->industry = $industry !== null && trim($industry) !== '' ? trim($industry) : null;
        $this->notes = trim($notes);
    }
}
