<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Infrastructure\Llm;

use App\Modules\AiAssistant\Domain\Port\LlmProviderInterface;
use App\Modules\Shared\Domain\Exception\DomainException;

final class LlmProviderFactory
{
    public function __construct(
        private readonly GeminiLlmAdapter $geminiAdapter,
        private readonly OpenAiLlmAdapter $openAiAdapter,
        private readonly string $llmProviderName,
    ) {
    }

    public function getProvider(): LlmProviderInterface
    {
        return match (strtolower($this->llmProviderName)) {
            'gemini' => $this->geminiAdapter,
            'openai' => $this->openAiAdapter,
            default => throw new DomainException(
                sprintf('Fournisseur LLM "%s" non supporté.', $this->llmProviderName),
                'UNSUPPORTED_LLM_PROVIDER',
                500
            ),
        };
    }
}
