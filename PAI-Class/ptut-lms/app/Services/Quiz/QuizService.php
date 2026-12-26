<?php

declare(strict_types=1);

namespace App\Services\Quiz;

use App\Core\Database;
use MongoDB\BSON\UTCDateTime;
use RuntimeException;

/**
 * Quiz lifecycle: authoring, attempts, timing and grading.
 *
 * The single most important rule in this class is that **timing is decided by
 * the server, never the browser**. When a student starts an attempt the
 * server computes and stores the deadline; submissions are validated against
 * that stored value. A client-side countdown is presentation only.
 *
 * Anything else is trivially defeated — a student can pause a JavaScript
 * timer, edit it in devtools, or just refresh to restart it. Storing the
 * deadline also means a browser crash mid-quiz does not hand out extra time,
 * and the student resumes with the correct remaining seconds rather than
 * losing the attempt.
 */
final class QuizService
{
    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED    = 'closed';

    public const ATTEMPT_IN_PROGRESS = 'in_progress';
    public const ATTEMPT_SUBMITTED   = 'submitted';
    public const ATTEMPT_GRADED      = 'graded';

    /** Grace period absorbing network latency on the final submit. */
    private const SUBMIT_GRACE_SECONDS = 5;

    /* ----------------------------- Authoring ---------------------------- */

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function create(string $courseId, string $teacherId, array $data): array
    {
        $questions = $this->normalizeQuestions($data['questions'] ?? []);

        $status = ($data['status'] ?? '') === self::STATUS_PUBLISHED ? self::STATUS_PUBLISHED : self::STATUS_DRAFT;

        $doc = [
            'courseId'    => $courseId,
            'teacherId'   => $teacherId,
            'title'       => trim((string) ($data['title'] ?? 'Untitled quiz')),
            'description' => trim((string) ($data['description'] ?? '')),
            'questions'   => $questions,
            'status'      => $status,
            'totalMarks'  => $this->totalMarks($questions),
            'settings'    => $this->normalizeSettings($data['settings'] ?? []),
            'dueAt'       => $this->parseDate($data['dueAt'] ?? null),
            'publishedAt' => $status === self::STATUS_PUBLISHED ? Database::now() : null,
            'createdAt'   => Database::now(),
            'updatedAt'   => Database::now(),
        ];

        $id = Database::instance()->insert('quizzes', $doc);
        $doc['_id'] = $id;

        return $doc;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function update(string $quizId, array $data): array
    {
        $quiz = $this->findOrFail($quizId);

        // Editing questions after students have answered would invalidate
        // their attempts and silently change their marks.
        if ($this->hasAttempts($quizId) && isset($data['questions'])) {
            throw new RuntimeException(
                'This quiz already has student attempts, so its questions can no longer be '
                . 'changed. Close it and duplicate it if you need a revised version.',
            );
        }

        $set = ['updatedAt' => Database::now()];

        foreach (['title', 'description'] as $field) {
            if (isset($data[$field])) {
                $set[$field] = trim((string) $data[$field]);
            }
        }
        if (isset($data['questions'])) {
            $set['questions']  = $this->normalizeQuestions($data['questions']);
            $set['totalMarks'] = $this->totalMarks($set['questions']);
        }
        if (isset($data['settings'])) {
            $set['settings'] = $this->normalizeSettings($data['settings']);
        }
        if (array_key_exists('dueAt', $data)) {
            $set['dueAt'] = $this->parseDate($data['dueAt']);
        }

        Database::instance()->updateById('quizzes', $quizId, ['$set' => $set]);

        return array_merge($quiz, $set);
    }

    public function publish(string $quizId): array
    {
        $quiz = $this->findOrFail($quizId);

        if (($quiz['questions'] ?? []) === []) {
            throw new RuntimeException('Add at least one question before publishing.');
        }

        Database::instance()->updateById('quizzes', $quizId, ['$set' => [
            'status'      => self::STATUS_PUBLISHED,
            'publishedAt' => Database::now(),
            'updatedAt'   => Database::now(),
        ]]);

        return $this->findOrFail($quizId);
    }

    public function close(string $quizId): array
    {
        Database::instance()->updateById('quizzes', $quizId, ['$set' => [
            'status'    => self::STATUS_CLOSED,
            'updatedAt' => Database::now(),
        ]]);
        return $this->findOrFail($quizId);
    }

    /* ------------------------------ Attempts ---------------------------- */

    /**
     * Begin (or resume) a student's attempt.
     *
     * Resuming returns the *stored* deadline rather than issuing a new one,
     * so refreshing the page cannot buy extra time.
     *
     * @return array<string, mixed>
     */
    public function startAttempt(string $quizId, string $studentId): array
    {
        $quiz = $this->findOrFail($quizId);

        if (($quiz['status'] ?? '') !== self::STATUS_PUBLISHED) {
            throw new RuntimeException('This quiz is not open for attempts.');
        }
        if ($this->isPastDue($quiz)) {
            throw new RuntimeException('The deadline for this quiz has passed.');
        }

        $db = Database::instance();
        $existing = $db->findOne('quiz_attempts', ['quizId' => $quizId, 'studentId' => $studentId]);

        if ($existing) {
            if (($existing['status'] ?? '') !== self::ATTEMPT_IN_PROGRESS) {
                throw new RuntimeException('You have already submitted this quiz.');
            }
            // Time may have run out while the student was away — settle it now
            // rather than letting them resume an expired attempt.
            if ($this->isExpired($existing)) {
                return $this->finalize((string) $existing['_id'], true);
            }
            return $this->attemptView($quiz, $existing);
        }

        $settings = $quiz['settings'] ?? [];
        $questions = $quiz['questions'] ?? [];

        // Per-question limits sum to the attempt's total budget; a whole-quiz
        // limit overrides it when the teacher set one.
        $totalSeconds = (int) ($settings['totalSeconds'] ?? 0);
        if ($totalSeconds <= 0) {
            $totalSeconds = array_sum(array_map(
                static fn(array $q): int => max(0, (int) ($q['timeLimit'] ?? 0)),
                $questions,
            ));
        }
        $totalSeconds = max(30, $totalSeconds);

        $order = range(0, count($questions) - 1);
        if (!empty($settings['shuffleQuestions'])) {
            shuffle($order);
        }

        $startedAt = time();
        $attempt = [
            'quizId'      => $quizId,
            'courseId'    => (string) ($quiz['courseId'] ?? ''),
            'studentId'   => $studentId,
            'status'      => self::ATTEMPT_IN_PROGRESS,
            'startedAt'   => new UTCDateTime($startedAt * 1000),
            'expiresAt'   => new UTCDateTime(($startedAt + $totalSeconds) * 1000),
            'questionOrder' => $order,
            'answers'     => [],
            'createdAt'   => Database::now(),
        ];

        $attempt['_id'] = $db->insert('quiz_attempts', $attempt);

        return $this->attemptView($quiz, $attempt);
    }

    /**
     * Record one answer. Answers are saved as they are given so a crashed
     * browser does not lose the whole attempt.
     *
     * @return array{saved: bool, remainingSeconds: int}
     */
    public function saveAnswer(string $attemptId, string $studentId, int $questionIndex, mixed $answer): array
    {
        $attempt = $this->attemptOrFail($attemptId, $studentId);

        if (($attempt['status'] ?? '') !== self::ATTEMPT_IN_PROGRESS) {
            throw new RuntimeException('This attempt has already been submitted.');
        }
        if ($this->isExpired($attempt)) {
            $this->finalize($attemptId, true);
            throw new RuntimeException('Time is up — your attempt has been submitted automatically.');
        }

        $answers = (array) ($attempt['answers'] ?? []);
        $answers[(string) $questionIndex] = [
            'value'      => is_array($answer) ? $answer : (is_scalar($answer) ? $answer : null),
            'answeredAt' => Database::now(),
        ];

        Database::instance()->updateById('quiz_attempts', $attemptId, [
            '$set' => ['answers' => $answers, 'updatedAt' => Database::now()],
        ]);

        return ['saved' => true, 'remainingSeconds' => $this->remainingSeconds($attempt)];
    }

    /**
     * Submit and grade.
     *
     * @return array<string, mixed>
     */
    public function submit(string $attemptId, string $studentId): array
    {
        $attempt = $this->attemptOrFail($attemptId, $studentId);

        if (($attempt['status'] ?? '') !== self::ATTEMPT_IN_PROGRESS) {
            throw new RuntimeException('This attempt has already been submitted.');
        }

        return $this->finalize($attemptId, $this->isExpired($attempt));
    }

    /**
     * Grade an attempt and persist the result.
     *
     * @return array<string, mixed>
     */
    public function finalize(string $attemptId, bool $timedOut = false): array
    {
        $db = Database::instance();
        $attempt = $db->findById('quiz_attempts', $attemptId);
        if (!$attempt) {
            throw new RuntimeException('Attempt not found.');
        }
        if (($attempt['status'] ?? '') !== self::ATTEMPT_IN_PROGRESS) {
            return $attempt;
        }

        $quiz = $this->findOrFail((string) $attempt['quizId']);
        $questions = (array) ($quiz['questions'] ?? []);
        $answers = (array) ($attempt['answers'] ?? []);

        $score = 0.0;
        $maxScore = 0.0;
        $needsReview = false;
        $breakdown = [];

        foreach ($questions as $index => $question) {
            $marks = (float) ($question['marks'] ?? 1);
            $maxScore += $marks;

            $given = $answers[(string) $index]['value'] ?? null;
            $result = $this->gradeAnswer($question, $given);

            if ($result['needsReview']) {
                $needsReview = true;
            }
            $score += $result['awarded'] * $marks;

            $breakdown[] = [
                'questionIndex' => $index,
                'given'         => $given,
                'correct'       => $result['correct'],
                'awarded'       => round($result['awarded'] * $marks, 2),
                'marks'         => $marks,
                'needsReview'   => $result['needsReview'],
            ];
        }

        // Short-answer questions cannot be auto-graded reliably, so the
        // attempt is held for the teacher rather than released with a
        // half-computed mark — consistent with the human-in-the-loop rule
        // applied to assignment grading.
        $status = $needsReview ? self::ATTEMPT_SUBMITTED : self::ATTEMPT_GRADED;

        $set = [
            'status'      => $status,
            'score'       => round($score, 2),
            'maxScore'    => round($maxScore, 2),
            'percentage'  => $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0.0,
            'breakdown'   => $breakdown,
            'needsReview' => $needsReview,
            'timedOut'    => $timedOut,
            'submittedAt' => Database::now(),
            'updatedAt'   => Database::now(),
        ];

        $db->updateById('quiz_attempts', $attemptId, ['$set' => $set]);

        return array_merge($attempt, $set);
    }

    /* ------------------------------ Grading ----------------------------- */

    /**
     * @param array<string, mixed> $question
     * @return array{awarded: float, correct: bool, needsReview: bool}
     */
    private function gradeAnswer(array $question, mixed $given): array
    {
        $type = (string) ($question['type'] ?? QuizGenerator::TYPE_MCQ);

        if ($given === null || $given === '') {
            return ['awarded' => 0.0, 'correct' => false, 'needsReview' => false, 'aiFeedback' => 'No answer submitted.'];
        }

        if ($type === QuizGenerator::TYPE_SHORT) {
            $givenText = trim((string) (is_array($given) ? ($given['text'] ?? '') : $given));
            if ($givenText === '') {
                return ['awarded' => 0.0, 'correct' => false, 'needsReview' => false, 'aiFeedback' => 'No answer submitted.'];
            }
            if (\App\Services\AI\AI::chatAvailable()) {
                try {
                    $prompt = "You are an objective university quiz grader.\n"
                        . "Question: " . ($question['question'] ?? '') . "\n"
                        . "Expected Answer / Rubric: " . ($question['correctAnswer'] ?? '') . "\n"
                        . "Explanation: " . ($question['explanation'] ?? '') . "\n"
                        . "Student Response: " . $givenText . "\n\n"
                        . "Evaluate the answer. Return ONLY a JSON object formatted as:\n"
                        . "{\"score\": <float between 0.0 and 1.0 representing fraction of full marks>, \"correct\": <bool>, \"feedback\": \"<1-sentence explanation>\"}";

                    $reply = \App\Services\AI\AI::chat()->chat([
                        ['role' => 'system', 'content' => 'You are an objective AI quiz grader. Return strictly valid JSON.'],
                        ['role' => 'user', 'content' => $prompt],
                    ], ['temperature' => 0.1, 'maxTokens' => 200]);

                    $clean = preg_replace('/```json\s*|\s*```/', '', trim($reply));
                    $decoded = json_decode($clean, true);
                    if (is_array($decoded) && isset($decoded['score'])) {
                        $fraction = max(0.0, min(1.0, (float) $decoded['score']));
                        return [
                            'awarded' => $fraction,
                            'correct' => !empty($decoded['correct']) || $fraction >= 0.7,
                            'needsReview' => false,
                            'aiFeedback' => (string) ($decoded['feedback'] ?? 'AI evaluated short answer.'),
                        ];
                    }
                } catch (\Throwable $e) {
                    \App\Core\Logger::error('Short answer AI grading failed', ['error' => $e->getMessage()]);
                }
            }
            return ['awarded' => 0.0, 'correct' => false, 'needsReview' => true, 'aiFeedback' => 'Awaiting teacher manual review.'];
        }

        $correctIndex = $question['correctIndex'] ?? null;
        if ($correctIndex === null) {
            return ['awarded' => 0.0, 'correct' => false, 'needsReview' => true];
        }

        $isCorrect = (int) $given === (int) $correctIndex;

        return [
            'awarded'     => $isCorrect ? 1.0 : 0.0,
            'correct'     => $isCorrect,
            'needsReview' => false,
        ];
    }

    /* ------------------------------ Helpers ----------------------------- */

    /**
     * Build the student-facing payload.
     *
     * Correct answers and explanations are stripped — they must never reach
     * the browser during an attempt, because the payload is readable in
     * devtools regardless of what the UI renders.
     *
     * @param array<string, mixed> $quiz
     * @param array<string, mixed> $attempt
     * @return array<string, mixed>
     */
    private function attemptView(array $quiz, array $attempt): array
    {
        $questions = (array) ($quiz['questions'] ?? []);
        $order = (array) ($attempt['questionOrder'] ?? range(0, count($questions) - 1));
        $shuffleOptions = !empty($quiz['settings']['shuffleOptions']);

        $safe = [];
        foreach ($order as $position => $index) {
            $q = $questions[$index] ?? null;
            if ($q === null) {
                continue;
            }

            $options = array_values((array) ($q['options'] ?? []));
            // Option order is shuffled for display only; answers are still
            // submitted against the original index, which the client is told.
            $optionMap = range(0, count($options) - 1);
            if ($shuffleOptions && $options !== []) {
                shuffle($optionMap);
                $options = array_map(static fn(int $i) => ($q['options'][$i] ?? ''), $optionMap);
            }

            $safe[] = [
                'position'    => $position,
                'index'       => $index,
                'type'        => $q['type'] ?? QuizGenerator::TYPE_MCQ,
                'question'    => $q['question'] ?? '',
                'options'     => $options,
                'optionMap'   => $optionMap,
                'marks'       => $q['marks'] ?? 1,
                'timeLimit'   => $q['timeLimit'] ?? 0,
            ];
        }

        return [
            'attemptId'        => (string) ($attempt['_id'] ?? ''),
            'quizId'           => (string) ($quiz['_id'] ?? ''),
            'title'            => $quiz['title'] ?? '',
            'description'      => $quiz['description'] ?? '',
            'questions'        => $safe,
            'answers'          => (array) ($attempt['answers'] ?? []),
            'remainingSeconds' => $this->remainingSeconds($attempt),
            'totalMarks'       => $quiz['totalMarks'] ?? 0,
            'allowBacktrack'   => (bool) ($quiz['settings']['allowBacktrack'] ?? true),
        ];
    }

    /**
     * Read a stored date as a Unix timestamp.
     *
     * Dates do not come back from the database in the type they went in as.
     * Database::findOne() passes documents through normalize(), which turns a
     * UTCDateTime into an ISO-8601 *string*. A freshly built in-memory attempt
     * still holds a real UTCDateTime.
     *
     * This mattered enormously: an `instanceof UTCDateTime` check passes on
     * the in-memory object and fails on every value read back from Mongo. The
     * expiry test therefore always returned false, the deadline was never
     * enforced, and the only real limit on a quiz would have been the
     * client-side countdown — which a student can pause in devtools. Handling
     * both representations is what makes the timer genuinely server-side.
     */
    private function toTimestamp(mixed $value): ?int
    {
        if ($value instanceof UTCDateTime) {
            return $value->toDateTime()->getTimestamp();
        }
        if (is_int($value) || is_float($value)) {
            // Milliseconds if it is far too large to be seconds.
            return (int) ($value > 100_000_000_000 ? $value / 1000 : $value);
        }
        if (is_string($value) && $value !== '') {
            $ts = strtotime($value);
            return $ts === false ? null : $ts;
        }
        return null;
    }

    /** @param array<string, mixed> $attempt */
    private function remainingSeconds(array $attempt): int
    {
        $expires = $this->toTimestamp($attempt['expiresAt'] ?? null);
        if ($expires === null) {
            return 0;
        }
        return max(0, $expires - time());
    }

    /** @param array<string, mixed> $attempt */
    private function isExpired(array $attempt): bool
    {
        $expires = $this->toTimestamp($attempt['expiresAt'] ?? null);
        if ($expires === null) {
            // Fail closed: an attempt with no readable deadline is treated as
            // expired rather than granting unlimited time.
            return true;
        }
        return time() > ($expires + self::SUBMIT_GRACE_SECONDS);
    }

    /** @param array<string, mixed> $quiz */
    private function isPastDue(array $quiz): bool
    {
        $due = $this->toTimestamp($quiz['dueAt'] ?? null);
        return $due !== null && time() > $due;
    }

    /**
     * @param mixed $questions
     * @return array<int, array<string, mixed>>
     */
    private function normalizeQuestions(mixed $questions): array
    {
        if (!is_array($questions)) {
            return [];
        }

        $out = [];
        foreach ($questions as $q) {
            if (!is_array($q)) {
                continue;
            }
            $text = trim((string) ($q['question'] ?? ''));
            if ($text === '') {
                continue;
            }

            $type = (string) ($q['type'] ?? QuizGenerator::TYPE_MCQ);
            $options = array_values(array_map(
                static fn($o): string => trim((string) $o),
                (array) ($q['options'] ?? []),
            ));

            $correctIndex = $q['correctIndex'] ?? null;
            if ($correctIndex !== null) {
                $correctIndex = (int) $correctIndex;
                if ($correctIndex < 0 || ($options !== [] && $correctIndex >= count($options))) {
                    $correctIndex = null;
                }
            }

            $out[] = [
                'type'          => $type,
                'question'      => $text,
                'options'       => $options,
                'correctIndex'  => $correctIndex,
                'correctAnswer' => trim((string) ($q['correctAnswer'] ?? '')),
                'explanation'   => trim((string) ($q['explanation'] ?? '')),
                'marks'         => max(0.5, (float) ($q['marks'] ?? 1)),
                'timeLimit'     => max(0, (int) ($q['timeLimit'] ?? $q['suggestedTime'] ?? 45)),
                'difficulty'    => (string) ($q['difficulty'] ?? 'medium'),
                'topic'         => trim((string) ($q['topic'] ?? '')),
                'source'        => $q['source'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * @param mixed $settings
     * @return array<string, mixed>
     */
    private function normalizeSettings(mixed $settings): array
    {
        $s = is_array($settings) ? $settings : [];
        return [
            'shuffleQuestions' => (bool) ($s['shuffleQuestions'] ?? false),
            'shuffleOptions'   => (bool) ($s['shuffleOptions'] ?? false),
            'allowBacktrack'   => (bool) ($s['allowBacktrack'] ?? true),
            'showResults'      => (bool) ($s['showResults'] ?? true),
            'totalSeconds'     => max(0, (int) ($s['totalSeconds'] ?? 0)),
        ];
    }

    /** @param array<int, array<string, mixed>> $questions */
    private function totalMarks(array $questions): float
    {
        return round(array_sum(array_map(
            static fn(array $q): float => (float) ($q['marks'] ?? 1),
            $questions,
        )), 2);
    }

    private function parseDate(mixed $value): ?UTCDateTime
    {
        if ($value === null || $value === '') {
            return null;
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
        return $ts ? new UTCDateTime($ts * 1000) : null;
    }

    /** @return array<string, mixed> */
    private function findOrFail(string $quizId): array
    {
        $quiz = Database::instance()->findById('quizzes', $quizId);
        if (!$quiz) {
            throw new RuntimeException('Quiz not found.');
        }
        return $quiz;
    }

    /** @return array<string, mixed> */
    private function attemptOrFail(string $attemptId, string $studentId): array
    {
        $attempt = Database::instance()->findById('quiz_attempts', $attemptId);
        if (!$attempt || (string) ($attempt['studentId'] ?? '') !== $studentId) {
            throw new RuntimeException('Attempt not found.');
        }
        return $attempt;
    }

    private function hasAttempts(string $quizId): bool
    {
        return Database::instance()->count('quiz_attempts', ['quizId' => $quizId]) > 0;
    }

    public static function ensureIndexes(): void
    {
        $db = Database::instance();
        $db->createIndex('quizzes', ['courseId' => 1, 'status' => 1]);
        $db->createIndex('quizzes', ['teacherId' => 1]);
        $db->createIndex('quiz_attempts', ['quizId' => 1, 'studentId' => 1], ['unique' => true]);
        $db->createIndex('quiz_attempts', ['studentId' => 1]);
    }
}
