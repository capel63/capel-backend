<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\ProductImage;
use App\Models\ProductImageJob;
use App\Services\GoogleDrive\DriveClient;
use App\Services\GoogleDrive\DriveImageStore;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class ProductImageSync
{
    private const DRIVE_IMAGE = '#^(?:/api)?/google-drive/product-images/([A-Za-z0-9_-]+)$#';

    private const LOCAL_IMAGE = '#^(?:/api)?/uploads/(businesses/.+)$#';

    public function __construct(private readonly DriveClient $drive, private readonly DriveImageStore $store) {}

    public function run(int $maxJobs = 100): array
    {
        $lock = Cache::lock('product-image-sync', 3600);
        if (! $lock->get()) {
            return ['processed' => 0, 'skipped' => true];
        }

        try {
            ProductImageJob::where('status', 'PROCESSING')->where('lockedAt', '<', now()->subMinutes(30))
                ->update(['status' => 'PENDING', 'lockedAt' => null]);

            $processed = 0;
            while ($processed < $maxJobs && ($job = $this->claim())) {
                try {
                    match ($job->action) {
                        'UPLOAD' => $this->upload($job),
                        'DELETE' => $this->delete($job),
                        default => $this->complete($job),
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

    private function claim(): ?ProductImageJob
    {
        $job = ProductImageJob::where('status', 'PENDING')->where('nextRunAt', '<=', now())->orderBy('nextRunAt')->orderBy('id')->first();
        if (! $job) {
            return null;
        }
        $claimed = ProductImageJob::whereKey($job->id)->where('status', 'PENDING')->update(['status' => 'PROCESSING', 'lockedAt' => now()]);

        return $claimed ? $job : null;
    }

    private function upload(ProductImageJob $job): void
    {
        if (! is_string($job->localImage) || ! preg_match(self::LOCAL_IMAGE, $job->localImage, $match)) {
            throw new RuntimeException('Pending product image is invalid.');
        }
        $mime = match (strtolower(pathinfo($job->localImage, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => throw new RuntimeException('Pending product image type is invalid.'),
        };
        $path = config('capel.uploads_path').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $match[1]);
        $bytes = is_file($path) ? file_get_contents($path) : false;
        if ($bytes === false) {
            throw new RuntimeException("ENOENT: no such file or directory, open '{$path}'");
        }

        $businessCode = Business::withTrashed()->whereKey($job->business_id)->value('business_id') ?: (string) $job->business_id;
        $fileId = $this->drive->uploadProductImage($bytes, $mime, $businessCode, $job->sku, basename($job->localImage));
        $this->store->put($fileId, $bytes, $mime);
        $driveImage = "/api/google-drive/product-images/{$fileId}";

        $image = ProductImage::withTrashed()->find($job->product_image_id);
        if (! $image || $image->trashed() || $image->image !== $job->localImage) {
            rescue(fn () => $this->drive->delete($fileId), report: false);
            $this->store->forget($fileId);
            @unlink($path);
            $this->complete($job);

            return;
        }

        $image->update(['image' => $driveImage]);
        if (is_string($job->previousImage) && preg_match(self::DRIVE_IMAGE, $job->previousImage)) {
            ProductImageJob::create([
                'product_id' => $job->product_id, 'product_image_id' => $job->product_image_id, 'business_id' => $job->business_id,
                'sku' => $job->sku, 'action' => 'DELETE', 'previousImage' => $job->previousImage,
                'status' => 'PENDING', 'attempts' => 0, 'nextRunAt' => now(),
            ]);
        }
        @unlink($path);
        $this->complete($job);
    }

    private function delete(ProductImageJob $job): void
    {
        if (is_string($job->previousImage) && preg_match(self::DRIVE_IMAGE, $job->previousImage, $match)) {
            $this->store->forget($match[1]);
            $this->drive->delete($match[1]);
        }
        $this->complete($job);
    }

    private function complete(ProductImageJob $job): void
    {
        ProductImageJob::whereKey($job->id)->update(['status' => 'COMPLETED', 'lockedAt' => null, 'lastError' => null]);
    }

    private function retry(ProductImageJob $job, Throwable $error): void
    {
        $attempts = $job->attempts + 1;
        $minutes = min(15 * 2 ** min($attempts - 1, 5), 480);
        ProductImageJob::whereKey($job->id)->update([
            'status' => 'PENDING', 'attempts' => $attempts, 'lockedAt' => null,
            'nextRunAt' => now()->addMinutes($minutes),
            'lastError' => mb_substr($error->getMessage() ?: 'Google Drive sync failed.', 0, 500),
        ]);
    }
}
