<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * Contract for a text-embedding backend used by the RAG pipeline.
 *
 * Deliberately separate from ChatProvider: a backend may serve one and not
 * the other. Groq, for example, serves chat models only and exposes no
 * embeddings endpoint, so a deployment can pair Groq chat with a different
 * (or absent) embedding provider.
 *
 * When no embedding provider is configured the retrieval layer falls back to
 * lexical search, so RAG still works — just with weaker paraphrase matching.
 */
interface EmbeddingProvider
{
    /**
     * Embed a batch of texts.
     *
     * Batching matters: indexing a 300-page PDF is thousands of chunks, and
     * one HTTP round trip per chunk is unusably slow. Implementations should
     * respect their backend's batch limit internally and chunk as needed.
     *
     * @param array<int, string> $texts
     * @return array<int, array<int, float>> One vector per input, same order.
     *
     * @throws AIException when the backend is unreachable or returns an error.
     */
    public function embed(array $texts): array;

    /**
     * Vector width produced by this provider.
     *
     * The vector store is built against this number. Changing embedding model
     * changes the dimension, which invalidates every stored vector — the
     * indexer records this alongside each chunk so a mismatch can be detected
     * and trigger a re-index rather than silently returning garbage results.
     */
    public function dimensions(): int;

    public function isConfigured(): bool;

    public function name(): string;

    public function model(): string;
}
