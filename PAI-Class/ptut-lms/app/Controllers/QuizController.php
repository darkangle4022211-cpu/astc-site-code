<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Course;
use App\Services\Quiz\QuizGenerator;
use App\Services\Quiz\QuizService;
use Throwable;

/**
 * Teacher quiz authoring (including the AI builder) and student attempts.
 */
class QuizController
{
    private QuizService $quizzes;

    public function __construct()
    {
        $this->quizzes = new QuizService();
    }

    /* ------------------------------ Teacher ----------------------------- */

    /**
     * Generate candidate questions from the subject's indexed material.
     * These are suggestions only — nothing is saved until the teacher picks.
     */
    public function generate(Request $request): void
    {
        $data = $request->only(['courseId', 'count', 'types', 'difficulty', 'topic', 'resourceId']);

        $v = Validator::make($data, ['courseId' => 'required']);
        if ($v->fails()) {
            Response::error('Select a subject first.', 422, $v->errors());
        }

        $this->assertTeachesCourse((string) $data['courseId']);

        try {
            $questions = (new QuizGenerator())->generate((string) $data['courseId'], [
                'count'      => (int) ($data['count'] ?? 8),
                'types'      => is_array($data['types'] ?? null) ? $data['types'] : ['mcq'],
                'difficulty' => (string) ($data['difficulty'] ?? 'mixed'),
                'topic'      => trim((string) ($data['topic'] ?? '')),
                'resourceId' => trim((string) ($data['resourceId'] ?? '')),
            ]);
        } catch (Throwable $e) {
            // These messages are written to be actionable for a teacher
            // ("upload material first"), so pass them through rather than
            // replacing them with a generic failure.
            Response::error($e->getMessage(), 422);
        }

        Response::success([
            'questions' => $questions,
            'count'     => count($questions),
        ], 'Suggestions ready — pick the ones you want to keep.');
    }

    public function create(Request $request): void
    {
        $data = $request->only(['courseId', 'title', 'description', 'questions', 'settings', 'dueAt']);

        $v = Validator::make($data, [
            'courseId' => 'required',
            'title'    => 'required|max:200',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }

        $this->assertTeachesCourse((string) $data['courseId']);

        try {
            $quiz = $this->quizzes->create((string) $data['courseId'], (string) Auth::id(), $data);
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($quiz), 'Quiz saved as a draft.');
    }

    public function update(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        $this->assertOwnsQuiz($id);

        try {
            $quiz = $this->quizzes->update($id, $request->all());
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($quiz), 'Quiz updated.');
    }

    public function publish(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        $this->assertOwnsQuiz($id);

        try {
            $quiz = $this->quizzes->publish($id);
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($quiz), 'Quiz published to students.');
    }

    public function close(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        $this->assertOwnsQuiz($id);
        Response::success(normalize($this->quizzes->close($id)), 'Quiz closed.');
    }

    public function destroy(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        $this->assertOwnsQuiz($id);

        $db = Database::instance();
        if ($db->count('quiz_attempts', ['quizId' => $id]) > 0) {
            Response::error(
                'Students have already attempted this quiz, so it cannot be deleted. Close it instead.',
                422,
            );
        }

        $db->deleteById('quizzes', $id);
        Response::success(null, 'Quiz deleted.');
    }

    /** Quizzes the teacher owns, optionally filtered by subject. */
    public function teacherIndex(Request $request): void
    {
        $filter = ['teacherId' => Auth::id()];
        if ($courseId = $request->query('courseId')) {
            $filter['courseId'] = (string) $courseId;
        }

        $quizzes = Database::instance()->find('quizzes', $filter, ['sort' => ['createdAt' => -1]]);

        $db = Database::instance();
        foreach ($quizzes as &$quiz) {
            $quizId = (string) $quiz['_id'];
            $quiz['attemptCount']  = $db->count('quiz_attempts', ['quizId' => $quizId]);
            $quiz['questionCount'] = count((array) ($quiz['questions'] ?? []));
            $quiz['pendingReview'] = $db->count('quiz_attempts', [
                'quizId'      => $quizId,
                'needsReview' => true,
                'status'      => QuizService::ATTEMPT_SUBMITTED,
            ]);
            unset($quiz['questions']);   // Keep the list payload small.
        }
        unset($quiz);

        Response::success(normalize($quizzes));
    }

    /** Full quiz including questions and student attempt breakdown if requested by student. */
    public function show(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        $db = Database::instance();
        $quiz = $db->findById('quizzes', $id);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }

        if (Auth::role() === 'student') {
            $attempt = $db->findOne('quiz_attempts', ['quizId' => $id, 'studentId' => Auth::id()]);
            $course = \App\Models\Course::findById($quiz['courseId'] ?? '');
            $normalized = normalize($quiz);
            $normalized['courseTitle'] = $course['title'] ?? '';
            $normalized['attempt'] = $attempt ? normalize($attempt) : null;
            Response::success($normalized);
            return;
        }

        $this->assertOwnsQuiz($id);
        Response::success(normalize($quiz));
    }

