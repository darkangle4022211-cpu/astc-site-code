<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\AttendanceWarningService;
use App\Services\EmailTemplateService;

class WarningController
{
    public function atRisk(Request $request): void
    {
        $service = new AttendanceWarningService();
        Response::success([
            'threshold' => $service->threshold(),
            'students' => $service->atRiskStudents(Auth::id()),
        ]);
    }

    public function preview(Request $request, array $params): void
    {
        $service = new AttendanceWarningService();
        $student = User::findById($params['id']);
        $courseId = $request->query('courseId');
        $course = \App\Models\Course::findById($courseId ?? '');
        if (!$student || !$course) {
            Response::notFound('Student or course not found.');
        }
        $pct = $service->percentage($params['id'], $courseId);
        $template = EmailTemplateService::attendanceWarning($student, $course, $pct ?? 0);
        Response::success([
            'to' => $student['email'],
            'subject' => $template['subject'],
            'body' => $template['body'],
            'percentage' => $pct,
        ]);
    }

    public function send(Request $request, array $params): void
    {
        $courseId = $request->input('courseId');
        $recipient = $request->input('recipient');
        $service = new AttendanceWarningService();
        $course = \App\Models\Course::findById($courseId ?? '');
        if (!$course || !in_array(Auth::id(), $course['teacherIds'] ?? [], true)) {
            Response::forbidden('You do not teach this course.');
        }
        $result = $service->send($params['id'], $courseId, Auth::id(), ['recipient' => $recipient]);
        if (!$result['ok']) {
            Response::error($result['error'], 422);
        }
        Response::success($result['email'], 'Warning email sent.');
    }

    public function sendAll(Request $request): void
    {
        $service = new AttendanceWarningService();
        $onlyNever = $request->input('onlyNeverWarned') === true;
        $result = $service->sendAll(Auth::id(), $onlyNever);
        Response::success($result, count($result['sent']) . ' warning email(s) sent.');
    }

    public function history(Request $request): void
    {
        $service = new AttendanceWarningService();
        $emails = $service->history(Auth::id());
        foreach ($emails as &$e) {
            $student = $e['studentId'] ? User::findById($e['studentId']) : null;
            $e['student'] = $student ? ['fullName' => $student['profile']['fullName'] ?? '', 'rollNumber' => $student['rollNumber'] ?? ''] : null;
            $course = $e['courseId'] ? \App\Models\Course::findById($e['courseId']) : null;
            $e['course'] = $course ? ['title' => $course['title'], 'code' => $course['courseCode']] : null;
        }
        Response::success($emails);
    }

    public function resend(Request $request, array $params): void
    {
        $email = Database::instance()->findById('emails', $params['id']);
        if (!$email) {
            Response::notFound('Email record not found.');
        }
        if (($email['teacherId'] ?? null) !== Auth::id()) {
            Response::forbidden();
        }
        $service = new AttendanceWarningService();
        $result = $service->send($email['studentId'], $email['courseId'], Auth::id(), [
            'recipient' => $email['to'],
            'percentage' => $email['percentage'] ?? null,
        ]);
        if (!$result['ok']) {
            Response::error($result['error'], 422);
        }
        Response::success($result['email'], 'Email resent.');
    }
}
