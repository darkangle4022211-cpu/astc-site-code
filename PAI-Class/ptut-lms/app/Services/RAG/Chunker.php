<?php

declare(strict_types=1);

namespace App\Services\RAG;

/**
 * Splits extracted document text into retrievable chunks.
 *
 * Two design choices worth stating, because they drive answer quality more
 * than any other knob in the pipeline:
 *
 * 1. Structure beats fixed windows. A PowerPoint slide or a PDF page is a
 *    coherent unit that an author deliberately bounded. Cutting blindly every
 *    512 tokens splits a definition from its example and produces chunks that
 *    retrieve well but read as fragments when handed to the model. So small
 *    sections stay whole, and only oversized ones get windowed.
 *
 * 2. Overlap exists to protect answers that straddle a boundary. Without it,
 *    a definition ending one chunk and its worked example starting the next
 *    can never both be retrieved. RULE.MD specifies 512 tokens with 50
 *    overlap and that default is honoured here.
 *
 * Token counts are approximated from word counts (~1.3 tokens per word for
 * English prose). Exact BPE counting would need the model's tokenizer, which
 * is not available server-side in PHP — and for sizing chunks, close enough
 * is genuinely close enough.
 */
final class Chunker
{
    private const TOKENS_PER_WORD = 1.3;

    public function __construct(
        private readonly Tokenizer $tokenizer = new Tokenizer(),
        private readonly int $targetTokens = 512,
        private readonly int $overlapTokens = 50,
        /** Sections shorter than this merge with their neighbour rather than
         *  becoming a chunk too small to carry context on its own. */
        private readonly int $minTokens = 40,
    ) {
    }

    /**
     * @param array<int, array{label: string, text: string}> $sections
     * @return array<int, array{
     *     text: string,
     *     ordinal: int,
     *     section: string,
     *     language: string,
     *     wordCount: int,
     *     approxTokens: int
     * }>
     */
    public function chunk(array $sections): array
    {
        $chunks = [];
        $pending = null;   // A short section waiting to merge forward.

        foreach ($sections as $section) {
            $text = trim($section['text'] ?? '');
            if ($text === '') {
                continue;
            }
            $label = $section['label'] ?? 'Document';

            // Roll a too-small section into the one that follows, so we don't
            // emit a chunk that is just a slide title.
            if ($pending !== null) {
                $text  = $pending['text'] . "\n\n" . $text;
                $label = $pending['label'] . ' – ' . $label;
                $pending = null;
            }

            if ($this->approxTokens($text) < $this->minTokens) {
                $pending = ['text' => $text, 'label' => $label];
                continue;
            }

            foreach ($this->splitSection($text) as $piece) {
                $chunks[] = $this->makeChunk($piece, $label, count($chunks));
            }
        }

        // Whatever is left over still belongs in the index.
        if ($pending !== null) {
            $chunks[] = $this->makeChunk($pending['text'], $pending['label'], count($chunks));
        }

        return $chunks;
    }

    /**
     * Window an oversized section, breaking on sentence boundaries.
     *
     * @return array<int, string>
     */
    private function splitSection(string $text): array
    {
        if ($this->approxTokens($text) <= $this->targetTokens) {
            return [$text];
        }

        $sentences = $this->splitSentences($text);
        $targetWords  = (int) ($this->targetTokens / self::TOKENS_PER_WORD);
        $overlapWords = (int) ($this->overlapTokens / self::TOKENS_PER_WORD);

        $pieces  = [];
        $current = [];
        $words   = 0;

        foreach ($sentences as $sentence) {
            $sentenceWords = $this->wordCount($sentence);

            // A single sentence longer than the window (common in slide text
            // with no punctuation) must be hard-split or it would blow past
            // the target and produce one enormous chunk.
            if ($sentenceWords > $targetWords) {
                if ($current !== []) {
                    $pieces[] = implode(' ', $current);
                    $current = [];
                    $words = 0;
                }
                foreach ($this->hardSplit($sentence, $targetWords) as $slice) {
                    $pieces[] = $slice;
                }
                continue;
            }

            if ($words + $sentenceWords > $targetWords && $current !== []) {
                $pieces[] = implode(' ', $current);
                // Carry the tail of this chunk into the next one as overlap.
                $current = $this->tailWords($current, $overlapWords);
                $words   = $this->wordCount(implode(' ', $current));
            }

            $current[] = $sentence;
            $words += $sentenceWords;
        }

        if ($current !== []) {
            $piece = trim(implode(' ', $current));
            // Don't emit a trailing chunk that is nothing but overlap.
            if ($piece !== '' && (count($pieces) === 0 || $this->wordCount($piece) > $overlapWords)) {
                $pieces[] = $piece;
            }
        }

        return $pieces;
    }

    /**
     * Sentence splitting that tolerates both scripts.
     *
     * Urdu ends sentences with the danda (۔ U+06D4), not a full stop, so
     * splitting on "." alone would treat an entire Urdu paragraph as one
     * sentence and defeat the boundary logic above.
     *
     * @return array<int, string>
     */
    private function splitSentences(string $text): array
    {
        $parts = preg_split(
            '/(?<=[.!?۔؟])\s+|\n+/u',
            $text,
            -1,
            PREG_SPLIT_NO_EMPTY,
        ) ?: [$text];

        return array_values(array_filter(array_map('trim', $parts), static fn(string $s): bool => $s !== ''));
    }

    /** @return array<int, string> */
    private function hardSplit(string $sentence, int $maxWords): array
    {
        $words = preg_split('/\s+/u', $sentence, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];
        foreach (array_chunk($words, max(1, $maxWords)) as $group) {
            $out[] = implode(' ', $group);
        }
        return $out;
    }

    /**
     * Take whole trailing sentences totalling roughly $overlapWords.
     *
     * @param array<int, string> $sentences
     * @return array<int, string>
     */
    private function tailWords(array $sentences, int $overlapWords): array
    {
        if ($overlapWords <= 0) {
            return [];
        }
        $tail = [];
        $count = 0;
        foreach (array_reverse($sentences) as $sentence) {
            $tail[] = $sentence;
            $count += $this->wordCount($sentence);
            if ($count >= $overlapWords) {
                break;
            }
        }
        return array_reverse($tail);
    }

    /**
     * @return array{text: string, ordinal: int, section: string, language: string, wordCount: int, approxTokens: int}
     */
    private function makeChunk(string $text, string $section, int $ordinal): array
    {
        $text = trim($text);
        return [
            'text'         => $text,
            'ordinal'      => $ordinal,
            'section'      => $section,
            'language'     => $this->tokenizer->detectLanguage($text),
            'wordCount'    => $this->wordCount($text),
            'approxTokens' => $this->approxTokens($text),
        ];
    }

    private function wordCount(string $text): int
    {
        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    private function approxTokens(string $text): int
    {
        return (int) ceil($this->wordCount($text) * self::TOKENS_PER_WORD);
    }
}
