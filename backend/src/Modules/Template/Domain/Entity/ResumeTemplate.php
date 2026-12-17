<?php

declare(strict_types=1);

namespace App\Modules\Template\Domain\Entity;

use App\Modules\Shared\Domain\Enum\PlanTier;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'resume_templates')]
#[ORM\UniqueConstraint(name: 'uniq_template_code', columns: ['code'])]
#[ORM\Index(name: 'idx_template_tier_active', columns: ['required_tier', 'is_active'])]
class ResumeTemplate
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 64)]
    private string $code;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(length: 255)]
    private string $description;

    #[ORM\Column(name: 'required_tier', type: Types::STRING, length: 20, enumType: PlanTier::class)]
    private PlanTier $requiredTier;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN)]
    private bool $isActive = true;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'layout_config_json', type: Types::JSON)]
    private array $layoutConfig;

    /** @var list<string> */
    #[ORM\Column(name: 'allowed_colors_json', type: Types::JSON)]
    private array $allowedColors;

    /** @var list<string> */
    #[ORM\Column(name: 'allowed_fonts_json', type: Types::JSON)]
    private array $allowedFonts;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $layoutConfig
     * @param list<string> $allowedColors
     * @param list<string> $allowedFonts
     */
    public function __construct(
        string $code,
        string $name,
        string $description,
        PlanTier $requiredTier,
        array $layoutConfig = [],
        array $allowedColors = ['#0F172A', '#1E3A8A', '#1E293B'],
        array $allowedFonts = ['Arial', 'Calibri'],
    ) {
        $this->id = Uuid::v7();
        $this->code = $code;
        $this->name = $name;
        $this->description = $description;
        $this->requiredTier = $requiredTier;
        $this->layoutConfig = $layoutConfig;
        $this->allowedColors = $allowedColors;
        $this->allowedFonts = $allowedFonts;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getRequiredTier(): PlanTier
    {
        return $this->requiredTier;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setActive(bool $active): void
    {
        $this->isActive = $active;
    }

    /** @return array<string, mixed> */
    public function getLayoutConfig(): array
    {
        return $this->layoutConfig;
    }

    /** @return list<string> */
    public function getAllowedColors(): array
    {
        return $this->allowedColors;
    }

    /** @return list<string> */
    public function getAllowedFonts(): array
    {
        return $this->allowedFonts;
    }

    public function updateDetails(string $name, string $description, PlanTier $requiredTier, bool $isActive): void
    {
        $this->name = $name;
        $this->description = $description;
        $this->requiredTier = $requiredTier;
        $this->isActive = $isActive;
    }
}
