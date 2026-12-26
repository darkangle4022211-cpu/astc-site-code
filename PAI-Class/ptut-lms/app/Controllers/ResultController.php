<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Result;
use App\Services\NotificationService;

class ResultController
{
    private function gradeFor(float $pct): array
    {
        return match (true) {
            $pct >= 85 => ['grade' => 'A+', 'gpa' => 4.0],
            $pct >= 80 => ['grade' => 'A', 'gpa' => 3.7],
            $pct >= 75 => ['grade' => 'B+', 'gpa' => 3.3],
            $pct >= 70 => ['grade' => 'B', 'gpa' => 3.0],
            $pct >= 65 => ['grade' => 'C+', 'gpa' => 2.7],
            $pct >= 60 => ['grade' => 'C', 'gpa' => 2.3],
            $pct >= 50 => ['grade' => 'D', 'gpa' => 2.0],
            default => ['grade' => 'F', 'gpa' => 0.0],
        };
    }

    /* ------------------------- Teacher ------------------------- */

    public function teacherResults(Request $request): void
    {
        $db = Database::instance();
        $courses = Course::forTeacher(Auth::id());
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        if (!$courseIds) {
            Response::success([]);
        }
        $results = Result::find(['courseId' => ['$in' => $courseIds]], ['sort' => ['createdAt' => -1]]);
        foreach ($results as &$r) {
            $course = Course::findById($r['courseId']);
            $r['course'] = $course ? ['title' => $course['title'], 'code' => $course['courseCode']] : null;
            $student = \App\Models\User::findById($r['studentId']);
            $r['student'] = $student ? ['fullName' => $student['profile']['fullName'] ?? '', 'rollNumber' => $student['rollNumber'] ?? ''] : null;
        }
        Response::success($results);
    }

