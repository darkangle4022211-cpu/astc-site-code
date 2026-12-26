<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Course extends Model
{
    protected static string $collection = 'courses';

    public static function findById(string $id): ?array
    {
        $course = parent::findById($id);
        if (!$course) {
            return null;
        }
        return self::hydrateTeachers($course);
    }

    public static function find(array $filter = [], array $options = []): array
    {
        $courses = parent::find($filter, $options);
        return array_map(fn($c) => self::hydrateTeachers($c), $courses);
    }

    public static function forTeacher(string $teacherId): array
    {
        $db = self::db();
        $mappings = $db->find('course_teachers', ['teacherId' => $teacherId]);
        $cids = array_map(fn($m) => $m['courseId'], $mappings);

        $allCourses = parent::find();
        $matched = [];
        foreach ($allCourses as $c) {
            $c = self::hydrateTeachers($c);
            $tids = (array) ($c['teacherIds'] ?? []);
            $singleTid = (string) ($c['teacherId'] ?? '');
            $createdBy = (string) ($c['createdBy'] ?? '');
            if (in_array($c['_id'], $cids, true) || $singleTid === $teacherId || in_array($teacherId, $tids, true) || $createdBy === $teacherId) {
                $matched[] = $c;
            }
        }
        return $matched;
    }

    public static function forStudent(string $studentId): array
    {
        $enrollments = Enrollment::find(['studentId' => $studentId]);
        $ids = array_map(fn($e) => $e['courseId'], $enrollments);
        if (!empty($ids)) {
            return self::find(['_id' => ['$in' => array_values(array_unique($ids))]], ['sort' => ['title' => 1]]);
        }

        $allCourses = parent::find();
        if (empty($allCourses)) {
            return [];
        }

        $user = User::findById($studentId);
        $progId = $user['programId'] ?? null;
        $matched = [];
        if ($progId) {
            foreach ($allCourses as $c) {
                if (($c['programId'] ?? '') === $progId) {
                    $matched[] = $c;
                    break;
                }
            }
        }
        if (empty($matched)) {
            $matched = [$allCourses[0]];
        }

        $db = self::db();
        foreach ($matched as $c) {
            $db->insert('enrollments', [
                'studentId' => $studentId,
                'courseId'  => $c['_id'],
                'enrolledAt' => Database::now(),
            ]);
        }
        return $matched;
    }

    public static function isTeacher(mixed $courseOrId, string $teacherId): bool
    {
        $course = is_array($courseOrId) ? $courseOrId : self::findById($courseOrId);
        if (!$course) {
            return false;
        }
        $tids = $course['teacherIds'] ?? [];
        if (in_array($teacherId, $tids, true)) {
            return true;
        }
        $teacherCourses = self::forTeacher($teacherId);
        foreach ($teacherCourses as $tc) {
            if ($tc['_id'] === $course['_id']) {
                return true;
            }
        }
        return false;
    }

    private static function hydrateTeachers(array $course): array
    {
        $db = self::db();
        $tids = $course['teacherIds'] ?? [];
        if (is_string($tids)) {
            $tids = json_decode($tids, true) ?: [];
        }

        if (isset($course['_id'])) {
            $mappings = $db->find('course_teachers', ['courseId' => $course['_id']]);
            foreach ($mappings as $m) {
                if (!empty($m['teacherId']) && !in_array($m['teacherId'], $tids, true)) {
                    $tids[] = $m['teacherId'];
                }
            }
        }

        $course['teacherIds'] = $tids;
        return $course;
    }
}
