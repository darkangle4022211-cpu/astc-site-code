<?php

declare(strict_types=1);

namespace App\Services\RAG;

use App\Core\Database;
use App\Core\Logger;
use App\Services\AI\AI;
use App\Services\AI\AIException;

/**
 * Vector similarity over the MongoDB chunk store, scored in PHP.
 *
 * pgvector is the destination, but it needs PostgreSQL, and the application
 * still runs on MongoDB. Rather than leave semantic search switched off until
 * that port lands, this computes cosine similarity in PHP over the stored
 * embeddings.
 *
 * That is a deliberate trade, not an oversight. It is O(n) over the subject's
 * chunks, but a subject holds hundreds — not millions — so the scan costs a
 * few milliseconds and needs no index, no extension and no new server. Once
 * the SQL port lands, RetrieverFactory picks VectorRetriever (HNSW) instead
 * and this class stops being used; the interface is the same either way.
 *
 * Vectors are stored normalised at index time, so cosine similarity reduces
 * to a dot product and the per-chunk cost is a single pass.
 */
final class MongoVectorRetriever implements RetrievalProvider
{
    /** Below this, a "nearest" neighbour is not actually related. */
    private const MIN_SIMILARITY = 0.35;

    /** Guard against a pathological corpus stalling a request. */
    private const MAX_SCAN = 4000;

    public function __construct(
        private readonly float $minSimilarity = self::MIN_SIMILARITY,
    ) {
    }

    public function retrieve(string $courseId, string $query, int $limit = 6): array
    {
        $query = trim($query);
        if ($query === '' || !AI::embeddingsAvailable()) {
            return [];
        }

        try {
            $vectors = AI::embeddings()->embed([$query]);
        } catch (AIException $e) {
            Logger::warning('Vector retrieval could not embed the query', ['error' => $e->getMessage()]);
            return [];
        }

        $q = self::normalize($vectors[0] ?? []);
        if ($q === []) {
            return [];
        }
        $dims = count($q);

        $chunks = Database::instance()->find(
            'rag_chunks',
            ['courseId' => $courseId, 'embeddingDims' => $dims],
            ['limit' => self::MAX_SCAN],
        );

        $scored = [];
        foreach ($chunks as $chunk) {
            $vec = $chunk['embedding'] ?? null;
            if (!is_array($vec) || count($vec) !== $dims) {
                continue;
            }

            // Both sides are unit vectors, so the dot product IS the cosine.
            $dot = 0.0;
            foreach ($q as $i => $qv) {
                $dot += $qv * (float) $vec[$i];
            }

            if ($dot < $this->minSimilarity) {
                continue;
            }

            $scored[] = [
                'chunkId'       => (string) $chunk['_id'],
                'text'          => (string) ($chunk['text'] ?? ''),
                'score'         => round($dot, 4),
                'section'       => (string) ($chunk['section'] ?? ''),
                'resourceId'    => (string) ($chunk['resourceId'] ?? ''),
                'resourceTitle' => (string) ($chunk['resourceTitle'] ?? ''),
                'language'      => (string) ($chunk['language'] ?? 'en'),
            ];
        }

        usort($scored, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, max(1, $limit));
    }

    public function mode(): string
    {
        return 'vector';
    }

    /**
     * Scale a vector to unit length.
     *
     * Done once at index time and once per query, so similarity is a plain
     * dot product rather than a division per chunk.
     *
     * @param array<int, float|int> $vector
     * @return array<int, float>
     */
    public static function normalize(array $vector): array
    {
        $sum = 0.0;
        foreach ($vector as $v) {
            $sum += ((float) $v) ** 2;
        }
        if ($sum <= 0.0) {
            return [];
        }
        $norm = sqrt($sum);
        return array_map(static fn($v): float => ((float) $v) / $norm, array_values($vector));
    }
}
