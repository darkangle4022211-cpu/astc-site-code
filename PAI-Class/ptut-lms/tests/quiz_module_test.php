<?php
/**
 * End-to-end test for the AI quiz builder and student attempt flow.
 *
 * Usage:  php tests/quiz_module_test.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Quiz\QuizGenerator;
use App\Services\Quiz\QuizService;
use App\Services\RAG\Indexer;
use MongoDB\BSON\UTCDateTime;

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  [%s] %-56s %s\n", $ok ? 'PASS' : 'FAIL', $label, $detail);
}

$COURSE  = 'test-course-quiz';
$TEACHER = 'teacher-1';
$STUDENT = 'student-1';
$FIX     = __DIR__ . '/fixtures';

$db = Database::instance();
$db->delete('rag_chunks', ['courseId' => $COURSE]);
$db->delete('rag_documents', ['courseId' => $COURSE]);
$db->delete('quizzes', ['courseId' => $COURSE]);
$db->delete('quiz_attempts', ['courseId' => $COURSE]);
Indexer::ensureIndexes();
QuizService::ensureIndexes();

echo "\n=== Quiz module test ===\n\n";

/* 1. Generation requires indexed material ------------------------------ */
echo "1. Guard rails\n";
$generator = new QuizGenerator();
try {
    $generator->generate($COURSE);
    check('refuses when nothing indexed', false, 'no exception');
} catch (Throwable $e) {
    check('refuses when nothing indexed', str_contains($e->getMessage(), 'Upload lecture'));
}

// Index source material.
$indexer = new Indexer();
$indexer->indexResource($COURSE, 'q-os', "{$FIX}/operating_systems.pdf", 'Operating Systems Lecture', 'pdf');
$indexer->indexResource($COURSE, 'q-algo', "{$FIX}/algorithms_en.txt", 'Sorting Algorithms', 'txt');
$indexer->indexResource($COURSE, 'q-net', "{$FIX}/networks.pptx", 'Computer Networks Slides', 'pptx');
check('material indexed', $indexer->courseStats($COURSE)['chunks'] > 0, json_encode($indexer->courseStats($COURSE)));

/* 2. AI generates suggestion chips ------------------------------------- */
echo "\n2. AI suggestion chips (live model)\n";
$started = microtime(true);
try {
    $suggestions = $generator->generate($COURSE, ['count' => 6, 'types' => ['mcq', 'true_false'], 'difficulty' => 'mixed']);
    $ms = (int) ((microtime(true) - $started) * 1000);
    check('generated questions', count($suggestions) > 0, count($suggestions) . " questions in {$ms}ms");
} catch (Throwable $e) {
    check('generated questions', false, $e->getMessage());
    $suggestions = [];
}

if ($suggestions !== []) {
    $validStructure = true;
    $grounded = 0;
    foreach ($suggestions as $q) {
        if (($q['type'] ?? '') === 'mcq') {
            $ok = is_array($q['options'] ?? null)
                && count($q['options']) >= 3
                && is_int($q['correctIndex'] ?? null)
                && $q['correctIndex'] >= 0
                && $q['correctIndex'] < count($q['options']);
            $validStructure = $validStructure && $ok;
        }
        if (($q['source']['resourceTitle'] ?? '') !== '') {
            $grounded++;
        }
    }
    check('every MCQ has a valid correct index', $validStructure);
    check('questions carry provenance', $grounded === count($suggestions), "{$grounded}/" . count($suggestions));

    $times = array_map(static fn(array $q): int => (int) $q['suggestedTime'], $suggestions);
    check('per-question time limits suggested', min($times) >= 15 && max($times) <= 300, 'range ' . min($times) . '-' . max($times) . 's');

    $topics = array_unique(array_map(static fn(array $q): string => (string) ($q['source']['resourceTitle'] ?? ''), $suggestions));
    check('questions spread across documents', count($topics) > 1, count($topics) . ' documents covered');

    echo "\n  --- sample chips ---\n";
    foreach (array_slice($suggestions, 0, 3) as $i => $q) {
        printf("  %d. [%s/%s, %ds] %s\n", $i + 1, $q['type'], $q['difficulty'], $q['suggestedTime'],
            mb_strimwidth($q['question'], 0, 88, '…'));
        if (($q['options'] ?? []) !== []) {
            foreach ($q['options'] as $oi => $opt) {
                printf("        %s %s\n", $oi === $q['correctIndex'] ? '✓' : ' ', mb_strimwidth((string) $opt, 0, 70, '…'));
            }
        }
        printf("        source: %s\n", $q['source']['resourceTitle'] ?? '-');
    }
    echo "\n";
}

