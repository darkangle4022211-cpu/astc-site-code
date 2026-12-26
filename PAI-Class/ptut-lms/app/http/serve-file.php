<?php

declare(strict_types=1);

/**
 * Protected upload file serving. Only authenticated users may access files.
 * Public profile pictures (avatars) and announcement assets are served without auth.
 */

function serve_file(string $relPath): void
{
    $relPath = basename($relPath);
    $parts = explode('/', $relPath);

    $full = realpath(UPLOAD_PATH . '/' . $relPath);
    $uploadRoot = realpath(UPLOAD_PATH);
    if (!$full || !$uploadRoot || !str_starts_with($full, $uploadRoot . DIRECTORY_SEPARATOR) || !is_file($full)) {
        http_response_code(404);
        exit;
    }

    $publicFolder = ($parts[0] ?? '') === 'avatars';

    if (!$publicFolder && !App\Core\Auth::check()) {
        App\Core\Response::unauthorized('Authentication required to download this file.');
    }

    header('Content-Type: ' . (mime_content_type($full) ?: 'application/octet-stream'));
    header('Content-Length: ' . filesize($full));
    header('Cache-Control: private, max-age=600');
    header('X-Content-Type-Options: nosniff');
    readfile($full);
    exit;
}
