<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'skills')]
class Skill
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'skills', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(length: 64)]
    private string $category = 'Technique';

    #[ORM\Column(length: 40)]
    private string $level = 'Intermédiaire';

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    public function __construct(Resume $resume, string $name, string $category = 'Technique', string $level = 'Intermédiaire', int $position = 0)
    {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->name = trim($name);
        $this->category = trim($category);
        $this->level = trim($level);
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

    public function getName(): string
    {
        return $this->name;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function update(string $name, string $category, string $level): void
    {
        $this->name = trim($name);
        $this->category = trim($category);
        $this->level = trim($level);
    }
}
