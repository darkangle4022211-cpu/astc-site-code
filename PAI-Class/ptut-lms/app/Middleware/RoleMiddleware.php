<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

class RoleMiddleware
{
    public static function handle(array $roles): void
    {
        $role = Auth::role();
        if ($role === null) {
            Response::unauthorized('Authentication required.');
        }
        if (!in_array($role, $roles, true)) {
            Response::forbidden('You do not have permission to access this resource.');
        }
    }
}
