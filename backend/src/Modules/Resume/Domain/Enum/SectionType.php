<?php

declare(strict_types=1);

namespace App\Modules\Resume\Domain\Enum;

enum SectionType: string
{
    case SUMMARY = 'SUMMARY';
    case EXPERIENCE = 'EXPERIENCE';
    case EDUCATION = 'EDUCATION';
    case SKILL = 'SKILL';
    case CERTIFICATION = 'CERTIFICATION';
    case LANGUAGE = 'LANGUAGE';
    case PROJECT = 'PROJECT';
    case ACHIEVEMENT = 'ACHIEVEMENT';
    case INTEREST = 'INTEREST';

    public function standardAtsHeading(string $locale = 'fr'): string
    {
        return match ($this) {
            self::SUMMARY => $locale === 'en' ? 'Professional Summary' : 'Profil Professionnel',
            self::EXPERIENCE => $locale === 'en' ? 'Work Experience' : 'Expériences Professionnelles',
            self::EDUCATION => $locale === 'en' ? 'Education' : 'Formation',
            self::SKILL => $locale === 'en' ? 'Skills' : 'Compétences',
            self::CERTIFICATION => $locale === 'en' ? 'Certifications' : 'Certifications',
            self::LANGUAGE => $locale === 'en' ? 'Languages' : 'Langues',
            self::PROJECT => $locale === 'en' ? 'Projects' : 'Projets',
            self::ACHIEVEMENT => $locale === 'en' ? 'Achievements' : 'Réalisations',
            self::INTEREST => $locale === 'en' ? 'Interests' : 'Centres d\'intérêt',
        };
    }
}
