<?php

declare(strict_types=1);

namespace App\Modules\Resume\Application\Service;

use App\Modules\Resume\Domain\Entity\Certification;
use App\Modules\Resume\Domain\Entity\Education;
use App\Modules\Resume\Domain\Entity\Experience;
use App\Modules\Resume\Domain\Entity\Language;
use App\Modules\Resume\Domain\Entity\PersonalInformation;
use App\Modules\Resume\Domain\Entity\Project;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Resume\Domain\Entity\ResumeSection;
use App\Modules\Resume\Domain\Entity\ResumeVersion;
use App\Modules\Resume\Domain\Entity\Skill;
use App\Modules\Resume\Domain\Enum\SectionType;
use Doctrine\ORM\EntityManagerInterface;

final class ResumeSerializer
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Resume $resume): array
    {
        $pi = $resume->getPersonalInformation();

        $experiences = $resume->getExperiences()->toArray();
        usort($experiences, static function (Experience $a, Experience $b): int {
            if ($a->isCurrent() !== $b->isCurrent()) {
                return $a->isCurrent() ? -1 : 1;
            }

            return $b->getStartDate() <=> $a->getStartDate();
        });

        $educations = $resume->getEducations()->toArray();
        usort($educations, static fn (Education $a, Education $b): int => $b->getStartDate() <=> $a->getStartDate());

        return [
            'id' => $resume->getId()->toRfc4122(),
            'title' => $resume->getTitle(),
            'targetRole' => $resume->getTargetRole(),
            'locale' => $resume->getLocale(),
            'accentColor' => $resume->getAccentColor(),
            'fontFamily' => $resume->getFontFamily(),
            'fontSizePt' => $resume->getFontSizePt(),
            'currentVersion' => $resume->getCurrentVersion(),
            'template' => [
                'id' => $resume->getTemplate()->getId()->toRfc4122(),
                'code' => $resume->getTemplate()->getCode(),
                'name' => $resume->getTemplate()->getName(),
                'requiredTier' => $resume->getTemplate()->getRequiredTier()->value,
                'allowedColors' => $resume->getTemplate()->getAllowedColors(),
                'allowedFonts' => $resume->getTemplate()->getAllowedFonts(),
            ],
            'personalInformation' => [
                'fullName' => $pi?->getFullName() ?? '',
                'professionalTitle' => $pi?->getProfessionalTitle() ?? '',
                'email' => $pi?->getEmail() ?? '',
                'phone' => $pi?->getPhone() ?? '',
                'city' => $pi?->getCity() ?? '',
                'country' => $pi?->getCountry() ?? '',
                'linkedinUrl' => $pi?->getLinkedinUrl(),
                'portfolioUrl' => $pi?->getPortfolioUrl(),
                'summary' => $pi?->getSummary() ?? '',
                'hasPhoto' => $pi?->getPhotoFile() !== null,
                'photoUrl' => $pi?->getPhotoFile() !== null
                    ? sprintf('/api/v1/resumes/%s/photo', $resume->getId()->toRfc4122())
                    : null,
            ],
            'sections' => array_map(static fn (ResumeSection $s): array => [
                'id' => $s->getId()->toRfc4122(),
                'type' => $s->getType()->value,
                'title' => $s->getTitle(),
                'position' => $s->getPosition(),
                'isVisible' => $s->isVisible(),
                'customItems' => $s->getCustomItems(),
            ], array_values($resume->getSections()->toArray())),
            'experiences' => array_map(static fn (Experience $e): array => [
                'id' => $e->getId()->toRfc4122(),
                'jobTitle' => $e->getJobTitle(),
                'companyName' => $e->getCompanyName(),
                'location' => $e->getLocation(),
                'startDate' => $e->getStartDate()->format('Y-m-d'),
                'endDate' => $e->getEndDate()?->format('Y-m-d'),
                'isCurrent' => $e->isCurrent(),
                'description' => $e->getDescription(),
                'achievements' => $e->getAchievements(),
                'position' => $e->getPosition(),
            ], $experiences),
            'educations' => array_map(static fn (Education $ed): array => [
                'id' => $ed->getId()->toRfc4122(),
                'degree' => $ed->getDegree(),
                'institution' => $ed->getInstitution(),
                'fieldOfStudy' => $ed->getFieldOfStudy(),
                'startDate' => $ed->getStartDate()->format('Y-m-d'),
                'endDate' => $ed->getEndDate()?->format('Y-m-d'),
                'isCurrent' => $ed->isCurrent(),
                'description' => $ed->getDescription(),
                'position' => $ed->getPosition(),
            ], $educations),
            'skills' => array_map(static fn (Skill $sk): array => [
                'id' => $sk->getId()->toRfc4122(),
                'name' => $sk->getName(),
                'category' => $sk->getCategory(),
                'level' => $sk->getLevel(),
                'position' => $sk->getPosition(),
            ], array_values($resume->getSkills()->toArray())),
            'certifications' => array_map(static fn (Certification $c): array => [
                'id' => $c->getId()->toRfc4122(),
                'name' => $c->getName(),
                'issuer' => $c->getIssuer(),
                'issuedAt' => $c->getIssuedAt()?->format('Y-m-d'),
                'expiresAt' => $c->getExpiresAt()?->format('Y-m-d'),
                'credentialId' => $c->getCredentialId(),
                'position' => $c->getPosition(),
            ], array_values($resume->getCertifications()->toArray())),
            'languages' => array_map(static fn (Language $l): array => [
                'id' => $l->getId()->toRfc4122(),
                'name' => $l->getName(),
                'proficiency' => $l->getProficiency(),
                'position' => $l->getPosition(),
            ], array_values($resume->getLanguages()->toArray())),
            'projects' => array_map(static fn (Project $p): array => [
                'id' => $p->getId()->toRfc4122(),
                'name' => $p->getName(),
                'role' => $p->getRole(),
                'url' => $p->getUrl(),
                'startDate' => $p->getStartDate()?->format('Y-m-d'),
                'endDate' => $p->getEndDate()?->format('Y-m-d'),
                'description' => $p->getDescription(),
                'position' => $p->getPosition(),
            ], array_values($resume->getProjects()->toArray())),
            'updatedAt' => $resume->getUpdatedAt()->format(\DateTimeInterface::ATOM),
            'createdAt' => $resume->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    public function createSnapshot(Resume $resume, string $label): ResumeVersion
    {
        $versionNumber = $resume->incrementVersion();
        $version = new ResumeVersion($resume, $versionNumber, $label, $this->toArray($resume));
        $resume->addVersion($version);
        $this->entityManager->persist($version);

        return $version;
    }

    public function restoreFromSnapshot(Resume $resume, ResumeVersion $version): void
    {
        $snapshot = $version->getSnapshot();
        $this->createSnapshot($resume, sprintf('Sauvegarde avant restauration v%d', $version->getVersionNumber()));

        if (is_string($snapshot['title'] ?? null)) {
            $resume->rename($snapshot['title']);
        }

        $piData = is_array($snapshot['personalInformation'] ?? null) ? $snapshot['personalInformation'] : [];
        $pi = $resume->getPersonalInformation() ?? new PersonalInformation($resume);
        $pi->update(
            (string) ($piData['fullName'] ?? ''),
            (string) ($piData['professionalTitle'] ?? ''),
            (string) ($piData['email'] ?? ''),
            (string) ($piData['phone'] ?? ''),
            (string) ($piData['city'] ?? ''),
            (string) ($piData['country'] ?? ''),
            is_string($piData['linkedinUrl'] ?? null) ? $piData['linkedinUrl'] : null,
            is_string($piData['portfolioUrl'] ?? null) ? $piData['portfolioUrl'] : null,
            (string) ($piData['summary'] ?? ''),
        );
        $resume->setPersonalInformation($pi);

        $resume->getSections()->clear();
        foreach (($snapshot['sections'] ?? []) as $idx => $sec) {
            if (!is_array($sec)) {
                continue;
            }
            $type = SectionType::tryFrom((string) ($sec['type'] ?? ''));
            if ($type === null) {
                continue;
            }
            $section = new ResumeSection($resume, $type, (string) ($sec['title'] ?? $type->standardAtsHeading($resume->getLocale())), (int) ($sec['position'] ?? $idx));
            $section->setVisible((bool) ($sec['isVisible'] ?? true));
            if (is_array($sec['customItems'] ?? null)) {
                $section->setCustomItems(array_values(array_map('strval', $sec['customItems'])));
            }
            $resume->addSection($section);
        }

        $resume->getExperiences()->clear();
        foreach (($snapshot['experiences'] ?? []) as $idx => $exp) {
            if (!is_array($exp) || !is_string($exp['startDate'] ?? null)) {
                continue;
            }
            $resume->addExperience(new Experience(
                $resume,
                (string) ($exp['jobTitle'] ?? ''),
                (string) ($exp['companyName'] ?? ''),
                new \DateTimeImmutable($exp['startDate']),
                is_string($exp['endDate'] ?? null) ? new \DateTimeImmutable($exp['endDate']) : null,
                (bool) ($exp['isCurrent'] ?? false),
                (string) ($exp['location'] ?? ''),
                (string) ($exp['description'] ?? ''),
                is_array($exp['achievements'] ?? null) ? array_values(array_map('strval', $exp['achievements'])) : [],
                (int) ($exp['position'] ?? $idx)
            ));
        }

        $resume->getSkills()->clear();
        foreach (($snapshot['skills'] ?? []) as $idx => $sk) {
            if (!is_array($sk)) {
                continue;
            }
            $resume->addSkill(new Skill(
                $resume,
                (string) ($sk['name'] ?? ''),
                (string) ($sk['category'] ?? 'Technique'),
                (string) ($sk['level'] ?? 'Intermédiaire'),
                (int) ($sk['position'] ?? $idx)
            ));
        }

        $resume->getEducations()->clear();
        foreach (($snapshot['educations'] ?? []) as $idx => $ed) {
            if (!is_array($ed) || !is_string($ed['startDate'] ?? null)) {
                continue;
            }
            $resume->addEducation(new Education(
                $resume,
                (string) ($ed['degree'] ?? ''),
                (string) ($ed['institution'] ?? ''),
                new \DateTimeImmutable($ed['startDate']),
                is_string($ed['endDate'] ?? null) ? new \DateTimeImmutable($ed['endDate']) : null,
                (bool) ($ed['isCurrent'] ?? false),
                (string) ($ed['fieldOfStudy'] ?? ''),
                (string) ($ed['description'] ?? ''),
                (int) ($ed['position'] ?? $idx)
            ));
        }

        $resume->getCertifications()->clear();
        foreach (($snapshot['certifications'] ?? []) as $idx => $c) {
            if (!is_array($c) || trim((string) ($c['name'] ?? '')) === '') {
                continue;
            }
            $resume->addCertification(new Certification(
                $resume,
                (string) $c['name'],
                (string) ($c['issuer'] ?? ''),
                is_string($c['issuedAt'] ?? null) ? new \DateTimeImmutable($c['issuedAt']) : null,
                is_string($c['expiresAt'] ?? null) ? new \DateTimeImmutable($c['expiresAt']) : null,
                is_string($c['credentialId'] ?? null) ? $c['credentialId'] : null,
                (int) ($c['position'] ?? $idx)
            ));
        }

        $resume->getLanguages()->clear();
        foreach (($snapshot['languages'] ?? []) as $idx => $l) {
            if (!is_array($l) || trim((string) ($l['name'] ?? '')) === '') {
                continue;
            }
            $resume->addLanguage(new Language(
                $resume,
                (string) $l['name'],
                (string) ($l['proficiency'] ?? 'B2'),
                (int) ($l['position'] ?? $idx)
            ));
        }

        $resume->getProjects()->clear();
        foreach (($snapshot['projects'] ?? []) as $idx => $p) {
            if (!is_array($p) || trim((string) ($p['name'] ?? '')) === '') {
                continue;
            }
            $resume->addProject(new Project(
                $resume,
                (string) $p['name'],
                (string) ($p['role'] ?? ''),
                is_string($p['url'] ?? null) ? $p['url'] : null,
                is_string($p['startDate'] ?? null) ? new \DateTimeImmutable($p['startDate']) : null,
                is_string($p['endDate'] ?? null) ? new \DateTimeImmutable($p['endDate']) : null,
                (string) ($p['description'] ?? ''),
                (int) ($p['position'] ?? $idx)
            ));
        }
    }
}
