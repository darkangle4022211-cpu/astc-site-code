<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\Course;
use App\Services\NotificationService;

class NotificationController
{
    public function index(Request $request): void
    {
        $limit = min(50, max(5, (int)$request->query('limit', 30)));
        $unreadOnly = $request->query('unread') === 'true';
        Response::success([
            'items' => NotificationService::forUser(Auth::id(), $limit, $unreadOnly),
            'unreadCount' => NotificationService::unreadCount(Auth::id()),
        ]);
    }

    public function unreadCount(Request $request): void
    {
        Response::success(['count' => NotificationService::unreadCount(Auth::id())]);
    }

    public function markRead(Request $request, array $params): void
    {
        NotificationService::markRead(Auth::id(), $params['id'] ?? null);
        Response::success(null, 'Notification marked as read.');
    }

    public function markAllRead(Request $request): void
    {
        NotificationService::markRead(Auth::id());
        Response::success(null, 'All notifications marked as read.');
    }

    /**
     * Contacts available for chatting based on role.
     */
    public function contacts(Request $request): void
    {
        $db = \App\Core\Database::instance();
        $role = Auth::role();
        $out = [];

        if ($role === 'student') {
            $courses = Course::forStudent(Auth::id());
            $teacherIds = [];
            foreach ($courses as $course) {
                if (!empty($course['teacherId'])) {
                    $teacherIds[$course['teacherId']] = true;
                }
                foreach ($course['teacherIds'] ?? [] as $tid) {
                    $teacherIds[$tid] = true;
                }
            }
            foreach (array_keys($teacherIds) as $tid) {
                $t = \App\Models\User::findById($tid);
                if ($t) {
                    $out[] = [
                        'id' => (string)$t['_id'],
                        'fullName' => $t['profile']['fullName'] ?? 'Teacher',
                        'avatar' => $t['profile']['avatar'] ?? '',
                        'role' => 'teacher',
                        'designation' => $t['designation'] ?? 'Course Instructor',
                        'subtitle' => $t['designation'] ?? 'Course Instructor'
                    ];
                }
            }
            if (empty($out)) {
                $teachers = $db->find('users', ['role' => 'teacher', 'status' => 'active']);
                foreach ($teachers as $t) {
                    $out[] = [
                        'id' => (string)$t['_id'],
                        'fullName' => $t['profile']['fullName'] ?? 'Teacher',
                        'avatar' => $t['profile']['avatar'] ?? '',
                        'role' => 'teacher',
                        'designation' => 'Faculty Member',
                        'subtitle' => 'Faculty Member'
                    ];
                }
            }
        } elseif ($role === 'teacher') {
            $courses = Course::forTeacher(Auth::id());
            $studentIds = [];
            foreach ($courses as $course) {
                foreach ($db->find('enrollments', ['courseId' => $course['_id']]) as $e) {
                    $studentIds[$e['studentId']] = $e['studentId'];
                }
            }
            foreach ($studentIds as $sid) {
                $s = \App\Models\User::findById($sid);
                if ($s) {
                    $out[] = [
                        'id' => (string)$s['_id'],
                        'fullName' => $s['profile']['fullName'] ?? 'Student',
                        'avatar' => $s['profile']['avatar'] ?? '',
                        'role' => 'student',
                        'rollNumber' => $s['rollNumber'] ?? '',
                        'subtitle' => 'Student · ' . ($s['rollNumber'] ?? '')
                    ];
                }
            }
            if (empty($out)) {
                $students = $db->find('users', ['role' => 'student', 'status' => 'active']);
                foreach ($students as $s) {
                    $out[] = [
                        'id' => (string)$s['_id'],
                        'fullName' => $s['profile']['fullName'] ?? 'Student',
                        'avatar' => $s['profile']['avatar'] ?? '',
                        'role' => 'student',
                        'rollNumber' => $s['rollNumber'] ?? '',
                        'subtitle' => 'Student · ' . ($s['rollNumber'] ?? '')
                    ];
                }
            }
        } else {
            $teachers = $db->find('users', ['role' => 'teacher', 'status' => 'active']);
            foreach ($teachers as $t) {
                $out[] = [
                    'id' => (string)$t['_id'],
                    'fullName' => $t['profile']['fullName'] ?? 'Teacher',
                    'avatar' => $t['profile']['avatar'] ?? '',
                    'role' => 'teacher',
                    'designation' => $t['designation'] ?? 'Teacher',
                    'subtitle' => $t['designation'] ?? 'Teacher'
                ];
            }
        }

        // Sort alphabetically
        usort($out, fn($a, $b) => strcmp($a['fullName'], $b['fullName']));
        Response::success(normalize($out));
    }
}
