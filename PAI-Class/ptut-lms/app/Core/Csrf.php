<?php

declare(strict_types=1);

namespace App\Core;

class Csrf
{
    public static function token(): string
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function validate(?string $token): bool
    {
        if (!config('security.csrf', true)) {
            return true;
        }
        $session = Session::get('csrf_token');
        return is_string($token) && is_string($session) && hash_equals($session, $token);
    }

    public static function validateRequest(Request $request): bool
    {
        $token = $request->header('x-csrf-token')
            ?? $request->input('_csrf')
            ?? $request->header('x-xsrf-token');
        return self::validate(is_string($token) ? $token : null);
    }
}
