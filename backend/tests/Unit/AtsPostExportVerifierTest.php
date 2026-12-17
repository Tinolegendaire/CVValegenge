<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Modules\DocumentExport\Domain\Model\RenderableResume;
use App\Modules\DocumentExport\Infrastructure\Verifier\AtsPostExportVerifier;
use PHPUnit\Framework\TestCase;

final class AtsPostExportVerifierTest extends TestCase
{
    private function createSampleModel(): RenderableResume
    {
        return new RenderableResume(
            fullName: 'Camille Laurent',
            professionalTitle: 'Architecte Logiciel PHP',
            contactLine: 'camille@example.com | +33 6 12 34 56 78 | Lyon, France',
            email: 'camille@example.com',
            phone: '+33 6 12 34 56 78',
            fontFamily: 'Calibri',
            fontSizePt: 11,
            accentColor: '#0F172A',
            locale: 'fr',
            sections: [
                ['type' => 'SUMMARY', 'heading' => 'Résumé professionnel', 'blocks' => []],
                ['type' => 'EXPERIENCE', 'heading' => 'Expériences professionnelles', 'blocks' => []],
                ['type' => 'SKILL', 'heading' => 'Compétences', 'blocks' => []],
            ],
        );
    }

    public function testAuditPassesWhenAllContactsAndSectionsAreOrdered(): void
    {
        $verifier = new AtsPostExportVerifier();
        $model = $this->createSampleModel();

        $text = "Camille Laurent\ncamille@example.com | +33 6 12 34 56 78\nRÉSUMÉ PROFESSIONNEL\nTexte\nEXPÉRIENCES PROFESSIONNELLES\nPoste\nCOMPÉTENCES\nPHP";
        $audit = $verifier->auditExtractedText($text, $model);

        self::assertTrue($audit['ok']);
        self::assertSame([], $audit['issues']);
    }

    public function testAuditFailsWhenSectionOrderIsInvertedOrContactMissing(): void
    {
        $verifier = new AtsPostExportVerifier();
        $model = $this->createSampleModel();

        $text = "Camille Laurent\n+33 6 12 34 56 78\nCOMPÉTENCES\nPHP\nRÉSUMÉ PROFESSIONNEL\nEXPÉRIENCES PROFESSIONNELLES";
        $audit = $verifier->auditExtractedText($text, $model);

        self::assertFalse($audit['ok']);
        self::assertNotEmpty($audit['issues']);
    }
}
