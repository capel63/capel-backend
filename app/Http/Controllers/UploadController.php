<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UploadController extends Controller
{
    public function __invoke(string $path): BinaryFileResponse
    {
        abort_if(preg_match('#(^|/)\.#', $path), 403);

        $root = realpath(config('capel.uploads_path'));
        $file = $root ? realpath($root.DIRECTORY_SEPARATOR.$path) : false;

        abort_unless($file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file), 404);

        return response()->file($file, [
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
