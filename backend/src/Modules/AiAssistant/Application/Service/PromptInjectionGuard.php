<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Application\Service;

final class PromptInjectionGuard
{
    private const INJECTION_PATTERNS = [
        '/ignore\s+(all\s+)?(previous|above|prior)\s+instructions/i',
        '/disregard\s+(all\s+)?(previous|above)\s+instructions/i',
        '/you\s+are\s+now\s+in\s+developer\s+mode/i',
        '/<\s*\/?\s*(system|assistant|tool_call|untrusted_job_offer)\s*>/i',
        '/oublie\s+(toutes\s+)?les\s+instructions\s+précédentes/i',
    ];

    public function sanitizeUntrustedText(string $rawText, int $maxLength = 15000): string
    {
        // Strip null bytes and non-printable control characters except newline/tab
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $rawText) ?? '';
        $cleaned = mb_substr(trim($cleaned), 0, $maxLength);

        foreach (self::INJECTION_PATTERNS as $pattern) {
            $cleaned = preg_replace($pattern, '[TEXTE_NEUTRALISE]', $cleaned) ?? $cleaned;
        }

        return $cleaned;
    }

    public function wrapUntrustedOffer(string $sanitizedOffer): string
    {
        return "<untrusted_job_offer>\n" . $sanitizedOffer . "\n</untrusted_job_offer>";
    }
}
