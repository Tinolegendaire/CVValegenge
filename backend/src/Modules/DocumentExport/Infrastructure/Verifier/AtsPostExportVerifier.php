<?php

declare(strict_types=1);

namespace App\Modules\DocumentExport\Infrastructure\Verifier;

use App\Modules\DocumentExport\Domain\Model\RenderableResume;
use Smalot\PdfParser\Parser as PdfParser;

final class AtsPostExportVerifier
{
    /**
     * Extracts plain text from generated DOCX and verifies expected sections, order, and contact data.
     *
     * @return array{ok: bool, extractedText: string, issues: list<string>}
     */
    public function verifyDocx(string $docxBinary, RenderableResume $model): array
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'verify_docx_');
        if ($tempFile === false) {
            return ['ok' => false, 'extractedText' => '', 'issues' => ['Impossible de créer un fichier temporaire de vérification DOCX.']];
        }

        try {
            file_put_contents($tempFile, $docxBinary);
            $zip = new \ZipArchive();
            if ($zip->open($tempFile) !== true) {
                return ['ok' => false, 'extractedText' => '', 'issues' => ['Archive DOCX invalide ou corrompue.']];
            }

            $xmlContent = $zip->getFromName('word/document.xml');
            $zip->close();

            if (!is_string($xmlContent) || $xmlContent === '') {
                return ['ok' => false, 'extractedText' => '', 'issues' => ['Contenu word/document.xml introuvable.']];
            }

            $dom = new \DOMDocument();
            $dom->loadXML($xmlContent);
            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

            $lines = [];
            $paragraphs = $xpath->query('//w:body//w:p');
            if ($paragraphs !== false) {
                foreach ($paragraphs as $p) {
                    $textNodes = $xpath->query('.//w:t', $p);
                    $line = '';
                    if ($textNodes !== false) {
                        foreach ($textNodes as $t) {
                            $line .= $t->nodeValue;
                        }
                    }
                    if (trim($line) !== '') {
                        $lines[] = trim($line);
                    }
                }
            }

            $extractedText = implode("\n", $lines);

            return $this->auditExtractedText($extractedText, $model);
        } finally {
            @unlink($tempFile);
        }
    }

    /**
     * Extracts plain text from generated PDF via smalot/pdfparser and verifies ATS readability.
     *
     * @return array{ok: bool, extractedText: string, issues: list<string>}
     */
    public function verifyPdf(string $pdfBinary, RenderableResume $model): array
    {
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseContent($pdfBinary);
            $extractedText = trim($pdf->getText());

            return $this->auditExtractedText($extractedText, $model);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'extractedText' => '',
                'issues' => ['Échec d\'extraction de texte PDF : ' . $e->getMessage()],
            ];
        }
    }

    /**
     * @return array{ok: bool, extractedText: string, issues: list<string>}
     */
    public function auditExtractedText(string $extractedText, RenderableResume $model): array
    {
        $issues = [];
        $normalizedText = mb_strtolower($extractedText);

        if ($extractedText === '') {
            $issues[] = 'Aucun texte extractible détecté dans le document.';

            return ['ok' => false, 'extractedText' => '', 'issues' => $issues];
        }

        if ($model->fullName !== '' && !str_contains($normalizedText, mb_strtolower($model->fullName))) {
            $issues[] = 'Le nom complet du candidat est absent du texte extrait.';
        }

        if ($model->email !== '' && !str_contains($normalizedText, mb_strtolower($model->email))) {
            $issues[] = 'L\'adresse e-mail est absente du texte extrait.';
        }

        if ($model->phone !== '' && !str_contains($normalizedText, mb_strtolower($model->phone))) {
            $issues[] = 'Le numéro de téléphone est absent du texte extrait.';
        }

        // Verify presence AND logical reading order of visible sections
        $lastOffset = -1;
        foreach ($model->sections as $section) {
            $headingNeedle = mb_strtolower($section['heading']);
            $pos = mb_strpos($normalizedText, $headingNeedle);
            if ($pos === false) {
                $issues[] = sprintf('Section attendue absente : "%s".', $section['heading']);
                continue;
            }
            if ($pos < $lastOffset) {
                $issues[] = sprintf('Ordre de lecture incohérent détecté pour la section "%s".', $section['heading']);
            }
            $lastOffset = $pos;
        }

        return [
            'ok' => $issues === [],
            'extractedText' => $extractedText,
            'issues' => $issues,
        ];
    }
}
