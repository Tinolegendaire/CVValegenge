<?php

declare(strict_types=1);

namespace App\Modules\JobAnalysis\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'keywords')]
#[ORM\UniqueConstraint(name: 'uniq_keyword_canonical', columns: ['canonical_name'])]
#[ORM\Index(name: 'idx_keyword_category', columns: ['category', 'is_active'])]
class Keyword
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(name: 'canonical_name', length: 100)]
    private string $canonicalName;

    #[ORM\Column(length: 40)]
    private string $category;

    /** @var list<string> */
    #[ORM\Column(name: 'aliases_json', type: Types::JSON)]
    private array $aliases;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN)]
    private bool $isActive = true;

    /**
     * @param list<string> $aliases
     */
    public function __construct(string $canonicalName, string $category = 'HARD_SKILL', array $aliases = [])
    {
        $this->id = Uuid::v7();
        $this->canonicalName = trim($canonicalName);
        $this->category = strtoupper(trim($category));
        $this->aliases = array_values(array_unique(array_map('mb_strtolower', array_map('trim', $aliases))));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCanonicalName(): string
    {
        return $this->canonicalName;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    /** @return list<string> */
    public function getAliases(): array
    {
        return $this->aliases;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    /** @param list<string> $aliases */
    public function update(string $canonicalName, string $category, array $aliases, bool $isActive): void
    {
        $this->canonicalName = trim($canonicalName);
        $this->category = strtoupper(trim($category));
        $this->aliases = array_values(array_unique(array_map('mb_strtolower', array_map('trim', $aliases))));
        $this->isActive = $isActive;
    }
}
