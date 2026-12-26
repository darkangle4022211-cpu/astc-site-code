<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Services\AI\AIException;
use App\Services\AI\ChatProvider;
use App\Services\AI\HttpClient;

/**
 * Chat provider for any backend speaking the OpenAI /chat/completions dialect.
 *
 * That dialect is the de-facto standard, so this single class covers every
 * backend we care about now and later:
 *
 *   Groq        https://api.groq.com/openai/v1     (current deployment)
 *   Ollama      http://127.0.0.1:11434/v1          (on-premise target)
 *   vLLM        http://127.0.0.1:8000/v1           (on-premise, GPU)
 *   LM Studio   http://127.0.0.1:1234/v1
 *   OpenAI      https://api.openai.com/v1
 *
 * Moving the university from cloud Groq to a local GPU box is therefore a
 * .env change, not a code change — which is the whole point of this layer.
 */
final class OpenAICompatChatProvider implements ChatProvider
{
    private readonly HttpClient $http;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $label = 'openai-compat',
        int $timeoutSeconds = 30,
    ) {
        $this->http = new HttpClient($timeoutSeconds);
    }

    public function chat(array $messages, array $options = []): string
    {
        if (!$this->isConfigured()) {
            throw AIException::notConfigured($this->label);
        }

        $payload = [
            'model'       => $this->model,
            'messages'    => array_values($messages),
            'temperature' => $options['temperature'] ?? 0.4,
        ];

        if (isset($options['maxTokens'])) {
            $payload['max_completion_tokens'] = (int) $options['maxTokens'];
        }
        if (!empty($options['stop'])) {
            $payload['stop'] = array_values($options['stop']);
        }
        // Structured output. Used by the quiz builder and the pre-grading
        // pass, where we need parseable JSON rather than prose.
        if (!empty($options['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $response = $this->http->postJson(
            $this->endpoint('/chat/completions'),
            $payload,
            $this->headers(),
            $this->label,
        );

        $content = $response['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || trim($content) === '') {
            throw new AIException(
                "AI provider '{$this->label}' returned an empty completion.",
                $this->label,
            );
        }

        return trim($content);
    }

    public function isConfigured(): bool
    {
        // Local backends (Ollama, vLLM) legitimately need no API key, so only
        // the URL and model are strictly required.
        return $this->baseUrl !== '' && $this->model !== '';
    }

    public function name(): string
    {
        return $this->label;
    }

    public function model(): string
    {
        return $this->model;
    }

    /** @return array<int, string> */
    private function headers(): array
    {
        return $this->apiKey !== '' ? ['Authorization: Bearer ' . $this->apiKey] : [];
    }

    private function endpoint(string $path): string
    {
        return rtrim($this->baseUrl, '/') . $path;
    }
}
