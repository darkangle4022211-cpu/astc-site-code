<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Uploader;

class UploadController
{
    public function upload(Request $request): void
    {
        $folder = (string)$request->input('folder', 'misc');
        $folder = preg_replace('/[^a-z0-9\/_\-]/i', '', $folder) ?: 'misc';

        $files = $request->files('files');
        if (!$files) {
            Response::error('No file uploaded.', 422);
        }
        $result = Uploader::handleMany($files, $folder, ['allowed' => config('upload.allowed')]);
        if (!$result['ok']) {
            Response::error($result['error'], 422);
        }
        Response::success($result['files'], 'Upload successful.');
    }
}
