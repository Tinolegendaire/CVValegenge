<?php

declare(strict_types=1);

namespace App\Modules\DocumentExport\Application\Service;

use App\Modules\DocumentExport\Domain\Model\RenderableResume;
use App\Modules\Resume\Domain\Entity\Education;
use App\Modules\Resume\Domain\Entity\Experience;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Resume\Domain\Enum\SectionType;

final class ResumeToRenderModelMapper
{
    public function map(Resume $resume): RenderableResume
    {
        $pi = $resume->getPersonalInformation();
        $locale = $resume->getLocale();
        $presentLabel = $locale === 'en' ? 'Present' : 'Présent';

        $contactParts = array_values(array_filter([
            $pi?->getEmail() ?? '',
            $pi?->getPhone() ?? '',
            trim(($pi?->getCity() ?? '') . ($pi?->getCountry() ? ', ' . $pi->getCountry() : '')),
            $pi?->getLinkedinUrl() ?? '',
            $pi?->getPortfolioUrl() ?? '',
        ], static fn (string $v): bool => trim($v) !== ''));

        $fontFamily = in_array($resume->getFontFamily(), ['Arial', 'Calibri'], true)
            ? $resume->getFontFamily()
            : 'Calibri';

        $fontSizePt = max(10, min(12, $resume->getFontSizePt()));

        $sectionsOut = [];
        foreach ($resume->getSections() as $section) {
            if (!$section->isVisible()) {
                continue;
            }

            $blocks = [];
            switch ($section->getType()) {
                case SectionType::SUMMARY:
                    $summary = trim($pi?->getSummary() ?? '');
                    if ($summary !== '') {
                        $blocks[] = [
                            'title' => '',
                            'subtitle' => '',
                            'period' => '',
                            'location' => '',
                            'paragraphs' => [$summary],
                            'bullets' => [],
                        ];
                    }
                    break;

                case SectionType::EXPERIENCE:
                    $experiences = $resume->getExperiences()->toArray();
                    usort($experiences, static function (Experience $a, Experience $b): int {
                        if ($a->isCurrent() !== $b->isCurrent()) {
                            return $a->isCurrent() ? -1 : 1;
                        }

                        return $b->getStartDate() <=> $a->getStartDate();
                    });
                    foreach ($experiences as $exp) {
                        $period = $exp->getStartDate()->format('m/Y') . ' - ' . ($exp->isCurrent() ? $presentLabel : ($exp->getEndDate()?->format('m/Y') ?? ''));
                        $blocks[] = [
                            'title' => $exp->getJobTitle(),
                            'subtitle' => $exp->getCompanyName(),
                            'period' => $period,
                            'location' => $exp->getLocation(),
                            'paragraphs' => $exp->getDescription() !== '' ? [$exp->getDescription()] : [],
                            'bullets' => $exp->getAchievements(),
                        ];
                    }
                    break;

                case SectionType::EDUCATION:
                    $educations = $resume->getEducations()->toArray();
                    usort($educations, static fn (Education $a, Education $b): int => $b->getStartDate() <=> $a->getStartDate());
                    foreach ($educations as $edu) {
                        $period = $edu->getStartDate()->format('Y') . ' - ' . ($edu->isCurrent() ? $presentLabel : ($edu->getEndDate()?->format('Y') ?? ''));
                        $blocks[] = [
                            'title' => $edu->getDegree() . ($edu->getFieldOfStudy() !== '' ? ' — ' . $edu->getFieldOfStudy() : ''),
                            'subtitle' => $edu->getInstitution(),
                            'period' => $period,
                            'location' => '',
                            'paragraphs' => $edu->getDescription() !== '' ? [$edu->getDescription()] : [],
                            'bullets' => [],
                        ];
                    }
                    break;

                case SectionType::SKILL:
                    $grouped = [];
                    foreach ($resume->getSkills() as $sk) {
                        $grouped[$sk->getCategory()][] = $sk->getName();
                    }
                    foreach ($grouped as $category => $names) {
                        $blocks[] = [
                            'title' => $category,
                            'subtitle' => '',
                            'period' => '',
                            'location' => '',
                            'paragraphs' => [implode(', ', $names)],
                            'bullets' => [],
                        ];
                    }
                    break;

                case SectionType::CERTIFICATION:
                    foreach ($resume->getCertifications() as $cert) {
                        $blocks[] = [
                            'title' => $cert->getName(),
                            'subtitle' => $cert->getIssuer(),
                            'period' => $cert->getIssuedAt()?->format('m/Y') ?? '',
                            'location' => $cert->getCredentialId() !== null ? 'ID: ' . $cert->getCredentialId() : '',
                            'paragraphs' => [],
                            'bullets' => [],
                        ];
                    }
                    break;

                case SectionType::LANGUAGE:
                    $items = [];
                    foreach ($resume->getLanguages() as $lang) {
                        $items[] = sprintf('%s (%s)', $lang->getName(), $lang->getProficiency());
                    }
                    if ($items !== []) {
                        $blocks[] = [
                            'title' => '',
                            'subtitle' => '',
                            'period' => '',
                            'location' => '',
                            'paragraphs' => [implode(' · ', $items)],
                            'bullets' => [],
                        ];
                    }
                    break;

                case SectionType::PROJECT:
                    foreach ($resume->getProjects() as $proj) {
                        $period = $proj->getStartDate() ? $proj->getStartDate()->format('m/Y') : '';
                        if ($proj->getEndDate()) {
                            $period .= ' - ' . $proj->getEndDate()->format('m/Y');
                        }
                        $blocks[] = [
                            'title' => $proj->getName(),
                            'subtitle' => $proj->getRole(),
                            'period' => $period,
                            'location' => $proj->getUrl() ?? '',
                            'paragraphs' => $proj->getDescription() !== '' ? [$proj->getDescription()] : [],
                            'bullets' => [],
                        ];
                    }
                    break;

                case SectionType::ACHIEVEMENT:
                case SectionType::INTEREST:
                    if ($section->getCustomItems() !== []) {
                        $blocks[] = [
                            'title' => '',
                            'subtitle' => '',
                            'period' => '',
                            'location' => '',
                            'paragraphs' => [],
                            'bullets' => $section->getCustomItems(),
                        ];
                    }
                    break;
            }

            if ($blocks !== []) {
                $sectionsOut[] = [
                    'type' => $section->getType()->value,
                    'heading' => $section->getTitle(),
                    'blocks' => $blocks,
                ];
            }
        }

        return new RenderableResume(
            fullName: $pi?->getFullName() ?? '',
            professionalTitle: $pi?->getProfessionalTitle() ?? '',
            contactLine: implode(' | ', $contactParts),
            email: $pi?->getEmail() ?? '',
            phone: $pi?->getPhone() ?? '',
            fontFamily: $fontFamily,
            fontSizePt: $fontSizePt,
            accentColor: $resume->getAccentColor(),
            locale: $locale,
            sections: $sectionsOut,
        );
    }
}
