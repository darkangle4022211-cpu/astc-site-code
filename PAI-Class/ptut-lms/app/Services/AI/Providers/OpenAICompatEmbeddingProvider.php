<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Services\AI\AIException;
use App\Services\AI\EmbeddingProvider;
use App\Services\AI\HttpClient;

/**
 * Embedding provider for any backend speaking the OpenAI /embeddings dialect.
 *
 * Verified working options for this deployment:
 *
 *   Ollama    http://127.0.0.1:11434/v1  bge-m3 / nomic-embed-text   (on-prem, free)
 *   OpenAI    https://api.openai.com/v1  text-embedding-3-small      (cloud, cheap)
 *   LocalAI / Infinity / TEI — all expose the same route.
 *
 * NOT available on Groq. Groq serves chat models only; its SDKs advertise an
 * /embeddings route with model nomic-embed-text-v1_5, but the endpoint
 * returns 404 model_not_found in production. Confirmed by live test against
 * the account on 2026-08-12 — the model list contains no embedding models.
 * Do not wire this provider at a Groq base URL expecting it to work.
 */
final class OpenAICompatEmbeddingProvider implements EmbeddingProvider
{
    private readonly HttpClient $http;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly int $dimensions,
        private readonly string $label = 'openai-compat-embed',
        private readonly int $batchSize = 64,
        int $timeoutSeconds = 60,
    ) {
        $this->http = new HttpClient($timeoutSeconds);
    }

    public function embed(array $texts): array
    {
        if (!$this->isConfigured()) {
            throw AIException::notConfigured($this->label);
        }

        $texts = array_values(array_map(
            // Empty strings are rejected by most backends; a single space is
            // a harmless stand-in that keeps input and output indexes aligned.
            static fn(string $t): string => trim($t) === '' ? ' ' : $t,
            $texts,
        ));

        if ($texts === []) {
            return [];
        }

        $vectors = [];

        // Send in batches so a large document doesn't exceed the backend's
        // per-request limit, while still avoiding one round trip per chunk.
        foreach (array_chunk($texts, $this->batchSize) as $batch) {
            $response = $this->http->postJson(
                rtrim($this->baseUrl, '/') . '/embeddings',
                ['model' => $this->model, 'input' => $batch],
                $this->apiKey !== '' ? ['Authorization: Bearer ' . $this->apiKey] : [],
                $this->label,
            );

            $rows = $response['data'] ?? null;
            if (!is_array($rows) || count($rows) !== count($batch)) {
                throw new AIException(
                    "Embedding provider '{$this->label}' returned "
                    . (is_array($rows) ? count($rows) : 0)
                    . ' vectors for ' . count($batch) . ' inputs.',
                    $this->label,
                );
            }

            // The spec allows out-of-order results, so sort by the index field
            // rather than trusting array order.
            usort($rows, static fn(array $a, array $b): int => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

            foreach ($rows as $row) {
                $vector = $row['embedding'] ?? null;
                if (!is_array($vector)) {
                    throw new AIException(
                        "Embedding provider '{$this->label}' returned a malformed vector.",
                        $this->label,
                    );
                }
                $vectors[] = array_map(static fn($v): float => (float) $v, $vector);
            }
        }

        return $vectors;
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function isConfigured(): bool
    {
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
}
