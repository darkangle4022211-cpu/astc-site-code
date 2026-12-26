<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Ticket;
use App\Models\User;

class StatsService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    /* ------------------------- Student ------------------------- */

    public function studentDashboard(string $studentId): array
    {
        $courses = Course::forStudent($studentId);
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        $now = time();

        $subjectAttendance = [];
        $totalSessions = 0;
        $totalPresent = 0;
        foreach ($courses as $course) {
            $pct = AttendanceWarningService::percentage($studentId, $course['_id']);
            $subjectAttendance[] = [
                'courseId' => $course['_id'],
                'title' => $course['title'],
                'code' => $course['courseCode'],
                'creditHours' => $course['creditHours'],
                'percentage' => $pct,
            ];
            if ($pct !== null) {
                $totalSessions++;
                $totalPresent += (int)round($pct);
            }
        }
        $overallAttendance = $totalSessions ? round($totalPresent / $totalSessions, 2) : 0;

        $assignments = $courseIds
            ? Assignment::find(['courseId' => ['$in' => $courseIds], 'status' => ['$ne' => 'draft']], ['sort' => ['deadline' => 1]])
            : [];
        $pendingAssignments = 0;
        $submittedAssignments = 0;
        $upcomingDeadlines = [];
        foreach ($assignments as $a) {
            $sub = $this->db->findOne('submissions', ['assignmentId' => $a['_id'], 'studentId' => $studentId]);
            if ($sub) {
                $submittedAssignments++;
            } else {
                $pendingAssignments++;
                $deadline = $a['deadline'];
                $ts = $deadline instanceof \DateTimeInterface ? $deadline->getTimestamp() : strtotime((string)$deadline);
                if ($ts > $now) {
                    $upcomingDeadlines[] = ['assignmentId' => $a['_id'], 'title' => $a['title'], 'deadline' => $ts, 'courseId' => $a['courseId']];
                }
            }
        }
        usort($upcomingDeadlines, fn($a, $b) => $a['deadline'] <=> $b['deadline']);

        $results = $this->db->find('results', ['studentId' => $studentId, 'status' => 'published']);
        $gpaSum = 0;
        $creditSum = 0;
        $resultMap = [];
        foreach ($results as $r) {
            $course = Course::findById($r['courseId']);
            $credit = (float)($course['creditHours'] ?? 3);
            $gpa = (float)($r['gpa'] ?? 0);
            $gpaSum += $gpa * $credit;
            $creditSum += $credit;
            $resultMap[$r['courseId']] = $r;
        }
        $cgpa = $creditSum ? round($gpaSum / $creditSum, 2) : null;

        $announcements = $this->db->find('announcements', [
            'audience' => ['$in' => ['all', 'students']],
            '$or' => [['courseId' => ['$in' => $courseIds]], ['courseId' => null], ['departmentId' => $this->departmentOf($studentId)]],
        ], ['sort' => ['createdAt' => -1], 'limit' => 5]);

        $notifications = NotificationService::forUser($studentId, 10);

        return [
            'welcome' => $this->welcomeData($studentId),
            'overallAttendance' => $overallAttendance,
            'subjectAttendance' => $subjectAttendance,
            'assignments' => [
                'total' => count($assignments),
                'pending' => $pendingAssignments,
                'submitted' => $submittedAssignments,
                'upcomingDeadlines' => $upcomingDeadlines,
            ],
            'cgpa' => $cgpa,
            'results' => $results,
            'announcements' => $announcements,
            'notifications' => $notifications,
            'unreadNotifications' => NotificationService::unreadCount($studentId),
            'courseCount' => count($courses),
        ];
    }

    private function departmentOf(string $userId): ?string
    {
        $user = User::findById($userId);
        return $user['departmentId'] ?? null;
    }

    private function welcomeData(string $userId): array
    {
        $user = User::findById($userId);
        $profile = $user['profile'] ?? [];
        $dept = $user['departmentId'] ? $this->db->findById('departments', $user['departmentId']) : null;
        return [
            'fullName' => $profile['fullName'] ?? '',
            'avatar' => $profile['avatar'] ?? '',
            'rollNumber' => $user['rollNumber'] ?? '',
            'semester' => $user['semester'] ?? 1,
            'department' => $dept['name'] ?? '',
            'program' => $user['programId'] ? ($this->db->findById('programs', $user['programId'])['name'] ?? '') : '',
            'email' => $user['email'] ?? '',
        ];
    }

    /* ------------------------- Teacher ------------------------- */

    public function teacherDashboard(string $teacherId): array
    {
        $courses = Course::forTeacher($teacherId);
        $courseIds = array_map(fn($c) => $c['_id'], $courses);
        $today = (date('N') + 6) % 7;

        $todayClasses = [];
        foreach ($this->db->find('timetables', ['teacherId' => $teacherId, 'day' => $today], ['sort' => ['startTime' => 1]]) as $slot) {
            $course = Course::findById($slot['courseId']);
            $todayClasses[] = ['slot' => $slot, 'course' => $course];
        }

        $pending = $courseIds
            ? $this->db->count('assignments', ['courseId' => ['$in' => $courseIds]])
            : 0;

        $unsubmitted = 0;
        $totalStudents = 0;
        foreach ($this->db->find('assignments', $courseIds ? ['courseId' => ['$in' => $courseIds]] : []) as $a) {
            $enrolled = $this->db->count('enrollments', ['courseId' => $a['courseId']]);
            $submitted = $this->db->count('submissions', ['assignmentId' => $a['_id']]);
            $unsubmitted += max(0, $enrolled - $submitted);
            $totalStudents += $enrolled;
        }

        $leaveRequests = LeaveRequest::find(['teacherId' => $teacherId, 'status' => 'pending'], ['sort' => ['createdAt' => -1], 'limit' => 10]);

        $warnings = new AttendanceWarningService();
        $atRisk = $warnings->atRiskStudents($teacherId);

        $recentActivity = $this->db->find('activity_logs', ['userId' => $teacherId], ['sort' => ['createdAt' => -1], 'limit' => 10]);

        return [
            'courses' => $courses,
            'todayClasses' => $todayClasses,
            'pendingAssignments' => $pending,
            'unsubmittedSubmissions' => $unsubmitted,
            'totalStudents' => $totalStudents,
            'leaveRequests' => $leaveRequests,
            'atRiskStudents' => $atRisk,
            'recentActivity' => $recentActivity,
            'notifications' => NotificationService::forUser($teacherId, 10),
            'unreadNotifications' => NotificationService::unreadCount($teacherId),
        ];
    }

    public function teacherAttendanceOverview(string $teacherId): array
    {
        $courses = Course::forTeacher($teacherId);
        $out = [];
        foreach ($courses as $course) {
            $total = 0;
            $present = 0;
            foreach ($this->db->find('attendance', ['courseId' => $course['_id'], 'status' => 'submitted']) as $rec) {
                foreach ($rec['records'] ?? [] as $r) {
                    $total++;
                    if (in_array($r['status'] ?? '', ['present', 'leave'], true)) {
                        $present++;
                    }
                }
            }
            $out[] = [
                'courseId' => $course['_id'],
                'title' => $course['title'],
                'code' => $course['courseCode'],
                'sessions' => $this->db->count('attendance', ['courseId' => $course['_id'], 'status' => 'submitted']),
                'present' => $present,
                'total' => $total,
                'percentage' => $total ? round(($present / $total) * 100, 2) : null,
            ];
        }
        return $out;
    }

    /* ------------------------- Admin ------------------------- */

    public function adminDashboard(): array
    {
        $students = $this->db->count('users', ['role' => 'student', 'status' => 'active']);
        $teachers = $this->db->count('users', ['role' => 'teacher', 'status' => 'active']);
        $departments = $this->db->count('departments');
        $programs = $this->db->count('programs');
        $courses = $this->db->count('courses');
        $assignments = $this->db->count('assignments');
        $openTickets = $this->db->count('tickets', ['status' => ['$in' => ['open', 'assigned', 'in_progress']]]);
        $totalAttendance = $this->db->count('attendance');
        $submittedAttendance = $this->db->count('attendance', ['status' => 'submitted']);

        $recentUsers = $this->db->find('users', [], ['sort' => ['createdAt' => -1], 'limit' => 8, 'projection' => ['passwordHash' => 0]]);
        $recentActivity = $this->db->find('activity_logs', [], ['sort' => ['createdAt' => -1], 'limit' => 12]);
        $pendingLeave = $this->db->count('leave_requests', ['status' => 'pending']);

        // Department distribution
        $deptStats = [];
        foreach ($this->db->find('departments', [], ['sort' => ['name' => 1]]) as $dept) {
            $deptStats[] = [
                'name' => $dept['name'],
                'students' => $this->db->count('users', ['role' => 'student', 'departmentId' => $dept['_id']]),
                'teachers' => $this->db->count('users', ['role' => 'teacher', 'departmentId' => $dept['_id']]),
                'courses' => $this->db->count('courses', ['departmentId' => $dept['_id']]),
            ];
        }

        // Weekly activity trend (last 14 days)
        $trend = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = strtotime("-$i days");
            $start = new \MongoDB\BSON\UTCDateTime($day * 1000);
            $end = new \MongoDB\BSON\UTCDateTime(($day + 86400) * 1000);
            $trend[] = [
                'date' => date('M d', $day),
                'logins' => $this->db->count('activity_logs', ['action' => 'login', 'createdAt' => ['$gte' => $start, '$lt' => $end]]),
                'submissions' => $this->db->count('submissions', ['createdAt' => ['$gte' => $start, '$lt' => $end]]),
                'attendance' => $this->db->count('attendance', ['createdAt' => ['$gte' => $start, '$lt' => $end]]),
            ];
        }

        return [
            'students' => $students,
            'teachers' => $teachers,
            'departments' => $departments,
            'programs' => $programs,
            'courses' => $courses,
            'assignments' => $assignments,
            'openTickets' => $openTickets,
            'attendanceSessions' => $totalAttendance,
            'submittedAttendance' => $submittedAttendance,
            'pendingLeave' => $pendingLeave,
            'recentUsers' => $recentUsers,
            'recentActivity' => $recentActivity,
            'departmentStats' => $deptStats,
            'trend' => $trend,
            'unreadNotifications' => NotificationService::unreadCount(Auth::id()),
        ];
    }
}
