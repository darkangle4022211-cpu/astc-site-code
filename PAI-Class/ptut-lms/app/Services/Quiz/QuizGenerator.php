<?php

declare(strict_types=1);

namespace App\Services\Quiz;

use App\Core\Database;
use App\Core\Logger;
use App\Services\AI\AI;
use App\Services\AI\AIException;
use App\Services\RAG\Indexer;
use RuntimeException;

/**
 * Generates candidate quiz questions ("suggestion chips") from a subject's
 * indexed course material.
 *
 * The teacher-facing flow is: upload documents -> open the quiz builder ->
 * click the chips worth keeping. So the job here is not to produce a finished
 * quiz, it is to produce a *shortlist worth skimming*. Two consequences:
 *
 * - Questions must come from material actually uploaded to this subject.
 *   A plausible-looking question about something not in the syllabus wastes
 *   the teacher's attention and, worse, could reach students.
 * - Coverage beats depth. Sampling the top-K chunks for one query would
 *   generate six questions about the same paragraph. Chunks are instead
 *   sampled spread across documents and sections.
 */
final class QuizGenerator
{
    public const TYPE_MCQ        = 'mcq';
    public const TYPE_TRUE_FALSE = 'true_false';
    public const TYPE_SHORT      = 'short_answer';

    /** Seconds suggested per question type, before difficulty adjustment. */
    private const BASE_SECONDS = [
        self::TYPE_MCQ        => 45,
        self::TYPE_TRUE_FALSE => 25,
        self::TYPE_SHORT      => 120,
    ];

    public function __construct(
        private readonly Indexer $indexer = new Indexer(),
    ) {
    }

