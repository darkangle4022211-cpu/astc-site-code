<?php

declare(strict_types=1);

namespace App\Services\RAG;

use App\Core\Database;

/**
 * BM25 ranking over the chunk index.
 *
 * Implemented in PHP rather than delegating to MongoDB's $text operator for a
 * concrete reason: MongoDB's text index supports 15 European languages and
 * Urdu is not one of them — the server rejects `default_language: "urdu"`
 * outright. The only alternative it offers, `"none"`, disables stemming and
 * stop-word removal for English as well, and does nothing about the Unicode
 * variant problem that Tokenizer solves.
 *
 * Doing the scoring here means one ranking function that treats both
 * languages correctly, no MongoDB Enterprise licence, and full control over
 * the formula. It also means this class becomes the lexical half of hybrid
 * retrieval once vectors arrive, rather than being thrown away.
 *
 * BM25 over the classic TF-IDF because it saturates term frequency — a chunk
 * repeating "algorithm" twenty times should not outrank a chunk that actually
 * answers the question — and normalises for chunk length.
 */
final class LexicalRetriever implements RetrievalProvider
{
    /** Term-frequency saturation. 1.2 is the standard default. */
    private const K1 = 1.2;

    /** Length-normalisation strength. 0.75 is the standard default. */
    private const B = 0.75;

    /**
     * Minimum share of a query's information content a chunk must actually
     * contain before it is considered a match at all.
     *
     * This exists because raw BM25 will happily return a passage that shares
     * one incidental word with the question. Asking "explain the Krebs cycle"
     * against a computer-science corpus matches an operating-systems note
     * reading "processes wait on each other in a cycle" — the term genuinely
     * occurs, so BM25 scores it, and the student gets a confidently wrong
     * passage about deadlocks.
     *
     * A flat score cutoff cannot separate those cases, because BM25 scores are
     * unnormalised and corpus-dependent. Weighting by IDF can: "krebs" is a
     * rare, high-information term and it is entirely absent from the corpus,
     * so the query's matched information share collapses, while a legitimate
     * question like "what causes a deadlock" keeps most of its share.
     */
    private const MIN_IDF_COVERAGE = 0.3;

    public function __construct(
        private readonly Tokenizer $tokenizer = new Tokenizer(),
        private readonly float $minScore = 0.0,
        private readonly float $minCoverage = self::MIN_IDF_COVERAGE,
    ) {
    }

    public function retrieve(string $courseId, string $query, int $limit = 6): array
    {
        $terms = $this->tokenizer->tokenize($query);
        if ($terms === []) {
            return [];
        }
        $terms = array_values(array_unique($terms));

        $db = Database::instance();

        // Corpus statistics for this subject only — BM25's IDF and length
        // normalisation are both relative to the collection being searched.
        $stats = $db->aggregate('rag_chunks', [
            ['$match'  => ['courseId' => $courseId]],
            ['$group'  => ['_id' => null, 'n' => ['$sum' => 1], 'avgLen' => ['$avg' => '$length']]],
        ]);

        $totalDocs = (int) ($stats[0]['n'] ?? 0);
        $avgLength = (float) ($stats[0]['avgLen'] ?? 0);
        if ($totalDocs === 0 || $avgLength <= 0) {
            return [];   // Nothing indexed for this subject yet.
        }

        // Document frequency per query term. Every chunk containing a term is
        // in the candidate set by definition, so counting within the matched
        // set yields the exact corpus-wide df — no separate pass needed.
        $dfRows = $db->aggregate('rag_chunks', [
            ['$match'   => ['courseId' => $courseId, 'terms' => ['$in' => $terms]]],
            ['$unwind'  => '$terms'],
            ['$match'   => ['terms' => ['$in' => $terms]]],
            ['$group'   => ['_id' => '$terms', 'df' => ['$sum' => 1]]],
        ]);

        $df = [];
        foreach ($dfRows as $row) {
            $df[(string) $row['_id']] = (int) $row['df'];
        }
        if ($df === []) {
            return [];
        }

        $candidates = $db->find(
            'rag_chunks',
            ['courseId' => $courseId, 'terms' => ['$in' => $terms]],
            // Cap the candidate set so a stop-word-ish query can't pull the
            // entire corpus into memory. Ranking still sees plenty.
            ['limit' => 500],
        );

        // Information content of the full query. Terms absent from the corpus
        // still count towards the total — that is precisely how an unanswerable
        // question gets rejected rather than partially matched.
        $idf = [];
        $queryIdfMass = 0.0;
        $maxIdf = $this->idf($totalDocs, 0);
        foreach ($terms as $term) {
            $idf[$term] = isset($df[$term]) ? $this->idf($totalDocs, $df[$term]) : $maxIdf;
            $queryIdfMass += $idf[$term];
        }

        $scored = [];
        foreach ($candidates as $chunk) {
            if ($this->coverage($chunk, $terms, $idf, $queryIdfMass) < $this->minCoverage) {
                continue;
            }

            $score = $this->score($chunk, $terms, $df, $totalDocs, $avgLength);
            if ($score <= $this->minScore) {
                continue;
            }
            $scored[] = [
                'chunkId'       => (string) $chunk['_id'],
                'text'          => (string) ($chunk['text'] ?? ''),
                'score'         => round($score, 4),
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
        return 'lexical';
    }

    /**
     * Standard BM25.
     *
     *   score = Σ IDF(t) · ( tf · (k1+1) ) / ( tf + k1 · (1 - b + b · |D|/avgdl) )
     *
     * @param array<string, mixed> $chunk
     * @param array<int, string>   $terms
     * @param array<string, int>   $df
     */
    private function score(array $chunk, array $terms, array $df, int $totalDocs, float $avgLength): float
    {
        $termFreq = (array) ($chunk['termFreq'] ?? []);
        $length   = max(1, (int) ($chunk['length'] ?? 1));

        $score = 0.0;
        foreach ($terms as $term) {
            $tf = (float) ($termFreq[$term] ?? 0);
            if ($tf <= 0) {
                continue;
            }

            $docFreq = $df[$term] ?? 0;
            if ($docFreq <= 0) {
                continue;
            }

            $norm = 1 - self::B + self::B * ($length / $avgLength);
            $score += $this->idf($totalDocs, $docFreq) * (($tf * (self::K1 + 1)) / ($tf + self::K1 * $norm));
        }

        return $score;
    }

    /**
     * Probabilistic IDF with +1 smoothing, which keeps the value positive even
     * for a term appearing in every document. A df of 0 (term absent from the
     * corpus entirely) yields the maximum, which is what makes the coverage
     * gate work.
     */
    private function idf(int $totalDocs, int $docFreq): float
    {
        return log(1 + (($totalDocs - $docFreq + 0.5) / ($docFreq + 0.5)));
    }

    /**
     * Share of the query's total information content present in this chunk.
     *
     * @param array<string, mixed> $chunk
     * @param array<int, string>   $terms
     * @param array<string, float> $idf
     */
    private function coverage(array $chunk, array $terms, array $idf, float $queryIdfMass): float
    {
        if ($queryIdfMass <= 0) {
            return 0.0;
        }

        $termFreq = (array) ($chunk['termFreq'] ?? []);
        $matched = 0.0;
        foreach ($terms as $term) {
            if (($termFreq[$term] ?? 0) > 0) {
                $matched += $idf[$term] ?? 0.0;
            }
        }

        return $matched / $queryIdfMass;
    }
}
