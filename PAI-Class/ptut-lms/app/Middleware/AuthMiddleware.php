<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

class AuthMiddleware
{
    public static function handle(Request $request): void
    {
        Auth::refresh();
        if (!Auth::check()) {
            Response::unauthorized('Authentication required. Please log in.');
        }
    }
}
