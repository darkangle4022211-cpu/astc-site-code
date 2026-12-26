<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

class Auth
{
    public const ROLES = ['student', 'teacher', 'admin'];

    public static function user(): ?array
    {
        if (!Session::has('auth_user')) {
            return null;
        }
        return Session::get('auth_user');
    }

    public static function id(): ?string
    {
        $user = self::user();
        return $user['id'] ?? null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user['role'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function attempt(string $email, string $password, string $expectedRole): array
    {
        $user = User::findByEmail($email);
        if (!$user || !password_verify($password, $user['passwordHash'])) {
            return ['ok' => false, 'message' => 'Invalid email or password.'];
        }
        if ($user['role'] !== $expectedRole) {
            return ['ok' => false, 'message' => 'This account is not registered as ' . ucfirst($expectedRole) . '. Please use the correct login portal.'];
        }
        if (($user['status'] ?? 'active') === 'suspended') {
            return ['ok' => false, 'message' => 'Your account has been suspended. Please contact the administrator.'];
        }
        if (($user['status'] ?? 'active') === 'inactive') {
            return ['ok' => false, 'message' => 'Your account is inactive. Please contact the administrator.'];
        }
        return ['ok' => true, 'user' => $user];
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('auth_user', self::snapshot($user));
        Session::set('login_time', time());
        Database::instance()->updateById('users', (string)$user['_id'], ['$set' => ['lastLoginAt' => Database::now()]]);
    }

    public static function refresh(): void
    {
        $id = self::id();
        if (!$id) {
            return;
        }
        $user = Database::instance()->findById('users', $id);
        if (!$user || ($user['status'] ?? 'active') !== 'active') {
            self::logout();
            return;
        }
        Session::set('auth_user', self::snapshot($user));
    }

    public static function snapshot(array $user): array
    {
        $profile = $user['profile'] ?? [];
        return [
            'id' => (string)$user['_id'],
            '_id' => (string)$user['_id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'fullName' => $profile['fullName'] ?? 'User',
            'avatar' => $profile['avatar'] ?? '',
            'departmentId' => $user['departmentId'] ?? null,
            'rollNumber' => $user['rollNumber'] ?? null,
            'status' => $user['status'] ?? 'active',
        ];
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}
