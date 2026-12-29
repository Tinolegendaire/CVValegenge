<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Modules\Resume\Application\Service\ResumeTranslationService;
use App\Modules\Resume\Domain\Enum\SectionType;
use PHPUnit\Framework\TestCase;

final class ResumeTranslationServiceTest extends TestCase
{
    private function createServiceWithoutDependencies(): ResumeTranslationService
    {
        $reflection = new \ReflectionClass(ResumeTranslationService::class);

        return $reflection->newInstanceWithoutConstructor();
    }

    public function testBuildsCleanLocalizedTitleWithoutDuplicateSuffix(): void
    {
        $service = $this->createServiceWithoutDependencies();

        self::assertSame('CV Développeur Backend (EN)', $service->buildTranslatedTitle('CV Développeur Backend', 'en'));
        self::assertSame('CV Développeur Backend (EN)', $service->buildTranslatedTitle('CV Développeur Backend (FR)', 'en'));
        self::assertSame('CV Backend (FR)', $service->buildTranslatedTitle('CV Backend (EN)', 'fr'));
    }

    public function testTranslatesMetadataTermsBidirectionally(): void
    {
        $service = $this->createServiceWithoutDependencies();

        self::assertSame('Technical', $service->translateMetadataTerm('Technique', 'en', 'skill_category'));
        self::assertSame('Advanced', $service->translateMetadataTerm('Avancé', 'en', 'skill_level'));
        self::assertSame('French', $service->translateMetadataTerm('Français', 'en', 'language_name'));
        self::assertSame('Native', $service->translateMetadataTerm('Langue maternelle', 'en', 'language_proficiency'));

        self::assertSame('Technique', $service->translateMetadataTerm('Technical', 'fr', 'skill_category'));
        self::assertSame('Avancé', $service->translateMetadataTerm('Advanced', 'fr', 'skill_level'));
        self::assertSame('Français', $service->translateMetadataTerm('French', 'fr', 'language_name'));
        self::assertSame('Langue maternelle', $service->translateMetadataTerm('Native', 'fr', 'language_proficiency'));
    }

    public function testTranslatesCommonTitlesAndPreservesProperNouns(): void
    {
        $service = $this->createServiceWithoutDependencies();

        self::assertSame(
            'Full-Stack Developer',
            $service->translateCommonPhrase('Développeur Full-Stack', 'en')
        );
        self::assertSame(
            'Master\'s Degree in Computer Science',
            $service->translateCommonPhrase('Master en Informatique', 'en')
        );
        self::assertSame(
            'HexaCloud SaaS',
            $service->translateCommonPhrase('HexaCloud SaaS', 'en')
        );
        self::assertSame('Work Experience', SectionType::EXPERIENCE->standardAtsHeading('en'));
        self::assertSame('Professional Summary', SectionType::SUMMARY->standardAtsHeading('en'));
    }
}