    /** Attempts and score distribution for one quiz. */
    public function results(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        $this->assertOwnsQuiz($id);

        $attempts = Database::instance()->find('quiz_attempts', ['quizId' => $id], ['sort' => ['submittedAt' => -1]]);

        $scores = [];
        foreach ($attempts as &$attempt) {
            $student = \App\Models\User::findById((string) $attempt['studentId']);
            $attempt['studentName'] = $student['profile']['fullName'] ?? 'Unknown';
            $attempt['rollNumber']  = $student['rollNumber'] ?? '';
            if (isset($attempt['percentage'])) {
                $scores[] = (float) $attempt['percentage'];
            }
        }
        unset($attempt);

        Response::success(normalize([
            'attempts' => $attempts,
            'summary'  => [
                'total'         => count($attempts),
                'graded'        => count($scores),
                'average'       => $scores !== [] ? round(array_sum($scores) / count($scores), 1) : null,
                'highest'       => $scores !== [] ? max($scores) : null,
                'lowest'        => $scores !== [] ? min($scores) : null,
                'pendingReview' => count(array_filter($attempts, static fn(array $a): bool => !empty($a['needsReview']))),
            ],
        ]));
    }

    public function gradeAttempt(Request $request, array $params): void
    {
        $attemptId = (string) ($params['id'] ?? '');
        $db = Database::instance();
        $attempt = $db->findById('quiz_attempts', $attemptId);
        if (!$attempt) {
            Response::notFound('Quiz attempt not found.');
        }

        $this->assertOwnsQuiz((string) $attempt['quizId']);

        $breakdownOverrides = (array) $request->input('breakdown', []);
        $quiz = Database::instance()->findById('quizzes', (string) $attempt['quizId']);
        $questions = (array) ($quiz['questions'] ?? []);

        $newBreakdown = array_values((array) ($attempt['breakdown'] ?? []));
        $totalScore = 0.0;
        $maxScore = 0.0;

        foreach ($questions as $index => $q) {
            $maxScore += (float) ($q['marks'] ?? 1);
            $override = null;
            foreach ($breakdownOverrides as $b) {
                if ((int) ($b['questionIndex'] ?? -1) === (int) $index) {
                    $override = $b;
                    break;
                }
            }

            if (isset($newBreakdown[$index])) {
                if ($override !== null) {
                    $awarded = max(0.0, min((float) ($q['marks'] ?? 1), (float) ($override['awarded'] ?? 0)));
                    $newBreakdown[$index]['awarded'] = round($awarded, 2);
                    $newBreakdown[$index]['teacherFeedback'] = trim((string) ($override['teacherFeedback'] ?? ''));
                    $newBreakdown[$index]['needsReview'] = false;
                }
                $totalScore += (float) ($newBreakdown[$index]['awarded'] ?? 0);
            }
        }

        $pct = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0.0;

        $db->updateById('quiz_attempts', $attemptId, [
            '$set' => [
                'score'       => round($totalScore, 2),
                'maxScore'    => round($maxScore, 2),
                'percentage'  => $pct,
                'breakdown'   => $newBreakdown,
                'needsReview' => false,
                'status'      => QuizService::ATTEMPT_GRADED,
                'gradedBy'    => Auth::id(),
                'gradedAt'    => Database::now(),
                'updatedAt'   => Database::now(),
            ],
        ]);

        Response::success(normalize($db->findById('quiz_attempts', $attemptId)), 'Marks updated successfully.');
    }

    /* ------------------------------ Student ----------------------------- */

