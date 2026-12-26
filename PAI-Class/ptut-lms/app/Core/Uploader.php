<?php

declare(strict_types=1);

namespace App\Core;

class Uploader
{
    public static function handle(array $file, string $folder = 'misc', array $rules = []): array
    {
        $maxSize = $rules['maxSize'] ?? config('upload.maxSize');
        $allowed = $rules['allowed'] ?? config('upload.allowed');

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'No file uploaded.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed (code ' . $file['error'] . ').'];
        }
        if ((int)$file['size'] > $maxSize) {
            return ['ok' => false, 'error' => 'File exceeds maximum size of ' . round($maxSize / 1048576, 1) . ' MB.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: $file['type'];

        $ext = $allowed[$mime] ?? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array_values($allowed), true)) {
            return ['ok' => false, 'error' => 'File type is not allowed. Allowed types: PDF, images, DOC/DOCX, XLS/XLSX, TXT, ZIP.'];
        }

        $originalName = basename($file['name']);
        $safeName = bin2hex(random_bytes(12)) . '.' . $ext;
        $relDir = trim($folder, '/');
        $absDir = UPLOAD_PATH . '/' . $relDir;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0775, true);
        }
        $dest = $absDir . '/' . $safeName;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            if (!@copy($file['tmp_name'], $dest)) {
                return ['ok' => false, 'error' => 'Unable to store uploaded file.'];
            }
            @unlink($file['tmp_name']);
        }

        return [
            'ok' => true,
            'file' => [
                'name' => $originalName,
                'path' => $relDir . '/' . $safeName,
                'url' => '/uploads/' . $relDir . '/' . $safeName,
                'size' => (int)$file['size'],
                'mime' => $mime,
                'ext' => $ext,
            ],
        ];
    }

    public static function handleMany(array $files, string $folder = 'misc', array $rules = []): array
    {
        $uploaded = [];
        $errors = [];
        foreach ($files as $file) {
            $result = self::handle($file, $folder, $rules);
            if ($result['ok']) {
                $uploaded[] = $result['file'];
            } else {
                $errors[] = $result['error'];
            }
        }
        if (!$uploaded && $errors) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }
        return ['ok' => true, 'files' => $uploaded, 'errors' => $errors];
    }

    public static function delete(?string $path): void
    {
        if (!$path || str_starts_with($path, 'http')) {
            return;
        }
        $file = UPLOAD_PATH . '/' . ltrim($path, '/');
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
