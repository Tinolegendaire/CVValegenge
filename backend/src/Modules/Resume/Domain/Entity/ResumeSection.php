<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use App\Modules\Resume\Domain\Enum\SectionType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'resume_sections')]
#[ORM\Index(name: 'idx_section_resume_pos', columns: ['resume_id', 'position'])]
class ResumeSection
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'sections', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(type: Types::STRING, length: 30, enumType: SectionType::class)]
    private SectionType $type;

    #[ORM\Column(length: 100)]
    private string $title;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position;

    #[ORM\Column(name: 'is_visible', type: Types::BOOLEAN)]
    private bool $isVisible = true;

    /** @var list<string> Used for ACHIEVEMENT and INTEREST simple bullet items */
    #[ORM\Column(name: 'custom_items_json', type: Types::JSON)]
    private array $customItems = [];

    public function __construct(Resume $resume, SectionType $type, string $title, int $position)
    {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->type = $type;
        $this->title = trim($title);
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

    public function getType(): SectionType
    {
        return $this->type;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = trim($title);
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function isVisible(): bool
    {
        return $this->isVisible;
    }

    public function setVisible(bool $visible): void
    {
        $this->isVisible = $visible;
    }

    /** @return list<string> */
    public function getCustomItems(): array
    {
        return $this->customItems;
    }

    /** @param list<string> $items */
    public function setCustomItems(array $items): void
    {
        $this->customItems = array_values(array_filter(array_map('trim', $items), static fn (string $s): bool => $s !== ''));
    }
}
