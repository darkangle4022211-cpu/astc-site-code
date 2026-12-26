<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Services\AI\AIException;
use App\Services\AI\EmbeddingProvider;

/**
 * Stand-in used when no embedding backend is configured.
 *
 * This is the default, because the current deployment runs Groq for chat and
 * Groq has no embeddings endpoint. Rather than crash the RAG pipeline, the
 * retrieval layer checks isConfigured() and falls back to lexical search.
 *
 * The practical difference: lexical retrieval finds a chunk when the student
 * reuses the document's wording, and misses it when they paraphrase. Asking
 * "how fast is quicksort on average" will not match a slide that only says
 * "average-case complexity is O(n log n)". Configuring a real embedding
 * provider closes that gap.
 */
final class NullEmbeddingProvider implements EmbeddingProvider
{
    public function embed(array $texts): array
    {
        throw new AIException(
            'No embedding provider is configured, so vector search is unavailable. '
            . 'Set AI_EMBED_BASE_URL and AI_EMBED_MODEL to enable it.',
            'none',
        );
    }

    public function dimensions(): int
    {
        return 0;
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function name(): string
    {
        return 'none';
    }

    public function model(): string
    {
        return '';
    }
}
