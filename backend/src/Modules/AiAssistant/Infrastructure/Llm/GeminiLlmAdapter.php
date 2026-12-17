<?php

declare(strict_types=1);

namespace App\Modules\AiAssistant\Infrastructure\Llm;

use App\Modules\AiAssistant\Domain\Port\LlmProviderInterface;
use App\Modules\Shared\Domain\Exception\DomainException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class GeminiLlmAdapter implements LlmProviderInterface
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
        return 'gemini';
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

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            urlencode($this->llmModel)
        );

        $response = $this->httpClient->request('POST', $url, [
            'headers' => [
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $this->llmApiKey,
            ],
            'timeout' => $this->llmTimeoutSeconds,
            'json' => [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'responseMimeType' => 'application/json',
                ],
            ],
        ]);

        $payload = $response->toArray(false);
        $rawText = $payload['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (!is_string($rawText) || $rawText === '') {
            throw new DomainException('Réponse vide du fournisseur LLM.', 'LLM_EMPTY_RESPONSE', 502);
        }

        $decoded = json_decode($rawText, true);
        if (!is_array($decoded)) {
            throw new DomainException('Format JSON invalide retourné par le LLM.', 'LLM_INVALID_JSON', 502);
        }

        $usage = $payload['usageMetadata'] ?? [];

        return [
            'data' => $decoded,
            'tokensIn' => (int) ($usage['promptTokenCount'] ?? 0),
            'tokensOut' => (int) ($usage['candidatesTokenCount'] ?? 0),
        ];
    }
}