    public function courseResults(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course || !in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden('You do not teach this course.');
        }
        $db = Database::instance();
        $results = Result::find(['courseId' => $params['id']]);
        $byStudent = [];
        foreach ($results as $r) {
            $byStudent[$r['studentId']] = $r;
        }
        $enrollments = $db->find('enrollments', ['courseId' => $params['id']]);
        $rows = [];
        foreach ($enrollments as $e) {
            $student = \App\Models\User::findById($e['studentId']);
            if (!$student) {
                continue;
            }
            $rows[] = [
                'student' => [
                    'id' => $student['_id'],
                    'fullName' => $student['profile']['fullName'] ?? '',
                    'rollNumber' => $student['rollNumber'] ?? '',
                    'avatar' => $student['profile']['avatar'] ?? '',
                ],
                'result' => $byStudent[$e['studentId']] ?? null,
            ];
        }
        Response::success(['course' => $course, 'rows' => $rows]);
    }

    /**
     * Upload or update a student's result with components.
     */
    public function upsertResult(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course || !in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden('You do not teach this course.');
        }
        $data = $request->only(['studentId', 'components', 'session', 'publish']);
        $studentId = $data['studentId'] ?? '';
        $components = $data['components'] ?? [];

        $student = \App\Models\User::findById($studentId);
        if (!$student || $student['role'] !== 'student') {
            Response::error('Student not found.', 404);
        }
        $enrolled = Database::instance()->findOne('enrollments', ['courseId' => $params['id'], 'studentId' => $studentId]);
        if (!$enrolled) {
            Response::error('Student is not enrolled in this course.', 422);
        }
        if (!is_array($components) || empty($components)) {
            Response::error('Please provide at least one result component.', 422);
        }

        $maxTotal = 0;
        $obtained = 0;
        $clean = [];
        foreach ($components as $c) {
            if (!isset($c['name'], $c['marks'], $c['maxMarks'])) {
                continue;
            }
            $max = (float)$c['maxMarks'];
            $marks = (float)$c['marks'];
            if ($max <= 0 || $marks < 0 || $marks > $max) {
                Response::error("Invalid marks for component '{$c['name']}'.", 422);
            }
            $maxTotal += $max;
            $obtained += $marks;
            $clean[] = ['name' => $c['name'], 'marks' => round($marks, 2), 'maxMarks' => $max];
        }
        if (!$clean) {
            Response::error('No valid components provided.', 422);
        }

        $pct = $maxTotal ? ($obtained / $maxTotal) * 100 : 0;
        $g = $this->gradeFor($pct);

        $payload = [
            'studentId' => $studentId,
            'courseId' => $params['id'],
            'departmentId' => $student['departmentId'] ?? null,
            'session' => $data['session'] ?? 'Fall 2026',
            'components' => $clean,
            'totalMarks' => round($obtained, 2),
            'maxMarks' => round($maxTotal, 2),
            'percentage' => round($pct, 2),
            'grade' => $g['grade'],
            'gpa' => $g['gpa'],
            'status' => !empty($data['publish']) ? 'published' : 'draft',
        ];

        $db = Database::instance();
        $existing = $db->findOne('results', ['courseId' => $params['id'], 'studentId' => $studentId]);
        if ($existing) {
            if (($existing['status'] ?? '') === 'published' && empty($data['publish'])) {
                $payload['status'] = 'published'; // keep published unless teacher republishes
            }
            $db->updateById('results', $existing['_id'], ['$set' => $payload]);
            $id = $existing['_id'];
        } else {
            $id = $db->insert('results', $payload);
        }

        if (!empty($data['publish'])) {
            NotificationService::create($studentId, 'result', 'Result published', "Your result for {$course['title']} has been published: Grade {$g['grade']}, {$pct}%.");
        }
        Response::success($db->findById('results', $id), 'Result saved.');
    }

    public function publishResult(Request $request, array $params): void
    {
        $result = Result::findById($params['id']);
        if (!$result) {
            Response::notFound('Result not found.');
        }
        $course = Course::findById($result['courseId']);
        if (!in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden();
        }
        Result::updateById($params['id'], ['$set' => ['status' => 'published', 'publishedAt' => Database::now(), 'publishedBy' => Auth::id()]]);
        NotificationService::create($result['studentId'], 'result', 'Result published', "Your result for {$course['title']} has been published.");
        Response::success(null, 'Result published to student.');
    }

    public function unpublishResult(Request $request, array $params): void
    {
        $result = Result::findById($params['id']);
        if (!$result) {
            Response::notFound('Result not found.');
        }
        $course = Course::findById($result['courseId']);
        if (!in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden();
        }
        Result::updateById($params['id'], ['$set' => ['status' => 'draft']]);
        Response::success(null, 'Result unpublished.');
    }

    public function deleteResult(Request $request, array $params): void
    {
        $result = Result::findById($params['id']);
        if (!$result) {
            Response::notFound('Result not found.');
        }
        $course = Course::findById($result['courseId']);
        if (!in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden();
        }
        Result::deleteById($params['id']);
        Response::success(null, 'Result deleted.');
    }

    /* ------------------------- Student ------------------------- */

    public function myResults(Request $request): void
    {
        $db = Database::instance();
        $results = Result::find(['studentId' => Auth::id()], ['sort' => ['createdAt' => -1]]);
        $semesterMap = [];
        $gpaSum = 0;
        $creditSum = 0;
        foreach ($results as &$r) {
            $course = Course::findById($r['courseId']);
            $r['course'] = $course ? ['title' => $course['title'], 'code' => $course['courseCode'], 'creditHours' => $course['creditHours'], 'semester' => $course['semester']] : null;
            if ($r['status'] === 'published' && $course) {
                $semester = $course['semester'] ?? 1;
                $semesterMap[$semester][] = $r;
                $credit = (float)$course['creditHours'];
                $gpaSum += (float)$r['gpa'] * $credit;
                $creditSum += $credit;
            }
        }
        $semesterSummaries = [];
        foreach ($semesterMap as $sem => $rs) {
            $sGpa = 0;
            $sCredit = 0;
            foreach ($rs as $r) {
                $credit = (float)$r['course']['creditHours'];
                $sGpa += (float)$r['gpa'] * $credit;
                $sCredit += $credit;
            }
            $semesterSummaries[] = [
                'semester' => $sem,
                'gpa' => $sCredit ? round($sGpa / $sCredit, 2) : 0,
                'courses' => $rs,
            ];
        }
        usort($semesterSummaries, fn($a, $b) => $a['semester'] <=> $b['semester']);

        Response::success([
            'results' => $results,
            'semesters' => $semesterSummaries,
            'cgpa' => $creditSum ? round($gpaSum / $creditSum, 2) : null,
        ]);
    }
}