    /**
     * Produce candidate questions for a subject.
     *
     * @param array{
     *     count?: int,
     *     types?: array<int, string>,
     *     difficulty?: string,
     *     topic?: string,
     *     resourceId?: string
     * } $options
     *
     * @return array<int, array<string, mixed>>
     */
    public function generate(string $courseId, array $options = []): array
    {
        $count      = max(1, min(20, (int) ($options['count'] ?? 8)));
        $types      = $this->validTypes($options['types'] ?? [self::TYPE_MCQ]);
        $difficulty = in_array($options['difficulty'] ?? 'mixed', ['easy', 'medium', 'hard', 'mixed'], true)
            ? (string) ($options['difficulty'] ?? 'mixed')
            : 'mixed';

        if (!$this->indexer->courseHasIndex($courseId)) {
            throw new RuntimeException(
                'No course material has been indexed for this subject yet. Upload lecture '
                . 'notes, slides or PDFs under Resources first — questions are generated only '
                . 'from documents you have uploaded.',
            );
        }

        if (!AI::chatAvailable()) {
            throw new RuntimeException('The AI service is not configured, so questions cannot be generated.');
        }

        $passages = $this->samplePassages($courseId, $count, $options);
        if ($passages === []) {
            throw new RuntimeException('Could not find enough indexed material to build questions from.');
        }

        /*
         * Generate one batch per language rather than one batch for the whole
         * subject.
         *
         * Handing a model a corpus containing both English and Urdu passages
         * and asking it to match each question to its own passage's language
         * does not work reliably at the 8B size. Observed failures: script
         * mixing inside a single sentence ("کون سی سcheduling ٹیکنیک"), and
         * Roman Urdu generated from English sources ("TCP kya hai?"). Both
         * produce questions a lecturer cannot use.
         *
         * The language of every chunk is already known — the indexer stores it
         * — so the ambiguity is ours to remove, not the model's to resolve.
         * Each call now sees passages in exactly one language and is told which
         * language to write in, which makes the outcome deterministic. The
         * extra request only happens when a subject genuinely has material in
         * both languages.
         */
        $groups = $this->groupByLanguage($passages);
        $quota  = $this->allocateQuota($groups, $count);

        $questions = [];
        foreach ($groups as $language => $groupPassages) {
            $want = $quota[$language] ?? 0;
            if ($want < 1) {
                continue;
            }

            // Ask for more than we need. Models routinely return fewer
            // questions than requested, and validation drops anything
            // malformed or duplicated on top of that — without headroom a
            // request for 6 reliably yields 3.
            $ask = (int) ceil($want * 1.6) + 1;

            try {
                $raw = AI::chat()->chat(
                    [
                        ['role' => 'system', 'content' => $this->systemPrompt($language)],
                        ['role' => 'user',   'content' => $this->userPrompt($groupPassages, $ask, $types, $difficulty, $language)],
                    ],
                    // Low temperature: we want faithful questions, not creative ones.
                    ['temperature' => 0.35, 'json' => true, 'maxTokens' => 3000],
                );
            } catch (AIException $e) {
                Logger::error('Quiz generation failed', [
                    'courseId' => $courseId,
                    'language' => $language,
                    'error'    => $e->getMessage(),
                ]);
                // One language failing should not lose the other's questions.
                continue;
            }

            // Trim each language back to its allocated share so the extra
            // headroom above does not skew the mix towards one language.
            foreach (array_slice($this->parse($raw, $groupPassages), 0, $want) as $question) {
                $question['language'] = $language;
                $questions[] = $question;
            }
        }

        if ($questions === []) {
            throw new RuntimeException('The AI returned no usable questions. Try again, or narrow the topic.');
        }

        return array_slice($questions, 0, $count);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Pick chunks spread across the subject's documents.
     *
     * Sampling matters more than it looks. Taking the highest-scoring chunks
     * for a single query clusters every question on one topic; taking the
     * first N chunks biases towards whichever document was uploaded first.
     * Round-robin across documents, then spread within each, gives a set that
     * reflects the syllabus.
     *
     * @param array<string, mixed> $options
     * @return array<int, array<string, mixed>>
     */
    private function samplePassages(string $courseId, int $count, array $options): array
    {
        $filter = ['courseId' => $courseId];
        if (!empty($options['resourceId'])) {
            $filter['resourceId'] = (string) $options['resourceId'];
        }

        // Ask for more context than questions — the model writes better
        // questions when a passage has enough substance behind it.
        $target = min(14, max(6, $count + 4));

        // Topic narrowing uses retrieval; otherwise sample the whole subject.
        if (!empty($options['topic'])) {
            $hits = \App\Services\RAG\RetrieverFactory::make()
                ->retrieve($courseId, (string) $options['topic'], $target);
            if ($hits !== []) {
                return array_map(static fn(array $h): array => [
                    'text'          => $h['text'],
                    'resourceTitle' => $h['resourceTitle'],
                    'section'       => $h['section'],
                    'resourceId'    => $h['resourceId'],
                    'language'      => $h['language'] ?? 'en',
                    '_id'           => $h['chunkId'],
                ], $hits);
            }
        }

        $chunks = Database::instance()->find('rag_chunks', $filter, [
            'sort'       => ['resourceId' => 1, 'ordinal' => 1],
            'limit'      => 400,
            'projection' => [
                'text' => 1, 'resourceTitle' => 1, 'section' => 1,
                'resourceId' => 1, 'length' => 1, 'language' => 1,
            ],
        ]);

        if ($chunks === []) {
            return [];
        }

        // Drop chunks too thin to support a question (slide titles, headers).
        $chunks = array_values(array_filter(
            $chunks,
            static fn(array $c): bool => (int) ($c['length'] ?? 0) >= 25,
        )) ?: $chunks;

        // Group by document, then interleave so every document contributes.
        $byResource = [];
        foreach ($chunks as $chunk) {
            $byResource[(string) ($chunk['resourceId'] ?? '')][] = $chunk;
        }

        $picked = [];
        $round = 0;
        while (count($picked) < $target) {
            $addedThisRound = false;
            foreach ($byResource as $list) {
                // Spread within a document rather than taking consecutive chunks.
                $stride = max(1, (int) floor(count($list) / max(1, ceil($target / count($byResource)))));
                $index  = $round * $stride;
                if ($index < count($list)) {
                    $picked[] = $list[$index];
                    $addedThisRound = true;
                    if (count($picked) >= $target) {
                        break;
                    }
                }
            }
            if (!$addedThisRound) {
                break;
            }
            $round++;
        }

        return $picked;
    }

    /**
     * Split sampled passages by the language the indexer detected.
     *
     * @param array<int, array<string, mixed>> $passages
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function groupByLanguage(array $passages): array
    {
        $tokenizer = new \App\Services\RAG\Tokenizer();
        $groups = [];

        foreach ($passages as $passage) {
            // Prefer the stored label; fall back to detecting from the text
            // when a passage arrived via the retriever without one.
            $language = (string) ($passage['language'] ?? '');
            if ($language === '') {
                $language = $tokenizer->detectLanguage((string) ($passage['text'] ?? ''));
            }
            $groups[$language][] = $passage;
        }

        // Largest group first, so the dominant language gets its quota
        // allocated before rounding eats into it.
        uasort($groups, static fn(array $a, array $b): int => count($b) <=> count($a));

        return $groups;
    }

    /**
     * Divide the requested question count across languages in proportion to
     * how much material each one has, guaranteeing at least one question to
     * every language present so a minority language is never silently dropped.
     *
     * @param array<string, array<int, array<string, mixed>>> $groups
     * @return array<string, int>
     */
    private function allocateQuota(array $groups, int $count): array
    {
        if (count($groups) === 1) {
            return [array_key_first($groups) => $count];
        }

        $totalPassages = array_sum(array_map('count', $groups));
        $quota = [];
        $assigned = 0;

        foreach ($groups as $language => $passages) {
            $share = max(1, (int) floor(($count * count($passages)) / max(1, $totalPassages)));
            $quota[$language] = $share;
            $assigned += $share;
        }

        // Hand any rounding remainder to the language with the most material.
        if ($assigned < $count) {
            $quota[array_key_first($quota)] += $count - $assigned;
        }

        return $quota;
    }

    private function systemPrompt(string $language = 'en'): string
    {
        $languageRule = $language === 'ur'
            ? "- Write EVERY question, option and explanation in Urdu, using Urdu script.\n"
                . "  Do NOT write Urdu in Latin letters (no \"kya hai\", no \"karta hai\").\n"
                . "  Established technical terms may remain in English (TCP, stack, CPU),\n"
                . "  but every other word must be in Urdu script."
            : "- Write EVERY question, option and explanation in English.\n"
                . "  Do NOT use Urdu script, and do NOT use romanised Urdu.";

        return $this->basePrompt() . "\n\nLANGUAGE REQUIREMENT:\n" . $languageRule;
    }

    private function basePrompt(): string
    {
        return <<<'PROMPT'
        You write exam questions for a university lecturer, from that lecturer's
        own course material.

        Absolute rules:
        - Every question must be answerable purely from the supplied passages.
          Never use outside knowledge, and never invent facts, figures or
          definitions that are not in the text.
        - Record which passage number each question came from.
        - Do not write questions about document formatting, page numbers, slide
          titles, or the structure of the material itself. Ask about the subject.
        - Distractors in a multiple-choice question must be plausible and clearly
          wrong to someone who studied the passage — not absurd, not synonyms of
          the correct answer, and never "all of the above".
        - Exactly one option is correct.
        - Vary what you ask about. Do not produce several questions on the same
          sentence.

        Return ONLY a JSON object of this exact shape:

        {
          "questions": [
            {
              "type": "mcq" | "true_false" | "short_answer",
              "question": "the question text",
              "options": ["A", "B", "C", "D"],
              "correctIndex": 0,
              "correctAnswer": "for short_answer and true_false only",
              "explanation": "why the answer is correct, citing the passage",
              "sourcePassage": 1,
              "difficulty": "easy" | "medium" | "hard",
              "topic": "short topic label"
            }
          ]
        }

        For "true_false", use options ["True", "False"].
        For "short_answer", omit options and give the expected answer in
        "correctAnswer".
        PROMPT;
    }

    /**
     * @param array<int, array<string, mixed>> $passages
     * @param array<int, string> $types
     */
    private function userPrompt(array $passages, int $count, array $types, string $difficulty, string $language = 'en'): string
    {
        $blocks = [];
        foreach ($passages as $i => $p) {
            $n = $i + 1;
            $title = (string) ($p['resourceTitle'] ?? 'Document');
            $section = (string) ($p['section'] ?? '');
            $label = $section !== '' ? "{$title} — {$section}" : $title;
            $blocks[] = "[{$n}] {$label}\n\"\"\"\n" . trim((string) $p['text']) . "\n\"\"\"";
        }

        $typeList = implode(', ', $types);
        $difficultyLine = $difficulty === 'mixed'
            ? 'Mix easy, medium and hard questions.'
            : "Target {$difficulty} difficulty.";

        $languageLine = $language === 'ur'
            ? 'All of this material is in Urdu. Write every question in Urdu script.'
            : 'All of this material is in English. Write every question in English.';

        return "=== COURSE MATERIAL ===\n\n"
            . implode("\n\n", $blocks)
            . "\n\n=== END COURSE MATERIAL ===\n\n"
            . "Write exactly {$count} questions.\n"
            . "Allowed question types: {$typeList}.\n"
            . "{$difficultyLine}\n"
            . "{$languageLine}\n"
            . "Spread the questions across different passages.";
    }

    /**
     * Validate and normalise the model's JSON.
     *
     * Everything here is defensive on purpose: this output is about to be
     * shown to a lecturer as a ready-to-use question, and a malformed
     * correctIndex would silently mark students wrong on a correct answer.
     *
     * @param array<int, array<string, mixed>> $passages
     * @return array<int, array<string, mixed>>
     */
    private function parse(string $raw, array $passages): array
    {
        $decoded = json_decode($raw, true);

        // Models occasionally wrap JSON in prose or a code fence despite
        // json mode; recover the object rather than discarding the work.
        if (!is_array($decoded) && preg_match('/\{.*\}/s', $raw, $m)) {
            $decoded = json_decode($m[0], true);
        }
        if (!is_array($decoded)) {
            Logger::warning('Quiz generator returned unparseable JSON', ['sample' => mb_substr($raw, 0, 200)]);
            return [];
        }

        $rows = $decoded['questions'] ?? (array_is_list($decoded) ? $decoded : []);
        if (!is_array($rows)) {
            return [];
        }

        $out  = [];
        $seen = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $question = trim((string) ($row['question'] ?? ''));
            if ($question === '' || mb_strlen($question) < 8) {
                continue;
            }

            // Deduplicate near-identical questions.
            $fingerprint = preg_replace('/[^a-z0-9\x{0600}-\x{06FF}]+/u', '', mb_strtolower($question));
            if ($fingerprint === null || isset($seen[$fingerprint])) {
                continue;
            }
            $seen[$fingerprint] = true;

            $type = (string) ($row['type'] ?? self::TYPE_MCQ);
            if (!in_array($type, [self::TYPE_MCQ, self::TYPE_TRUE_FALSE, self::TYPE_SHORT], true)) {
                $type = self::TYPE_MCQ;
            }

            $parsed = match ($type) {
                self::TYPE_TRUE_FALSE => $this->parseTrueFalse($row),
                self::TYPE_SHORT      => $this->parseShortAnswer($row),
                default               => $this->parseMcq($row),
            };
            if ($parsed === null) {
                continue;
            }

            $difficulty = in_array($row['difficulty'] ?? '', ['easy', 'medium', 'hard'], true)
                ? (string) $row['difficulty']
                : 'medium';

            // Map the cited passage back to the real document, so the teacher
            // can see provenance and we can prove the question is grounded.
            $sourceIndex = max(1, (int) ($row['sourcePassage'] ?? 1)) - 1;
            $source = $passages[$sourceIndex] ?? null;

            $out[] = array_merge($parsed, [
                'type'          => $type,
                'question'      => $question,
                'explanation'   => trim((string) ($row['explanation'] ?? '')),
                'difficulty'    => $difficulty,
                'topic'         => trim((string) ($row['topic'] ?? '')),
                'suggestedTime' => $this->suggestSeconds($type, $difficulty, $question),
                'source'        => [
                    'resourceId'    => (string) ($source['resourceId'] ?? ''),
                    'resourceTitle' => (string) ($source['resourceTitle'] ?? ''),
                    'section'       => (string) ($source['section'] ?? ''),
                    'excerpt'       => mb_strimwidth(trim((string) ($source['text'] ?? '')), 0, 220, '…'),
                ],
            ]);
        }

        return $out;
    }

