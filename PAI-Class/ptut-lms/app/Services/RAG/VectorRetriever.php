<?php

declare(strict_types=1);

namespace App\Services\RAG;

use App\Core\Connection;
use App\Core\Logger;
use App\Services\AI\AI;
use App\Services\AI\AIException;

/**
 * Vector similarity retrieval over pgvector.
 *
 * This is what closes the gap BM25 cannot: a student asking "how fast is
 * quicksort on average" will not lexically match a slide reading
 * "average-case complexity is O(n log n)", because they share almost no
 * terms. Embeddings put those two in the same neighbourhood.
 *
 * Requires PostgreSQL with pgvector. SQLite has no equivalent operator, so on
 * that backend LexicalRetriever remains the only implementation — hence the
 * RetrievalProvider interface rather than a single class.
 *
 * Distance is cosine (`<=>`), matching the HNSW index built in Schema.php.
 * pgvector returns a *distance* where lower is better, so it is converted to
 * a 0..1 similarity to keep the score direction consistent with BM25's.
 */
final class VectorRetriever implements RetrievalProvider
{
    /**
     * Minimum cosine similarity to be considered a match.
     *
     * Vector search always returns its k nearest neighbours, however unrelated
     * they are — ask about photosynthesis in a computer-science corpus and it
     * will still hand back the k least-distant chunks. Without a floor, the
     * "I don't have material on that" behaviour disappears entirely and the
     * model gets handed irrelevant context to hallucinate from.
     */
    private const MIN_SIMILARITY = 0.35;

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

        $db = Connection::instance();
        if (!$db->supportsVectors()) {
            return [];
        }

        try {
            $vectors = AI::embeddings()->embed([$query]);
        } catch (AIException $e) {
            Logger::warning('Vector retrieval could not embed the query', ['error' => $e->getMessage()]);
            return [];
        }

        $vector = $vectors[0] ?? null;
        if (!is_array($vector) || $vector === []) {
            return [];
        }

        $literal = self::toVectorLiteral($vector);

        // Only chunks embedded with the same model and width are comparable.
        // Mixing widths would either error or silently compare nonsense, so
        // stale rows from a previous embedding model are excluded rather than
        // quietly degrading results.
        $rows = $db->select(
            'SELECT "_id", "text", "section", "resourceId", "resourceTitle", "language",
                    1 - ("embedding" <=> :vec) AS similarity
             FROM "rag_chunks"
             WHERE "courseId" = :course
               AND "embedding" IS NOT NULL
               AND "embeddingDims" = :dims
             ORDER BY "embedding" <=> :vec2
             LIMIT :lim',
            [
                ':vec'    => $literal,
                ':vec2'   => $literal,
                ':course' => $courseId,
                ':dims'   => count($vector),
                // Over-fetch so the similarity floor has candidates to reject
                // without emptying the result set.
                ':lim'    => max(1, $limit * 3),
            ],
        );

        $out = [];
        foreach ($rows as $row) {
            $similarity = (float) ($row['similarity'] ?? 0);
            if ($similarity < $this->minSimilarity) {
                continue;
            }
            $out[] = [
                'chunkId'       => (string) $row['_id'],
                'text'          => (string) ($row['text'] ?? ''),
                'score'         => round($similarity, 4),
                'section'       => (string) ($row['section'] ?? ''),
                'resourceId'    => (string) ($row['resourceId'] ?? ''),
                'resourceTitle' => (string) ($row['resourceTitle'] ?? ''),
                'language'      => (string) ($row['language'] ?? 'en'),
            ];
        }

        return array_slice($out, 0, max(1, $limit));
    }

    public function mode(): string
    {
        return 'vector';
    }

    /**
     * pgvector's text input format: `[0.1,0.2,...]`.
     *
     * Formatted explicitly rather than via json_encode because PHP's default
     * float serialisation can emit scientific notation (1.0E-5), which
     * pgvector rejects.
     *
     * @param array<int, float> $vector
     */
    public static function toVectorLiteral(array $vector): string
    {
        return '[' . implode(',', array_map(
            static fn($v): string => rtrim(rtrim(sprintf('%.8F', (float) $v), '0'), '.') ?: '0',
            $vector,
        )) . ']';
    }
}
