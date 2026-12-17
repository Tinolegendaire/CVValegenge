<?php

declare(strict_types=1);

namespace App\Modules\DocumentExport\Domain\Model;

/**
 * Canonical ATS-safe representation shared across preview, DOCX, PDF, and text simulator.
 * Photo, icons, skill bars, and layout tables are intentionally excluded.
 */
final readonly class RenderableResume
{
    /**
     * @param list<array{
     *     type: string,
     *     heading: string,
     *     blocks: list<array{
     *         title: string,
     *         subtitle: string,
     *         period: string,
     *         location: string,
     *         paragraphs: list<string>,
     *         bullets: list<string>
     *     }>
     * }> $sections
     */
    public function __construct(
        public string $fullName,
        public string $professionalTitle,
        public string $contactLine,
        public string $email,
        public string $phone,
        public string $fontFamily,
        public int $fontSizePt,
        public string $accentColor,
        public string $locale,
        public array $sections,
    ) {
    }
}