    /** @param array<string, mixed> $row @return array<string, mixed>|null */
    private function parseMcq(array $row): ?array
    {
        $options = $row['options'] ?? [];
        if (!is_array($options)) {
            return null;
        }

        $options = array_values(array_filter(
            array_map(static fn($o): string => trim((string) $o), $options),
            static fn(string $o): bool => $o !== '',
        ));

        // Fewer than three options is not a usable multiple-choice question.
        if (count($options) < 3) {
            return null;
        }
        $options = array_slice($options, 0, 6);

        $correct = (int) ($row['correctIndex'] ?? -1);
        if ($correct < 0 || $correct >= count($options)) {
            // Some models return the answer text instead of its index.
            $answer = trim((string) ($row['correctAnswer'] ?? ''));
            $found  = $answer !== '' ? array_search($answer, $options, true) : false;
            if ($found === false) {
                return null;   // Unusable: we cannot know what is correct.
            }
            $correct = (int) $found;
        }

        return ['options' => $options, 'correctIndex' => $correct, 'correctAnswer' => $options[$correct]];
    }

    /** @param array<string, mixed> $row @return array<string, mixed>|null */
    private function parseTrueFalse(array $row): ?array
    {
        $options = ['True', 'False'];
        $raw = $row['correctAnswer'] ?? $row['correctIndex'] ?? null;

        $correct = match (true) {
            is_bool($raw)                          => $raw ? 0 : 1,
            is_int($raw)                           => ($raw === 0 || $raw === 1) ? $raw : null,
            is_string($raw) && $raw !== ''         => str_starts_with(mb_strtolower(trim($raw)), 't') ? 0 : 1,
            default                                => null,
        };

        if ($correct === null) {
            return null;
        }

        return ['options' => $options, 'correctIndex' => $correct, 'correctAnswer' => $options[$correct]];
    }

