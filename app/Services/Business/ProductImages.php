<?php

namespace App\Services\Business;

use App\Models\ProductImage;
use App\Models\ProductImageJob;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ProductImages
{
    public const MAX_BYTES = 4 * 1024 * 1024;

    private const TYPES = [
        'image/png' => ['png', "\x89PNG"],
        'image/jpeg' => ['jpg', "\xFF\xD8\xFF"],
        'image/webp' => ['webp', 'RIFF'],
    ];

    public static function problem(UploadedFile $file): ?string
    {
        if (! isset(self::TYPES[(string) $file->getMimeType()])) {
            return 'Only PNG, JPEG, or WebP images are allowed.';
        }
        if ($file->getSize() > self::MAX_BYTES) {
            return 'Image size must be less than 4 MB.';
        }

        return null;
    }

    public static function store(string $businessCode, string $sku, UploadedFile $file, string $prefix): string
    {
        return self::storeBytes($businessCode, $sku, (string) @file_get_contents($file->getRealPath()), (string) $file->getMimeType(), $prefix);
    }

    public static function check(string $bytes, string $mime): void
    {
        $type = self::TYPES[$mime] ?? null;
        if (! $type || $bytes === '' || strlen($bytes) > self::MAX_BYTES || ! str_starts_with($bytes, $type[1])) {
            throw new ProductError('Image file is invalid or exceeds 4 MB.');
        }
        if ($type[0] === 'webp' && substr($bytes, 8, 4) !== 'WEBP') {
            throw new ProductError('Image file is invalid.');
        }
    }

    public static function storeBytes(string $businessCode, string $sku, string $bytes, string $mime, string $prefix): string
    {
        self::check($bytes, $mime);
        $type = self::TYPES[$mime];

        $clean = fn (string $value, string $fallback) => preg_replace('/[^a-zA-Z0-9_-]/', '_', $value) ?: $fallback;
        $folder = 'businesses/'.$clean($businessCode, 'business').'/products/'.$clean($sku, 'sku');
        $directory = config('capel.uploads_path').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $folder);
        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new ProductError('Unable to save the image.');
        }
        $name = $prefix.'-'.Str::uuid().'.'.$type[0];
        $handle = @fopen($directory.DIRECTORY_SEPARATOR.$name, 'xb');
        if (! $handle || fwrite($handle, $bytes) !== strlen($bytes)) {
            $handle && fclose($handle);
            throw new ProductError('Unable to save the image.');
        }
        fclose($handle);

        return "/uploads/{$folder}/{$name}";
    }

    public static function isDrive(?string $path): bool
    {
        return is_string($path) && preg_match('#^(?:/api)?/google-drive/#', $path) === 1;
    }

    public static function discard(ProductImage $image, int $businessId, string $sku): ?string
    {
        $image->delete();
        if (self::isDrive($image->image)) {
            self::job($image, $businessId, $sku, 'DELETE', previous: $image->image);

            return null;
        }

        return $image->image;
    }

    public static function job(ProductImage $image, int $businessId, string $sku, string $action, ?string $local = null, ?string $previous = null): void
    {
        ProductImageJob::create([
            'product_id' => $image->product_id, 'product_image_id' => $image->id, 'business_id' => $businessId,
            'sku' => $sku, 'action' => $action, 'localImage' => $local, 'previousImage' => $previous,
            'status' => 'PENDING', 'attempts' => 0, 'nextRunAt' => now(),
        ]);
    }

    public static function removeLocal(?string $path): void
    {
        if (! is_string($path) || ! preg_match('#^(?:/api)?/uploads/(.+)$#', $path, $match)) {
            return;
        }
        $root = realpath((string) config('capel.uploads_path'));
        $file = $root ? realpath($root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $match[1])) : false;
        if ($file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)) {
            @unlink($file);
        }
    }

    public static function offerText(mixed $value): ?string
    {
        $offer = is_array($value) ? collect($value)->first(fn ($item) => is_string($item) && trim($item) !== '') : $value;

        return is_string($offer) && trim($offer) !== '' ? trim($offer) : null;
    }
}
