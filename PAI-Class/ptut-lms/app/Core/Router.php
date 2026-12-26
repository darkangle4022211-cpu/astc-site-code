<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Middleware\RoleMiddleware;

class Router
{
    private array $routes = [];

    public function add(string $method, string $path, array|callable $handler, array $options = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
            'roles' => $options['roles'] ?? null,       // null = public
            'auth' => $options['auth'] ?? (($options['roles'] ?? null) !== null),
            'csrf' => $options['csrf'] ?? ($options['auth'] ?? true),
            'rate' => $options['rate'] ?? null,          // ['bucket'=>, 'max'=>, 'window'=>]
        ];
    }

    public function get(string $path, array|callable $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    public function post(string $path, array|callable $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    public function put(string $path, array|callable $handler, array $options = []): void
    {
        $this->add('PUT', $path, $handler, $options);
    }

    public function delete(string $path, array|callable $handler, array $options = []): void
    {
        $this->add('DELETE', $path, $handler, $options);
    }

    public function patch(string $path, array|callable $handler, array $options = []): void
    {
        $this->add('PATCH', $path, $handler, $options);
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }
            $params = $this->match($route['path'], $request->path());
            if ($params === null) {
                continue;
            }

            $this->runMiddleware($route, $request, $params);
            return;
        }
        Response::notFound('Route not found: ' . $request->path());
    }

    private function runMiddleware(array $route, Request $request, array $params): void
    {
        if (!empty($route['rate'])) {
            RateLimitMiddleware::handle($request, $route['rate']);
        }

        if (!empty($route['csrf'])) {
            CsrfMiddleware::handle($request);
        }

        if (!empty($route['auth'])) {
            AuthMiddleware::handle($request);
        }

        if ($route['roles'] !== null) {
            RoleMiddleware::handle($route['roles']);
        }

        $handler = $route['handler'];
        if (is_callable($handler)) {
            $handler($request, $params);
            return;
        }

        [$controller, $method] = $handler;
        $instance = new $controller();
        $instance->$method($request, $params);
    }

    private function match(string $pattern, string $path): ?array
    {
        if ($pattern === $path) {
            return [];
        }
        $patternParts = explode('/', trim($pattern, '/'));
        $pathParts = explode('/', trim($path, '/'));
        if (count($patternParts) !== count($pathParts)) {
            return null;
        }
        $params = [];
        foreach ($patternParts as $i => $part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $params[trim($part, '{}')] = urldecode($pathParts[$i]);
            } elseif ($part !== $pathParts[$i]) {
                return null;
            }
        }
        return $params;
    }
}
