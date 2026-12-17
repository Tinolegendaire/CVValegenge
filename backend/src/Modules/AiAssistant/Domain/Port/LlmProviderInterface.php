<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Domain\Port;

interface LlmProviderInterface
{
    public function getProviderName(): string;

    public function getModelName(): string;

    /**
     * Executes a structured JSON completion with strict system boundaries.
     *
     * @return array{data: array<string, mixed>, tokensIn: int, tokensOut: int}
     */
    public function completeJson(string $systemPrompt, string $userPrompt): array;
}
