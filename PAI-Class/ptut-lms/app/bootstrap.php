<?php
/**
 * PTUT LMS - Application bootstrap
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('PUBLIC_PATH', BASE_PATH . '/public');

/**
 * Load environment variables from a .env file.
 */
function load_env_file(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '') {
            continue;
        }

        if (!array_key_exists($key, $_ENV) || $_ENV[$key] === '') {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

load_env_file(BASE_PATH . '/.env');

if (PHP_OS_FAMILY === 'Windows') {
    if (!ini_get('curl.cainfo') || !is_file((string) ini_get('curl.cainfo'))) {
        $caCandidates = [
            'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
            'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt',
            'C:/Program Files/Git/etc/pki/ca-trust/extracted/openssl/ca-bundle.trust.crt',
            'C:/curl/bin/curl-ca-bundle.crt',
            'C:/windows/system32/curl-ca-bundle.crt',
        ];
        foreach ($caCandidates as $bundle) {
            if (is_file($bundle)) {
                ini_set('curl.cainfo', $bundle);
                ini_set('openssl.cafile', $bundle);
                break;
            }
        }
    }
}

require_once CONFIG_PATH . '/config.php';

$GLOBALS['ptut_config'] = require CONFIG_PATH . '/config.php';

if (!extension_loaded('mongodb')) {
    if (!class_exists('MongoDB\BSON\ObjectId', false)) {
        class MongoPolyfillObjectId {
            private string $id;
            public function __construct(?string $id = null) {
                if ($id !== null && strlen($id) === 24 && ctype_xdigit($id)) {
                    $this->id = $id;
                } else {
                    $this->id = bin2hex(random_bytes(12));
                }
            }
            public static function createFromString(string $id): MongoPolyfillObjectId {
                return new self($id);
            }
            public function __toString(): string {
                return $this->id;
            }
        }
        class_alias('MongoPolyfillObjectId', 'MongoDB\BSON\ObjectId');
    }
    if (!class_exists('MongoDB\BSON\UTCDateTime', false)) {
        class MongoPolyfillUTCDateTime {
            private int $ms;
            public function __construct(mixed $ms = null) {
                if ($ms instanceof \DateTimeInterface) {
                    $this->ms = (int)($ms->getTimestamp() * 1000);
                } elseif ($ms === null) {
                    $this->ms = (int)round(microtime(true) * 1000);
                } else {
                    $this->ms = (int)$ms;
                }
            }
            public function toDateTime(): \DateTime {
                $dt = new \DateTime();
                $dt->setTimestamp((int)round($this->ms / 1000));
                return $dt;
            }
            public function __toString(): string {
                return (string)$this->ms;
            }
        }
        class_alias('MongoPolyfillUTCDateTime', 'MongoDB\BSON\UTCDateTime');
    }
    if (!class_exists('MongoDB\BSON\Binary', false)) {
        class MongoPolyfillBinary {
            private string $data;
            public function __construct(string $data, int $type = 0) {
                $this->data = $data;
            }
            public function getData(): string {
                return $this->data;
            }
        }
        class_alias('MongoPolyfillBinary', 'MongoDB\BSON\Binary');
    }
}

date_default_timezone_set(config('app.timezone', 'Asia/Karachi'));

mb_internal_encoding('UTF-8');

/*
 * PSR-4 style autoloader for the application namespace.
 */
spl_autoload_register(function (string $class): void {
    if (strpos($class, 'App\\') !== 0) {
        return;
    }
    $relative = substr($class, 4);
    $file = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

/*
 * Global error & exception handling.
 */
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    $debug = config('app.debug');
    $payload = [
        'success' => false,
        'message' => $debug ? $e->getMessage() : 'An unexpected error occurred.',
        'code'    => 500,
    ];
    if ($debug) {
        $payload['trace'] = $e->getTrace();
    }
    App\Core\Logger::error($e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);
    if (php_sapi_name() !== 'cli') {
        App\Core\Response::json($payload, 500);
    }
    exit(1);
});

set_error_handler(function ($level, $message, $file, $line): bool {
    if (!(error_reporting() & $level)) {
        return false;
    }
    if ($level === E_DEPRECATED || $level === E_USER_DEPRECATED) {
        App\Core\Logger::warning($message, ['file' => $file, 'line' => $line]);
        return true;
    }
    throw new ErrorException($message, 0, $level, $file, $line);
});

/*
 * Retrieve a config value using dot notation.
 */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['ptut_config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (is_array($value) && array_key_exists($segment, $value)) {
            $value = $value[$segment];
        } else {
            return $default;
        }
    }
    return $value;
}

/*
 * Simple helper for output escaping.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/*
 * Convert a MongoDB\BSON\ObjectId / raw value into a plain serializable array.
 */
function normalize(mixed $value): mixed
{
    if ($value instanceof MongoDB\BSON\ObjectId) {
        return (string)$value;
    }
    if ($value instanceof MongoDB\BSON\UTCDateTime) {
        return $value->toDateTime()->format('c');
    }
    if ($value instanceof MongoDB\BSON\Binary) {
        return bin2hex($value->getData());
    }
    if (is_array($value)) {
        $out = [];
        foreach ($value as $k => $v) {
            $out[$k] = normalize($v);
        }
        return $out;
    }
    if (is_object($value)) {
        return normalize(get_object_vars($value));
    }
    return $value;
}

function storage_path(string $path = ''): string
{
    return rtrim(STORAGE_PATH, '/') . '/' . ltrim($path, '/');
}
