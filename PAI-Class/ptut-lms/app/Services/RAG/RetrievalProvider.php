<?php

declare(strict_types=1);

namespace App\Services\RAG;

/**
 * Contract for retrieving passages relevant to a question.
 *
 * The whole point of the interface is that the deployment currently has no
 * embedding backend (Groq serves chat models only), so v1 retrieves lexically.
 * When an embedding provider is configured later, a vector implementation —
 * or a hybrid that fuses both rankings — drops in behind this same contract
 * and no caller changes.
 */
interface RetrievalProvider
{
    /**
     * Find the passages most relevant to a query within one subject.
     *
     * Scoping by course is mandatory, not optional: the product promise is a
     * chatbot answering strictly from *this* subject's material. A retriever
     * that could reach across courses would let a CS101 question be answered
     * from a Cyber Security slide deck.
     *
     * @return array<int, array{
     *     chunkId: string,
     *     text: string,
     *     score: float,
     *     section: string,
     *     resourceId: string,
     *     resourceTitle: string,
     *     language: string
     * }> Ordered by descending score.
     */
    public function retrieve(string $courseId, string $query, int $limit = 6): array;

    /** Identifier for logging and for telling the user which mode answered. */
    public function mode(): string;
}
