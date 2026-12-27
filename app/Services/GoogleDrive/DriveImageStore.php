<?php

namespace App\Services\GoogleDrive;

use Illuminate\Support\Facades\Cache;

class DriveImageStore
{
    private const MISSING_TTL = 2592000;

    public function __construct(private readonly DriveClient $drive)
    {
    }

    public function cachedPath(string $fileId): ?string
    {
        $path = $this->path($fileId, 'bin');

        return is_file($path) && filesize($path) > 0 && is_file($this->path($fileId, 'meta')) ? $path : null;
    }

    public function cachedContentType(string $fileId): string
    {
        $meta = json_decode((string) @file_get_contents($this->path($fileId, 'meta')), true);

        return is_array($meta) && is_string($meta['contentType'] ?? null) ? $meta['contentType'] : 'image/jpeg';
    }

    public function fetch(string $fileId): ?array
    {
        if ($this->drive->accountKey() === null) {
            return null;
        }

        $missingKey = "google-drive-missing:{$this->drive->connectionKey()}:{$fileId}";

        if (Cache::has($missingKey)) {
            return null;
        }

        $image = $this->drive->download($fileId);

        if ($image === null) {
            Cache::put($missingKey, true, self::MISSING_TTL);

            return null;
        }

        $this->put($fileId, ...$image);

        return $image;
    }

    public function withoutMissing(array $urls): array
    {
        if ($this->drive->accountKey() === null) {
            return array_map(fn ($url) => $this->fileId($url) === null ? $url : null, $urls);
        }
        $prefix = "google-drive-missing:{$this->drive->connectionKey()}:";

        return array_map(function ($url) use ($prefix) {
            $id = $this->fileId($url);

            return $id !== null && Cache::has($prefix.$id) ? null : $url;
        }, $urls);
    }

    private function fileId(?string $url): ?string
    {
        return preg_match('#^/(?:api/)?google-drive/[a-z-]+-images/([A-Za-z0-9_-]+)$#', (string) $url, $match) ? $match[1] : null;
    }

    public function put(string $fileId, string $body, string $contentType): void
    {
        $directory = dirname($this->path($fileId, 'bin'));

        if (! is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        @file_put_contents($this->path($fileId, 'meta'), json_encode(['contentType' => $contentType]));
        @file_put_contents($this->path($fileId, 'bin'), $body);
    }

    public function forget(string $fileId): void
    {
        @unlink($this->path($fileId, 'bin'));
        @unlink($this->path($fileId, 'meta'));
    }

    private function path(string $fileId, string $extension): string
    {
        // Cached files belong to one Drive account, so another account's images are never served.
        return implode(DIRECTORY_SEPARATOR, [config('capel.drive_cache_path'), $this->drive->accountKey() ?? 'disconnected', "{$fileId}.{$extension}"]);
    }
}
