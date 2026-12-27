<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\ProductImage;
use App\Models\PushNotification;
use App\Models\Slider;
use App\Services\GoogleDrive\DriveImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GoogleDriveImageController extends Controller
{
    public const TYPES = ['category', 'product', 'banner', 'slider', 'top-offer', 'notification'];

    private const HEADERS = [
        'Cache-Control' => 'public, max-age=3600',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function __invoke(Request $request, string $type, string $fileId, DriveImageStore $store): Response
    {
        if (! preg_match('/^[A-Za-z0-9_-]{10,}$/', $fileId) || ! $this->isReferenced($type, $fileId)) {
            return $this->notFound();
        }

        if ($path = $store->cachedPath($fileId)) {
            $etag = $this->etag($path);

            if ($request->header('If-None-Match') === $etag) {
                return response()->noContent(304);
            }

            return response()->file($path, self::HEADERS + [
                'Content-Type' => $store->cachedContentType($fileId),
                'ETag' => $etag,
                'X-Cache' => 'HIT',
            ]);
        }

        $image = $store->fetch($fileId);

        if ($image === null) {
            return $this->notFound();
        }

        [$body, $contentType] = $image;

        return response($body, 200, self::HEADERS + [
            'Content-Type' => $contentType,
            'ETag' => $this->etag($store->cachedPath($fileId) ?? $fileId),
            'X-Cache' => 'MISS',
        ]);
    }

    private function etag(string $path): string
    {
        return '"'.sha1($path).'"';
    }

    private function isReferenced(string $type, string $fileId): bool
    {
        $urls = ["/api/google-drive/{$type}-images/{$fileId}", "/google-drive/{$type}-images/{$fileId}"];

        return match ($type) {
            'category' => Category::withTrashed()->whereIn('image', $urls)->exists(),
            'product' => ProductImage::withTrashed()->whereIn('image', $urls)->exists(),
            'banner' => Banner::withTrashed()->whereIn('image', $urls)->exists(),
            'slider', 'top-offer' => Slider::withTrashed()->whereIn('image', $urls)->exists(),
            'notification' => PushNotification::withTrashed()->whereIn('image', $urls)->exists(),
        };
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Image not found.'], 404, ['Cache-Control' => 'public, max-age=600']);
    }
}
