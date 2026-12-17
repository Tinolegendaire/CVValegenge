<?php

declare(strict_types=1);

namespace App\Modules\DocumentExport\Infrastructure\Exporter;

use App\Modules\DocumentExport\Domain\Model\RenderableResume;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

final class PhpWordExporter
{
    public function generateDocxBinary(RenderableResume $model): string
    {
        $phpWord = new PhpWord();
        $phpWord->getSettings()->setThemeFontLang(
            new \PhpOffice\PhpWord\Style\Language($model->locale === 'en' ? 'en-US' : 'fr-FR')
        );

        $font = $model->fontFamily;
        $baseSize = $model->fontSizePt;
        $accentHex = ltrim($model->accentColor, '#');

        $phpWord->setDefaultFontName($font);
        $phpWord->setDefaultFontSize($baseSize);

        // Single-column layout, 18mm (~1020 twips) clean margins, zero headers/footers with essential info
        $section = $phpWord->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1020,
            'marginRight' => 1020,
        ]);

        // Name & Title
        if ($model->fullName !== '') {
            $section->addText(
                $model->fullName,
                ['name' => $font, 'size' => 18, 'bold' => true, 'color' => $accentHex],
                ['spaceAfter' => 40, 'alignment' => Jc::LEFT]
            );
        }

        if ($model->professionalTitle !== '') {
            $section->addText(
                $model->professionalTitle,
                ['name' => $font, 'size' => $baseSize + 1, 'bold' => true, 'color' => '334155'],
                ['spaceAfter' => 60]
            );
        }

        if ($model->contactLine !== '') {
            $section->addText(
                $model->contactLine,
                ['name' => $font, 'size' => max(9, $baseSize - 1), 'color' => '475569'],
                ['spaceAfter' => 180]
            );
        }

        foreach ($model->sections as $sec) {
            $section->addText(
                mb_strtoupper($sec['heading']),
                ['name' => $font, 'size' => $baseSize + 1, 'bold' => true, 'color' => $accentHex],
                [
                    'spaceBefore' => 160,
                    'spaceAfter' => 80,
                    'keepNext' => true,
                    'borderBottomSize' => 6,
                    'borderBottomColor' => 'CBD5E1',
                ]
            );

            foreach ($sec['blocks'] as $block) {
                if ($block['title'] !== '' || $block['subtitle'] !== '' || $block['period'] !== '') {
                    $headerRun = $section->addTextRun(['spaceBefore' => 80, 'spaceAfter' => 30, 'keepNext' => true]);
                    if ($block['title'] !== '') {
                        $headerRun->addText($block['title'], ['name' => $font, 'size' => $baseSize, 'bold' => true, 'color' => '0F172A']);
                    }
                    if ($block['subtitle'] !== '') {
                        $headerRun->addText(' — ' . $block['subtitle'], ['name' => $font, 'size' => $baseSize, 'italic' => true, 'color' => '334155']);
                    }
                    if ($block['period'] !== '' || $block['location'] !== '') {
                        $meta = implode(' · ', array_filter([$block['period'], $block['location']]));
                        $headerRun->addText(' (' . $meta . ')', ['name' => $font, 'size' => max(9, $baseSize - 1), 'color' => '475569']);
                    }
                }

                foreach ($block['paragraphs'] as $p) {
                    $section->addText(
                        $p,
                        ['name' => $font, 'size' => $baseSize, 'color' => '1E293B'],
                        ['spaceAfter' => 60, 'keepLines' => true]
                    );
                }

                foreach ($block['bullets'] as $bullet) {
                    $section->addListItem(
                        $bullet,
                        0,
                        ['name' => $font, 'size' => $baseSize, 'color' => '1E293B'],
                        ['spaceAfter' => 40]
                    );
                }
            }
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'profilats_docx_');
        if ($tempFile === false) {
            throw new \RuntimeException('Impossible de créer un fichier temporaire DOCX.');
        }

        try {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tempFile);
            $binary = file_get_contents($tempFile);
            if ($binary === false) {
                throw new \RuntimeException('Erreur de lecture du DOCX généré.');
            }

            return $binary;
        } finally {
            @unlink($tempFile);
        }
    }
}
