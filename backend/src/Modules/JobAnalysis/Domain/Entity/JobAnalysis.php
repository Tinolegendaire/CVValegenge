<?php

declare(strict_types=1);

namespace App\Modules\JobAnalysis\Domain\Entity;

use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Domain\Entity\Resume;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'job_analyses')]
#[ORM\Index(name: 'idx_analysis_user_created', columns: ['user_id', 'created_at'])]
class JobAnalysis
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Resume::class)]
    #[ORM\JoinColumn(name: 'resume_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Resume $resume;

    #[ORM\ManyToOne(targetEntity: JobOffer::class)]
    #[ORM\JoinColumn(name: 'job_offer_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private JobOffer $jobOffer;

    #[ORM\Column(name: 'extracted_job_title', length: 160)]
    private string $extractedJobTitle;

    #[ORM\Column(name: 'coverage_score', type: Types::SMALLINT)]
    private int $coverageScore;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'required_skills_json', type: Types::JSON)]
    private array $requiredSkills;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'preferred_skills_json', type: Types::JSON)]
    private array $preferredSkills;

    /** @var list<string> */
    #[ORM\Column(name: 'matched_keywords_json', type: Types::JSON)]
    private array $matchedKeywords;

    /** @var list<string> */
    #[ORM\Column(name: 'missing_keywords_json', type: Types::JSON)]
    private array $missingKeywords;

    /** @var list<string> */
    #[ORM\Column(name: 'partial_keywords_json', type: Types::JSON)]
    private array $partialKeywords;

    /** @var list<string> */
    #[ORM\Column(name: 'recommendations_json', type: Types::JSON)]
    private array $recommendations;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'score_explanation_json', type: Types::JSON)]
    private array $scoreExplanation;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $requiredSkills
     * @param array<string, mixed> $preferredSkills
     * @param list<string> $matchedKeywords
     * @param list<string> $missingKeywords
     * @param list<string> $partialKeywords
     * @param list<string> $recommendations
     * @param array<string, mixed> $scoreExplanation
     */
    public function __construct(
        User $user,
        Resume $resume,
        JobOffer $jobOffer,
        string $extractedJobTitle,
        int $coverageScore,
        array $requiredSkills,
        array $preferredSkills,
        array $matchedKeywords,
        array $missingKeywords,
        array $partialKeywords,
        array $recommendations,
        array $scoreExplanation,
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->resume = $resume;
        $this->jobOffer = $jobOffer;
        $this->extractedJobTitle = $extractedJobTitle;
        $this->coverageScore = max(0, min(100, $coverageScore));
        $this->requiredSkills = $requiredSkills;
        $this->preferredSkills = $preferredSkills;
        $this->matchedKeywords = $matchedKeywords;
        $this->missingKeywords = $missingKeywords;
        $this->partialKeywords = $partialKeywords;
        $this->recommendations = $recommendations;
        $this->scoreExplanation = $scoreExplanation;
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

    public function getResume(): Resume
    {
        return $this->resume;
    }

    public function getJobOffer(): JobOffer
    {
        return $this->jobOffer;
    }

    public function getExtractedJobTitle(): string
    {
        return $this->extractedJobTitle;
    }

    public function getCoverageScore(): int
    {
        return $this->coverageScore;
    }

    /** @return array<string, mixed> */
    public function getRequiredSkills(): array
    {
        return $this->requiredSkills;
    }

    /** @return array<string, mixed> */
    public function getPreferredSkills(): array
    {
        return $this->preferredSkills;
    }

    /** @return list<string> */
    public function getMatchedKeywords(): array
    {
        return $this->matchedKeywords;
    }

    /** @return list<string> */
    public function getMissingKeywords(): array
    {
        return $this->missingKeywords;
    }

    /** @return list<string> */
    public function getPartialKeywords(): array
    {
        return $this->partialKeywords;
    }

    /** @return list<string> */
    public function getRecommendations(): array
    {
        return $this->recommendations;
    }

    /** @return array<string, mixed> */
    public function getScoreExplanation(): array
    {
        return $this->scoreExplanation;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
