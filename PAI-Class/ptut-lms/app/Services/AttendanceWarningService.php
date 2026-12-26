<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Mailer;
use App\Models\WarningEmail;
use App\Models\User;

class AttendanceWarningService
{
    private float $threshold;

    public function __construct(?float $threshold = null)
    {
        $this->threshold = $threshold ?? (float)(\App\Core\Setting::get('attendance', ['threshold' => 70])['threshold'] ?? 70);
    }

    public function threshold(): float
    {
        return $this->threshold;
    }

    /**
     * Compute attendance percentage for a student in a course.
     */
    public static function percentage(string $studentId, string $courseId): ?float
    {
        $db = Database::instance();
        $records = $db->find('attendance', ['courseId' => $courseId, 'status' => 'submitted']);
        if (!$records) {
            return null;
        }
        $total = 0;
        $present = 0;
        foreach ($records as $rec) {
            foreach ($rec['records'] ?? [] as $r) {
                if (($r['studentId'] ?? null) !== $studentId) {
                    continue;
                }
                $total++;
                if (in_array($r['status'] ?? '', ['present', 'leave'], true)) {
                    $present++;
                }
            }
        }
        if ($total === 0) {
            return null;
        }
        return round(($present / $total) * 100, 2);
    }

    /**
     * Find all students below threshold for a teacher's courses.
     */
    public function atRiskStudents(string $teacherId): array
    {
        $db = Database::instance();
        $courses = \App\Models\Course::forTeacher($teacherId);
        $results = [];

        foreach ($courses as $course) {
            $enrollments = $db->find('enrollments', ['courseId' => $course['_id']]);
            foreach ($enrollments as $enroll) {
                $pct = self::percentage($enroll['studentId'], $course['_id']);
                if ($pct === null || $pct >= $this->threshold) {
                    continue;
                }
                $student = User::findById($enroll['studentId']);
                if (!$student) {
                    continue;
                }
                $results[] = [
                    'student' => $student,
                    'course' => $course,
                    'percentage' => $pct,
                    'lastSentAt' => $this->lastSentAt($enroll['studentId'], $course['_id']),
                    'email' => $student['email'],
                ];
            }
        }

        usort($results, fn($a, $b) => $a['percentage'] <=> $b['percentage']);
        return $results;
    }

    public function lastSentAt(string $studentId, string $courseId): ?string
    {
        $email = WarningEmail::findOne(
            ['studentId' => $studentId, 'courseId' => $courseId, 'kind' => 'attendance_warning', 'status' => 'sent'],
            ['sort' => ['createdAt' => -1]]
        );
        return $email['sentAt'] ?? null;
    }

    public function send(string $studentId, string $courseId, string $teacherId, array $options = []): array
    {
        $db = Database::instance();
        $student = User::findById($studentId);
        $course = \App\Models\Course::findById($courseId);
        if (!$student || !$course) {
            return ['ok' => false, 'error' => 'Student or course not found.'];
        }
        $pct = $options['percentage'] ?? self::percentage($studentId, $courseId);
        if ($pct === null) {
            return ['ok' => false, 'error' => 'No attendance data available for this student in this course.'];
        }

        $template = EmailTemplateService::attendanceWarning($student, $course, $pct);
        $recipient = $options['recipient'] ?? $student['email'];

        $result = Mailer::send($recipient, $template['subject'], $template['body'], [
            'kind' => 'attendance_warning',
            'studentId' => $studentId,
            'courseId' => $courseId,
            'teacherId' => $teacherId,
            'percentage' => $pct,
        ]);

        $db->update('emails', ['_id' => \MongoDB\BSON\ObjectId::createFromString($result['_id'])], ['$set' => [
            'studentId' => $studentId,
            'courseId' => $courseId,
            'teacherId' => $teacherId,
            'kind' => 'attendance_warning',
            'percentage' => $pct,
        ]]);

        NotificationService::create(
            $studentId,
            'warning',
            'Attendance Warning',
            "Your attendance in {$course['title']} has dropped to {$pct}%. A warning email has been sent to your registered email address.",
            ['courseId' => $courseId]
        );

        return ['ok' => true, 'email' => $result];
    }

    public function history(string $teacherId, int $limit = 50): array
    {
        return WarningEmail::find(
            ['teacherId' => $teacherId, 'kind' => 'attendance_warning'],
            ['sort' => ['createdAt' => -1], 'limit' => $limit]
        );
    }

    /**
     * Send warnings for all at-risk students (used by scheduled job / manual trigger).
     */
    public function sendAll(string $teacherId, bool $onlyNeverWarned = false): array
    {
        $atRisk = $this->atRiskStudents($teacherId);
        $sent = [];
        $skipped = [];
        foreach ($atRisk as $item) {
            if ($onlyNeverWarned && !empty($item['lastSentAt'])) {
                $skipped[] = ['student' => $item['student']['profile']['fullName'] ?? '', 'reason' => 'already warned'];
                continue;
            }
            $res = $this->send($item['student']['_id'], $item['course']['_id'], $teacherId, ['percentage' => $item['percentage']]);
            if ($res['ok']) {
                $sent[] = $item;
            } else {
                $skipped[] = ['student' => $item['student']['profile']['fullName'] ?? '', 'reason' => $res['error']];
            }
        }
        return ['sent' => $sent, 'skipped' => $skipped, 'atRiskCount' => count($atRisk)];
    }
}