    /** @param array<string, mixed> $row @return array<string, mixed>|null */
    private function parseShortAnswer(array $row): ?array
    {
        $answer = trim((string) ($row['correctAnswer'] ?? ''));
        if ($answer === '') {
            return null;
        }
        return ['options' => [], 'correctIndex' => null, 'correctAnswer' => $answer];
    }

    /**
     * Suggest a per-question time limit.
     *
     * The brief asks the AI to suggest limits. Rather than have the model
     * guess a number (they are wildly inconsistent at this), derive it from
     * type and difficulty and adjust for reading load — a long question stem
     * costs reading time before any thinking happens. The teacher can always
     * override it in the builder.
     */
    private function suggestSeconds(string $type, string $difficulty, string $question): int
    {
        $seconds = self::BASE_SECONDS[$type] ?? 45;

        $seconds = (int) round($seconds * match ($difficulty) {
            'easy' => 0.8,
            'hard' => 1.5,
            default => 1.0,
        });

        // ~3.5 words/second silent reading, applied past a short stem.
        $words = str_word_count($question) ?: (int) (mb_strlen($question) / 5);
        if ($words > 25) {
            $seconds += (int) ceil(($words - 25) / 3.5);
        }

        // Keep within limits a student would recognise as reasonable.
        return max(15, min(300, $seconds));
    }

    /**
     * @param array<int, string> $types
     * @return array<int, string>
     */
    private function validTypes(array $types): array
    {
        $allowed = [self::TYPE_MCQ, self::TYPE_TRUE_FALSE, self::TYPE_SHORT];
        $clean = array_values(array_intersect($types, $allowed));
        return $clean !== [] ? $clean : [self::TYPE_MCQ];
    }
}
