<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Services\AI\Providers\FallbackChatProvider;
use App\Services\AI\Providers\NullEmbeddingProvider;
use App\Services\AI\Providers\OpenAICompatChatProvider;
use App\Services\AI\Providers\OpenAICompatEmbeddingProvider;

/**
 * Entry point for every AI call in the application.
 *
 * Feature code asks this class for a provider and never constructs one
 * directly, so switching the university from cloud inference to an
 * on-premise model is a configuration change with no code edits.
 *
 *     $reply = AI::chat()->chat([
 *         ['role' => 'system', 'content' => '...'],
 *         ['role' => 'user',   'content' => $question],
 *     ]);
 *
 * Always guard on availability first, because the deployment may legitimately
 * have no embedding backend configured:
 *
 *     if (AI::embeddingsAvailable()) { ... }
 */
final class AI
{
    private static ?ChatProvider $chat = null;
    private static ?EmbeddingProvider $embeddings = null;

    /** Text generation backend. */
    public static function chat(): ChatProvider
    {
        return self::$chat ??= self::makeChatProvider();
    }

    /** Embedding backend. Returns a null object when none is configured. */
    public static function embeddings(): EmbeddingProvider
    {
        return self::$embeddings ??= self::makeEmbeddingProvider();
    }

    public static function chatAvailable(): bool
    {
        return self::chat()->isConfigured();
    }

    public static function embeddingsAvailable(): bool
    {
        return self::embeddings()->isConfigured();
    }

    /**
     * Snapshot of AI configuration for the admin health view and for
     * diagnosing "why is the assistant not answering" without reading logs.
     *
     * @return array<string, mixed>
     */
    public static function status(): array
    {
        $chat  = self::chat();
        $embed = self::embeddings();

        return [
            'chat' => [
                'provider'  => $chat->name(),
                'model'     => $chat->model(),
                'available' => $chat->isConfigured(),
            ],
            'embeddings' => [
                'provider'   => $embed->name(),
                'model'      => $embed->model(),
                'dimensions' => $embed->dimensions(),
                'available'  => $embed->isConfigured(),
            ],
            'ocr' => [
                'available' => self::ocrAvailable(),
                'model'     => (string) config('ai.ocr.model', ''),
            ],
            // Vector retrieval needs BOTH an embedding provider and a store
            // that can search vectors. pgvector is PostgreSQL-only, so a
            // SQLite deployment stays lexical however the AI is configured.
            'retrievalMode' => self::retrievalMode(),
        ];
    }

    /**
     * Effective retrieval mode.
     *
     * Both halves must be present: embeddings to turn text into vectors, and
     * a store that can search them. Reporting "vector" when pgvector is absent
     * would make a silent lexical fallback look like a configuration success.
     */
    public static function retrievalMode(): string
    {
        $forced = (string) config('ai.rag.mode', 'auto');
        if ($forced === 'lexical') {
            return 'lexical';
        }

        if (!self::embeddingsAvailable()) {
            return 'lexical';
        }

        try {
            $canSearch = \App\Core\Connection::instance()->supportsVectors();
        } catch (\Throwable) {
            // The SQL layer is not the live store yet; treat as unavailable.
            $canSearch = false;
        }

        if ($forced === 'vector') {
            return $canSearch ? 'vector' : 'lexical';
        }
        return $canSearch ? 'hybrid' : 'lexical';
    }

    /** Test seam — lets a test swap in a fake without touching config. */
    public static function setChatProvider(?ChatProvider $provider): void
    {
        self::$chat = $provider;
    }

    /** Test seam — see setChatProvider(). */
    public static function setEmbeddingProvider(?EmbeddingProvider $provider): void
    {
        self::$embeddings = $provider;
    }

    public static function reset(): void
    {
        self::$chat = null;
        self::$embeddings = null;
        self::$ocr = null;
    }

    private static function makeChatProvider(): ChatProvider
    {
        $primary = self::buildChat(config('ai.chat', []), 'chat');

        // Wrap in a fallback only when a second provider is actually
        // configured, so the common single-provider deployment keeps a plain
        // provider and errors are not dressed up as fail-over failures.
        $fallbackCfg = (array) config('ai.fallback', []);
        if (($fallbackCfg['apiKey'] ?? '') === '' || ($fallbackCfg['baseUrl'] ?? '') === '') {
            return $primary;
        }

        return new FallbackChatProvider($primary, self::buildChat($fallbackCfg, 'fallback'));
    }

    /** @param array<string, mixed> $cfg */
    private static function buildChat(array $cfg, string $defaultLabel): ChatProvider
    {
        return new OpenAICompatChatProvider(
            baseUrl:        self::normalizeBaseUrl((string) ($cfg['baseUrl'] ?? '')),
            apiKey:         (string) ($cfg['apiKey'] ?? ''),
            model:          (string) ($cfg['model'] ?? ''),
            label:          (string) ($cfg['label'] ?? $defaultLabel),
            timeoutSeconds: (int) ($cfg['timeout'] ?? 30),
        );
    }

    /** OCR backend for scanned documents. Not OpenAI-compatible. */
    public static function ocr(): MistralOcr
    {
        return self::$ocr ??= MistralOcr::fromConfig();
    }

    public static function ocrAvailable(): bool
    {
        return (bool) config('ai.ocr.enabled', true) && self::ocr()->isConfigured();
    }

    private static ?MistralOcr $ocr = null;

    private static function makeEmbeddingProvider(): EmbeddingProvider
    {
        $cfg     = config('ai.embeddings', []);
        $baseUrl = self::normalizeBaseUrl((string) ($cfg['baseUrl'] ?? ''));
        $model   = (string) ($cfg['model'] ?? '');

        // Explicitly disabled, or simply never filled in.
        if (($cfg['provider'] ?? 'none') === 'none' || $baseUrl === '' || $model === '') {
            return new NullEmbeddingProvider();
        }

        return new OpenAICompatEmbeddingProvider(
            baseUrl:        $baseUrl,
            apiKey:         (string) ($cfg['apiKey'] ?? ''),
            model:          $model,
            dimensions:     (int) ($cfg['dimensions'] ?? 768),
            label:          (string) ($cfg['label'] ?? 'embeddings'),
            batchSize:      (int) ($cfg['batchSize'] ?? 64),
            timeoutSeconds: (int) ($cfg['timeout'] ?? 60),
        );
    }

    /**
     * Accept either a base URL or a full endpoint URL.
     *
     * The pre-existing .env holds the complete chat endpoint
     * (".../openai/v1/chat/completions"), so trim any known route suffix and
     * keep the "/v1" base the providers expect. This keeps existing installs
     * working without anyone having to edit their .env.
     */
    private static function normalizeBaseUrl(string $url): string
    {
        $url = rtrim(trim($url), '/');
        foreach (['/chat/completions', '/completions', '/embeddings'] as $suffix) {
            if (str_ends_with($url, $suffix)) {
                return substr($url, 0, -strlen($suffix));
            }
        }
        return $url;
    }
}
