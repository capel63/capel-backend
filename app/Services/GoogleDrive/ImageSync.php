<?php

namespace App\Services\GoogleDrive;

use App\Models\Banner;
use App\Models\BannerImageJob;
use App\Models\Category;
use App\Models\CategoryImageJob;
use App\Models\Slider;
use App\Models\SliderImageJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class ImageSync
{
    public const KINDS = [
        'category' => ['job' => CategoryImageJob::class, 'owner' => Category::class, 'key' => 'category_id', 'local' => ['categories'], 'drive' => ['category'], 'folder' => 'Categories', 'previous' => null],
        'banner' => ['job' => BannerImageJob::class, 'owner' => Banner::class, 'key' => 'banner_id', 'local' => ['banners'], 'drive' => ['banner'], 'folder' => 'Banners', 'previous' => null],
        'slider' => ['job' => SliderImageJob::class, 'owner' => Slider::class, 'key' => 'slider_id', 'local' => ['slider', 'top_offers'], 'drive' => ['slider', 'top-offer'], 'folder' => 'Slider', 'previous' => 'Top Offers'],
    ];

    public function __construct(private readonly DriveClient $drive, private readonly DriveImageStore $store) {}

    public function run(string $kind, int $maxJobs = 100): array
    {
        $config = self::KINDS[$kind];
        $lock = Cache::lock("{$kind}-image-sync", 3600);
        if (! $lock->get()) {
            return ['processed' => 0, 'skipped' => true];
        }

        try {
            $config['job']::where('status', 'PROCESSING')->where('lockedAt', '<', now()->subMinutes(30))->update(['status' => 'PENDING', 'lockedAt' => null]);
            $processed = 0;
            while ($processed < $maxJobs && ($job = $this->claim($config['job']))) {
                try {
                    match ($job->action) {
                        'UPLOAD' => $this->upload($kind, $config, $job),
                        'DELETE' => $this->delete($kind, $config, $job),
                        default => throw new RuntimeException("Unknown {$kind} image job action."),
                    };
                } catch (Throwable $e) {
                    $this->retry($job, $e);
                }
                $processed++;
            }

            return ['processed' => $processed, 'skipped' => false];
        } finally {
            $lock->release();
        }
    }

    private function claim(string $jobs): ?Model
    {
        $job = $jobs::where('status', 'PENDING')->where('nextRunAt', '<=', now())->orderBy('nextRunAt')->orderBy('id')->first();

        return $job && $jobs::whereKey($job->id)->where('status', 'PENDING')->update(['status' => 'PROCESSING', 'lockedAt' => now()]) ? $job : null;
    }

    private function upload(string $kind, array $config, Model $job): void
    {
        $local = '#^(?:/api)?/uploads/('.implode('|', $config['local']).')/#';
        if (! is_string($job->localImage) || ! preg_match($local, $job->localImage, $match)) {
            throw new RuntimeException("Pending {$kind} image is invalid.");
        }
        [$extension, $mime] = match (strtolower(pathinfo($job->localImage, PATHINFO_EXTENSION))) {
            'png' => ['png', 'image/png'],
            'jpg', 'jpeg' => ['jpg', 'image/jpeg'],
            'webp' => ['webp', 'image/webp'],
            default => throw new RuntimeException("Pending {$kind} image type is invalid."),
        };
        $path = config('capel.uploads_path').DIRECTORY_SEPARATOR.$match[1].DIRECTORY_SEPARATOR.basename($job->localImage);
        $bytes = is_file($path) ? file_get_contents($path) : false;
        if ($bytes === false) {
            throw new RuntimeException("ENOENT: no such file or directory, open '{$path}'");
        }

        $fileId = $this->drive->uploadImage($bytes, $mime, $extension, $config['folder'], $config['drive'][0], $config['previous']);
        $this->store->put($fileId, $bytes, $mime);
        $driveImage = "/api/google-drive/{$config['drive'][0]}-images/{$fileId}";
        try {
            $updated = $config['owner']::whereKey($job->{$config['key']})->where('image', $job->localImage)->update(['image' => $driveImage]);
            $this->queueDelete($config, $job->{$config['key']}, $updated ? $job->previousImage : $driveImage);
            $this->complete($job);
        } catch (Throwable $e) {
            rescue(fn () => $this->drive->delete($fileId, $kind), report: false);
            throw $e;
        }
        @unlink($path);
    }

    private function delete(string $kind, array $config, Model $job): void
    {
        if (is_string($job->previousImage) && preg_match($this->drivePattern($config), $job->previousImage, $match)) {
            $this->store->forget($match[1]);
            $this->drive->delete($match[1], $kind);
        }
        $this->complete($job);
    }

    private function queueDelete(array $config, int $ownerId, ?string $image): void
    {
        if (is_string($image) && preg_match($this->drivePattern($config), $image)) {
            $config['job']::create([$config['key'] => $ownerId, 'action' => 'DELETE', 'previousImage' => $image, 'status' => 'PENDING', 'attempts' => 0, 'nextRunAt' => now()]);
        }
    }

    private function drivePattern(array $config): string
    {
        return '#^(?:/api)?/google-drive/(?:'.implode('|', $config['drive']).')-images/([A-Za-z0-9_-]+)$#';
    }

    private function complete(Model $job): void
    {
        $job::whereKey($job->id)->update(['status' => 'COMPLETED', 'lockedAt' => null, 'lastError' => null]);
    }

    private function retry(Model $job, Throwable $error): void
    {
        $attempts = $job->attempts + 1;
        $job::whereKey($job->id)->update([
            'status' => 'PENDING', 'attempts' => $attempts, 'lockedAt' => null,
            'nextRunAt' => now()->addMinutes(min(15 * 2 ** min($attempts - 1, 5), 480)),
            'lastError' => mb_substr($error->getMessage() ?: 'Google Drive sync failed.', 0, 500),
        ]);
    }
}
