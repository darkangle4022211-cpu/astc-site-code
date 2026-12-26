<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;

class AuthController
{
    public function me(Request $request): void
    {
        $user = User::findById(Auth::id());
        if (!$user) {
            Response::unauthorized('Session expired.');
        }
        unset($user['passwordHash'], $user['resetToken'], $user['resetExpiresAt']);

        $dept = null;
        if (!empty($user['departmentId'])) {
            $dept = Database::instance()->findById('departments', $user['departmentId']);
        }
          $user['department'] = $dept;

          $user['fullName'] = $user['profile']['fullName'] ?? '';
          $user['avatar'] = $user['profile']['avatar'] ?? '';

          $user['unreadNotifications'] = NotificationService::unreadCount(Auth::id());
        $user['unreadMessages'] = $this->unreadMessageCount(Auth::id());
        Response::success($user);
    }

    private function unreadMessageCount(string $userId): int
    {
        $db = Database::instance();
        $chats = $db->find('chats', ['participants' => $userId]);
        $count = 0;
        foreach ($chats as $chat) {
            $filter = ['chatId' => $chat['_id'], 'readBy' => ['$ne' => $userId]];
            $count += $db->count('messages', $filter);
        }
        return $count;
    }

    public function login(Request $request): void
    {
        $data = $request->only(['email', 'password', 'role']);
        $v = Validator::make($data, [
            'email' => 'required|email|max:191',
            'password' => 'required|min:6',
            'role' => 'required|in:student,teacher,admin',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }

        $role = $data['role'];
        $email = trim($data['email']);
        $password = $data['password'];

        $user = User::findByRoleAndEmail($role, $email);
        if (!$user || !password_verify($password, $user['passwordHash'])) {
            $this->logActivity($user['_id'] ?? null, 'login_failed', $role, ['email' => $email]);
            Response::error('Invalid email or password.', 401);
        }
        if (($user['status'] ?? 'active') !== 'active') {
            $status = $user['status'] ?? 'active';
            $message = $status === 'suspended'
                ? 'Your account has been suspended. Please contact the administrator.'
                : 'Your account is inactive. Please contact the administrator.';
            Response::error($message, 403);
        }

        Auth::login($user);
        $this->logActivity($user['_id'], 'login', $role);

        $redirect = '/' . $role;
        Response::success(['redirect' => $redirect, 'role' => $role], 'Welcome back!');
    }

    public function logout(Request $request): void
    {
        $this->logActivity(Auth::id(), 'logout', Auth::role());
        Auth::logout();
        Response::success(null, 'Logged out successfully.');
    }

    public function forgot(Request $request): void
    {
        $data = $request->only(['email', 'role']);
        $v = Validator::make($data, ['email' => 'required|email', 'role' => 'required|in:student,teacher,admin']);
        if ($v->fails()) {
            Response::error('Please provide a valid email address.', 422, $v->errors());
        }

        $user = User::findByRoleAndEmail($data['role'], $data['email']);
        if (!$user) {
            // Do not reveal account existence
            Response::success(null, 'If an account exists for that email, a password reset link has been sent.');
        }

        $token = bin2hex(random_bytes(32));
        User::updateById($user['_id'], ['$set' => [
            'resetToken' => hash('sha256', $token),
            'resetExpiresAt' => new \MongoDB\BSON\UTCDateTime((time() + (int)config('security.resetTokenTtl')) * 1000),
        ]]);

        $resetUrl = config('app.url') . '/reset-password?token=' . $token . '&role=' . $user['role'];
        $uni = \App\Core\Setting::university();
        $html = "<h2>Password Reset</h2><p>Hello {$user['profile']['fullName']},</p><p>Click the button below to reset your password:</p>"
            . "<p><a href=\"{$resetUrl}\" style=\"display:inline-block;padding:12px 24px;background:#7c3aed;color:#fff;text-decoration:none;border-radius:8px;\">Reset Password</a></p>"
            . "<p>This link expires in 30 minutes. If you didn't request this, ignore this email.</p><p>{$uni['name']}</p>";

        \App\Core\Mailer::send($user['email'], 'Password Reset Request', $html);

        Response::success(null, 'If an account exists for that email, a password reset link has been sent.');
    }

    public function reset(Request $request): void
    {
        $data = $request->only(['token', 'role', 'password', 'password_confirmation']);
        $v = Validator::make($data, [
            'token' => 'required|min:32',
            'role' => 'required|in:student,teacher,admin',
            'password' => 'required|min:8',
            'password_confirmation' => 'required',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        if ($data['password'] !== $data['password_confirmation']) {
            Response::error('Passwords do not match.', 422);
        }

        $hash = hash('sha256', $data['token']);
        $user = User::findOne(['resetToken' => $hash, 'role' => $data['role']]);
        if (!$user) {
            Response::error('This reset link is invalid.', 400);
        }
        $expires = $user['resetExpiresAt'];
        $ts = $expires instanceof \DateTimeInterface ? $expires->getTimestamp() : (is_numeric($expires) ? (int)$expires / 1000 : 0);
        if ($ts < time()) {
            Response::error('This reset link has expired. Please request a new one.', 400);
        }

        User::updateById($user['_id'], ['$set' => [
            'passwordHash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => (int)config('security.passwordCost')]),
            'resetToken' => null,
            'resetExpiresAt' => null,
        ]]);

        NotificationService::create($user['_id'], 'security', 'Password changed', 'Your password was successfully reset.');
        Response::success(['role' => $data['role']], 'Password reset successfully. You can now log in.');
    }

    public function changePassword(Request $request): void
    {
        $data = $request->only(['current_password', 'new_password', 'new_password_confirmation']);
        $v = Validator::make($data, [
            'current_password' => 'required',
            'new_password' => 'required|min:8',
            'new_password_confirmation' => 'required',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }
        if ($data['new_password'] !== $data['new_password_confirmation']) {
            Response::error('New passwords do not match.', 422);
        }

        $user = User::findById(Auth::id());
        if (!$user || !password_verify($data['current_password'], $user['passwordHash'])) {
            Response::error('Your current password is incorrect.', 422);
        }

        User::updateById(Auth::id(), ['$set' => [
            'passwordHash' => password_hash($data['new_password'], PASSWORD_BCRYPT, ['cost' => (int)config('security.passwordCost')]),
        ]]);
        NotificationService::create(Auth::id(), 'security', 'Password changed', 'Your password was updated successfully.');
        Response::success(null, 'Password changed successfully.');
    }

    public function adminResetPassword(Request $request, array $params): void
    {
        $data = $request->only(['password']);
        $v = Validator::make($data, ['password' => 'required|min:8']);
        if ($v->fails()) {
            Response::error('Password must be at least 8 characters.', 422, $v->errors());
        }
        $user = User::findById($params['id']);
        if (!$user) {
            Response::notFound('User not found.');
        }
        User::updateById($params['id'], ['$set' => [
            'passwordHash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => (int)config('security.passwordCost')]),
        ]]);
        NotificationService::create($params['id'], 'security', 'Password reset by admin', 'An administrator reset your password. Please log in with the new password.');
        Response::success(null, 'Password reset successfully.');
    }

    private function logActivity(?string $userId, string $action, ?string $role, array $meta = []): void
    {
        if (!$userId) {
            return;
        }
        Database::instance()->insert('activity_logs', [
            'userId' => $userId,
            'role' => $role,
            'action' => $action,
            'meta' => $meta,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    }
}
