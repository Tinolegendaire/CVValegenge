<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Modules\DocumentExport\Application\Service\ResumeToRenderModelMapper;
use App\Modules\DocumentExport\Infrastructure\Exporter\MpdfExporter;
use App\Modules\DocumentExport\Infrastructure\Exporter\PhpWordExporter;
use App\Modules\DocumentExport\Infrastructure\Verifier\AtsPostExportVerifier;
use App\Modules\Identity\Domain\Entity\UploadedFile;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Domain\Entity\Education;
use App\Modules\Resume\Domain\Entity\Experience;
use App\Modules\Resume\Domain\Entity\PersonalInformation;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Resume\Domain\Entity\ResumeSection;
use App\Modules\Resume\Domain\Entity\Skill;
use App\Modules\Resume\Domain\Enum\SectionType;
use App\Modules\Shared\Domain\Enum\PlanTier;
use App\Modules\Template\Domain\Entity\ResumeTemplate;
use PHPUnit\Framework\TestCase;

final class DocxPdfExportTest extends TestCase
{
    public function testGeneratesVerifiedPlainTextDocxAndPdfWithoutPhoto(): void
    {
        $user = new User('candidate@example.com', 'hashed_secret');
        $template = new ResumeTemplate(
            'ats-classic',
            'Classique ATS',
            'Monocolonne ATS',
            PlanTier::FREE,
            [],
            ['#0F172A'],
            ['Calibri', 'Arial']
        );

        $resume = new Resume($user, $template, 'CV Backend Senior', 'fr');
        $resume->setTargetRole('Développeur Symfony');

        $pi = new PersonalInformation($resume);
        $pi->update(
            fullName: 'Claire Moreau',
            professionalTitle: 'Ingénieure Backend PHP / Symfony',
            email: 'claire.moreau@example.com',
            phone: '+33 6 98 76 54 32',
            city: 'Paris',
            country: 'France',
            linkedinUrl: 'https://linkedin.com/in/claire-moreau',
            portfolioUrl: null,
            summary: '7 ans d\'expérience en architecture API REST et systèmes distribués.'
        );
        // Even when preview has a photo, exports must exclude images
        $pi->setPhotoFile(new UploadedFile($user, 'preview-photo.jpg', 'image/jpeg', 1024, 200, 200));
        $resume->setPersonalInformation($pi);

        $resume->addSection(new ResumeSection($resume, SectionType::SUMMARY, 'Résumé professionnel', 0));
        $resume->addSection(new ResumeSection($resume, SectionType::EXPERIENCE, 'Expériences professionnelles', 1));
        $resume->addSection(new ResumeSection($resume, SectionType::EDUCATION, 'Formation', 2));
        $resume->addSection(new ResumeSection($resume, SectionType::SKILL, 'Compétences techniques', 3));

        $exp = new Experience(
            $resume,
            'Lead Développeuse Symfony',
            'FinTech Nova',
            new \DateTimeImmutable('2022-01-01'),
            null,
            true,
            'Paris',
            'Conception de microservices de paiement sécurisés.',
            ['Réduction de 40 % de la latence P95 sur les exports'],
            0
        );
        $resume->addExperience($exp);

        $edu = new Education(
            $resume,
            'Master Génie Logiciel',
            'Université Paris-Saclay',
            new \DateTimeImmutable('2015-09-01'),
            new \DateTimeImmutable('2017-06-30'),
            false,
            'Informatique',
            '',
            0
        );
        $resume->addEducation($edu);

        $resume->addSkill(new Skill($resume, 'Symfony 7', 'Backend', 'Expert', 0));
        $resume->addSkill(new Skill($resume, 'MySQL 8', 'Base de données', 'Avancé', 1));

        $mapper = new ResumeToRenderModelMapper();
        $model = $mapper->map($resume);

        $verifier = new AtsPostExportVerifier();

        // 1. Verify DOCX generation & XML text stream
        $docxBinary = (new PhpWordExporter())->generateDocxBinary($model);
        self::assertNotEmpty($docxBinary);
        $docxCheck = $verifier->verifyDocx($docxBinary, $model);
        self::assertTrue($docxCheck['ok'], implode('; ', $docxCheck['issues']));
        self::assertStringContainsString('Claire Moreau', $docxCheck['extractedText']);
        self::assertStringContainsString('Symfony 7', $docxCheck['extractedText']);

        // Assert no media/images inside DOCX archive
        $tmpDocx = tempnam(sys_get_temp_dir(), 'test_docx_');
        self::assertNotFalse($tmpDocx);
        file_put_contents($tmpDocx, $docxBinary);
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($tmpDocx) === true);
        self::assertFalse($zip->locateName('word/media/'));
        $zip->close();
        @unlink($tmpDocx);

        // 2. Verify PDF generation & text stream via mPDF + pdfparser
        $tmpPdfDir = sys_get_temp_dir() . '/profilats_mpdf_test_' . uniqid();
        $pdfBinary = (new MpdfExporter($tmpPdfDir))->generatePdfBinary($model);
        self::assertStringStartsWith('%PDF-', $pdfBinary);
        $pdfCheck = $verifier->verifyPdf($pdfBinary, $model);
        self::assertTrue($pdfCheck['ok'], implode('; ', $pdfCheck['issues']));
        self::assertStringContainsString('claire.moreau@example.com', $pdfCheck['extractedText']);
    }
}
