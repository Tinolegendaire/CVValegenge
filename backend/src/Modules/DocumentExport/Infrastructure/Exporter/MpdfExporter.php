<?php

declare(strict_types=1);

namespace App\Modules\DocumentExport\Infrastructure\Exporter;

use App\Modules\DocumentExport\Domain\Model\RenderableResume;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

final class MpdfExporter
{
    public function __construct(
        private readonly string $exportTempDir,
    ) {
    }

    public function generatePdfBinary(RenderableResume $model): string
    {
        if (!is_dir($this->exportTempDir)) {
            @mkdir($this->exportTempDir, 0750, true);
        }

        // Arial/Helvetica/Calibri mapped to clean built-in sans-serif fonts with full UTF-8 support
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 18,
            'margin_right' => 18,
            'margin_top' => 16,
            'margin_bottom' => 16,
            'default_font_size' => $model->fontSizePt,
            'default_font' => 'dejavusans',
            'tempDir' => $this->exportTempDir,
        ]);

        $mpdf->SetTitle($model->fullName !== '' ? 'CV - ' . $model->fullName : 'Curriculum Vitae');
        $mpdf->SetAuthor($model->fullName);
        $mpdf->SetCreator('ProfilATS');

        $html = $this->renderSingleColumnHtml($model);
        $mpdf->WriteHTML($html);

        $output = $mpdf->Output('', Destination::STRING_RETURN);
        if (!is_string($output) || $output === '') {
            throw new \RuntimeException('Échec de génération du fichier PDF.');
        }

        return $output;
    }

    private function renderSingleColumnHtml(RenderableResume $model): string
    {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $fontCss = $model->fontFamily === 'Arial' ? 'Arial, Helvetica, sans-serif' : 'Calibri, DejaVu Sans, sans-serif';
        $accent = preg_match('/^#[0-9A-Fa-f]{6}$/', $model->accentColor) ? $model->accentColor : '#0F172A';

        $sectionsHtml = '';
        foreach ($model->sections as $sec) {
            $blocksHtml = '';
            foreach ($sec['blocks'] as $block) {
                $headerParts = '';
                if ($block['title'] !== '' || $block['subtitle'] !== '' || $block['period'] !== '') {
                    $meta = implode(' · ', array_filter([$block['period'], $block['location']]));
                    $headerParts .= '<div class="block-head">';
                    if ($block['title'] !== '') {
                        $headerParts .= '<span class="block-title">' . $esc($block['title']) . '</span>';
                    }
                    if ($block['subtitle'] !== '') {
                        $headerParts .= '<span class="block-sub"> — ' . $esc($block['subtitle']) . '</span>';
                    }
                    if ($meta !== '') {
                        $headerParts .= '<div class="block-meta">' . $esc($meta) . '</div>';
                    }
                    $headerParts .= '</div>';
                }

                $parasHtml = '';
                foreach ($block['paragraphs'] as $p) {
                    $parasHtml .= '<p class="para">' . nl2br($esc($p)) . '</p>';
                }

                $bulletsHtml = '';
                if ($block['bullets'] !== []) {
                    $bulletsHtml .= '<ul class="bullets">';
                    foreach ($block['bullets'] as $b) {
                        $bulletsHtml .= '<li>' . $esc($b) . '</li>';
                    }
                    $bulletsHtml .= '</ul>';
                }

                $blocksHtml .= '<div class="block">' . $headerParts . $parasHtml . $bulletsHtml . '</div>';
            }

            $sectionsHtml .= sprintf(
                '<section class="sec"><h2 class="sec-title">%s</h2>%s</section>',
                $esc(mb_strtoupper($sec['heading'])),
                $blocksHtml
            );
        }

        return sprintf(
            '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
                body { font-family: %s; font-size: %dpt; color: #1E293B; line-height: 1.42; }
                .header { margin-bottom: 14px; }
                .name { font-size: 18pt; font-weight: bold; color: %s; margin: 0 0 2px 0; }
                .role { font-size: %dpt; font-weight: bold; color: #334155; margin: 0 0 4px 0; }
                .contact { font-size: %dpt; color: #475569; margin: 0; }
                .sec { margin-top: 12px; }
                .sec-title { font-size: %dpt; font-weight: bold; color: %s; border-bottom: 1px solid #CBD5E1; padding-bottom: 3px; margin: 0 0 6px 0; page-break-after: avoid; }
                .block { margin-bottom: 8px; page-break-inside: avoid; }
                .block-head { margin-bottom: 2px; }
                .block-title { font-weight: bold; color: #0F172A; }
                .block-sub { font-style: italic; color: #334155; }
                .block-meta { font-size: %dpt; color: #475569; }
                .para { margin: 2px 0 4px 0; }
                .bullets { margin: 2px 0 4px 16px; padding: 0; }
                .bullets li { margin-bottom: 2px; }
            </style></head><body>
                <div class="header">
                    <div class="name">%s</div>
                    %s
                    %s
                </div>
                %s
            </body></html>',
            $fontCss,
            $model->fontSizePt,
            $accent,
            $model->fontSizePt + 1,
            max(9, $model->fontSizePt - 1),
            $model->fontSizePt + 1,
            $accent,
            max(9, $model->fontSizePt - 1),
            $esc($model->fullName),
            $model->professionalTitle !== '' ? '<div class="role">' . $esc($model->professionalTitle) . '</div>' : '',
            $model->contactLine !== '' ? '<div class="contact">' . $esc($model->contactLine) . '</div>' : '',
            $sectionsHtml
        );
    }
}
