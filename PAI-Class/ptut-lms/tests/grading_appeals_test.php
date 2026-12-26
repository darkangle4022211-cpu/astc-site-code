<?php
/**
 * End-to-end test for AI pre-grading, integrity signals, attendance appeals,
 * the Urgent Action Center and the Executive Copilot.
 *
 * Usage:  php tests/grading_appeals_test.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Attendance\AppealService;
use App\Services\Copilot\ExecutiveCopilot;
use App\Services\Grading\IntegrityChecker;
use App\Services\Grading\PreGrader;

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  [%s] %-54s %s\n", $ok ? 'PASS' : 'FAIL', $label, $detail);
}

$db = Database::instance();

echo "\n=== Grading, integrity, appeals & copilot ===\n";

/* ---------------- Fixtures ---------------- */
$teacher = $db->findOne('users', ['email' => 'ahmed.raza@ptut.edu.pk']);
if (!$teacher) {
    echo "  Seed the database first (php database/seed.php)\n";
    exit(1);
}
$teacherId = (string) $teacher['_id'];

$course = $db->findOne('courses', ['teacherIds' => $teacherId]);
$courseId = (string) $course['_id'];

$enrollments = $db->find('enrollments', ['courseId' => $courseId], ['limit' => 2]);
$studentA = (string) $enrollments[0]['studentId'];
$studentB = (string) ($enrollments[1]['studentId'] ?? $studentA);

// Clean slate for repeat runs.
$db->delete('assignments', ['title' => 'INTEGRATION TEST Essay']);
$db->delete('attendance_appeals', ['courseId' => $courseId]);

$assignmentId = $db->insert('assignments', [
    'courseId' => $courseId,
    'teacherId' => $teacherId,
    'title' => 'INTEGRATION TEST Essay',
    'description' => 'Explain the difference between TCP and UDP, with examples of when each is appropriate.',
    'rubric' => "Correctness of technical detail (10)\nQuality of examples (5)\nClarity of writing (5)",
    'maxMarks' => 20,
    'deadline' => Database::now(),
    'status' => 'published',
]);

$sharedParagraph = 'TCP is a connection oriented protocol that guarantees delivery and ordering of packets '
    . 'through acknowledgements and retransmission, whereas UDP is connectionless and provides no such '
    . 'guarantee, which makes it faster and more suitable for streaming media and online gaming where '
    . 'occasional packet loss is preferable to delay.';

$subA = $db->insert('submissions', [
    'assignmentId' => $assignmentId, 'studentId' => $studentA, 'courseId' => $courseId,
    'text' => $sharedParagraph . ' In practice a video call uses UDP because a late frame is worthless, '
        . 'while a file download uses TCP because a corrupted byte ruins the file.',
    'submittedAt' => Database::now(), 'status' => 'submitted',
]);

// Deliberately near-identical, to exercise the similarity detector.
$subB = $db->insert('submissions', [
    'assignmentId' => $assignmentId, 'studentId' => $studentB, 'courseId' => $courseId,
    'text' => $sharedParagraph . ' For example video conferencing relies on UDP and file transfer relies on TCP.',
    'submittedAt' => Database::now(), 'status' => 'submitted',
]);

/* ---------------- 1. Integrity ---------------- */
echo "\n1. Integrity signals\n";
$checker = new IntegrityChecker();

$sim = $checker->compareWithPeers($assignmentId, $subA, (string) $db->findById('submissions', $subA)['text']);
check('detects copied passage between students', $sim['topSimilarity'] > 30, "{$sim['topSimilarity']}% top match");
check('names the matching student', ($sim['matches'][0]['studentName'] ?? '') !== '', $sim['matches'][0]['studentName'] ?? '');
check('shows the shared passage as evidence', mb_strlen($sim['matches'][0]['sample'] ?? '') > 40,
    mb_strimwidth($sim['matches'][0]['sample'] ?? '', 0, 46, '…'));

$unique = $checker->compareWithPeers($assignmentId, $subA,
    'Photosynthesis converts light energy into chemical energy stored in glucose. The light dependent '
    . 'reactions occur in the thylakoid membrane and produce ATP and NADPH which the Calvin cycle then '
    . 'consumes to fix carbon dioxide into sugar molecules for the plant to use.');
check('unrelated text is not flagged', $unique['topSimilarity'] < 15, "{$unique['topSimilarity']}%");

