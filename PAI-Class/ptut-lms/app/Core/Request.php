<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    private array $query;
    private array $body;
    private array $files;
    private string $method;
    private string $path;
    private array $headers;
    private array $server;

    public function __construct()
    {
        $this->server = $_SERVER;
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $this->query = $_GET ?? [];
        $this->headers = $this->collectHeaders();
        $this->files = $_FILES ?? [];
        $this->body = $this->collectBody();
    }

    private function collectHeaders(): array
    {
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = $value;
            }
        }
        return $headers;
    }

    private function collectBody(): array
    {
        $contentType = $this->header('content-type', '');
        if ($this->method === 'POST' || $this->method === 'PUT' || $this->method === 'PATCH' || $this->method === 'DELETE') {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw !== '') {
                if (str_contains($contentType, 'application/json')) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                } elseif (str_contains($contentType, 'multipart/form-data')) {
                    return $_POST ?? [];
                } else {
                    parse_str($raw, $parsed);
                    if (is_array($parsed)) {
                        return $parsed;
                    }
                }
            }
        }
        return $_POST ?? [];
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function only(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            if (isset($this->body[$key])) {
                $data[$key] = $this->body[$key];
            }
        }
        return $data;
    }

    public function file(string $key): ?array
    {
        if (!isset($this->files[$key])) {
            return null;
        }
        $file = $this->files[$key];
        if (is_array($file['name'])) {
            $result = [];
            foreach ($file['name'] as $i => $name) {
                $result[] = [
                    'name' => $name,
                    'type' => $file['type'][$i],
                    'tmp_name' => $file['tmp_name'][$i],
                    'error' => $file['error'][$i],
                    'size' => $file['size'][$i],
                ];
            }
            return $result;
        }
        return [$file];
    }

    public function files(string $key): array
    {
        return $this->file($key) ?? [];
    }

    public function header(string $name, mixed $default = null): mixed
    {
        $name = strtolower($name);
        return $this->headers[$name] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('authorization', '');
        if (preg_match('/Bearer\s+(\S+)/i', $auth, $m)) {
            return $m[1];
        }
        return null;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function isJson(): bool
    {
        return str_contains($this->header('content-type', ''), 'application/json');
    }
}
