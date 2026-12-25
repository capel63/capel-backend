<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;
use ZipArchive;

class BulkProductImages
{
    public const MAX_ZIP_BYTES = 500_000_000;

    private const MAX_IMAGE_BYTES = 4 * 1024 * 1024;

    private const MAX_EXPANDED_BYTES = 64 * 1024 * 1024;

    private const MAX_ENTRIES = 250;

    private const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public static function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new ProductError('Invalid ZIP file.');
        }
        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw new ProductError('A ZIP can contain up to 250 entries.');
            }
            $expanded = 0;
            $rows = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                $name = (string) ($entry['name'] ?? '');
                if ($name === '' || str_ends_with($name, '/') || str_starts_with($name, '__MACOSX/') || preg_match('#(?:^|/)\.DS_Store$#', $name)) {
                    continue;
                }
                $row = ['filename' => $name, 'status' => 'skipped'];
                $basename = basename(str_replace('\\', '/', $name));
                $extension = preg_match('/^(.+)_(\d+)\.([a-z]+)$/i', $basename, $match) ? strtolower($match[3]) : null;
                $mime = $extension ? (self::TYPES[$extension] ?? null) : null;
                $number = $mime ? (int) $match[2] : 0;
                if (! $mime || $number < 1 || strlen(ltrim($match[2], '0')) > 15) {
                    $rows[] = $row + ['reason' => 'Use SKU_number with a JPG, JPEG, PNG or WebP extension.'];

                    continue;
                }
                $zip->getExternalAttributesIndex($index, $system, $attributes);
                if ((($attributes >> 16) & 0xF000) === 0xA000 || ($entry['encryption_method'] ?? 0) !== ZipArchive::EM_NONE) {
                    $rows[] = $row + ['reason' => 'Encrypted files and symbolic links are unsupported.'];

                    continue;
                }
                if ($entry['size'] > self::MAX_IMAGE_BYTES) {
                    $rows[] = $row + ['reason' => 'Image exceeds the 4 MB limit.'];

                    continue;
                }
                $expanded += $entry['size'];
                if ($expanded > self::MAX_EXPANDED_BYTES) {
                    throw new ProductError('Images in the ZIP cannot exceed 64 MB in total.');
                }
                try {
                    $bytes = $zip->getFromIndex($index);
                    ProductImages::check(is_string($bytes) ? $bytes : '', $mime);
                    $rows[] = $row + ['sku' => $match[1], 'number' => $number, 'file' => ['mime' => $mime, 'bytes' => $bytes]];
                } catch (ProductError) {
                    $rows[] = $row + ['reason' => 'Image could not be read or does not match its file type.'];
                }
            }
            if (! $rows) {
                throw new ProductError('The ZIP does not contain any image files.');
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    public static function process(int $businessId, string $path, bool $preview, string $userName): array
    {
        $business = Business::find($businessId) ?? throw new ProductError('Business not found.');
        $rows = self::read($path);

        $candidates = array_keys(array_filter($rows, fn ($row) => isset($row['file'])));
        $skus = array_values(array_unique(array_map(fn ($i) => $rows[$i]['sku'], $candidates)));
        $products = $skus ? Product::where('business_id', $businessId)->whereIn('sku', $skus)->get(['id', 'sku', 'name']) : collect();
        $variants = $skus ? ProductVariant::whereIn('sku', $skus)
            ->whereHas('product', fn ($q) => $q->where('business_id', $businessId))
            ->with('product:id,sku,name')->get(['id', 'sku', 'product_id']) : collect();
        $targets = collect()
            ->concat($products->map(fn ($product) => ['sku' => $product->sku, 'product' => $product, 'variantId' => null]))
            ->concat($variants->map(fn ($variant) => ['sku' => $variant->sku, 'product' => $variant->product, 'variantId' => $variant->id]))
            ->groupBy(fn ($target) => mb_strtolower($target['sku']));

        $slots = collect($candidates)->groupBy(fn ($i) => mb_strtolower($rows[$i]['sku']).'|'.$rows[$i]['number']);
        foreach ($slots as $entries) {
            $matches = $targets->get(mb_strtolower($rows[$entries[0]]['sku']), collect());
            foreach ($entries as $i) {
                if ($entries->count() > 1) {
                    $rows[$i]['reason'] = 'This SKU and image number occur more than once in the ZIP.';
                } elseif ($matches->isEmpty()) {
                    $rows[$i]['reason'] = 'No matching product or variation SKU in this business.';
                } elseif ($matches->count() > 1) {
                    $rows[$i]['reason'] = 'This SKU matches multiple records in this business.';
                } else {
                    $rows[$i]['target'] = $matches->first();
                }
            }
        }

        $byProduct = collect($candidates)->filter(fn ($i) => isset($rows[$i]['target']))->groupBy(fn ($i) => $rows[$i]['target']['product']->id);
        if ($preview) {
            $images = ProductImage::whereIn('product_id', $byProduct->keys())->get(['product_id', 'product_variant_id', 'isPrimary', 'sortOrder'])->groupBy('product_id');
            foreach ($byProduct as $productId => $entries) {
                self::assign($rows, $entries->all(), $images->get($productId, collect()));
            }
        } else {
            foreach ($byProduct as $productId => $entries) {
                self::upload($rows, $entries->all(), (int) $productId, $business, $userName);
            }
        }

        $files = array_map(fn ($row) => [
            'filename' => $row['filename'],
            'sku' => $row['sku'] ?? null,
            'status' => $row['status'],
            'reason' => $row['reason'] ?? null,
            'placement' => $row['status'] === 'skipped' ? null : ($row['placement'] ?? null),
            'productName' => isset($row['target']) ? $row['target']['product']->name : null,
        ], $rows);
        $count = fn (string $status) => count(array_filter($files, fn ($file) => $file['status'] === $status));

        return ['files' => $files, 'ready' => $count('ready'), 'queued' => $count('queued'), 'skipped' => $count('skipped')];
    }

    private static function upload(array &$rows, array $entries, int $productId, Business $business, string $userName): void
    {
        $saved = [];
        try {
            DB::transaction(function () use (&$rows, $entries, $productId, $business, $userName, &$saved) {
                $product = Product::where('business_id', $business->id)->lockForUpdate()->find($productId, ['id', 'sku']);
                if (! $product || $product->sku !== $rows[$entries[0]]['target']['product']->sku) {
                    foreach ($entries as $i) {
                        $rows[$i]['reason'] = 'The product is no longer available under this SKU.';
                    }

                    return;
                }
                $variantIds = array_filter(array_map(fn ($i) => $rows[$i]['target']['variantId'], $entries));
                $variantSkus = $variantIds ? ProductVariant::whereIn('id', $variantIds)->where('product_id', $productId)->pluck('sku', 'id') : collect();
                $valid = array_values(array_filter($entries, function ($i) use (&$rows, $variantSkus) {
                    $variantId = $rows[$i]['target']['variantId'];
                    if ($variantId === null || $variantSkus->get($variantId) === $rows[$i]['target']['sku']) {
                        return true;
                    }
                    $rows[$i]['reason'] = 'The variation is no longer available under this SKU.';

                    return false;
                }));
                self::assign($rows, $valid, ProductImage::where('product_id', $productId)->get(['product_id', 'product_variant_id', 'isPrimary', 'sortOrder']));

                foreach ($valid as $i) {
                    if ($rows[$i]['status'] !== 'ready') {
                        continue;
                    }
                    $saved[] = $path = ProductImages::storeBytes($business->business_id, $product->sku, $rows[$i]['file']['bytes'], $rows[$i]['file']['mime'], $rows[$i]['placement']);
                    $image = ProductImage::create([
                        'product_id' => $productId, 'product_variant_id' => $rows[$i]['target']['variantId'], 'image' => $path,
                        'isPrimary' => $rows[$i]['placement'] === 'primary' ? 1 : 0, 'sortOrder' => $rows[$i]['sortOrder'],
                    ]);
                    ProductImages::job($image, $business->id, $product->sku, 'UPLOAD', local: $path);
                    $rows[$i]['status'] = 'queued';
                }
                if ($saved) {
                    ActivityLogger::log('UPDATE', 'Products', $productId, 'Queued '.count($saved)." bulk image uploads for SKU '{$product->sku}'", $userName);
                }
            });
        } catch (Throwable $e) {
            report($e);
            foreach ($saved as $file) {
                ProductImages::removeLocal($file);
            }
            foreach ($entries as $i) {
                if ($rows[$i]['status'] !== 'skipped' || empty($rows[$i]['reason'])) {
                    $rows[$i]['status'] = 'skipped';
                    $rows[$i]['reason'] = 'Images for this product could not be saved. Upload these files again.';
                }
            }
        }
    }

    private static function assign(array &$rows, array $entries, Collection $images): void
    {
        $existingByVariant = $images->groupBy(fn ($image) => (string) $image->product_variant_id);
        $targets = collect($entries)->groupBy(fn ($i) => (string) $rows[$i]['target']['variantId']);

        foreach ($targets as $key => $candidates) {
            $variant = $key !== '';
            $existing = $existingByVariant->get($key, collect());
            $own = $existing->filter(fn ($image) => $variant || $image->isPrimary === 0);
            $primary = ! $variant && $existing->contains(fn ($image) => $image->isPrimary === 1);
            $count = $own->count();
            $next = max([$variant ? -1 : 0, ...$own->pluck('sortOrder')->map(fn ($order) => (int) $order)->all()]) + 1;

            foreach ($candidates->sortBy(fn ($i) => $rows[$i]['number'])->values() as $i) {
                if (! $variant && $rows[$i]['number'] === 1 && ! $primary) {
                    $rows[$i] = ['status' => 'ready', 'placement' => 'primary', 'sortOrder' => 0] + $rows[$i];
                    $primary = true;
                } elseif ($count < ($variant ? 2 : 8)) {
                    $rows[$i] = ['status' => 'ready', 'placement' => $variant ? 'variation' : 'additional', 'sortOrder' => $next++] + $rows[$i];
                    $count++;
                } else {
                    $rows[$i]['status'] = 'skipped';
                    $rows[$i]['reason'] = $variant ? 'This variation already has 2 images.'
                        : ($rows[$i]['number'] === 1 ? 'This product already has a primary image and 8 additional images.' : 'This product already has 8 additional images.');
                }
            }
        }
    }
}
