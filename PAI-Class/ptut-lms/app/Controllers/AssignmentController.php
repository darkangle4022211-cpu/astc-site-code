<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use App\Services\NotificationService;

class AssignmentController
{
    /* ------------------------- Teacher: manage ------------------------- */

    public function teacherAssignments(Request $request): void
    {
        $db = Database::instance();
        $courses = Course::forTeacher(Auth::id());
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        if (!$courseIds) {
            Response::success([]);
        }
        $assignments = Assignment::find(['courseId' => ['$in' => $courseIds]], ['sort' => ['createdAt' => -1]]);
        foreach ($assignments as &$a) {
            $course = Course::findById($a['courseId']);
            $a['course'] = $course ? ['title' => $course['title'], 'code' => $course['courseCode']] : null;
            $enrolled = $db->count('enrollments', ['courseId' => $a['courseId']]);
            $submitted = $db->count('submissions', ['assignmentId' => $a['_id']]);
            $a['stats'] = ['enrolled' => $enrolled, 'submitted' => $submitted, 'pending' => max(0, $enrolled - $submitted)];
        }
        Response::success($assignments);
    }

    public function createAssignment(Request $request): void
    {
        $data = $request->only(['courseId', 'title', 'description', 'deadline', 'maxMarks', 'status', 'instructions', 'rubric']);
        $v = Validator::make($data, [
            'courseId' => 'required',
            'title' => 'required|max:150',
            'deadline' => 'required|date',
            'maxMarks' => 'required|integer|min_value:1',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        $this->assertTeacherCourse($data['courseId']);

        $files = $request->files('files');
        $attachments = [];
        if ($files) {
            $res = Uploader::handleMany($files, 'assignments/' . date('Y/m'), ['allowed' => config('upload.allowed')]);
            if (!$res['ok']) {
                Response::error($res['error'], 422);
            }
            $attachments = $res['files'];
        }

        $sampleFile = $request->files('sampleSolution');
        $sampleSolutionFile = null;
        $sampleSolutionText = '';
        if ($sampleFile) {
            $sRes = Uploader::handle($sampleFile, 'assignments/samples/' . date('Y/m'));
            if ($sRes['ok']) {
                $sampleSolutionFile = $sRes['file'];
                $absSamplePath = UPLOAD_PATH . '/' . ltrim((string) $sampleSolutionFile['path'], '/');
                $sampleSolutionText = \App\Services\RAG\TextExtractor::fromPath($absSamplePath);
            }
        }

        $id = Assignment::create([
            'courseId' => $data['courseId'],
            'teacherId' => Auth::id(),
            'title' => trim($data['title']),
            'description' => $data['description'] ?? '',
            'instructions' => $data['instructions'] ?? '',
            'rubric' => trim((string)($data['rubric'] ?? '')),
            'deadline' => \App\Core\Database::toDate(strtotime($data['deadline'])),
            'maxMarks' => (int)$data['maxMarks'],
            'status' => $data['status'] ?? 'active',
            'attachments' => $attachments,
            'sampleSolutionFile' => $sampleSolutionFile,
            'sampleSolutionText' => $sampleSolutionText,
            'createdBy' => Auth::id(),
        ]);

        $this->notifyCourseStudents($data['courseId'], 'assignment', 'New assignment', 'A new assignment "' . trim($data['title']) . '" has been posted. Deadline: ' . date('M j, Y', strtotime($data['deadline'])) . '.', ['assignmentId' => $id]);
        Response::success(Assignment::findById($id), 'Assignment created.');
    }

    public function updateAssignment(Request $request, array $params): void
    {
        $assignment = Assignment::findById($params['id']);
        if (!$assignment || $assignment['teacherId'] !== Auth::id()) {
            Response::forbidden('You can only edit your own assignments.');
        }
        $data = $request->only(['title', 'description', 'deadline', 'maxMarks', 'status', 'instructions', 'rubric']);
        $set = [];
        if (isset($data['rubric'])) {
            $set['rubric'] = trim((string)$data['rubric']);
        }
        if (isset($data['title'])) {
            $set['title'] = trim($data['title']);
        }
        if (isset($data['description'])) {
            $set['description'] = $data['description'];
        }
        if (isset($data['instructions'])) {
            $set['instructions'] = $data['instructions'];
        }
        if (isset($data['deadline'])) {
            $set['deadline'] = Database::toDate(strtotime($data['deadline']));
        }
        if (isset($data['maxMarks'])) {
            $set['maxMarks'] = (int)$data['maxMarks'];
        }
        if (isset($data['status'])) {
            $set['status'] = $data['status'];
        }

        $sampleFile = $request->files('sampleSolution');
        if ($sampleFile) {
            $sRes = Uploader::handle($sampleFile, 'assignments/samples/' . date('Y/m'));
            if ($sRes['ok']) {
                $set['sampleSolutionFile'] = $sRes['file'];
                $absSamplePath = UPLOAD_PATH . '/' . ltrim((string) $sRes['file']['path'], '/');
                $set['sampleSolutionText'] = \App\Services\RAG\TextExtractor::fromPath($absSamplePath);
            }
        }

        if ($set) {
            Assignment::updateById($params['id'], ['$set' => $set]);
        }
        Response::success(Assignment::findById($params['id']), 'Assignment updated.');
    }

    public function addAssignmentFiles(Request $request, array $params): void
    {
        $assignment = Assignment::findById($params['id']);
        if (!$assignment || $assignment['teacherId'] !== Auth::id()) {
            Response::forbidden();
        }
        $files = $request->files('files');
        if (!$files) {
            Response::error('No files provided.', 422);
        }
        $res = Uploader::handleMany($files, 'assignments/' . date('Y/m'));
        if (!$res['ok']) {
            Response::error($res['error'], 422);
        }
        Assignment::updateById($params['id'], ['$push' => ['attachments' => ['$each' => $res['files']]]]);
        Response::success(Assignment::findById($params['id']), 'Files attached.');
    }

    public function removeAssignmentFile(Request $request, array $params): void
    {
        $assignment = Assignment::findById($params['id']);
        if (!$assignment || $assignment['teacherId'] !== Auth::id()) {
            Response::forbidden();
        }
        $url = $request->input('url');
        foreach ($assignment['attachments'] ?? [] as $att) {
            if (($att['url'] ?? '') === $url) {
                Uploader::delete($att['path'] ?? null);
            }
        }
        Assignment::updateById($params['id'], ['$pull' => ['attachments' => ['url' => $url]]]);
        Response::success(null, 'File removed.');
    }

    public function deleteAssignment(Request $request, array $params): void
    {
        $assignment = Assignment::findById($params['id']);
        if (!$assignment || $assignment['teacherId'] !== Auth::id()) {
            Response::forbidden('You can only delete your own assignments.');
        }
        foreach ($assignment['attachments'] ?? [] as $att) {
            Uploader::delete($att['path'] ?? null);
        }
        foreach (Submission::find(['assignmentId' => $params['id']]) as $sub) {
            foreach ($sub['files'] ?? [] as $f) {
                Uploader::delete($f['path'] ?? null);
            }
        }
        Database::instance()->delete('submissions', ['assignmentId' => $params['id']]);
        Assignment::deleteById($params['id']);
        Response::success(null, 'Assignment deleted.');
    }

    /* ------------------------- Student: view ------------------------- */

    public function studentAssignments(Request $request): void
    {
        $db = Database::instance();
        $courses = Course::forStudent(Auth::id());
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        if (!$courseIds) {
            Response::success([]);
        }
        $assignments = Assignment::find(['courseId' => ['$in' => $courseIds], 'status' => ['$ne' => 'draft']], ['sort' => ['deadline' => 1]]);
        $out = [];
        foreach ($assignments as $a) {
            $course = Course::findById($a['courseId']);
            $submission = $db->findOne('submissions', ['assignmentId' => $a['_id'], 'studentId' => Auth::id()]);
            $deadline = $a['deadline'];
            $ts = $deadline instanceof \DateTimeInterface ? $deadline->getTimestamp() : strtotime((string)$deadline);
            $out[] = [
                'assignment' => $a,
                'course' => $course ? ['title' => $course['title'], 'code' => $course['courseCode']] : null,
                'teacher' => $this->teacherBrief($a['teacherId'] ?? null),
                'submission' => $submission,
                'deadlineTimestamp' => $ts,
                'canSubmit' => $ts >= time(),
                'isLate' => $ts < time() && !$submission,
            ];
        }
        Response::success($out);
    }

    public function assignmentDetail(Request $request, array $params): void
    {
        $db = Database::instance();
        $assignment = Assignment::findById($params['id']);
        if (!$assignment) {
            Response::notFound('Assignment not found.');
        }
        $role = Auth::role();
        if ($role === 'student') {
            $enrolled = $db->findOne('enrollments', ['studentId' => Auth::id(), 'courseId' => $assignment['courseId']]);
            if (!$enrolled) {
                Response::forbidden('You are not enrolled in this course.');
            }
            $submission = $db->findOne('submissions', ['assignmentId' => $params['id'], 'studentId' => Auth::id()]);
        } else {
            $course = Course::findById($assignment['courseId']);
            if (!in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
                Response::forbidden();
            }
            $submission = null;
        }
        $course = Course::findById($assignment['courseId']);
        Response::success([
            'assignment' => $assignment,
            'course' => $course,
            'teacher' => $this->teacherBrief($assignment['teacherId'] ?? null),
            'submission' => $submission,
        ]);
    }

    /* ------------------------- Submissions (teacher view) ------------------------- */

    public function submissions(Request $request, array $params): void
    {
        $assignment = Assignment::findById($params['id']);
        if (!$assignment) {
            Response::notFound('Assignment not found.');
        }
        $course = Course::findById($assignment['courseId']);
        if (!Course::isTeacher($course, Auth::id())) {
            Response::forbidden('You do not teach this course.');
        }
        $db = Database::instance();
        $submissions = Submission::find(['assignmentId' => $params['id']]);
        $out = [];
        foreach ($submissions as $s) {
            $student = \App\Models\User::findById($s['studentId']);
            if (!$student) {
                continue;
            }
            $out[] = [
                'submission' => $s,
                'student' => [
                    'id' => $student['_id'],
                    'fullName' => $student['profile']['fullName'] ?? '',
                    'rollNumber' => $student['rollNumber'] ?? '',
                    'avatar' => $student['profile']['avatar'] ?? '',
                ],
            ];
        }
        // Students not yet submitted
        $enrolled = $db->find('enrollments', ['courseId' => $assignment['courseId']]);
        $submittedIds = array_map(fn($s) => $s['studentId'], $submissions);
        $pending = [];
        foreach ($enrolled as $e) {
            if (in_array($e['studentId'], $submittedIds, true)) {
                continue;
            }
            $student = \App\Models\User::findById($e['studentId']);
            if ($student) {
                $pending[] = ['id' => $student['_id'], 'fullName' => $student['profile']['fullName'] ?? '', 'rollNumber' => $student['rollNumber'] ?? ''];
            }
        }
        Response::success(['submissions' => $out, 'pending' => $pending]);
    }

    public function gradeSubmission(Request $request, array $params): void
    {
        $submission = Submission::findById($params['id']);
        if (!$submission) {
            Response::notFound('Submission not found.');
        }
        $assignment = Assignment::findById($submission['assignmentId']);
        $course = Course::findById($assignment['courseId']);
        if (!Course::isTeacher($course, Auth::id())) {
            Response::forbidden();
        }
        $data = $request->only(['marks', 'feedback']);
        $marks = (float)($data['marks'] ?? -1);
        if ($marks < 0 || $marks > (int)$assignment['maxMarks']) {
            Response::error("Marks must be between 0 and {$assignment['maxMarks']}.", 422);
        }
        Submission::updateById($params['id'], ['$set' => [
            'marks' => round($marks, 2),
            'feedback' => $data['feedback'] ?? '',
            'graded' => true,
            'gradedBy' => Auth::id(),
            'gradedAt' => Database::now(),
        ]]);
        NotificationService::create(
            $submission['studentId'],
            'grade',
            'Assignment graded',
            "Your submission for \"{$assignment['title']}\" has been graded: {$marks}/{$assignment['maxMarks']}." . (!empty($data['feedback']) ? ' Feedback: ' . mb_substr($data['feedback'], 0, 120) : ''),
            ['assignmentId' => $assignment['_id']]
        );
        Response::success(Submission::findById($params['id']), 'Grade published.');
    }

    /* ------------------------- Helpers ------------------------- */

    private function assertTeacherCourse(string $courseId): void
    {
        $course = Course::findById($courseId);
        if (!$course || !in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden('You do not teach this course.');
        }
    }

    private function notifyCourseStudents(string $courseId, string $type, string $title, string $body, array $meta): void
    {
        $db = Database::instance();
        $enrollments = $db->find('enrollments', ['courseId' => $courseId]);
        $ids = array_map(fn($e) => $e['studentId'], $enrollments);
        NotificationService::createMany($ids, $type, $title, $body, $meta);
    }

    private function teacherBrief(?string $teacherId): ?array
    {
        if (!$teacherId) {
            return null;
        }
        $t = \App\Models\User::findById($teacherId);
        return $t ? ['id' => $t['_id'], 'fullName' => $t['profile']['fullName'] ?? '', 'avatar' => $t['profile']['avatar'] ?? '', 'designation' => $t['designation'] ?? ''] : null;
    }
}
