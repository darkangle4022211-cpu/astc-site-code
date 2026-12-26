<?php
/**
 * PTUT LMS - Front controller.
 * All traffic routes through here. Configure your web server to point the
 * document root at /public and rewrite all requests to this file.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

App\Core\Session::start();

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

/* ---------------- Static assets ---------------- */
if (preg_match('#^/assets/(.*)$#', $path, $m)) {
    $file = PUBLIC_PATH . '/assets/' . rawurldecode($m[1]);
    if (is_file($file)) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mimeMap = [
            'css' => 'text/css', 'js' => 'application/javascript', 'png' => 'image/png',
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'svg' => 'image/svg+xml',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'ico' => 'image/x-icon',
            'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
        ];
        header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=3600');
        readfile($file);
        exit;
    }
    http_response_code(404);
    exit;
}

/* ---------------- Protected file serving (uploads) ---------------- */
if (preg_match('#^/uploads/(.*)$#', $path, $m)) {
    require_once APP_PATH . '/http/serve-file.php';
    serve_file($m[1]);
    exit;
}

/* ---------------- API ---------------- */
if (str_starts_with($path, '/api')) {
    $request = new App\Core\Request();
    $router = require CONFIG_PATH . '/routes.php';
    $router->dispatch($request);
}

/* ---------------- Pages ---------------- */
$pages = [
    '/' => 'landing.php',
    '/landing' => 'landing.php',
    '/how-to-use' => 'how-to-use.php',
    '/login' => 'login.php',
    '/forgot-password' => 'forgot-password.php',
    '/reset-password' => 'reset-password.php',
    '/student' => 'student/index.php',
    '/teacher' => 'teacher/index.php',
    '/admin' => 'admin/index.php',
];

if (isset($pages[$path])) {
    require_once PUBLIC_PATH . '/' . $pages[$path];
    exit;
}

http_response_code(404);
echo 'Not found';
