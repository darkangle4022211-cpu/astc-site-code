<?php

declare(strict_types=1);

namespace App\Services\RAG;

use App\Services\AI\AI;

/**
 * Chooses the retrieval strategy for the current deployment.
 *
 * Callers ask for a RetrievalProvider and get whichever one the configuration
 * can actually support, rather than each call site re-deriving that. The rules:
 *
 *   embeddings + pgvector  -> hybrid (BM25 fused with vectors)
 *   embeddings only        -> lexical (nothing can search the vectors)
 *   neither                -> lexical
 *
 * The middle case matters: having an embedding key but a SQLite backend is a
 * perfectly reasonable deployment, and it must quietly work rather than
 * attempting a vector query the database cannot answer.
 */
final class RetrieverFactory
{
    public static function make(): RetrievalProvider
    {
        // pgvector is the destination, but the live store is still MongoDB.
        // While that is true, semantic search runs over the Mongo chunks with
        // cosine computed in PHP — same interface, same behaviour, a few
        // milliseconds at course scale. After the SQL port this switches to
        // the HNSW-indexed VectorRetriever with no call-site change.
        $vector = self::vectorBackend();
        if ($vector === null) {
            return new LexicalRetriever();
        }

        return new HybridRetriever(new LexicalRetriever(), $vector);
    }

    /** The best available vector implementation, or null if none can run. */
    private static function vectorBackend(): ?RetrievalProvider
    {
        if ((string) config('ai.rag.mode', 'auto') === 'lexical' || !AI::embeddingsAvailable()) {
            return null;
        }

        try {
            if (\App\Core\Connection::instance()->supportsVectors()) {
                return new VectorRetriever();
            }
        } catch (\Throwable) {
            // SQL layer not live yet.
        }

        return new MongoVectorRetriever();
    }
}
