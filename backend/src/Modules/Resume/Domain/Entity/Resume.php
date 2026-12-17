<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Template\Domain\Entity\ResumeTemplate;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'resumes')]
#[ORM\Index(name: 'idx_resume_user_updated', columns: ['user_id', 'updated_at'])]
class Resume
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: ResumeTemplate::class)]
    #[ORM\JoinColumn(name: 'template_id', referencedColumnName: 'id', nullable: false)]
    private ResumeTemplate $template;

    #[ORM\Column(length: 140)]
    private string $title;

    #[ORM\Column(name: 'target_role', length: 140, nullable: true)]
    private ?string $targetRole = null;

    #[ORM\Column(length: 5)]
    private string $locale = 'fr';

    #[ORM\Column(name: 'accent_color', length: 16)]
    private string $accentColor = '#0F172A';

    #[ORM\Column(name: 'font_family', length: 40)]
    private string $fontFamily = 'Calibri';

    #[ORM\Column(name: 'font_size_pt', type: Types::SMALLINT)]
    private int $fontSizePt = 11;

    #[ORM\Column(name: 'current_version', type: Types::INTEGER)]
    private int $currentVersion = 1;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToOne(mappedBy: 'resume', targetEntity: PersonalInformation::class, cascade: ['persist', 'remove'])]
    private ?PersonalInformation $personalInformation = null;

    /** @var Collection<int, ResumeSection> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: ResumeSection::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $sections;

    /** @var Collection<int, Experience> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: Experience::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $experiences;

    /** @var Collection<int, Education> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: Education::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $educations;

    /** @var Collection<int, Skill> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: Skill::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $skills;

    /** @var Collection<int, Certification> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: Certification::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $certifications;

    /** @var Collection<int, Language> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: Language::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $languages;

    /** @var Collection<int, Project> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: Project::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $projects;

    /** @var Collection<int, ResumeVersion> */
    #[ORM\OneToMany(mappedBy: 'resume', targetEntity: ResumeVersion::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['versionNumber' => 'DESC'])]
    private Collection $versions;

    public function __construct(User $user, ResumeTemplate $template, string $title, string $locale = 'fr')
    {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->template = $template;
        $this->title = trim($title);
        $this->locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
        $this->sections = new ArrayCollection();
        $this->experiences = new ArrayCollection();
        $this->educations = new ArrayCollection();
        $this->skills = new ArrayCollection();
        $this->certifications = new ArrayCollection();
        $this->languages = new ArrayCollection();
        $this->projects = new ArrayCollection();
        $this->versions = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getTemplate(): ResumeTemplate
    {
        return $this->template;
    }

    public function setTemplate(ResumeTemplate $template): void
    {
        $this->template = $template;
        $this->touch();
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function rename(string $title): void
    {
        $this->title = trim($title);
        $this->touch();
    }

    public function getTargetRole(): ?string
    {
        return $this->targetRole;
    }

    public function setTargetRole(?string $targetRole): void
    {
        $this->targetRole = $targetRole !== null ? trim($targetRole) : null;
        $this->touch();
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
        $this->touch();
    }

    public function getAccentColor(): string
    {
        return $this->accentColor;
    }

    public function setAccentColor(string $accentColor): void
    {
        $allowed = $this->template->getAllowedColors();
        $this->accentColor = in_array($accentColor, $allowed, true) ? $accentColor : ($allowed[0] ?? '#0F172A');
        $this->touch();
    }

    public function getFontFamily(): string
    {
        return $this->fontFamily;
    }

    public function setFontFamily(string $fontFamily): void
    {
        $allowed = $this->template->getAllowedFonts();
        $this->fontFamily = in_array($fontFamily, $allowed, true) ? $fontFamily : 'Calibri';
        $this->touch();
    }

    public function getFontSizePt(): int
    {
        return $this->fontSizePt;
    }

    public function setFontSizePt(int $fontSizePt): void
    {
        $this->fontSizePt = max(10, min(12, $fontSizePt));
        $this->touch();
    }

    public function getCurrentVersion(): int
    {
        return $this->currentVersion;
    }

    public function incrementVersion(): int
    {
        $this->currentVersion++;
        $this->touch();

        return $this->currentVersion;
    }

    public function getPersonalInformation(): ?PersonalInformation
    {
        return $this->personalInformation;
    }

    public function setPersonalInformation(PersonalInformation $personalInformation): void
    {
        $this->personalInformation = $personalInformation;
        $this->touch();
    }

    /** @return Collection<int, ResumeSection> */
    public function getSections(): Collection
    {
        return $this->sections;
    }

    public function addSection(ResumeSection $section): void
    {
        if (!$this->sections->contains($section)) {
            $this->sections->add($section);
        }
        $this->touch();
    }

    public function removeSection(ResumeSection $section): void
    {
        $this->sections->removeElement($section);
        $this->touch();
    }

    /** @return Collection<int, Experience> */
    public function getExperiences(): Collection
    {
        return $this->experiences;
    }

    public function addExperience(Experience $experience): void
    {
        if (!$this->experiences->contains($experience)) {
            $this->experiences->add($experience);
        }
        $this->touch();
    }

    /** @return Collection<int, Education> */
    public function getEducations(): Collection
    {
        return $this->educations;
    }

    public function addEducation(Education $education): void
    {
        if (!$this->educations->contains($education)) {
            $this->educations->add($education);
        }
        $this->touch();
    }

    /** @return Collection<int, Skill> */
    public function getSkills(): Collection
    {
        return $this->skills;
    }

    public function addSkill(Skill $skill): void
    {
        if (!$this->skills->contains($skill)) {
            $this->skills->add($skill);
        }
        $this->touch();
    }

    /** @return Collection<int, Certification> */
    public function getCertifications(): Collection
    {
        return $this->certifications;
    }

    public function addCertification(Certification $certification): void
    {
        if (!$this->certifications->contains($certification)) {
            $this->certifications->add($certification);
        }
        $this->touch();
    }

    /** @return Collection<int, Language> */
    public function getLanguages(): Collection
    {
        return $this->languages;
    }

    public function addLanguage(Language $language): void
    {
        if (!$this->languages->contains($language)) {
            $this->languages->add($language);
        }
        $this->touch();
    }

    /** @return Collection<int, Project> */
    public function getProjects(): Collection
    {
        return $this->projects;
    }

    public function addProject(Project $project): void
    {
        if (!$this->projects->contains($project)) {
            $this->projects->add($project);
        }
        $this->touch();
    }

    /** @return Collection<int, ResumeVersion> */
    public function getVersions(): Collection
    {
        return $this->versions;
    }

    public function addVersion(ResumeVersion $version): void
    {
        if (!$this->versions->contains($version)) {
            $this->versions->add($version);
        }
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
