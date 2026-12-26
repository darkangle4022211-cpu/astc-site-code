<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;

class RateLimitMiddleware
{
    public static function handle(Request $request, array $rule): void
    {
        $bucket = $rule['bucket'] ?? 'global';
        $max = $rule['max'] ?? 30;
        $window = $rule['window'] ?? 60;
        $limiter = new RateLimiter($bucket, $max, $window);
        $key = $bucket . ':' . $request->ip();
        if (!$limiter->attempt($key)) {
            Response::error('Too many requests. Please try again later.', 429);
        }
    }
}
