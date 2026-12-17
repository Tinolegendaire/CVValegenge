<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use App\Modules\Identity\Domain\Entity\UploadedFile;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'personal_information')]
class PersonalInformation
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\OneToOne(inversedBy: 'personalInformation', targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\Column(name: 'full_name', length: 120)]
    private string $fullName = '';

    #[ORM\Column(name: 'professional_title', length: 140)]
    private string $professionalTitle = '';

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 40)]
    private string $phone = '';

    #[ORM\Column(length: 100)]
    private string $city = '';

    #[ORM\Column(length: 100)]
    private string $country = '';

    #[ORM\Column(name: 'linkedin_url', length: 255, nullable: true)]
    private ?string $linkedinUrl = null;

    #[ORM\Column(name: 'portfolio_url', length: 255, nullable: true)]
    private ?string $portfolioUrl = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $summary = '';

    #[ORM\ManyToOne(targetEntity: UploadedFile::class)]
    #[ORM\JoinColumn(name: 'photo_file_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?UploadedFile $photoFile = null;

    public function __construct(Resume $resume)
    {
        $this->id = Uuid::v7();
        $this->resume = $resume;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getResume(): Resume
    {
        return $this->resume;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function getProfessionalTitle(): string
    {
        return $this->professionalTitle;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getLinkedinUrl(): ?string
    {
        return $this->linkedinUrl;
    }

    public function getPortfolioUrl(): ?string
    {
        return $this->portfolioUrl;
    }

    public function getSummary(): string
    {
        return $this->summary;
    }

    public function getPhotoFile(): ?UploadedFile
    {
        return $this->photoFile;
    }

    public function setPhotoFile(?UploadedFile $photoFile): void
    {
        $this->photoFile = $photoFile;
    }

    public function update(
        string $fullName,
        string $professionalTitle,
        string $email,
        string $phone,
        string $city,
        string $country,
        ?string $linkedinUrl,
        ?string $portfolioUrl,
        string $summary,
    ): void {
        $this->fullName = trim($fullName);
        $this->professionalTitle = trim($professionalTitle);
        $this->email = trim($email);
        $this->phone = trim($phone);
        $this->city = trim($city);
        $this->country = trim($country);
        $this->linkedinUrl = $linkedinUrl !== null && trim($linkedinUrl) !== '' ? trim($linkedinUrl) : null;
        $this->portfolioUrl = $portfolioUrl !== null && trim($portfolioUrl) !== '' ? trim($portfolioUrl) : null;
        $this->summary = trim($summary);
    }
}
