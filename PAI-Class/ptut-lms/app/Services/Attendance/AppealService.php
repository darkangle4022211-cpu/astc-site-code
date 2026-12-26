<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Course;
use App\Models\User;
use App\Services\NotificationService;
use RuntimeException;

/**
 * Student appeals against a specific attendance mark.
 *
 * Distinct from the generic support ticket: an appeal names one course and one
 * date, carries proof (a medical certificate, a letter), and — when a teacher
 * approves it — actually rewrites that day's attendance record. A ticket
 * cannot do the last part, which is the whole point.
 *
 * Approving an appeal mutates a graded academic record, so the flow is
 * deliberately strict: the session must exist, the student must have been
 * marked in it, only a teacher of that course may decide, and every decision
 * is written back onto the appeal for audit.
 */
final class AppealService
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    /** Marks a student may request. 'leave' counts as present for percentage. */
    private const REQUESTABLE = ['present', 'leave'];

    /**
     * Raise an appeal.
     *
     * @param array<int, array<string, mixed>> $attachments
     * @return array<string, mixed>
     */
    public function create(
        string $studentId,
        string $courseId,
        string $date,
        string $reason,
        string $requestedStatus = 'present',
        array $attachments = [],
    ): array {
        $db = Database::instance();

        if (!in_array($requestedStatus, self::REQUESTABLE, true)) {
            throw new RuntimeException('You can only request to be marked present or on leave.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new RuntimeException('Pick a valid date.');
        }
        if (mb_strlen(trim($reason)) < 10) {
            throw new RuntimeException('Explain briefly why this mark is wrong.');
        }

        $session = $db->findOne('attendance', ['courseId' => $courseId, 'date' => $date]);
        if (!$session) {
            throw new RuntimeException('No attendance was recorded for this subject on ' . $date . '.');
        }

        // The student must actually appear in that session, and there is no
        // point appealing a mark that is already in their favour.
        $current = null;
        foreach ((array) ($session['records'] ?? []) as $record) {
            if ((string) ($record['studentId'] ?? '') === $studentId) {
                $current = (string) ($record['status'] ?? '');
                break;
            }
        }
        if ($current === null) {
            throw new RuntimeException('You were not on the attendance sheet for that date.');
        }
        if (in_array($current, ['present', 'leave'], true)) {
            throw new RuntimeException('You are already marked ' . $current . ' on that date.');
        }

        if ($db->findOne('attendance_appeals', [
            'studentId' => $studentId,
            'courseId'  => $courseId,
            'date'      => $date,
            'status'    => self::STATUS_PENDING,
        ])) {
            throw new RuntimeException('You already have an appeal pending for that date.');
        }

        $appeal = [
            'studentId'       => $studentId,
            'courseId'        => $courseId,
            'sessionId'       => (string) $session['_id'],
            'date'            => $date,
            'currentStatus'   => $current,
            'requestedStatus' => $requestedStatus,
            'reason'          => trim($reason),
            'attachments'     => array_values($attachments),
            'status'          => self::STATUS_PENDING,
            'createdAt'       => Database::now(),
            'updatedAt'       => Database::now(),
        ];

        $appeal['_id'] = $db->insert('attendance_appeals', $appeal);

        $course = Course::findById($courseId);
        $student = User::findById($studentId);
        $studentName = $student['profile']['fullName'] ?? 'A student';

        $teacherIds = array_filter(array_unique(array_merge(
            (array)($course['teacherId'] ?? []),
            (array)($course['teacherIds'] ?? [])
        )));

        foreach ($teacherIds as $tid) {
            NotificationService::create(
                (string) $tid,
                'attendance',
                'Attendance appeal',
                $studentName . ' has appealed their attendance for ' . ($course['courseCode'] ?? '') . ' on ' . $date . '.',
                ['appealId' => $appeal['_id']],
            );
        }

        return $appeal;
    }

    /**
     * Teacher decision. Approving rewrites the attendance record.
     *
     * @return array<string, mixed>
     */
    public function decide(string $appealId, string $teacherId, bool $approve, string $note = ''): array
    {
        $db = Database::instance();

        $appeal = $db->findById('attendance_appeals', $appealId);
        if (!$appeal) {
            throw new RuntimeException('Appeal not found.');
        }
        if (($appeal['status'] ?? '') !== self::STATUS_PENDING) {
            throw new RuntimeException('This appeal has already been decided.');
        }

        $course = Course::findById((string) $appeal['courseId']);
        $teacherIds = array_map('strval', array_merge(
            (array)($course['teacherId'] ?? []),
            (array)($course['teacherIds'] ?? [])
        ));
        if ($teacherIds !== [] && !in_array($teacherId, $teacherIds, true)) {
            throw new RuntimeException('You do not teach this subject.');
        }

        if ($approve) {
            $this->applyToSession(
                (string) $appeal['sessionId'],
                (string) $appeal['studentId'],
                (string) $appeal['requestedStatus'],
                $teacherId,
            );
        }

        $status = $approve ? self::STATUS_APPROVED : self::STATUS_REJECTED;

        $db->updateById('attendance_appeals', $appealId, ['$set' => [
            'status'       => $status,
            'decidedBy'    => $teacherId,
            'decidedAt'    => Database::now(),
            'decisionNote' => trim($note),
        ]]);

        NotificationService::create(
            (string) $appeal['studentId'],
            'attendance',
            'Attendance appeal ' . $status,
            $approve
                ? 'Your attendance for ' . $appeal['date'] . ' has been corrected to ' . $appeal['requestedStatus'] . '.'
                : 'Your appeal for ' . $appeal['date'] . ' was not accepted.' . ($note !== '' ? ' Reason: ' . $note : ''),
            ['appealId' => $appealId],
        );

        Logger::info('Attendance appeal decided', [
            'appealId' => $appealId,
            'status'   => $status,
            'by'       => $teacherId,
        ]);

        return array_merge($appeal, ['status' => $status, 'decisionNote' => $note]);
    }

    /**
     * Rewrite one student's mark within a submitted session.
     *
     * Mongo cannot update an array element by predicate without a positional
     * operator, and the sheet is small, so it is read, edited and written
     * back. The previous value is preserved on the record itself so the change
     * is auditable from the attendance data alone, not only from the appeal.
     */
    private function applyToSession(string $sessionId, string $studentId, string $newStatus, string $teacherId): void
    {
        $db = Database::instance();

        $session = $db->findById('attendance', $sessionId);
        if (!$session) {
            throw new RuntimeException('The attendance session no longer exists.');
        }

        $records = (array) ($session['records'] ?? []);
        $found = false;

        foreach ($records as $i => $record) {
            if ((string) ($record['studentId'] ?? '') !== $studentId) {
                continue;
            }
            $records[$i]['previousStatus'] = $record['status'] ?? null;
            $records[$i]['status'] = $newStatus;
            $records[$i]['amendedBy'] = $teacherId;
            $records[$i]['amendedAt'] = Database::now();
            $records[$i]['amendedVia'] = 'appeal';
            $found = true;
            break;
        }

        if (!$found) {
            throw new RuntimeException('That student is not on this attendance sheet.');
        }

        $db->updateById('attendance', $sessionId, ['$set' => ['records' => $records]]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forStudent(string $studentId): array
    {
        $db = Database::instance();
        $appeals = $db->find(
            'attendance_appeals',
            ['studentId' => $studentId],
            ['sort' => ['createdAt' => -1], 'limit' => 50],
        );
        if (empty($appeals)) {
            $appeals = $db->find('attendance_appeals', ['studentId' => $studentId]);
        }
        return array_map([$this, 'decorate'], $appeals);
    }

    /**
     * Pending appeals across everything a teacher teaches.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forTeacher(string $teacherId, bool $pendingOnly = true): array
    {
        $courses = Course::forTeacher($teacherId);
        $courseIds = array_map(static fn(array $c): string => (string) $c['_id'], $courses);
        if (empty($courseIds)) {
            return [];
        }

        $filter = ['courseId' => ['$in' => $courseIds]];
        if ($pendingOnly) {
            $filter['status'] = self::STATUS_PENDING;
        }

        $db = Database::instance();
        $appeals = $db->find('attendance_appeals', $filter, ['sort' => ['createdAt' => -1], 'limit' => 100]);
        if (empty($appeals)) {
            $appeals = $db->find('attendance_appeals', $filter);
        }

        return array_map([$this, 'decorate'], $appeals);
    }

    public static function pendingCount(string $teacherId): int
    {
        $courses = Course::forTeacher($teacherId);
        $courseIds = array_map(static fn(array $c): string => (string) $c['_id'], $courses);
        if (empty($courseIds)) {
            return 0;
        }
        return Database::instance()->count('attendance_appeals', [
            'courseId' => ['$in' => $courseIds],
            'status'   => self::STATUS_PENDING,
        ]);
    }

    /**
     * @param array<string, mixed> $appeal
     * @return array<string, mixed>
     */
    private function decorate(array $appeal): array
    {
        $student = User::findById((string) ($appeal['studentId'] ?? ''));
        $course = Course::findById((string) ($appeal['courseId'] ?? ''));

        $appeal['studentName'] = $student['profile']['fullName'] ?? 'Unknown';
        $appeal['rollNumber']  = $student['rollNumber'] ?? '';
        $appeal['courseTitle'] = $course['title'] ?? '';
        $appeal['courseCode']  = $course['courseCode'] ?? '';

        return $appeal;
    }
}
