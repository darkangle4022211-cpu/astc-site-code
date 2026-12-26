<?php

declare(strict_types=1);

namespace App\Services\RAG;

use App\Core\Database;
use App\Core\Logger;
use Throwable;

/**
 * Turns an uploaded course document into retrievable, scored chunks.
 *
 * Pipeline:  extract text -> split into chunks -> tokenise -> store
 *
 * Indexing state is tracked per document in `rag_documents` so the teacher's
 * Resources screen can show real progress and, crucially, real failures. A
 * scanned PDF that yields no text must surface as "needs OCR" rather than
 * quietly indexing nothing — otherwise the subject chatbot appears to work
 * while knowing nothing about half the syllabus, which is worse than an
 * obvious error.
 */
final class Indexer
{
    public const STATUS_PENDING    = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_INDEXED    = 'indexed';
    public const STATUS_FAILED     = 'failed';

    public function __construct(
        private readonly TextExtractor $extractor = new TextExtractor(),
        private readonly Tokenizer $tokenizer = new Tokenizer(),
        private readonly ?Chunker $chunker = null,
    ) {
    }

    /**
     * Index (or re-index) a single course resource.
     *
     * @return array{status: string, chunks: int, words: int, error?: string, language?: string}
     */
    public function indexResource(
        string $courseId,
        string $resourceId,
        string $filePath,
        string $title,
        ?string $extension = null,
    ): array {
        $this->upsertDocument($courseId, $resourceId, $title, self::STATUS_PROCESSING);

        try {
            $extracted = $this->extractor->extract($filePath, $extension);

            $chunker = $this->chunker ?? new Chunker(
                tokenizer:      $this->tokenizer,
                targetTokens:   (int) config('ai.rag.chunkTokens', 512),
                overlapTokens:  (int) config('ai.rag.chunkOverlap', 50),
            );

            $chunks = $chunker->chunk($extracted['sections']);
            if ($chunks === []) {
                throw new \RuntimeException('Document produced no indexable text.');
            }

            // Replace rather than append, so re-uploading a corrected file
            // does not leave the old version's chunks in the index competing
            // with the new ones.
            $this->purgeChunks($resourceId);

            $docs = [];
            $totalWords = 0;
            foreach ($chunks as $chunk) {
                $tokens = $this->tokenizer->tokenize($chunk['text']);
                if ($tokens === []) {
                    continue;   // e.g. a chunk of pure punctuation or page numbers.
                }

                $termFreq = array_count_values($tokens);
                $totalWords += $chunk['wordCount'];

                $docs[] = [
                    'courseId'      => $courseId,
                    'resourceId'    => $resourceId,
                    'resourceTitle' => $title,
                    'ordinal'       => $chunk['ordinal'],
                    'section'       => $chunk['section'],
                    'language'      => $chunk['language'],
                    'text'          => $chunk['text'],
                    // Indexed array for candidate matching...
                    'terms'         => array_keys($termFreq),
                    // ...and the frequency map BM25 scores against.
                    'termFreq'      => $termFreq,
                    'length'        => count($tokens),
                    'createdAt'     => Database::now(),
                ];
            }

            if ($docs === []) {
                throw new \RuntimeException('Document produced no indexable terms.');
            }

            // Embed for semantic retrieval when a provider is configured.
            // Failure here must not lose the document: BM25 still works, so a
            // rate-limited embedding call degrades search rather than the
            // upload.
            $docs = $this->attachEmbeddings($docs);

            Database::instance()->insertMany('rag_chunks', $docs);

            $language = $this->dominantLanguage($docs);

            $this->upsertDocument($courseId, $resourceId, $title, self::STATUS_INDEXED, [
                'chunkCount' => count($docs),
                'wordCount'  => $totalWords,
                'language'   => $language,
                'meta'       => $extracted['meta'],
                'error'      => null,
                'indexedAt'  => Database::now(),
            ]);

            Logger::info('RAG document indexed', [
                'courseId'   => $courseId,
                'resourceId' => $resourceId,
                'chunks'     => count($docs),
            ]);

            return [
                'status'   => self::STATUS_INDEXED,
                'chunks'   => count($docs),
                'words'    => $totalWords,
                'language' => $language,
            ];
        } catch (Throwable $e) {
            // Keep the operator-facing message; it is written to be actionable
            // ("install poppler-utils", "this PDF needs OCR").
            $this->upsertDocument($courseId, $resourceId, $title, self::STATUS_FAILED, [
                'error' => $e->getMessage(),
            ]);

            Logger::error('RAG indexing failed', [
                'courseId'   => $courseId,
                'resourceId' => $resourceId,
                'error'      => $e->getMessage(),
            ]);

            return ['status' => self::STATUS_FAILED, 'chunks' => 0, 'words' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Add a normalised embedding to each chunk.
     *
     * Stored pre-normalised so retrieval is a dot product rather than a full
     * cosine per chunk. The dimension is recorded alongside, because changing
     * embedding model changes the width and mixing widths silently produces
     * meaningless scores.
     *
     * @param array<int, array<string, mixed>> $docs
     * @return array<int, array<string, mixed>>
     */
    private function attachEmbeddings(array $docs): array
    {
        if (!\App\Services\AI\AI::embeddingsAvailable()) {
            return $docs;
        }

        try {
            $provider = \App\Services\AI\AI::embeddings();
            $vectors = $provider->embed(array_map(
                static fn(array $d): string => (string) $d['text'],
                $docs,
            ));

            foreach ($docs as $i => $doc) {
                $vector = $vectors[$i] ?? null;
                if (!is_array($vector) || $vector === []) {
                    continue;
                }
                $docs[$i]['embedding']      = MongoVectorRetriever::normalize($vector);
                $docs[$i]['embeddingDims']  = count($vector);
                $docs[$i]['embeddingModel'] = $provider->model();
            }
        } catch (\Throwable $e) {
            // Keep the document indexed lexically rather than failing the upload.
            Logger::warning('Embedding failed; chunks indexed lexically only', [
                'error' => $e->getMessage(),
            ]);
        }

        return $docs;
    }

    /** Drop a resource from the index when the teacher deletes it. */
    public function removeResource(string $resourceId): int
    {
        $db = Database::instance();
        $removed = $db->delete('rag_chunks', ['resourceId' => $resourceId]);
        $db->delete('rag_documents', ['resourceId' => $resourceId]);
        return $removed;
    }

    /**
     * Indexing state for every document in a subject, for the teacher's
     * Resources view and the student's "what can this bot see" panel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function documentsForCourse(string $courseId): array
    {
        return Database::instance()->find(
            'rag_documents',
            ['courseId' => $courseId],
            ['sort' => ['updatedAt' => -1]],
        );
    }

    /**
     * Whether a subject has anything indexed at all — drives the empty state
     * on the subject chatbot.
     */
    public function courseHasIndex(string $courseId): bool
    {
        return Database::instance()->count('rag_chunks', ['courseId' => $courseId]) > 0;
    }

    /** @return array{chunks: int, documents: int, words: int} */
    public function courseStats(string $courseId): array
    {
        $db = Database::instance();
        $rows = $db->aggregate('rag_documents', [
            ['$match' => ['courseId' => $courseId, 'status' => self::STATUS_INDEXED]],
            ['$group' => ['_id' => null, 'docs' => ['$sum' => 1], 'words' => ['$sum' => '$wordCount']]],
        ]);

        return [
            'chunks'    => $db->count('rag_chunks', ['courseId' => $courseId]),
            'documents' => (int) ($rows[0]['docs'] ?? 0),
            'words'     => (int) ($rows[0]['words'] ?? 0),
        ];
    }

    /** Ensure the indexes this pipeline depends on exist. Safe to re-run. */
    public static function ensureIndexes(): void
    {
        $db = Database::instance();
        // Multikey index driving candidate lookup: filter by subject, then by
        // any matching term.
        $db->createIndex('rag_chunks', ['courseId' => 1, 'terms' => 1]);
        $db->createIndex('rag_chunks', ['resourceId' => 1]);
        $db->createIndex('rag_documents', ['courseId' => 1]);
        $db->createIndex('rag_documents', ['resourceId' => 1], ['unique' => true]);
    }

    /* ------------------------------------------------------------------ */

    private function purgeChunks(string $resourceId): void
    {
        Database::instance()->delete('rag_chunks', ['resourceId' => $resourceId]);
    }

    /** @param array<string, mixed> $extra */
    private function upsertDocument(
        string $courseId,
        string $resourceId,
        string $title,
        string $status,
        array $extra = [],
    ): void {
        $set = array_merge([
            'courseId'  => $courseId,
            'resourceId' => $resourceId,
            'title'     => $title,
            'status'    => $status,
            'updatedAt' => Database::now(),
        ], $extra);

        Database::instance()->update(
            'rag_documents',
            ['resourceId' => $resourceId],
            ['$set' => $set, '$setOnInsert' => ['createdAt' => Database::now()]],
            ['upsert' => true],
        );
    }

    /** @param array<int, array<string, mixed>> $docs */
    private function dominantLanguage(array $docs): string
    {
        $counts = ['en' => 0, 'ur' => 0];
        foreach ($docs as $doc) {
            $lang = (string) ($doc['language'] ?? 'en');
            $counts[$lang] = ($counts[$lang] ?? 0) + 1;
        }
        if ($counts['ur'] > 0 && $counts['en'] > 0) {
            return 'mixed';
        }
        return $counts['ur'] > $counts['en'] ? 'ur' : 'en';
    }
}