/* 3. Authoring ---------------------------------------------------------- */
echo "3. Authoring\n";
$service = new QuizService();

// Fall back to fixed questions if the model was unavailable, so the rest of
// the flow is still exercised deterministically.
$questions = $suggestions !== [] ? array_slice($suggestions, 0, 3) : [
    ['type' => 'mcq', 'question' => 'Worst case of quicksort?', 'options' => ['O(n)', 'O(n log n)', 'O(n^2)'], 'correctIndex' => 2, 'marks' => 2, 'timeLimit' => 45],
    ['type' => 'mcq', 'question' => 'Which guarantees O(n log n)?', 'options' => ['Bubble sort', 'Merge sort', 'Quicksort'], 'correctIndex' => 1, 'marks' => 2, 'timeLimit' => 45],
    ['type' => 'true_false', 'question' => 'UDP guarantees delivery.', 'options' => ['True', 'False'], 'correctIndex' => 1, 'marks' => 1, 'timeLimit' => 25],
];

$quiz = $service->create($COURSE, $TEACHER, [
    'title'     => 'Week 3 Concept Check',
    'questions' => $questions,
    'settings'  => ['shuffleQuestions' => false, 'allowBacktrack' => true],
]);
$quizId = (string) $quiz['_id'];
check('quiz created as draft', $quiz['status'] === QuizService::STATUS_DRAFT);
check('total marks computed', $quiz['totalMarks'] > 0, (string) $quiz['totalMarks']);

try {
    $service->startAttempt($quizId, $STUDENT);
    check('draft quiz cannot be attempted', false, 'no exception');
} catch (Throwable $e) {
    check('draft quiz cannot be attempted', str_contains($e->getMessage(), 'not open'));
}

$quiz = $service->publish($quizId);
check('quiz published', $quiz['status'] === QuizService::STATUS_PUBLISHED);

/* 4. Student attempt — answer leakage ---------------------------------- */
echo "\n4. Student attempt\n";
$attempt = $service->startAttempt($quizId, $STUDENT);
$attemptId = $attempt['attemptId'];
check('attempt started', $attemptId !== '');
check('server issued a deadline', $attempt['remainingSeconds'] > 0, "{$attempt['remainingSeconds']}s remaining");

// The payload reaches the browser, so it must not contain the answers.
$payload = json_encode($attempt);
$leaks = [];
foreach (['correctIndex', 'correctAnswer', 'explanation'] as $field) {
    if (str_contains((string) $payload, $field)) {
        $leaks[] = $field;
    }
}
check('correct answers NOT sent to the browser', $leaks === [], $leaks === [] ? 'clean' : 'LEAKED: ' . implode(', ', $leaks));
check('questions delivered', count($attempt['questions']) === count($questions), count($attempt['questions']) . ' questions');

/* 5. Answering and grading --------------------------------------------- */
echo "\n5. Answering and grading\n";
$stored = $db->findById('quizzes', $quizId);
$correctIndexes = array_map(static fn(array $q) => $q['correctIndex'], (array) $stored['questions']);

// Answer the first correctly, the rest incorrectly.
foreach ($correctIndexes as $i => $correct) {
    $optionCount = count($stored['questions'][$i]['options'] ?? []) ?: 2;
    $answer = $i === 0 ? $correct : ($correct + 1) % $optionCount;
    $service->saveAnswer($attemptId, $STUDENT, $i, $answer);
}
check('answers saved incrementally', count((array) $db->findById('quiz_attempts', $attemptId)['answers']) === count($correctIndexes));

