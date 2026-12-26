<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\User;

class ProfileController
{
    public function update(Request $request): void
    {
        $user = User::findById(Auth::id());
        $data = $request->only(['fullName', 'phone', 'address', 'gender', 'guardianName', 'guardianPhone', 'semester', 'designation', 'qualification']);
        $profile = $user['profile'] ?? [];

        if (isset($data['fullName'])) {
            $profile['fullName'] = trim($data['fullName']);
        }
        foreach (['phone', 'address', 'gender'] as $k) {
            if (isset($data[$k])) {
                $profile[$k] = $data[$k];
            }
        }

        $files = $request->files('avatar');
        if ($files && isset($files[0])) {
            $result = Uploader::handle($files[0], 'avatars', ['allowed' => [
                'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp',
            ]]);
            if ($result['ok']) {
                if (!empty($profile['avatar'])) {
                    Uploader::delete(ltrim($profile['avatar'], '/'));
                }
                $profile['avatar'] = $result['file']['url'];
            }
        }

        $set = ['profile' => $profile];
        if ($user['role'] === 'student') {
            $guardian = $user['guardian'] ?? [];
            if (isset($data['guardianName'])) {
                $guardian['name'] = $data['guardianName'];
            }
            if (isset($data['guardianPhone'])) {
                $guardian['phone'] = $data['guardianPhone'];
            }
            $set['guardian'] = $guardian;
            if (isset($data['semester'])) {
                $set['semester'] = (int)$data['semester'];
            }
        }
        if ($user['role'] === 'teacher') {
            foreach (['designation', 'qualification'] as $k) {
                if (isset($data[$k])) {
                    $set[$k] = $data[$k];
                }
            }
        }
        User::updateById(Auth::id(), ['$set' => $set]);
        Auth::refresh();
        Response::success(User::findById(Auth::id()), 'Profile updated.');
    }

    public function avatar(Request $request): void
    {
        $files = $request->files('avatar');
        if (!$files) {
            Response::error('No image uploaded.', 422);
        }
        $result = Uploader::handle($files[0], 'avatars', ['allowed' => [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp',
        ]]);
        if (!$result['ok']) {
            Response::error($result['error'], 422);
        }
        $user = User::findById(Auth::id());
        $profile = $user['profile'] ?? [];
        $old = $profile['avatar'] ?? null;
        $profile['avatar'] = $result['file']['url'];
        User::updateById(Auth::id(), ['$set' => ['profile' => $profile]]);
        if ($old) {
            Uploader::delete(ltrim($old, '/'));
        }
        Auth::refresh();
        Response::success(['avatar' => $result['file']['url']], 'Profile picture updated.');
    }
}
