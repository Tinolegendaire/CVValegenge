<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Infrastructure\Llm;

use App\Modules\AiAssistant\Domain\Port\LlmProviderInterface;
use App\Modules\Shared\Domain\Exception\DomainException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OpenAiLlmAdapter implements LlmProviderInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $llmApiKey,
        private readonly string $llmModel,
        private readonly int $llmTimeoutSeconds,
    ) {
    }

    public function getProviderName(): string
    {
        return 'openai';
    }

    public function getModelName(): string
    {
        return $this->llmModel;
    }

    public function completeJson(string $systemPrompt, string $userPrompt): array
    {
        if ($this->llmApiKey === '' || str_starts_with($this->llmApiKey, 'CHANGE_ME')) {
            throw new DomainException('Clé API LLM non configurée côté serveur.', 'LLM_NOT_CONFIGURED', 503);
        }

        $response = $this->httpClient->request('POST', 'https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->llmApiKey,
            ],
            'timeout' => $this->llmTimeoutSeconds,
            'json' => [
                'model' => $this->llmModel,
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ],
        ]);

        $payload = $response->toArray(false);
        $rawText = $payload['choices'][0]['message']['content'] ?? null;
        if (!is_string($rawText) || $rawText === '') {
            throw new DomainException('Réponse vide du fournisseur LLM.', 'LLM_EMPTY_RESPONSE', 502);
        }

        $decoded = json_decode($rawText, true);
        if (!is_array($decoded)) {
            throw new DomainException('Format JSON invalide retourné par le LLM.', 'LLM_INVALID_JSON', 502);
        }

        $usage = $payload['usage'] ?? [];

        return [
            'data' => $decoded,
            'tokensIn' => (int) ($usage['prompt_tokens'] ?? 0),
            'tokensOut' => (int) ($usage['completion_tokens'] ?? 0),
        ];
    }
}
