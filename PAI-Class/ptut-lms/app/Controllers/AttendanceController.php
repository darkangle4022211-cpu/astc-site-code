<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Services\AttendanceWarningService;
use App\Services\NotificationService;

class AttendanceController
{
    /* ------------------------- Teacher ------------------------- */

    /**
     * Build the swipe list for a course: enrolled students with today's status if already marked.
     */
    public function markSheet(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course || !in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden('You do not teach this course.');
        }
        $db = Database::instance();
        $date = (string)$request->query('date', date('Y-m-d'));
        $existing = $db->findOne('attendance', [
            'courseId' => $params['id'],
            'date' => $date,
        ]);

        $enrollments = $db->find('enrollments', ['courseId' => $params['id']]);
        $students = [];
        $statusMap = [];
        if ($existing) {
            foreach ($existing['records'] ?? [] as $r) {
                $statusMap[$r['studentId']] = $r['status'];
            }
        }
        foreach ($enrollments as $e) {
            $student = \App\Models\User::findById($e['studentId']);
            if (!$student) {
                continue;
            }
            $students[] = [
                'studentId' => $student['_id'],
                'fullName' => $student['profile']['fullName'] ?? '',
                'rollNumber' => $student['rollNumber'] ?? '',
                'avatar' => $student['profile']['avatar'] ?? '',
                'status' => $statusMap[$student['_id']] ?? null,
            ];
        }

