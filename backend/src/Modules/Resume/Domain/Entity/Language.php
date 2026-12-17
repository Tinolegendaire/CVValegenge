<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'languages')]
class Language
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'languages', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(length: 80)]
    private string $name;

    #[ORM\Column(length: 40)]
    private string $proficiency;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    public function __construct(Resume $resume, string $name, string $proficiency = 'B2', int $position = 0)
    {
        $this->id = Uuid::v7();
        $this->resume = $resume;
        $this->name = trim($name);
        $this->proficiency = trim($proficiency);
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

    public function getProficiency(): string
    {
        return $this->proficiency;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function update(string $name, string $proficiency): void
    {
        $this->name = trim($name);
        $this->proficiency = trim($proficiency);
    }
}
