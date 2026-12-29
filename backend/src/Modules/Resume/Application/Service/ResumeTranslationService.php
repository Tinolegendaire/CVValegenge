<?php

declare(strict_types=1);

namespace App\Modules\Resume\Application\Service;

use App\Modules\AiAssistant\Infrastructure\Llm\LlmProviderFactory;
use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Domain\Entity\Certification;
use App\Modules\Resume\Domain\Entity\Education;
use App\Modules\Resume\Domain\Entity\Experience;
use App\Modules\Resume\Domain\Entity\Language;
use App\Modules\Resume\Domain\Entity\PersonalInformation;
use App\Modules\Resume\Domain\Entity\Project;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Resume\Domain\Entity\ResumeSection;
use App\Modules\Resume\Domain\Entity\Skill;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Shared\Domain\Exception\DomainException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final class ResumeTranslationService
{
    /** @var array<string, string> */
    private const SKILL_CATEGORIES_FR_TO_EN = [
        'technique' => 'Technical',
        'techniques' => 'Technical',
        'compétences techniques' => 'Technical',
        'outils' => 'Tools',
        'outil' => 'Tools',
        'méthodologie' => 'Methodology',
        'méthodologies' => 'Methodologies',
        'langages' => 'Languages',
        'langages de programmation' => 'Programming Languages',
        'bases de données' => 'Databases',
        'base de données' => 'Databases',
        'gestion' => 'Management',
        'gestion de projet' => 'Project Management',
        'bureautique' => 'Office Tools',
        'données' => 'Data',
        'sécurité' => 'Security',
        'réseau' => 'Networking',
        'réseaux' => 'Networking',
        'systèmes' => 'Systems',
        'qualité' => 'Quality Assurance',
        'savoir-être' => 'Soft Skills',
    ];

    /** @var array<string, string> */
    private const SKILL_LEVELS_FR_TO_EN = [
        'débutant' => 'Beginner',
        'notions' => 'Basic',
        'intermédiaire' => 'Intermediate',
        'avancé' => 'Advanced',
        'confirmé' => 'Proficient',
        'maîtrise' => 'Mastery',
        'expert' => 'Expert',
    ];

    /** @var array<string, string> */
    private const LANGUAGE_NAMES_FR_TO_EN = [
        'français' => 'French',
        'anglais' => 'English',
        'espagnol' => 'Spanish',
        'allemand' => 'German',
        'italien' => 'Italian',
        'portugais' => 'Portuguese',
        'arabe' => 'Arabic',
        'chinois' => 'Chinese',
        'mandarin' => 'Mandarin',
        'japonais' => 'Japanese',
        'russe' => 'Russian',
        'néerlandais' => 'Dutch',
        'polonais' => 'Polish',
        'coréen' => 'Korean',
        'turc' => 'Turkish',
    ];

    /** @var array<string, string> */
    private const LANGUAGE_PROFICIENCIES_FR_TO_EN = [
        'langue maternelle' => 'Native',
        'maternelle' => 'Native',
        'natif' => 'Native',
        'bilingue' => 'Bilingual',
        'courant' => 'Fluent',
        'professionnel' => 'Professional working',
        'professionnelle' => 'Professional working',
        'capacité professionnelle' => 'Professional working',
        'intermédiaire' => 'Intermediate',
        'avancé' => 'Advanced',
        'notions' => 'Elementary',
        'débutant' => 'Beginner',
        'scolaire' => 'Elementary',
    ];

    /** @var array<string, string> */
    private const SKILL_CATEGORIES_EN_TO_FR = [
        'technical' => 'Technique',
        'tools' => 'Outils',
        'methodology' => 'Méthodologie',
        'methodologies' => 'Méthodologies',
        'languages' => 'Langages',
        'programming languages' => 'Langages de programmation',
        'databases' => 'Bases de données',
        'management' => 'Gestion',
        'project management' => 'Gestion de projet',
        'office tools' => 'Bureautique',
        'data' => 'Données',
        'security' => 'Sécurité',
        'networking' => 'Réseaux',
        'systems' => 'Systèmes',
        'quality assurance' => 'Qualité',
        'soft skills' => 'Savoir-être',
    ];

    /** @var array<string, string> */
    private const SKILL_LEVELS_EN_TO_FR = [
        'beginner' => 'Débutant',
        'basic' => 'Notions',
        'intermediate' => 'Intermédiaire',
        'advanced' => 'Avancé',
        'proficient' => 'Confirmé',
        'mastery' => 'Maîtrise',
        'expert' => 'Expert',
    ];

    /** @var array<string, string> */
    private const LANGUAGE_NAMES_EN_TO_FR = [
        'french' => 'Français',
        'english' => 'Anglais',
        'spanish' => 'Espagnol',
        'german' => 'Allemand',
        'italian' => 'Italien',
        'portuguese' => 'Portugais',
        'arabic' => 'Arabe',
        'chinese' => 'Chinois',
        'mandarin' => 'Mandarin',
        'japanese' => 'Japonais',
        'russian' => 'Russe',
        'dutch' => 'Néerlandais',
        'polish' => 'Polonais',
        'korean' => 'Coréen',
        'turkish' => 'Turc',
    ];

    /** @var array<string, string> */
    private const LANGUAGE_PROFICIENCIES_EN_TO_FR = [
        'native' => 'Langue maternelle',
        'bilingual' => 'Bilingue',
        'fluent' => 'Courant',
        'professional working' => 'Professionnel',
        'professional' => 'Professionnel',
        'intermediate' => 'Intermédiaire',
        'advanced' => 'Avancé',
        'elementary' => 'Notions',
        'beginner' => 'Débutant',
    ];

    /** @var array<string, string> */
    private const COMMON_TERMS_FR_TO_EN = [
        '/\bD[ée]veloppeur\s+Full[\s-]?Stack\b/iu' => 'Full-Stack Developer',
        '/\bD[ée]veloppeuse\s+Full[\s-]?Stack\b/iu' => 'Full-Stack Developer',
        '/\bD[ée]veloppeur\s+Back[\s-]?End\b/iu' => 'Back-End Developer',
        '/\bD[ée]veloppeuse\s+Back[\s-]?End\b/iu' => 'Back-End Developer',
        '/\bD[ée]veloppeur\s+Front[\s-]?End\b/iu' => 'Front-End Developer',
        '/\bD[ée]veloppeuse\s+Front[\s-]?End\b/iu' => 'Front-End Developer',
        '/\bD[ée]veloppeur\s+Web\b/iu' => 'Web Developer',
        '/\bD[ée]veloppeuse\s+Web\b/iu' => 'Web Developer',
        '/\bD[ée]veloppeur\s+Mobile\b/iu' => 'Mobile Developer',
        '/\bD[ée]veloppeur\s+Logiciel\b/iu' => 'Software Developer',
        '/\bIng[ée]nieur\s+Logiciel\b/iu' => 'Software Engineer',
        '/\bIng[ée]nieure\s+Logiciel\b/iu' => 'Software Engineer',
        '/\bIng[ée]nieur\s+DevOps\b/iu' => 'DevOps Engineer',
        '/\bChef\s+de\s+Projet\b/iu' => 'Project Manager',
        '/\bCheffe\s+de\s+Projet\b/iu' => 'Project Manager',
        '/\bCharg[ée]e?\s+de\s+Projet\b/iu' => 'Project Coordinator',
        '/\bDirecteur\s+Technique\b/iu' => 'Chief Technology Officer',
        '/\bArchitecte\s+Logiciel\b/iu' => 'Software Architect',
        '/\bAnalyste\s+de\s+Donn[ée]es\b/iu' => 'Data Analyst',
        '/\bConsultant\s+en\s+Strat[ée]gie\b/iu' => 'Strategy Consultant',
        '/\bResponsable\s+Produit\b/iu' => 'Product Manager',
        '/\bStage\b/iu' => 'Internship',
        '/\bAlternance\b/iu' => 'Apprenticeship',
        '/\bDipl[ôo]me\s+d[\'’]ing[ée]nieur\b/iu' => 'Engineering Degree (MSc equivalent)',
        '/\bMaster\s+en\s+Informatique\b/iu' => 'Master\'s Degree in Computer Science',
        '/\bLicence\s+en\s+Informatique\b/iu' => 'Bachelor\'s Degree in Computer Science',
        '/\bLicence\s+Professionnelle\b/iu' => 'Professional Bachelor\'s Degree',
        '/\bBaccalaur[ée]at\b/iu' => 'High School Diploma',
        '/\bInformatique\b/iu' => 'Computer Science',
        '/\bG[ée]nie\s+Logiciel\b/iu' => 'Software Engineering',
        '/\bFrance\b/iu' => 'France',
        '/\b[ÉE]tats-Unis\b/iu' => 'United States',
        '/\bRoyaume-Uni\b/iu' => 'United Kingdom',
        '/\bAllemagne\b/iu' => 'Germany',
        '/\bEspagne\b/iu' => 'Spain',
        '/\bBelgique\b/iu' => 'Belgium',
        '/\bSuisse\b/iu' => 'Switzerland',
        '/\b[àa]\s+distance\b/iu' => 'Remote',
        '/\bT[ée]l[ée]travail\b/iu' => 'Remote',
    ];

    /** @var array<string, string> */
    private const COMMON_TERMS_EN_TO_FR = [
        '/\bFull[\s-]?Stack\s+Developer\b/iu' => 'Développeur Full-Stack',
        '/\bBack[\s-]?End\s+Developer\b/iu' => 'Développeur Back-End',
        '/\bFront[\s-]?End\s+Developer\b/iu' => 'Développeur Front-End',
        '/\bWeb\s+Developer\b/iu' => 'Développeur Web',
        '/\bMobile\s+Developer\b/iu' => 'Développeur Mobile',
        '/\bSoftware\s+Developer\b/iu' => 'Développeur Logiciel',
        '/\bSoftware\s+Engineer\b/iu' => 'Ingénieur Logiciel',
        '/\bDevOps\s+Engineer\b/iu' => 'Ingénieur DevOps',
        '/\bProject\s+Manager\b/iu' => 'Chef de Projet',
        '/\bProduct\s+Manager\b/iu' => 'Responsable Produit',
        '/\bSoftware\s+Architect\b/iu' => 'Architecte Logiciel',
        '/\bData\s+Analyst\b/iu' => 'Analyste de Données',
        '/\bStrategy\s+Consultant\b/iu' => 'Consultant en Stratégie',
        '/\bInternship\b/iu' => 'Stage',
        '/\bApprenticeship\b/iu' => 'Alternance',
        '/\bBachelor[\'’]?s\s+Degree\b/iu' => 'Licence',
        '/\bMaster[\'’]?s\s+Degree\b/iu' => 'Master',
        '/\bComputer\s+Science\b/iu' => 'Informatique',
        '/\bSoftware\s+Engineering\b/iu' => 'Génie Logiciel',
        '/\bRemote\b/iu' => 'Télétravail',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ResumeRepository $resumeRepository,
        private readonly ResumeSerializer $resumeSerializer,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly LlmProviderFactory $llmProviderFactory,
        private readonly string $llmApiKey,
    ) {
    }

    /**
     * Creates a new translated copy of the resume while keeping the original untouched.
     * Uses the configured LLM provider when available and consented; otherwise applies
     * a deterministic structured translation of headings, metadata, and common CV terms.
     *
     * @return array{resume: Resume, translationMode: 'llm'|'structured_fallback', notice: string}
     */
    public function translateToLocale(User $user, Resume $source, string $targetLocale): array
    {
        $normalizedTarget = strtolower(trim($targetLocale));
        if (!in_array($normalizedTarget, ['en', 'fr'], true)) {
            throw new DomainException(
                'Langue cible invalide. Valeurs acceptées : "en" ou "fr".',
                'INVALID_LOCALE',
                Response::HTTP_BAD_REQUEST
            );
        }

        $plan = $this->subscriptionQuotaService->getActivePlan($user);
        if ($this->resumeRepository->countByUser($user) >= $plan->getQuotaLimit('RESUMES')) {
            throw new DomainException(
                'Limite de CV atteinte pour votre forfait. Supprimez un ancien CV ou passez à un forfait supérieur.',
                'QUOTA_EXCEEDED',
                Response::HTTP_FORBIDDEN
            );
        }

        $payload = $this->buildSourcePayload($source, $normalizedTarget);
        $translatedData = null;
        $translationMode = 'structured_fallback';

        $llmConfigured = trim($this->llmApiKey) !== '' && !str_starts_with(trim($this->llmApiKey), 'CHANGE_ME');
        $hasAiConsent = $user->getProfile()?->getConsentAiAt() !== null;
        $aiQuotaConsumed = false;

        if ($llmConfigured && $hasAiConsent) {
            try {
                $this->subscriptionQuotaService->consumeQuota($user, 'AI_REQUESTS');
                $aiQuotaConsumed = true;

                $provider = $this->llmProviderFactory->getProvider();
                $result = $provider->completeJson(
                    $this->buildSystemPrompt($normalizedTarget),
                    json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                );

                if (is_array($result['data'] ?? null) && $result['data'] !== []) {
                    $translatedData = $result['data'];
                    $translationMode = 'llm';
                }
            } catch (\Throwable) {
                if ($aiQuotaConsumed) {
                    try {
                        $this->subscriptionQuotaService->releaseQuota($user, 'AI_REQUESTS');
                    } catch (\Throwable) {
                        // Do not mask fallback recovery if quota release encounters a transient error.
                    }
                }
                $translatedData = null;
                $translationMode = 'structured_fallback';
            }
        }

        $copy = $this->createTranslatedCopy($user, $source, $normalizedTarget, $translatedData);

        $this->entityManager->persist($copy);
        $snapshotLabel = $normalizedTarget === 'en'
            ? ($translationMode === 'llm' ? 'Translation to English (AI)' : 'Translation to English (Structured)')
            : ($translationMode === 'llm' ? 'Traduction en français (IA)' : 'Traduction en français (Structurée)');
        $this->resumeSerializer->createSnapshot($copy, $snapshotLabel);
        $this->entityManager->flush();

        $notice = $this->buildNotice($normalizedTarget, $translationMode, $llmConfigured, $hasAiConsent);

        return [
            'resume' => $copy,
            'translationMode' => $translationMode,
            'notice' => $notice,
        ];
    }

    /**
     * Pure helper translating metadata terms deterministically (FR <-> EN) without inventing facts.
     */
    public function translateMetadataTerm(string $value, string $targetLocale, string $category): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        $lower = mb_strtolower($trimmed, 'UTF-8');

        $dictionary = match ($category) {
            'skill_category' => $targetLocale === 'en' ? self::SKILL_CATEGORIES_FR_TO_EN : self::SKILL_CATEGORIES_EN_TO_FR,
            'skill_level' => $targetLocale === 'en' ? self::SKILL_LEVELS_FR_TO_EN : self::SKILL_LEVELS_EN_TO_FR,
            'language_name' => $targetLocale === 'en' ? self::LANGUAGE_NAMES_FR_TO_EN : self::LANGUAGE_NAMES_EN_TO_FR,
            'language_proficiency' => $targetLocale === 'en' ? self::LANGUAGE_PROFICIENCIES_FR_TO_EN : self::LANGUAGE_PROFICIENCIES_EN_TO_FR,
            default => [],
        };

        $normalizedDict = [];
        foreach ($dictionary as $k => $v) {
            $normalizedDict[mb_strtolower((string) $k, 'UTF-8')] = (string) $v;
        }

        return $normalizedDict[$lower] ?? $trimmed;
    }

    /**
     * Pure helper translating common job titles / degree terms while keeping proper nouns and facts intact.
     */
    public function translateCommonPhrase(string $value, string $targetLocale): string
    {
        if ($value === '') {
            return '';
        }

        $patterns = $targetLocale === 'en' ? self::COMMON_TERMS_FR_TO_EN : self::COMMON_TERMS_EN_TO_FR;

        $result = $value;
        foreach ($patterns as $pattern => $replacement) {
            $replaced = preg_replace($pattern, $replacement, $result);
            if (is_string($replaced)) {
                $result = $replaced;
            }
        }

        return $result;
    }

    public function buildTranslatedTitle(string $sourceTitle, string $targetLocale): string
    {
        $cleaned = preg_replace('/\s*\((?:EN|FR|English|Fran[çc]ais|Copie)\)\s*$/iu', '', trim($sourceTitle));
        $base = is_string($cleaned) && trim($cleaned) !== '' ? trim($cleaned) : trim($sourceTitle);
        $suffix = $targetLocale === 'en' ? ' (EN)' : ' (FR)';

        return mb_substr($base, 0, max(1, 140 - mb_strlen($suffix))) . $suffix;
    }

    /**
     * @param array<string, mixed>|null $translatedData
     */
    private function createTranslatedCopy(
        User $user,
        Resume $source,
        string $targetLocale,
        ?array $translatedData,
    ): Resume {
        $title = $this->pickString($translatedData, 'title', $this->buildTranslatedTitle($source->getTitle(), $targetLocale));
        if ($title === $source->getTitle()) {
            $title = $this->buildTranslatedTitle($source->getTitle(), $targetLocale);
        }

        $copy = new Resume($user, $source->getTemplate(), $title, $targetLocale);
        $copy->setAccentColor($source->getAccentColor());
        $copy->setFontFamily($source->getFontFamily());
        $copy->setFontSizePt($source->getFontSizePt());

        $fallbackRole = $source->getTargetRole() !== null
            ? $this->translateCommonPhrase($source->getTargetRole(), $targetLocale)
            : null;
        $translatedRole = is_string($translatedData['targetRole'] ?? null) && trim($translatedData['targetRole']) !== ''
            ? trim($translatedData['targetRole'])
            : $fallbackRole;
        $copy->setTargetRole($translatedRole);

        $srcPi = $source->getPersonalInformation();
        if ($srcPi !== null) {
            $pi = new PersonalInformation($copy);
            $pi->update(
                $srcPi->getFullName(),
                $this->pickString($translatedData, 'professionalTitle', $this->translateCommonPhrase($srcPi->getProfessionalTitle(), $targetLocale)),
                $srcPi->getEmail(),
                $srcPi->getPhone(),
                $srcPi->getCity(),
                $this->pickString($translatedData, 'country', $this->translateCommonPhrase($srcPi->getCountry(), $targetLocale)),
                $srcPi->getLinkedinUrl(),
                $srcPi->getPortfolioUrl(),
                $this->pickString($translatedData, 'summary', $srcPi->getSummary())
            );
            $copy->setPersonalInformation($pi);
        }

        $sectionsData = is_array($translatedData['sections'] ?? null) ? $translatedData['sections'] : [];
        foreach (array_values($source->getSections()->toArray()) as $idx => $s) {
            $secOverride = is_array($sectionsData[$idx] ?? null) ? $sectionsData[$idx] : null;
            $heading = is_string($secOverride['title'] ?? null) && trim($secOverride['title']) !== ''
                ? trim($secOverride['title'])
                : $s->getType()->standardAtsHeading($targetLocale);

            $customItems = $s->getCustomItems();
            if (is_array($secOverride['customItems'] ?? null) && count($secOverride['customItems']) === count($customItems)) {
                $customItems = array_values(array_map('strval', $secOverride['customItems']));
            }

            $ns = new ResumeSection($copy, $s->getType(), $heading, $s->getPosition());
            $ns->setVisible($s->isVisible());
            $ns->setCustomItems($customItems);
            $copy->addSection($ns);
        }

        $expData = is_array($translatedData['experiences'] ?? null) ? $translatedData['experiences'] : [];
        foreach (array_values($source->getExperiences()->toArray()) as $idx => $e) {
            $ov = is_array($expData[$idx] ?? null) ? $expData[$idx] : null;
            $achievements = $e->getAchievements();
            if (is_array($ov['achievements'] ?? null) && count($ov['achievements']) === count($achievements)) {
                $achievements = array_values(array_map('strval', $ov['achievements']));
            }

            $copy->addExperience(new Experience(
                $copy,
                $this->pickString($ov, 'jobTitle', $this->translateCommonPhrase($e->getJobTitle(), $targetLocale)),
                $e->getCompanyName(),
                $e->getStartDate(),
                $e->getEndDate(),
                $e->isCurrent(),
                $this->pickString($ov, 'location', $this->translateCommonPhrase($e->getLocation(), $targetLocale)),
                $this->pickString($ov, 'description', $e->getDescription()),
                $achievements,
                $e->getPosition()
            ));
        }

        $eduData = is_array($translatedData['educations'] ?? null) ? $translatedData['educations'] : [];
        foreach (array_values($source->getEducations()->toArray()) as $idx => $ed) {
            $ov = is_array($eduData[$idx] ?? null) ? $eduData[$idx] : null;
            $copy->addEducation(new Education(
                $copy,
                $this->pickString($ov, 'degree', $this->translateCommonPhrase($ed->getDegree(), $targetLocale)),
                $ed->getInstitution(),
                $ed->getStartDate(),
                $ed->getEndDate(),
                $ed->isCurrent(),
                $this->pickString($ov, 'fieldOfStudy', $this->translateCommonPhrase($ed->getFieldOfStudy(), $targetLocale)),
                $this->pickString($ov, 'description', $ed->getDescription()),
                $ed->getPosition()
            ));
        }

        $skillsData = is_array($translatedData['skills'] ?? null) ? $translatedData['skills'] : [];
        foreach (array_values($source->getSkills()->toArray()) as $idx => $sk) {
            $ov = is_array($skillsData[$idx] ?? null) ? $skillsData[$idx] : null;
            $copy->addSkill(new Skill(
                $copy,
                $this->pickString($ov, 'name', $sk->getName()),
                $this->pickString($ov, 'category', $this->translateMetadataTerm($sk->getCategory(), $targetLocale, 'skill_category')),
                $this->pickString($ov, 'level', $this->translateMetadataTerm($sk->getLevel(), $targetLocale, 'skill_level')),
                $sk->getPosition()
            ));
        }

        $certsData = is_array($translatedData['certifications'] ?? null) ? $translatedData['certifications'] : [];
        foreach (array_values($source->getCertifications()->toArray()) as $idx => $cert) {
            $ov = is_array($certsData[$idx] ?? null) ? $certsData[$idx] : null;
            $copy->addCertification(new Certification(
                $copy,
                $this->pickString($ov, 'name', $cert->getName()),
                $cert->getIssuer(),
                $cert->getIssuedAt(),
                $cert->getExpiresAt(),
                $cert->getCredentialId(),
                $cert->getPosition()
            ));
        }

        $langsData = is_array($translatedData['languages'] ?? null) ? $translatedData['languages'] : [];
        foreach (array_values($source->getLanguages()->toArray()) as $idx => $lang) {
            $ov = is_array($langsData[$idx] ?? null) ? $langsData[$idx] : null;
            $copy->addLanguage(new Language(
                $copy,
                $this->pickString($ov, 'name', $this->translateMetadataTerm($lang->getName(), $targetLocale, 'language_name')),
                $this->pickString($ov, 'proficiency', $this->translateMetadataTerm($lang->getProficiency(), $targetLocale, 'language_proficiency')),
                $lang->getPosition()
            ));
        }

        $projectsData = is_array($translatedData['projects'] ?? null) ? $translatedData['projects'] : [];
        foreach (array_values($source->getProjects()->toArray()) as $idx => $proj) {
            $ov = is_array($projectsData[$idx] ?? null) ? $projectsData[$idx] : null;
            $copy->addProject(new Project(
                $copy,
                $this->pickString($ov, 'name', $proj->getName()),
                $this->pickString($ov, 'role', $this->translateCommonPhrase($proj->getRole(), $targetLocale)),
                $proj->getUrl(),
                $proj->getStartDate(),
                $proj->getEndDate(),
                $this->pickString($ov, 'description', $proj->getDescription()),
                $proj->getPosition()
            ));
        }

        return $copy;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSourcePayload(Resume $source, string $targetLocale): array
    {
        $pi = $source->getPersonalInformation();

        return [
            'targetLocale' => $targetLocale,
            'title' => $this->buildTranslatedTitle($source->getTitle(), $targetLocale),
            'targetRole' => $source->getTargetRole() ?? '',
            'professionalTitle' => $pi?->getProfessionalTitle() ?? '',
            'country' => $pi?->getCountry() ?? '',
            'summary' => $pi?->getSummary() ?? '',
            'sections' => array_map(static fn (ResumeSection $s): array => [
                'title' => $s->getTitle(),
                'customItems' => $s->getCustomItems(),
            ], array_values($source->getSections()->toArray())),
            'experiences' => array_map(static fn (Experience $e): array => [
                'jobTitle' => $e->getJobTitle(),
                'location' => $e->getLocation(),
                'description' => $e->getDescription(),
                'achievements' => $e->getAchievements(),
            ], array_values($source->getExperiences()->toArray())),
            'educations' => array_map(static fn (Education $ed): array => [
                'degree' => $ed->getDegree(),
                'fieldOfStudy' => $ed->getFieldOfStudy(),
                'description' => $ed->getDescription(),
            ], array_values($source->getEducations()->toArray())),
            'skills' => array_map(static fn (Skill $sk): array => [
                'name' => $sk->getName(),
                'category' => $sk->getCategory(),
                'level' => $sk->getLevel(),
            ], array_values($source->getSkills()->toArray())),
            'certifications' => array_map(static fn (Certification $c): array => [
                'name' => $c->getName(),
            ], array_values($source->getCertifications()->toArray())),
            'languages' => array_map(static fn (Language $l): array => [
                'name' => $l->getName(),
                'proficiency' => $l->getProficiency(),
            ], array_values($source->getLanguages()->toArray())),
            'projects' => array_map(static fn (Project $p): array => [
                'name' => $p->getName(),
                'role' => $p->getRole(),
                'description' => $p->getDescription(),
            ], array_values($source->getProjects()->toArray())),
        ];
    }

    private function buildSystemPrompt(string $targetLocale): string
    {
        $languageLabel = $targetLocale === 'en' ? 'English (US/international ATS standard)' : 'French (standard ATS)';

        return <<<PROMPT
You are a professional ATS resume translator.
Translate the provided JSON resume fields accurately into {$languageLabel}.

STRICT RULES:
1. NEVER invent, add, exaggerate, or omit any fact, metric, skill, responsibility, degree, or date.
2. Preserve exact array lengths and element ordering for every list (sections, customItems, experiences, achievements, educations, skills, certifications, languages, projects).
3. Keep proper nouns, technical acronyms, software names, certification IDs, and numbers unchanged.
4. Keep the exact same JSON keys as the input object (omit "targetLocale" or leave it unchanged).
5. Return ONLY valid JSON with no markdown fences and no extra commentary.
PROMPT;
    }

    private function buildNotice(
        string $targetLocale,
        string $translationMode,
        bool $llmConfigured,
        bool $hasAiConsent,
    ): string {
        if ($translationMode === 'llm') {
            return $targetLocale === 'en'
                ? 'Copie traduite en anglais par IA créée (CV original conservé). Vérifiez les intitulés avant export.'
                : 'French translated copy created with AI (original preserved). Review headings before exporting.';
        }

        if (!$llmConfigured) {
            return $targetLocale === 'en'
                ? 'Copie structurée en anglais créée (rubriques, niveaux, langues et titres courants traduits). Configurez LLM_API_KEY pour traduire automatiquement les descriptions complètes.'
                : 'Structured French copy created (headings, skill levels, languages, and common titles translated). Configure LLM_API_KEY for full description translation.';
        }

        if (!$hasAiConsent) {
            return $targetLocale === 'en'
                ? 'Copie structurée en anglais créée (rubriques et termes standards traduits). Activez le consentement IA dans Profil & RGPD pour la traduction intégrale des paragraphes.'
                : 'Structured French copy created (headings and standard terms translated). Enable AI consent in Profile & GDPR for full paragraph translation.';
        }

        return $targetLocale === 'en'
            ? 'Copie structurée en anglais créée (service IA momentanément indisponible). Vérifiez et complétez les descriptions libres si nécessaire.'
            : 'Structured French copy created (AI service temporarily unavailable). Review and complete free-text descriptions as needed.';
    }

    /**
     * @param array<string, mixed>|null $source
     */
    private function pickString(?array $source, string $key, string $fallback): string
    {
        if ($source !== null && array_key_exists($key, $source) && is_string($source[$key])) {
            return trim($source[$key]);
        }

        return $fallback;
    }
}
