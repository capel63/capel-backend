<?php

namespace App\Services\Admin;

use ZipArchive;

final class CodeImageArchive
{
    public const MAX_ZIP_BYTES = 250_000_000;

    private const MAX_IMAGE_BYTES = 4 * 1024 * 1024;

    private const MAX_EXPANDED_BYTES = 100 * 1024 * 1024;

    private const MAX_ENTRIES = 100;

    private const TYPES = [
        'jpg' => ['image/jpeg', "\xFF\xD8\xFF"], 'jpeg' => ['image/jpeg', "\xFF\xD8\xFF"],
        'png' => ['image/png', "\x89PNG"], 'webp' => ['image/webp', 'RIFF'],
    ];

    public static function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new AdminError('Please upload a valid .zip archive file.');
        }
        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw new AdminError("The ZIP contains {$zip->numFiles} files. A maximum of ".self::MAX_ENTRIES.' files is allowed.');
            }
            $expanded = 0;
            $items = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                $name = (string) ($entry['name'] ?? '');
                if ($name === '' || str_ends_with($name, '/') || str_starts_with($name, '__MACOSX/') || preg_match('#(?:^|/)\.DS_Store$#i', $name)) {
                    continue;
                }
                $basename = basename(str_replace('\\', '/', $name));
                $extension = preg_match('/\.([a-zA-Z0-9]+)$/', $basename, $match) ? strtolower($match[1]) : '';
                $type = self::TYPES[$extension] ?? null;
                if (! $type) {
                    continue;
                }
                $zip->getExternalAttributesIndex($index, $system, $attributes);
                if ((($attributes >> 16) & 0xF000) === 0xA000 || ($entry['encryption_method'] ?? 0) !== ZipArchive::EM_NONE) {
                    continue;
                }
                if ($entry['size'] > self::MAX_IMAGE_BYTES) {
                    throw new AdminError("Image \"{$basename}\" exceeds the 4 MB limit (".(round($entry['size'] / 1024 / 1024 * 10) / 10).' MB).');
                }
                $expanded += $entry['size'];
                if ($expanded > self::MAX_EXPANDED_BYTES) {
                    throw new AdminError('Images in the ZIP cannot exceed 100 MB in total.');
                }
                $bytes = $zip->getFromIndex($index);
                if (! is_string($bytes) || ! str_starts_with($bytes, $type[1]) || ($extension === 'webp' && substr($bytes, 8, 4) !== 'WEBP')) {
                    continue;
                }
                $stem = trim(pathinfo($basename, PATHINFO_FILENAME));
                $items[] = ['basename' => $basename, 'code' => preg_match('/^\d{6}$/', $stem) ? (int) $stem : null, 'bytes' => $bytes, 'mime' => $type[0]];
            }
            if (! $items) {
                throw new AdminError('The ZIP does not contain any valid PNG, JPEG, or WebP image files.');
            }

            return $items;
        } finally {
            $zip->close();
        }
    }
}
