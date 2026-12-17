<?php

declare(strict_types=1);

namespace App\Modules\JobAnalysis\Application\Service;

use App\Modules\JobAnalysis\Domain\Entity\Keyword;
use App\Modules\JobAnalysis\Infrastructure\Repository\KeywordRepository;

final class DeterministicOfferExtractor
{
    public function __construct(
        private readonly KeywordRepository $keywordRepository,
    ) {
    }

    /**
     * @return array{
     *     extractedTitle: string,
     *     requiredSkills: list<string>,
     *     preferredSkills: list<string>,
     *     softSkills: list<string>,
     *     certifications: list<string>,
     *     experienceYears: ?int,
     *     degrees: list<string>
     * }
     */
    public function extract(string $rawOfferText, ?string $explicitTitle = null): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $rawOfferText) ?: [])));
        $extractedTitle = ($explicitTitle !== null && trim($explicitTitle) !== '')
            ? trim($explicitTitle)
            : mb_substr($lines[0] ?? 'Poste cible', 0, 140);

        $keywords = $this->keywordRepository->findAllActive();

        $requiredSkills = [];
        $preferredSkills = [];
        $softSkills = [];
        $certifications = [];

        $inPreferredSection = false;
        foreach ($lines as $line) {
            $lowerLine = mb_strtolower($line);
            if (preg_match('/(souhaité|apprécié|un plus|bonus|nice to have|preferred|atout)/u', $lowerLine) === 1) {
                $inPreferredSection = true;
            } elseif (preg_match('/(requis|obligatoire|exigé|profil recherché|compétences clés|requirements|must have)/u', $lowerLine) === 1) {
                $inPreferredSection = false;
            }

            foreach ($keywords as $keyword) {
                if ($this->lineMatchesKeyword($lowerLine, $keyword)) {
                    $name = $keyword->getCanonicalName();
                    if ($keyword->getCategory() === 'SOFT_SKILL') {
                        $softSkills[$name] = $name;
                    } elseif ($keyword->getCategory() === 'CERTIFICATION') {
                        $certifications[$name] = $name;
                    } elseif ($inPreferredSection || preg_match('/(souhaité|apprécié|bonus|un plus)/u', $lowerLine) === 1) {
                        if (!isset($requiredSkills[$name])) {
                            $preferredSkills[$name] = $name;
                        }
                    } else {
                        $requiredSkills[$name] = $name;
                        unset($preferredSkills[$name]);
                    }
                }
            }
        }

        // Extract years of experience
        $experienceYears = null;
        if (preg_match('/(\d{1,2})\s*\+?\s*(ans|années|years)/iu', $rawOfferText, $m) === 1) {
            $experienceYears = (int) $m[1];
        }

        // Extract common degrees
        $degrees = [];
        $degreePatterns = ['Bac\+5', 'Bac\+3', 'Master', 'Ingénieur', 'Licence', 'Bachelor', 'Doctorat', 'PhD', 'BTS', 'DUT'];
        foreach ($degreePatterns as $deg) {
            if (preg_match('/\b' . $deg . '\b/iu', $rawOfferText) === 1) {
                $degrees[] = str_replace('\+', '+', $deg);
            }
        }

        return [
            'extractedTitle' => $extractedTitle,
            'requiredSkills' => array_values($requiredSkills),
            'preferredSkills' => array_values($preferredSkills),
            'softSkills' => array_values($softSkills),
            'certifications' => array_values($certifications),
            'experienceYears' => $experienceYears,
            'degrees' => array_values(array_unique($degrees)),
        ];
    }

    private function lineMatchesKeyword(string $lowerLine, Keyword $keyword): bool
    {
        $terms = array_merge([mb_strtolower($keyword->getCanonicalName())], $keyword->getAliases());
        foreach ($terms as $term) {
            if ($term === '') {
                continue;
            }
            $escaped = preg_quote($term, '/');
            if (preg_match('/(?<![\p{L}\p{N}])' . $escaped . '(?![\p{L}\p{N}])/u', $lowerLine) === 1) {
                return true;
            }
        }

        return false;
    }
}
