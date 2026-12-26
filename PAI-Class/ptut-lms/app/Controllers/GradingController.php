<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Assignment;
use App\Models\Course;
use App\Services\Copilot\ExecutiveCopilot;
use App\Services\Grading\IntegrityChecker;
use App\Services\Grading\PreGrader;
use Throwable;

/**
 * Teacher-facing endpoints for AI pre-grading, the approval queue, integrity
 * signals, the Urgent Action Center and the Executive Copilot.
 */
class GradingController
{
    /* --------------------------- Pre-grading --------------------------- */

    /** Draft a grade for one submission. Nothing becomes visible to the student. */
    public function preGrade(Request $request, array $params): void
    {
        $id = (string) ($params['id'] ?? '');
        $this->assertOwnsSubmission($id);

        try {
            $result = (new PreGrader())->grade($id);
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($result), ($result['status'] ?? '') === PreGrader::STATUS_SKIPPED
            ? ($result['reason'] ?? 'Skipped.')
            : 'Draft ready for your review.');
    }

    /** Pre-grade every ungraded submission for an assignment. */
    public function preGradeAll(Request $request, array $params): void
    {
        $assignmentId = (string) ($params['id'] ?? '');
        $this->assertOwnsAssignment($assignmentId);

        try {
            $result = (new PreGrader())->gradeAll($assignmentId);
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success($result, sprintf(
            '%d drafted, %d skipped, %d failed. Review and release when you are happy.',
            $result['graded'], $result['skipped'], $result['failed'],
        ));
    }

    /** Submissions awaiting a teacher decision. */
    public function queue(Request $request): void
    {
        $courseId = (string) ($request->query('courseId') ?? '');
        $rows = (new PreGrader())->queue((string) Auth::id(), $courseId ?: null);

        Response::success(normalize([
            'items' => $rows,
            'summary' => [
                'total'      => count($rows),
                'drafted'    => count(array_filter($rows, static fn(array $r): bool => (bool) $r['preGraded'])),
                'flagged'    => count(array_filter($rows, static fn(array $r): bool => (float) $r['topSimilarity'] >= 40)),
                'lowConfidence' => count(array_filter($rows, static fn(array $r): bool => $r['confidence'] === 'low')),
            ],
        ]));
    }

    /** Full draft plus integrity detail for the review screen. */
    public function review(Request $request, array $params): void
    {
        $id = (string) ($params['id'] ?? '');
        $submission = $this->assertOwnsSubmission($id);

        $assignment = Assignment::findById((string) $submission['assignmentId']);
        $student = \App\Models\User::findById((string) $submission['studentId']);

        $files = $submission['files'] ?? $submission['attachments'] ?? [];
        $ocrText = $submission['ocrText'] ?? $submission['text'] ?? $submission['content'] ?? '';

        Response::success(normalize([
            'submission' => [
                '_id'                => $id,
                'text'               => $submission['text'] ?? '',
                'ocrText'            => $ocrText,
                'files'              => $files,
                'attachments'        => $files,
                'submittedAt'        => $submission['submittedAt'] ?? null,
                'isLate'             => (bool) ($submission['isLate'] ?? false),
                'marks'              => $submission['marks'] ?? null,
                'feedback'           => $submission['feedback'] ?? '',
                'status'             => $submission['status'] ?? '',
                'aiDetected'         => (bool) ($submission['aiDetected'] ?? false),
                'aiProbability'      => $submission['aiProbability'] ?? 0,
                'aiDetectionLabel'   => $submission['aiDetectionLabel'] ?? '',
                'aiDetectionReasons' => $submission['aiDetectionReasons'] ?? [],
            ],
            'student' => [
                'name'       => $student['profile']['fullName'] ?? 'Unknown',
                'rollNumber' => $student['rollNumber'] ?? '',
            ],
            'assignment' => [
                'title'    => $assignment['title'] ?? '',
                'maxMarks' => $assignment['maxMarks'] ?? 100,
                'rubric'   => $assignment['rubric'] ?? '',
            ],
            'preGrade' => $submission['preGrade'] ?? null,
        ]));
    }

    /**
     * Approve and release. The teacher may override the AI's mark and
     * feedback; this is the only path that makes a grade visible.
     */
    public function release(Request $request, array $params): void
    {
        $id = (string) ($params['id'] ?? '');
        $this->assertOwnsSubmission($id);

        $marks = $request->input('marks');
        $feedback = $request->input('feedback');

        try {
            $result = (new PreGrader())->release(
                $id,
                (string) Auth::id(),
                $marks === null || $marks === '' ? null : (float) $marks,
                $feedback === null ? null : (string) $feedback,
            );
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($result), $result['overridden']
            ? 'Released with your mark.'
            : 'Released.');
    }

    /** Re-run integrity checks on demand. */
    public function integrity(Request $request, array $params): void
    {
        $id = (string) ($params['id'] ?? '');
        $submission = $this->assertOwnsSubmission($id);

        $text = trim((string) ($submission['text'] ?? ''));
        if ($text === '') {
            Response::error('This submission has no typed text to compare.', 422);
        }

        $checker = new IntegrityChecker();

        Response::success(normalize([
            'similarity' => $checker->compareWithPeers((string) $submission['assignmentId'], $id, $text),
            'aiText'     => $checker->aiTextSignal($text),
        ]));
    }

    /* ----------------------- Urgent Action Center ---------------------- */

    /**
     * Everything demanding the teacher's attention, in one call.
     *
     * Ordered by how time-sensitive each item is rather than by type: a
     * pending appeal blocks a student's attendance record, so it outranks a
     * grading backlog.
     */
    public function actionCenter(Request $request): void
    {
        $teacherId = (string) Auth::id();
        $db = Database::instance();

        $courses = Course::forTeacher($teacherId);
        $courseIds = array_map(static fn(array $c): string => (string) $c['_id'], $courses);

        $appeals = \App\Services\Attendance\AppealService::pendingCount($teacherId);

        $ungraded = 0;
        $drafted  = 0;
        $flagged  = 0;
        if ($courseIds !== []) {
            $assignmentIds = array_map(
                static fn(array $a): string => (string) $a['_id'],
                $db->find('assignments', ['courseId' => ['$in' => $courseIds]]),
            );
            if ($assignmentIds !== []) {
                $pending = $db->find('submissions', [
                    'assignmentId' => ['$in' => $assignmentIds],
                    'status'       => ['$ne' => 'graded'],
                ]);
                $ungraded = count($pending);
                foreach ($pending as $s) {
                    $draft = (array) ($s['preGrade'] ?? []);
                    if ($draft !== []) {
                        $drafted++;
                    }
                    if ((float) ($draft['integrity']['similarity']['topSimilarity'] ?? 0) >= 40) {
                        $flagged++;
                    }
                }
            }
        }

        $quizReview = $courseIds === [] ? 0 : $db->count('quiz_attempts', [
            'courseId'    => ['$in' => $courseIds],
            'needsReview' => true,
            'status'      => 'submitted',
        ]);

        $leaves = $courseIds === [] ? 0 : $db->count('leave_requests', [
            'courseId' => ['$in' => $courseIds],
            'status'   => 'pending',
        ]);

        $atRisk = [];
        foreach ($courses as $course) {
            foreach ($db->find('enrollments', ['courseId' => (string) $course['_id']]) as $e) {
                $pct = \App\Services\AttendanceWarningService::percentage(
                    (string) $e['studentId'],
                    (string) $course['_id'],
                );
                if ($pct !== null && $pct < 70) {
                    $student = \App\Models\User::findById((string) $e['studentId']);
                    $atRisk[] = [
                        'name'       => $student['profile']['fullName'] ?? 'Unknown',
                        'rollNumber' => $student['rollNumber'] ?? '',
                        'course'     => $course['courseCode'],
                        'attendance' => $pct,
                    ];
                }
            }
        }
        usort($atRisk, static fn(array $a, array $b): int => $a['attendance'] <=> $b['attendance']);

        // Only surface a card when it has something in it; an action centre
        // full of zeroes trains people to ignore it.
        $actions = array_values(array_filter([
            $appeals ? [
                'key' => 'appeals', 'urgency' => 'high', 'icon' => '📌',
                'label' => $appeals . ' attendance appeal' . ($appeals === 1 ? '' : 's') . ' to decide',
                'hint' => 'A student\'s attendance record is waiting on you.',
                'route' => 'attendance', 'params' => ['tab' => 'appeals'],
            ] : null,
            $flagged ? [
                'key' => 'integrity', 'urgency' => 'high', 'icon' => '⚠️',
                'label' => $flagged . ' submission' . ($flagged === 1 ? '' : 's') . ' with high similarity',
                'hint' => 'Review before releasing marks.',
                'route' => 'grading', 'params' => [],
            ] : null,
            $ungraded ? [
                'key' => 'grading', 'urgency' => 'medium', 'icon' => '📝',
                'label' => $ungraded . ' submission' . ($ungraded === 1 ? '' : 's') . ' awaiting grades',
                'hint' => $drafted ? $drafted . ' already have an AI draft ready to approve.' : 'Run AI pre-grading to draft these.',
                'route' => 'grading', 'params' => [],
            ] : null,
            $quizReview ? [
                'key' => 'quizReview', 'urgency' => 'medium', 'icon' => '🧠',
                'label' => $quizReview . ' written quiz answer' . ($quizReview === 1 ? '' : 's') . ' to mark',
                'hint' => 'Short answers are never auto-marked.',
                'route' => 'quizzes', 'params' => [],
            ] : null,
            $leaves ? [
                'key' => 'leaves', 'urgency' => 'medium', 'icon' => '🗓️',
                'label' => $leaves . ' leave request' . ($leaves === 1 ? '' : 's') . ' pending',
                'hint' => 'Approve or decline.',
                'route' => 'attendance', 'params' => [],
            ] : null,
            $atRisk ? [
                'key' => 'atRisk', 'urgency' => 'low', 'icon' => '📉',
                'label' => count($atRisk) . ' student' . (count($atRisk) === 1 ? '' : 's') . ' below 70% attendance',
                'hint' => 'Consider sending a warning.',
                'route' => 'warnings', 'params' => [],
            ] : null,
        ]));

        Response::success(normalize([
            'actions' => $actions,
            'counts'  => [
                'appeals' => $appeals, 'ungraded' => $ungraded, 'drafted' => $drafted,
                'flagged' => $flagged, 'quizReview' => $quizReview, 'leaves' => $leaves,
                'atRisk' => count($atRisk),
            ],
            'atRisk' => array_slice($atRisk, 0, 8),
            'clear'  => $actions === [],
        ]));
    }

    /* --------------------------- Copilot ------------------------------- */

    public function copilot(Request $request): void
    {
        $message = trim((string) $request->input('message', ''));
        if ($message === '') {
            Response::error('Ask me something about your courses.', 422);
        }
        if (mb_strlen($message) > 2000) {
            Response::error('That question is too long.', 422);
        }

        $teacherId = (string) Auth::id();
        $db = Database::instance();

        $doc = $db->findOne('copilot_conversations', ['userId' => $teacherId]);
        $history = array_slice((array) ($doc['messages'] ?? []), -6);

        try {
            $result = (new ExecutiveCopilot($teacherId))->ask($message, $history);
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        $append = static fn(string $role, string $content): array =>
            ['role' => $role, 'content' => $content, 'at' => Database::now()];

        $db->update(
            'copilot_conversations',
            ['userId' => $teacherId],
            [
                '$push' => ['messages' => ['$each' => [$append('user', $message), $append('assistant', $result['answer'])]]],
                '$set'  => ['updatedAt' => Database::now()],
                '$setOnInsert' => ['createdAt' => Database::now()],
            ],
            ['upsert' => true],
        );

        Response::success(normalize($result));
    }

    public function studentCopilot(Request $request): void
    {
        $message = trim((string) $request->input('message', ''));
        if ($message === '') {
            Response::error('Please ask a question.', 422);
            return;
        }
        if (mb_strlen($message) > 1000) {
            Response::error('That question is too long.', 422);
            return;
        }

        $studentId = (string) Auth::id();
        $db = Database::instance();

        $doc = $db->findOne('copilot_conversations', ['userId' => $studentId]);
        $history = array_slice((array) ($doc['messages'] ?? []), -6);

        try {
            $result = (new \App\Services\Copilot\StudentCopilot($studentId))->ask($message, $history);
        } catch (\Throwable $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        $append = static fn(string $role, string $content): array =>
            ['role' => $role, 'content' => $content, 'at' => Database::now()];

        $db->update(
            'copilot_conversations',
            ['userId' => $studentId],
            [
                '$push' => ['messages' => ['$each' => [$append('user', $message), $append('assistant', $result['answer'])]]],
                '$set'  => ['updatedAt' => Database::now()],
                '$setOnInsert' => ['createdAt' => Database::now()],
            ],
            ['upsert' => true],
        );

        Response::success(normalize($result));
    }

    public function copilotHistory(Request $request): void
    {
        $doc = Database::instance()->findOne('copilot_conversations', ['userId' => Auth::id()]);
        Response::success(normalize(array_slice((array) ($doc['messages'] ?? []), -40)));
    }

    public function clearCopilot(Request $request): void
    {
        Database::instance()->delete('copilot_conversations', ['userId' => Auth::id()]);
        Response::success(null, 'Conversation cleared.');
    }

    /* --------------------------- Guards -------------------------------- */

    /** @return array<string, mixed> */
    private function assertOwnsSubmission(string $submissionId): array
    {
        $submission = Database::instance()->findById('submissions', $submissionId);
        if (!$submission) {
            Response::notFound('Submission not found.');
        }
        $this->assertOwnsAssignment((string) $submission['assignmentId']);
        return $submission;
    }

    private function assertOwnsAssignment(string $assignmentId): void
    {
        $assignment = Assignment::findById($assignmentId);
        if (!$assignment) {
            Response::notFound('Assignment not found.');
        }
        if (Auth::role() === 'admin') {
            return;
        }

        $course = Course::findById((string) $assignment['courseId']);
        $teacherIds = array_map('strval', (array) ($course['teacherIds'] ?? []));
        if ($teacherIds !== [] && !in_array((string) Auth::id(), $teacherIds, true)) {
            Response::forbidden('You do not teach this subject.');
        }
    }
}
