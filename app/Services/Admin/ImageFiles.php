<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final class ImageFiles
{
    public const MAX_BYTES = 4 * 1024 * 1024;

    public const TYPES = [
        'image/png' => ['png', "\x89PNG"],
        'image/jpeg' => ['jpg', "\xFF\xD8\xFF"],
        'image/webp' => ['webp', 'RIFF'],
    ];

    public static function problem(UploadedFile $file): ?string
    {
        return isset(self::TYPES[(string) $file->getMimeType()]) && $file->getSize() <= self::MAX_BYTES ? null : 'Upload a PNG, JPEG or WebP image up to 4 MB.';
    }

    public static function storeUpload(string $folder, UploadedFile $file): string
    {
        return self::store($folder, (string) @file_get_contents($file->getRealPath()), (string) $file->getMimeType());
    }

    public static function store(string $folder, string $bytes, string $mime): string
    {
        $type = self::TYPES[$mime] ?? null;
        if (! $type || $bytes === '' || strlen($bytes) > self::MAX_BYTES || ! str_starts_with($bytes, $type[1])) {
            throw new AdminError('Image file is invalid or exceeds 4 MB.');
        }
        if ($type[0] === 'webp' && substr($bytes, 8, 4) !== 'WEBP') {
            throw new AdminError('Image file is invalid.');
        }
        $directory = config('capel.uploads_path').DIRECTORY_SEPARATOR.$folder;
        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new AdminError('Unable to save the image.');
        }
        $name = Str::uuid().'.'.$type[0];
        $handle = @fopen($directory.DIRECTORY_SEPARATOR.$name, 'xb');
        if (! $handle || fwrite($handle, $bytes) !== strlen($bytes)) {
            $handle && fclose($handle);
            throw new AdminError('Unable to save the image.');
        }
        fclose($handle);

        return "/uploads/{$folder}/{$name}";
    }

    public static function isLocal(?string $image, string ...$folders): bool
    {
        return is_string($image) && preg_match('#^(?:/api)?/uploads/(?:'.implode('|', array_map('preg_quote', $folders)).')/#', $image) === 1;
    }

    public static function isDrive(?string $image, string ...$types): bool
    {
        return is_string($image) && preg_match('#^(?:/api)?/google-drive/(?:'.implode('|', array_map('preg_quote', $types)).')-images/#', $image) === 1;
    }

    public static function remove(?string $image, string ...$folders): void
    {
        if ($image && preg_match('#^(?:/api)?/uploads/('.implode('|', array_map('preg_quote', $folders)).')/#', $image, $match)) {
            @unlink(config('capel.uploads_path').DIRECTORY_SEPARATOR.$match[1].DIRECTORY_SEPARATOR.basename($image));
        }
    }
}