    /** Published quizzes for the student's enrolled subjects. */
    public function studentIndex(Request $request): void
    {
        $studentId = (string) Auth::id();
        $courses = Course::forStudent($studentId);
        $courseIds = array_map(static fn(array $c): string => (string) $c['_id'], $courses);

        if ($courseIds === []) {
            Response::success([]);
        }

        $db = Database::instance();
        $quizzes = $db->find('quizzes', [
            'courseId' => ['$in' => $courseIds],
            'status'   => ['$in' => [QuizService::STATUS_PUBLISHED, QuizService::STATUS_CLOSED]],
        ], ['sort' => ['publishedAt' => -1]]);

        $titles = [];
        foreach ($courses as $course) {
            $titles[(string) $course['_id']] = $course['title'] ?? '';
        }

        $out = [];
        foreach ($quizzes as $quiz) {
            $attempt = $db->findOne('quiz_attempts', [
                'quizId'    => (string) $quiz['_id'],
                'studentId' => $studentId,
            ]);

            $out[] = [
                '_id'           => (string) $quiz['_id'],
                'title'         => $quiz['title'] ?? '',
                'description'   => $quiz['description'] ?? '',
                'courseId'      => (string) ($quiz['courseId'] ?? ''),
                'courseTitle'   => $titles[(string) ($quiz['courseId'] ?? '')] ?? '',
                'questionCount' => count((array) ($quiz['questions'] ?? [])),
                'totalMarks'    => $quiz['totalMarks'] ?? 0,
                'dueAt'         => $quiz['dueAt'] ?? null,
                'status'        => $quiz['status'] ?? '',
                'attempt'       => $attempt ? [
                    'status'      => $attempt['status'] ?? '',
                    'score'       => $attempt['score'] ?? null,
                    'maxScore'    => $attempt['maxScore'] ?? null,
                    'percentage'  => $attempt['percentage'] ?? null,
                    'needsReview' => $attempt['needsReview'] ?? false,
                    'submittedAt' => $attempt['submittedAt'] ?? null,
                ] : null,
            ];
        }

        Response::success(normalize($out));
    }

    /**
     * Start or resume an attempt. The response deliberately excludes correct
     * answers — see QuizService::attemptView().
     */
    public function start(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        try {
            $attempt = $this->quizzes->startAttempt($id, (string) Auth::id());
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        Response::success(normalize($attempt));
    }

    public function answer(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        $data = $request->only(['questionIndex', 'answer']);

        if (!isset($data['questionIndex']) || !is_numeric($data['questionIndex'])) {
            Response::error('Missing question index.', 422);
        }

        try {
            $result = $this->quizzes->saveAnswer(
                $id,
                (string) Auth::id(),
                (int) $data['questionIndex'],
                $data['answer'] ?? null,
            );
        } catch (Throwable $e) {
            // A 409 lets the client distinguish "time expired, reload to see
            // your result" from an ordinary validation failure.
            Response::error($e->getMessage(), 409);
        }

        Response::success($result);
    }

    public function submit(Request $request, array $params): void
    {
        /** @var array<string, string> $params */
        $id = (string) ($params['id'] ?? '');
        try {
            $result = $this->quizzes->submit($id, (string) Auth::id());
        } catch (Throwable $e) {
            Response::error($e->getMessage(), 422);
        }

        $quiz = Database::instance()->findById('quizzes', (string) $result['quizId']);
        $showResults = (bool) ($quiz['settings']['showResults'] ?? true);

        Response::success(normalize([
            'status'      => $result['status'],
            'needsReview' => $result['needsReview'] ?? false,
            'score'       => $showResults ? ($result['score'] ?? null) : null,
            'maxScore'    => $showResults ? ($result['maxScore'] ?? null) : null,
            'percentage'  => $showResults ? ($result['percentage'] ?? null) : null,
            'breakdown'   => $showResults ? $this->explainBreakdown($quiz, $result) : [],
        ]), ($result['needsReview'] ?? false)
            ? 'Submitted. Some answers need your teacher to review them.'
            : 'Submitted and graded.');
    }

    /* ------------------------------ Helpers ----------------------------- */

    /**
     * Attach the question text and explanation to each graded answer, so the
     * student sees *why* an answer was wrong rather than just a score.
     *
     * @param array<string, mixed>|null $quiz
     * @param array<string, mixed>      $result
     * @return array<int, array<string, mixed>>
     */
    private function explainBreakdown(?array $quiz, array $result): array
    {
        $questions = (array) ($quiz['questions'] ?? []);
        $out = [];

        foreach ((array) ($result['breakdown'] ?? []) as $row) {
            $q = $questions[$row['questionIndex']] ?? [];
            $out[] = array_merge($row, [
                'question'      => $q['question'] ?? '',
                'options'       => $q['options'] ?? [],
                'correctIndex'  => $q['correctIndex'] ?? null,
                'explanation'   => $q['explanation'] ?? '',
            ]);
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function assertOwnsQuiz(string $quizId): array
    {
        $quiz = Database::instance()->findById('quizzes', $quizId);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        if ((string) ($quiz['teacherId'] ?? '') !== (string) Auth::id()) {
            Response::forbidden('This quiz belongs to another teacher.');
        }
        return $quiz;
    }

    private function assertTeachesCourse(string $courseId): void
    {
        $course = Course::findById($courseId);
        if (!$course) {
            Response::notFound('Subject not found.');
        }

        $teacherIds = array_map(
            static fn($t): string => is_array($t) ? (string) ($t['_id'] ?? $t['id'] ?? '') : (string) $t,
            (array) ($course['teacherIds'] ?? $course['teachers'] ?? []),
        );

        if ($teacherIds !== [] && !in_array((string) Auth::id(), $teacherIds, true)) {
            Response::forbidden('You do not teach this subject.');
        }
    }
}
