<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class User
{
    public static function db(): Database
    {
        return Database::instance();
    }

    public static function findByEmail(string $email): ?array
    {
        return self::db()->findOne('users', ['email' => strtolower(trim($email))]);
    }

    public static function findById(string $id): ?array
    {
        return self::db()->findById('users', $id);
    }

    public static function updateById(string $id, array $update): void
    {
        self::db()->update('users', ['_id' => new \MongoDB\BSON\ObjectId($id)], $update);
    }

    public static function find(array $filter = [], array $options = []): array
    {
        return self::db()->find('users', $filter, $options);
    }

    public static function findOne(array $filter = [], array $options = []): ?array
    {
        return self::db()->findOne('users', $filter, $options);
    }

    public static function findByRoleAndEmail(string $role, string $email): ?array
    {
        return self::db()->findOne('users', ['role' => $role, 'email' => strtolower(trim($email))]);
    }

    public static function create(array $data, string $role): array
    {
        $db = self::db();
        $profile = $data['profile'] ?? [];
        $profile['fullName'] = trim($data['fullName'] ?? $profile['fullName'] ?? '');
        $user = [
            'email' => strtolower(trim($data['email'])),
            'passwordHash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => config('security.passwordCost', 12)]),
            'role' => $role,
            'profile' => $profile,
            'departmentId' => $data['departmentId'] ?? null,
            'tenantId' => $data['tenantId'] ?? 'ptut',
            'status' => $data['status'] ?? 'active',
            'lastLoginAt' => null,
            'resetToken' => null,
            'resetExpiresAt' => null,
        ];

        if ($role === 'student') {
            $user['rollNumber'] = $data['rollNumber'] ?? null;
            $user['admissionYear'] = $data['admissionYear'] ?? null;
            $user['programId'] = $data['programId'] ?? null;
            $user['semester'] = (int)($data['semester'] ?? 1);
            $user['guardian'] = $data['guardian'] ?? [];
        }

        if ($role === 'teacher') {
            $user['employeeId'] = $data['employeeId'] ?? null;
            $user['designation'] = $data['designation'] ?? 'Lecturer';
            $user['qualification'] = $data['qualification'] ?? '';
            $user['courses'] = $data['courses'] ?? [];
        }

        $user['_id'] = $db->insert('users', $user);
        return normalize($user);
    }
}
