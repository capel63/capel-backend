<?php

namespace App\Services\Admin;

use App\Services\GoogleDrive\ImageSync;
use Illuminate\Database\Eloquent\Model;

final class ImageJobs
{
    public static function config(string $kind): array
    {
        return ImageSync::KINDS[$kind];
    }

    public static function isLocal(string $kind, ?string $image): bool
    {
        return ImageFiles::isLocal($image, ...self::config($kind)['local']);
    }

    public static function isDrive(string $kind, ?string $image): bool
    {
        return ImageFiles::isDrive($image, ...self::config($kind)['drive']);
    }

    public static function cancelPending(string $kind, int $ownerId, ?string $localImage): void
    {
        $config = self::config($kind);
        $config['job']::where($config['key'], $ownerId)->where('action', 'UPLOAD')->where('localImage', $localImage)->where('status', 'PENDING')->update(['status' => 'CANCELLED']);
    }

    public static function queueUpload(string $kind, int $ownerId, string $localImage, ?string $previousImage): void
    {
        $config = self::config($kind);
        $config['job']::create([
            $config['key'] => $ownerId, 'action' => 'UPLOAD', 'localImage' => $localImage,
            'previousImage' => self::isDrive($kind, $previousImage) ? $previousImage : null,
            'status' => 'PENDING', 'attempts' => 0, 'nextRunAt' => now(),
        ]);
    }

    public static function queueDelete(string $kind, int $ownerId, ?string $image): void
    {
        if (self::isDrive($kind, $image)) {
            $config = self::config($kind);
            $config['job']::create([$config['key'] => $ownerId, 'action' => 'DELETE', 'previousImage' => $image, 'status' => 'PENDING', 'attempts' => 0, 'nextRunAt' => now()]);
        }
    }

    public static function previousDrive(string $kind, Model $owner): ?string
    {
        if (! self::isLocal($kind, $owner->image)) {
            return $owner->image;
        }
        $config = self::config($kind);

        return $config['job']::where($config['key'], $owner->id)->where('action', 'UPLOAD')->where('localImage', $owner->image)->orderByDesc('id')->value('previousImage');
    }

    public static function removeLocal(string $kind, ?string $image): void
    {
        ImageFiles::remove($image, ...self::config($kind)['local']);
    }
}