$result = $service->submit($attemptId, $STUDENT);
$expectedScore = (float) ($stored['questions'][0]['marks'] ?? 1);
check('auto-graded on submit', in_array($result['status'], [QuizService::ATTEMPT_GRADED, QuizService::ATTEMPT_SUBMITTED], true), $result['status']);
check('score reflects one correct answer', abs($result['score'] - $expectedScore) < 0.01, "{$result['score']}/{$result['maxScore']}");
check('breakdown returned per question', count($result['breakdown']) === count($correctIndexes));

try {
    $service->submit($attemptId, $STUDENT);
    check('double submission blocked', false, 'no exception');
} catch (Throwable $e) {
    check('double submission blocked', str_contains($e->getMessage(), 'already been submitted'));
}

/* 6. Server-authoritative timer ---------------------------------------- */
echo "\n6. Timer is server-authoritative\n";
$db->delete('quiz_attempts', ['quizId' => $quizId, 'studentId' => 'student-2']);
$a2 = $service->startAttempt($quizId, 'student-2');

// Simulate the clock running out while the student was away. A client-side
// timer could simply be paused; the stored deadline cannot.
$db->updateById('quiz_attempts', $a2['attemptId'], ['$set' => [
    'expiresAt' => new UTCDateTime((time() - 60) * 1000),
]]);

try {
    $service->saveAnswer($a2['attemptId'], 'student-2', 0, 0);
    check('expired attempt rejects new answers', false, 'answer accepted after expiry');
} catch (Throwable $e) {
    check('expired attempt rejects new answers', str_contains($e->getMessage(), 'Time is up'));
}
$after = $db->findById('quiz_attempts', $a2['attemptId']);
check('expired attempt auto-submitted', ($after['status'] ?? '') !== QuizService::ATTEMPT_IN_PROGRESS, (string) ($after['status'] ?? ''));
check('recorded as timed out', ($after['timedOut'] ?? false) === true);

// Resuming must not reissue a fresh deadline.
$db->delete('quiz_attempts', ['quizId' => $quizId, 'studentId' => 'student-3']);
$a3 = $service->startAttempt($quizId, 'student-3');
$first = $a3['remainingSeconds'];
sleep(2);
$resumed = $service->startAttempt($quizId, 'student-3');
check('resuming does not reset the clock', $resumed['remainingSeconds'] < $first, "{$first}s -> {$resumed['remainingSeconds']}s");

/* 7. Editing after attempts -------------------------------------------- */
echo "\n7. Integrity of a live quiz\n";
try {
    $service->update($quizId, ['questions' => $questions]);
    check('cannot edit questions once attempted', false, 'edit allowed');
} catch (Throwable $e) {
    check('cannot edit questions once attempted', str_contains($e->getMessage(), 'no longer be changed'));
}
$renamed = $service->update($quizId, ['title' => 'Week 3 Concept Check (revised)']);
check('metadata still editable', $renamed['title'] === 'Week 3 Concept Check (revised)');

/* 8. Short answer routes to human review ------------------------------- */
echo "\n8. Short answer goes to a human\n";
$saQuiz = $service->create($COURSE, $TEACHER, [
    'title' => 'Short answer check',
    'questions' => [
        ['type' => 'short_answer', 'question' => 'Define a deadlock in your own words.', 'correctAnswer' => 'circular wait', 'marks' => 5, 'timeLimit' => 120],
    ],
]);
$service->publish((string) $saQuiz['_id']);
$sa = $service->startAttempt((string) $saQuiz['_id'], $STUDENT);
$service->saveAnswer($sa['attemptId'], $STUDENT, 0, 'When processes wait on each other in a cycle.');
$saResult = $service->submit($sa['attemptId'], $STUDENT);
check('held for review, not auto-marked zero', $saResult['needsReview'] === true);
check('status is submitted not graded', $saResult['status'] === QuizService::ATTEMPT_SUBMITTED, $saResult['status']);

/* Cleanup --------------------------------------------------------------- */
foreach (['rag_chunks', 'rag_documents', 'quizzes', 'quiz_attempts'] as $c) {
    $db->delete($c, ['courseId' => $COURSE]);
}
$db->delete('quiz_attempts', ['quizId' => $quizId]);

echo "\n=== {$pass} passed, {$fail} failed ===\n\n";
exit($fail === 0 ? 0 : 1);
