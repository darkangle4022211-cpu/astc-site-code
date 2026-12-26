<?php

declare(strict_types=1);

namespace App\Models;

class Department extends Model
{
    protected static string $collection = 'departments';

    public static function withCounts(): array
    {
        $db = self::db();
        $departments = self::all([], ['sort' => ['name' => 1]]);
        foreach ($departments as &$dept) {
            $dept['students'] = $db->count('users', ['role' => 'student', 'departmentId' => $dept['_id']]);
            $dept['teachers'] = $db->count('users', ['role' => 'teacher', 'departmentId' => $dept['_id']]);
            $dept['courses'] = $db->count('courses', ['departmentId' => $dept['_id']]);
        }
        return $departments;
    }
}