// Long enough to actually be scored: the detector needs at least 80 words
// AND 4 sentences before it will say anything, which is the correct guard.
$scorable = 'Furthermore, the transmission control protocol establishes a reliable connection. '
    . 'Moreover, it is important to note that acknowledgements confirm delivery of each segment. '
    . 'Additionally, retransmission handles the loss of any individual segment. '
    . 'In conclusion, the user datagram protocol omits these mechanisms entirely. '
    . 'Overall, this makes the protocol considerably faster for time sensitive applications. '
    . 'It is worth noting that streaming services depend upon this characteristic. '
    . 'Furthermore, online games also depend upon this same characteristic. '
    . 'Additionally, the tradeoff between reliability and latency is fundamental to network design. '
    . 'Moreover, application developers must select the appropriate protocol for their requirements. '
    . 'In summary, neither protocol is universally superior to the other in every situation.';

$ai = $checker->aiTextSignal($scorable);
check('AI-text signal returns a band', in_array($ai['band'], ['low', 'moderate', 'elevated'], true), $ai['band'] . ' (score ' . $ai['score'] . ')');
check('picks up formulaic connectives', count($ai['signals']) > 0, implode(' | ', array_map(static fn(string $s): string => mb_strimwidth($s, 0, 34, '…'), $ai['signals'])));
check('a scored result always carries its caveat', str_contains($ai['caveat'], 'second language') && str_contains($ai['caveat'], 'not evidence'));
check('short text refuses to score', (new IntegrityChecker())->aiTextSignal('Too short.')['band'] === 'insufficient');

/* ---------------- 2. Pre-grading ---------------- */
echo "\n2. AI pre-grading (live model)\n";
$grader = new PreGrader();

try {
    $started = microtime(true);
    $draft = $grader->grade($subA);
    $ms = (int) ((microtime(true) - $started) * 1000);

    check('draft produced', ($draft['status'] ?? '') === PreGrader::STATUS_PENDING, "in {$ms}ms");
    check('mark within bounds', isset($draft['suggested']) && $draft['suggested'] >= 0 && $draft['suggested'] <= 20,
        ($draft['suggested'] ?? '?') . '/20');
    check('feedback written', mb_strlen($draft['feedback'] ?? '') > 20, mb_strimwidth($draft['feedback'] ?? '', 0, 50, '…'));
    check('rubric raises confidence', ($draft['confidence'] ?? '') === 'normal', $draft['confidence'] ?? '');
    check('integrity attached to the draft', isset($draft['integrity']['similarity'], $draft['integrity']['aiText']));

    // The draft must not become a visible grade on its own.
    $stored = $db->findById('submissions', $subA);
    check('NOT released to the student yet', ($stored['marks'] ?? null) === null && ($stored['status'] ?? '') !== 'graded',
        'status=' . ($stored['status'] ?? ''));
} catch (Throwable $e) {
    check('draft produced', false, $e->getMessage());
}

// Without a rubric the grader must say so rather than pretending confidence.
$noRubricId = $db->insert('assignments', [
    'courseId' => $courseId, 'teacherId' => $teacherId, 'title' => 'INTEGRATION TEST Essay',
    'description' => 'Write about networking.', 'maxMarks' => 10,
    'deadline' => Database::now(), 'status' => 'published',
]);
$noRubricSub = $db->insert('submissions', [
    'assignmentId' => $noRubricId, 'studentId' => $studentA, 'courseId' => $courseId,
    'text' => $sharedParagraph, 'submittedAt' => Database::now(), 'status' => 'submitted',
]);
try {
    $d2 = $grader->grade($noRubricSub);
    check('flags low confidence with no rubric', ($d2['confidence'] ?? '') === 'low', $d2['confidence'] ?? '');
    check('explains why confidence is low', str_contains($d2['confidenceNote'] ?? '', 'No rubric'));
} catch (Throwable $e) {
    check('flags low confidence with no rubric', false, $e->getMessage());
}

/* ---------------- 3. Approve & release ---------------- */
echo "\n3. Approve & release (HITL gate)\n";
$queue = $grader->queue($teacherId);
check('submission appears in the queue', count(array_filter($queue, static fn(array $r): bool => $r['_id'] === $subA)) === 1,
    count($queue) . ' in queue');

try {
    $released = $grader->release($subA, $teacherId, 17.5, 'Good grasp of the distinction. Add more on ordering.');
    check('release records the teacher mark', abs($released['marks'] - 17.5) < 0.01, "{$released['marks']}/20");
    check('override is recorded', $released['overridden'] === true);

    $after = $db->findById('submissions', $subA);
    check('now visible to the student', ($after['status'] ?? '') === 'graded' && (float) $after['marks'] === 17.5);
    check('approval is auditable', ($after['preGrade']['status'] ?? '') === PreGrader::STATUS_APPROVED);
    check('student notified', $db->count('notifications', ['userId' => $studentA, 'type' => 'result']) > 0);
} catch (Throwable $e) {
    check('release', false, $e->getMessage());
}

/* ---------------- 4. Attendance appeals ---------------- */
echo "\n4. Attendance appeals\n";
$appeals = new AppealService();
$date = date('Y-m-d', strtotime('-3 days'));