        Response::success([
            'course' => ['id' => $course['_id'], 'title' => $course['title'], 'code' => $course['courseCode']],
            'date' => $date,
            'students' => $students,
            'sessionId' => $existing['_id'] ?? null,
            'sessionStatus' => $existing['status'] ?? null,
            'sessionTitle' => $existing['sessionTitle'] ?? '',
        ]);
    }

    /**
     * Save / update a swipe-attendance session (draft). Teacher swipes right=present, left=absent, down=leave.
     */
    public function saveSession(Request $request): void
    {
        $data = $request->only(['courseId', 'date', 'records', 'sessionTitle']);
        $v = Validator::make($data, ['courseId' => 'required', 'date' => 'required|date']);
        if ($v->fails()) {
            Response::error('Invalid session data.', 422, $v->errors());
        }
        $course = Course::findById($data['courseId']);
        if (!$course || !in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden('You do not teach this course.');
        }

        $records = [];
        foreach (($data['records'] ?? []) as $r) {
            $status = $r['status'] ?? null;
            if (!in_array($status, ['present', 'absent', 'leave'], true)) {
                continue;
            }
            $records[] = ['studentId' => $r['studentId'], 'status' => $status];
        }
        if (!$records) {
            Response::error('No attendance records provided.', 422);
        }

        $db = Database::instance();
        $existing = $db->findOne('attendance', ['courseId' => $data['courseId'], 'date' => $data['date']]);

        $payload = [
            'courseId' => $data['courseId'],
            'teacherId' => Auth::id(),
            'date' => $data['date'],
            'sessionTitle' => $data['sessionTitle'] ?? 'Regular class',
            'records' => $records,
            'status' => 'draft',
            'lastEditedAt' => Database::now(),
        ];

        if ($existing) {
            if (($existing['status'] ?? '') === 'submitted') {
                Response::error('This session is already submitted and cannot be edited.', 422);
            }
            $db->updateById('attendance', $existing['_id'], ['$set' => $payload]);
            $id = $existing['_id'];
        } else {
            $id = $db->insert('attendance', $payload);
        }

        $this->logActivity('marked attendance for ' . $course['courseCode']);
        Response::success(['sessionId' => $id, 'count' => count($records)], 'Attendance saved as draft.');
    }

    /**
     * Submit (finalize) an attendance session.
     */
    public function submitSession(Request $request, array $params): void
    {
        $db = Database::instance();
        $session = $db->findById('attendance', $params['id']);
        if (!$session) {
            Response::notFound('Session not found.');
        }
        $course = Course::findById($session['courseId']);
        if (!in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden();
        }
        if (($session['status'] ?? '') === 'submitted') {
            Response::error('This session is already submitted.', 422);
        }
        $db->updateById('attendance', $params['id'], ['$set' => ['status' => 'submitted', 'submittedAt' => Database::now()]]);
        $this->logActivity('submitted attendance session for ' . $course['courseCode']);

        // Notify absent students
        $absentIds = [];
        foreach ($session['records'] ?? [] as $r) {
            if ($r['status'] === 'absent') {
                $absentIds[] = $r['studentId'];
            }
        }
        NotificationService::createMany($absentIds, 'attendance', 'Marked absent', "You were marked absent in {$course['title']} on {$session['date']}. If this is an error, please contact your teacher.");

        // Trigger automatic low-attendance warning check
        $this->checkLowAttendance($session['courseId'], $course, $session['date']);

        Response::success(null, 'Attendance submitted.');
    }

    private function checkLowAttendance(string $courseId, array $course, string $date): void
    {
        $service = new AttendanceWarningService();
        $db = Database::instance();
        $enrollments = $db->find('enrollments', ['courseId' => $courseId]);
        foreach ($enrollments as $e) {
            $pct = AttendanceWarningService::percentage($e['studentId'], $courseId);
            if ($pct === null || $pct >= $service->threshold()) {
                continue;
            }
            $student = \App\Models\User::findById($e['studentId']);
            if (!$student) {
                continue;
            }
            $already = $db->findOne('emails', [
                'studentId' => $e['studentId'],
                'courseId' => $courseId,
                'kind' => 'attendance_warning',
                'status' => 'sent',
                'date' => $date,
            ]);
            if ($already) {
                continue;
            }
            $template = \App\Services\EmailTemplateService::attendanceWarning($student, $course, $pct);
            $result = \App\Core\Mailer::send($student['email'], $template['subject'], $template['body'], [
                'kind' => 'attendance_warning',
                'studentId' => $e['studentId'],
                'courseId' => $courseId,
                'teacherId' => Auth::id(),
                'percentage' => $pct,
                'date' => $date,
            ]);
            $db->update('emails', ['_id' => \MongoDB\BSON\ObjectId::createFromString($result['_id'])], ['$set' => [
                'studentId' => $e['studentId'],
                'courseId' => $courseId,
                'teacherId' => Auth::id(),
                'kind' => 'attendance_warning',
                'percentage' => $pct,
                'date' => $date,
            ]]);
            NotificationService::create(
                $e['studentId'],
                'warning',
                'Attendance Warning',
                "Your attendance in {$course['title']} has dropped to {$pct}%. A warning email was sent to your registered email.",
                ['courseId' => $courseId]
            );
        }
    }

    public function sessions(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course || !in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden('You do not teach this course.');
        }
        $sessions = Attendance::find(['courseId' => $params['id']], ['sort' => ['date' => -1]]);
        foreach ($sessions as &$s) {
            $total = count($s['records'] ?? []);
            $present = 0;
            $absent = 0;
            $leave = 0;
            foreach ($s['records'] ?? [] as $r) {
                match ($r['status']) {
                    'present' => $present++,
                    'absent' => $absent++,
                    'leave' => $leave++,
                    default => null,
                };
            }
            $s['summary'] = ['present' => $present, 'absent' => $absent, 'leave' => $leave, 'total' => $total];
        }
        Response::success($sessions);
    }

    public function sessionDetail(Request $request, array $params): void
    {
        $db = Database::instance();
        $session = $db->findById('attendance', $params['id']);
        if (!$session) {
            Response::notFound('Session not found.');
        }
        $course = Course::findById($session['courseId']);
        $isTeacher = in_array(Auth::id(), $course['teacherIds'] ?? [], true);
        if ($isTeacher) {
            $records = [];
            foreach ($session['records'] ?? [] as $r) {
                $student = \App\Models\User::findById($r['studentId']);
                if ($student) {
                    $records[] = ['studentId' => $r['studentId'], 'fullName' => $student['profile']['fullName'] ?? '', 'rollNumber' => $student['rollNumber'] ?? '', 'status' => $r['status'], 'avatar' => $student['profile']['avatar'] ?? ''];
                }
            }
            Response::success(['session' => $session, 'course' => $course, 'records' => $records]);
        }
        Response::forbidden();
    }

    /* ------------------------- Student ------------------------- */

    public function myAttendance(Request $request): void
    {
        $db = Database::instance();
        $studentId = Auth::id();
        $courses = Course::forStudent($studentId);

        $subjectWise = [];
        foreach ($courses as $course) {
            $pct = AttendanceWarningService::percentage($studentId, $course['_id']);
            $subjectWise[] = [
                'courseId' => $course['_id'],
                'title' => $course['title'],
                'code' => $course['courseCode'],
                'creditHours' => $course['creditHours'],
                'teacherIds' => $course['teacherIds'],
                'percentage' => $pct,
            ];
        }

        // History: all sessions across courses
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        $history = [];
        if ($courseIds) {
            $sessions = $db->find('attendance', ['courseId' => ['$in' => $courseIds], 'status' => 'submitted'], ['sort' => ['date' => -1]]);
            foreach ($sessions as $s) {
                foreach ($s['records'] ?? [] as $r) {
                    if (($r['studentId'] ?? null) === $studentId) {
                        $course = Course::findById($s['courseId']);
                        $history[] = [
                            'date' => $s['date'],
                            'course' => $course['title'] ?? '',
                            'code' => $course['courseCode'] ?? '',
                            'status' => $r['status'],
                            'sessionTitle' => $s['sessionTitle'] ?? '',
                        ];
                    }
                }
            }
        }

        $leaves = LeaveRequest::find(['studentId' => $studentId], ['sort' => ['createdAt' => -1]]);

        $total = 0;
        $present = 0;
        foreach ($history as $h) {
            $total++;
            if (in_array($h['status'], ['present', 'leave'], true)) {
                $present++;
            }
        }

        Response::success([
            'overall' => $total ? round(($present / $total) * 100, 2) : 0,
            'subjectWise' => $subjectWise,
            'history' => $history,
            'leaves' => $leaves,
            'totalSessions' => $total,
        ]);
    }

    public function requestLeave(Request $request, array $params): void
    {
        $course = Course::findById($params['id']);
        if (!$course) {
            Response::notFound('Course not found.');
        }
        $enrolled = Database::instance()->findOne('enrollments', ['courseId' => $params['id'], 'studentId' => Auth::id()]);
        if (!$enrolled) {
            Response::forbidden('You are not enrolled in this course.');
        }
        $data = $request->only(['date', 'reason']);
        $v = Validator::make($data, ['date' => 'required|date', 'reason' => 'required|min:10']);
        if ($v->fails()) {
            Response::error('Please provide a date and a reason (at least 10 characters).', 422, $v->errors());
        }
        $teacherId = $course['teacherIds'][0] ?? null;
        $id = LeaveRequest::create([
            'studentId' => Auth::id(),
            'courseId' => $params['id'],
            'teacherId' => $teacherId,
            'date' => $data['date'],
            'reason' => trim($data['reason']),
            'status' => 'pending',
            'studentName' => Auth::user()['fullName'] ?? '',
        ]);
        if ($teacherId) {
            NotificationService::create($teacherId, 'leave', 'Leave request', (Auth::user()['fullName'] ?? 'A student') . " requested leave for {$course['title']} on {$data['date']}.", ['leaveId' => $id]);
        }
        Response::success(['_id' => $id], 'Leave request submitted.');
    }

    public function teacherLeaves(Request $request): void
    {
        $leaves = LeaveRequest::find(['teacherId' => Auth::id()], ['sort' => ['createdAt' => -1]]);
        foreach ($leaves as &$l) {
            $student = \App\Models\User::findById($l['studentId']);
            $l['student'] = $student ? ['fullName' => $student['profile']['fullName'] ?? '', 'rollNumber' => $student['rollNumber'] ?? '', 'avatar' => $student['profile']['avatar'] ?? ''] : null;
            $course = Course::findById($l['courseId']);
            $l['course'] = $course ? ['title' => $course['title'], 'code' => $course['courseCode']] : null;
        }
        Response::success($leaves);
    }

    public function updateLeave(Request $request, array $params): void
    {
        $leave = LeaveRequest::findById($params['id']);
        if (!$leave) {
            Response::notFound('Leave request not found.');
        }
        if ($leave['teacherId'] !== Auth::id()) {
            Response::forbidden();
        }
        $status = $request->input('status');
        if (!in_array($status, ['approved', 'rejected'], true)) {
            Response::error('Invalid status.', 422);
        }
        LeaveRequest::updateById($params['id'], ['$set' => ['status' => $status, 'reviewedAt' => Database::now(), 'reviewedBy' => Auth::id()]]);
        NotificationService::create($leave['studentId'], 'leave', 'Leave ' . $status, "Your leave request for " . ($leave['date'] ?? '') . " was " . $status . ".");
        Response::success(null, 'Leave request ' . $status . '.');
    }

    private function logActivity(string $action): void
    {
        Database::instance()->insert('activity_logs', [
            'userId' => Auth::id(),
            'role' => Auth::role(),
            'action' => $action,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    }
}
