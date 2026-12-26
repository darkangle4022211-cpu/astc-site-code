<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Setting;
use App\Core\Validator;

class SettingsController
{
    public function get(Request $request): void
    {
        $role = Auth::role();
        $settings = Setting::all();

        // Students and teachers may see non-sensitive settings only
        if ($role !== 'admin') {
            Response::success([
                'university' => $settings['university'] ?? [],
                'attendance' => $settings['attendance'] ?? ['threshold' => 70],
                'announcementsEnabled' => true,
            ]);
        }
        Response::success($settings);
    }

    public function update(Request $request): void
    {
        $data = $request->only(['university', 'email', 'security', 'attendance', 'system']);
        if (isset($data['university']) && is_array($data['university'])) {
            Setting::set('university', array_merge(Setting::university(), array_filter($data['university'], fn($v) => $v !== null)));
        }
        if (isset($data['email']) && is_array($data['email'])) {
            $existing = Setting::get('email', []);
            Setting::set('email', array_merge($existing, $data['email']));
        }
        if (isset($data['security']) && is_array($data['security'])) {
            $existing = Setting::get('security', []);
            Setting::set('security', array_merge($existing, $data['security']));
        }
        if (isset($data['attendance']) && is_array($data['attendance'])) {
            $existing = Setting::get('attendance', ['threshold' => 70]);
            Setting::set('attendance', array_merge($existing, $data['attendance']));
        }
        if (isset($data['system']) && is_array($data['system'])) {
            Setting::set('system', $data['system']);
        }
        Database::instance()->insert('activity_logs', [
            'userId' => Auth::id(),
            'role' => 'admin',
            'action' => 'updated system settings',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
        Response::success(Setting::all(), 'Settings updated.');
    }
}