$db->delete('attendance', ['courseId' => $courseId, 'date' => $date]);
$sessionId = $db->insert('attendance', [
    'courseId' => $courseId, 'teacherId' => $teacherId, 'date' => $date, 'status' => 'submitted',
    'records' => [
        ['studentId' => $studentA, 'status' => 'absent'],
        ['studentId' => $studentB, 'status' => 'present'],
    ],
]);

try {
    $appeals->create($studentA, $courseId, $date, 'x', 'present');
    check('rejects a too-short reason', false, 'accepted');
} catch (Throwable $e) {
    check('rejects a too-short reason', str_contains($e->getMessage(), 'Explain'));
}

try {
    $appeals->create($studentB, $courseId, $date, 'I was definitely there that day.', 'present');
    check('refuses when already marked present', false, 'accepted');
} catch (Throwable $e) {
    check('refuses when already marked present', str_contains($e->getMessage(), 'already marked'));
}

$appeal = $appeals->create($studentA, $courseId, $date, 'I was ill and have a medical certificate attached.', 'present',
    [['name' => 'certificate.pdf', 'url' => '/uploads/appeals/x.pdf']]);
check('appeal created', ($appeal['status'] ?? '') === AppealService::STATUS_PENDING);

try {
    $appeals->create($studentA, $courseId, $date, 'Trying again for the same date.', 'present');
    check('blocks a duplicate pending appeal', false, 'accepted');
} catch (Throwable $e) {
    check('blocks a duplicate pending appeal', str_contains($e->getMessage(), 'already have an appeal'));
}

check('teacher sees it pending', AppealService::pendingCount($teacherId) > 0, AppealService::pendingCount($teacherId) . ' pending');

$appeals->decide((string) $appeal['_id'], $teacherId, true, 'Certificate accepted.');

// The whole point: approving must rewrite the attendance record.
$session = $db->findById('attendance', $sessionId);
$row = null;
foreach ((array) $session['records'] as $r) {
    if ((string) $r['studentId'] === $studentA) { $row = $r; break; }
}
check('approval corrects the attendance record', ($row['status'] ?? '') === 'present', 'now: ' . ($row['status'] ?? ''));
check('previous value kept for audit', ($row['previousStatus'] ?? '') === 'absent');
check('amendment is attributed', ($row['amendedVia'] ?? '') === 'appeal' && !empty($row['amendedBy']));

try {
    $appeals->decide((string) $appeal['_id'], $teacherId, false);
    check('cannot decide twice', false, 'accepted');
} catch (Throwable $e) {
    check('cannot decide twice', str_contains($e->getMessage(), 'already been decided'));
}

/* ---------------- 5. Executive Copilot ---------------- */
echo "\n5. Executive Copilot (live model)\n";
$copilot = new ExecutiveCopilot($teacherId);

$r1 = $copilot->ask('Which students have below 75% attendance?');
check('routes to attendance_risk', $r1['intent'] === 'attendance_risk', "intent={$r1['intent']}");
check('answers with text', mb_strlen($r1['answer']) > 20, mb_strimwidth($r1['answer'], 0, 60, '…'));

$r2 = $copilot->ask('Give me an overview of my courses');
check('routes to a course query', in_array($r2['intent'], ['course_overview', 'grade_summary', 'general'], true), "intent={$r2['intent']}");

// The model must never be able to reach another teacher's course.
$otherCourse = $db->findOne('courses', ['teacherIds' => ['$ne' => $teacherId]]);
if ($otherCourse) {
    $r3 = $copilot->ask('Show attendance for course ' . $otherCourse['courseCode']);
    $leaked = str_contains($r3['answer'], (string) $otherCourse['courseCode'])
        && ($r3['data']['count'] ?? 0) > 0
        && $r3['intent'] === 'attendance_risk';
    // Data is always scoped server-side to courses this teacher owns.
    $scoped = true;
    foreach (($r3['data']['students'] ?? []) as $row) {
        $owned = $db->findOne('courses', ['courseCode' => $row['course'], 'teacherIds' => $teacherId]);
        if (!$owned) { $scoped = false; break; }
    }
    check('cannot query another teacher\'s course', $scoped, $scoped ? 'scoped correctly' : 'LEAKED DATA');
}

/* ---------------- Cleanup ---------------- */
$db->delete('submissions', ['assignmentId' => $assignmentId]);
$db->delete('submissions', ['assignmentId' => $noRubricId]);
$db->delete('assignments', ['title' => 'INTEGRATION TEST Essay']);
$db->delete('attendance_appeals', ['courseId' => $courseId]);
$db->delete('attendance', ['_id' => $sessionId]);

echo "\n=== {$pass} passed, {$fail} failed ===\n\n";
exit($fail === 0 ? 0 : 1);
