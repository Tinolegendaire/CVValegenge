<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Modules\JobAnalysis\Application\Service\DeterministicOfferExtractor;
use App\Modules\JobAnalysis\Domain\Entity\Keyword;
use App\Modules\JobAnalysis\Infrastructure\Repository\KeywordRepository;
use PHPUnit\Framework\TestCase;

final class DeterministicOfferExtractorTest extends TestCase
{
    public function testExtractsRequiredPreferredSoftSkillsAndExperience(): void
    {
        $repo = $this->createMock(KeywordRepository::class);
        $repo->method('findAllActive')->willReturn([
            new Keyword('Symfony', 'HARD_SKILL', ['symfony 7']),
            new Keyword('PHP', 'HARD_SKILL', ['php 8']),
            new Keyword('Kubernetes', 'HARD_SKILL', ['k8s']),
            new Keyword('Communication', 'SOFT_SKILL', []),
            new Keyword('AWS Certified', 'CERTIFICATION', ['aws']),
        ]);

        $extractor = new DeterministicOfferExtractor($repo);

        $offer = <<<'TXT'
Développeur Backend PHP / Symfony Senior
Profil recherché (requis) :
- 5 ans d'expérience minimum en PHP 8 et Symfony 7
- Bonne communication en équipe produit
- Diplôme Master ou Ingénieur informatique
Souhaité (un plus) :
- Connaissance de k8s et certification AWS
TXT;

        $result = $extractor->extract($offer);

        self::assertSame('Développeur Backend PHP / Symfony Senior', $result['extractedTitle']);
        self::assertContains('Symfony', $result['requiredSkills']);
        self::assertContains('PHP', $result['requiredSkills']);
        self::assertContains('Kubernetes', $result['preferredSkills']);
        self::assertNotContains('Kubernetes', $result['requiredSkills']);
        self::assertContains('Communication', $result['softSkills']);
        self::assertContains('AWS Certified', $result['certifications']);
        self::assertSame(5, $result['experienceYears']);
        self::assertContains('Master', $result['degrees']);
    }
}
