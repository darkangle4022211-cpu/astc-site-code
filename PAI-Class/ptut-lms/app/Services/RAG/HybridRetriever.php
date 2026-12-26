<?php

declare(strict_types=1);

namespace App\Services\RAG;

/**
 * Fuses BM25 and vector rankings with Reciprocal Rank Fusion.
 *
 * Each retriever fails in a way the other covers:
 *
 *  - **BM25** nails exact terminology — a student quoting "Coffman conditions"
 *    or an Urdu term from the slides — and misses paraphrase entirely.
 *  - **Vectors** handle paraphrase ("how fast is quicksort on average" →
 *    "average-case complexity is O(n log n)") and are weaker on rare literal
 *    tokens, identifiers and numbers, which embeddings tend to smooth away.
 *
 * Fusion is by rank, not by score. BM25 scores are unbounded and
 * corpus-dependent while cosine similarity sits in 0..1, so any attempt to
 * add or average them requires a normalisation constant that is wrong as soon
 * as the corpus changes. RRF only needs the ordering, which is exactly the
 * part both retrievers agree on the meaning of.
 *
 *     score(d) = Σ  1 / (k + rank_i(d))
 *
 * k=60 is the value from the original RRF paper and is the usual default: it
 * damps the influence of top-1 enough that a single retriever cannot dominate,
 * while still rewarding agreement between the two.
 */
final class HybridRetriever implements RetrievalProvider
{
    private const K = 60;

    public function __construct(
        private readonly RetrievalProvider $lexical = new LexicalRetriever(),
        private readonly RetrievalProvider $vector = new VectorRetriever(),
    ) {
    }

    public function retrieve(string $courseId, string $query, int $limit = 6): array
    {
        // Ask each for more than the caller wants, so fusion has room to
        // reorder rather than just re-labelling one retriever's top-k.
        $depth = max(1, $limit * 2);

        $lexicalHits = $this->lexical->retrieve($courseId, $query, $depth);
        $vectorHits  = $this->vector->retrieve($courseId, $query, $depth);

        // If either side is empty, fusion adds nothing — return the other
        // directly so its own thresholds (BM25's IDF-coverage gate, the
        // vector similarity floor) still decide relevance.
        if ($vectorHits === []) {
            return array_slice($lexicalHits, 0, $limit);
        }
        if ($lexicalHits === []) {
            return array_slice($vectorHits, 0, $limit);
        }

        /** @var array<string, array<string, mixed>> $byId */
        $byId = [];
        /** @var array<string, float> $fused */
        $fused = [];

        foreach ([['lexical', $lexicalHits], ['vector', $vectorHits]] as [$source, $hits]) {
            foreach (array_values($hits) as $rank => $hit) {
                $id = (string) $hit['chunkId'];
                $fused[$id] = ($fused[$id] ?? 0.0) + 1 / (self::K + $rank + 1);

                if (!isset($byId[$id])) {
                    $byId[$id] = $hit;
                    $byId[$id]['sources'] = [];
                }
                // Record which retriever found it, and where it ranked. A chunk
                // both agree on is the strongest signal available, and it is
                // worth being able to see that in the retrieval preview.
                $byId[$id]['sources'][$source] = $rank + 1;
            }
        }

        arsort($fused);

        $out = [];
        foreach (array_keys($fused) as $id) {
            $hit = $byId[$id];
            $hit['score'] = round($fused[$id], 5);
            $hit['agreement'] = count($hit['sources']) > 1;
            $out[] = $hit;
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    public function mode(): string
    {
        return 'hybrid';
    }
}
