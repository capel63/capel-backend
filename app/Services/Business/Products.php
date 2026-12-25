<?php

namespace App\Services\Business;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductImageJob;
use App\Models\ProductVariant;
use App\Services\ActivityLogger;
use App\Support\FuzzySearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Products
{
    public const SORTS = ['id', 'name', 'sku', 'productType', 'mrp', 'salePrice', 'status', 'createdAt'];

    public static function page(int $businessId, string $search, string $filter, string $sort, string $direction, int $page, int $perPage): array
    {
        $filtered = fn () => Product::query()->where('business_id', $businessId)
            ->when($filter === 'active', fn ($q) => $q->where('status', 1))
            ->when($filter === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($filter === 'normal', fn ($q) => $q->where('productType', 'NORMAL'))
            ->when($filter === 'variable', fn ($q) => $q->where('productType', 'VARIABLE'));

        $query = $filtered()->when($search !== '', fn ($q) => self::matching($q, $search));
        $total = (clone $query)->count();

        if (! $total && $search !== '') {
            $texts = $filtered()->with(['category:id,name', 'subcategory:id,name'])->get(['id', 'name', 'brand', 'category_id', 'subcategory_id'])
                ->flatMap(fn (Product $p) => [$p->name, $p->brand, $p->category?->name, $p->subcategory?->name]);
            if ($corrected = FuzzySearch::suggest($search, $texts)) {
                $query = $filtered()->where(fn ($q) => self::matching($q, $corrected));
                $total = (clone $query)->count();
            }
        }

        $rows = $query->orderBy(in_array($sort, self::SORTS, true) ? $sort : 'createdAt', $direction === 'asc' ? 'asc' : 'desc')
            ->with(['category:id,name', 'subcategory:id,name', 'images:id,product_id,product_variant_id,image,isPrimary,sortOrder', 'variants:id,product_id,mrp,salePrice'])
            ->forPage($page, $perPage)
            ->get();

        $groups = Product::where('business_id', $businessId)->selectRaw('status, productType, COUNT(*) AS total')->groupBy('status', 'productType')->get();

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => [
                'all' => (int) $groups->sum('total'),
                'active' => (int) $groups->where('status', 1)->sum('total'),
                'inactive' => (int) $groups->where('status', 0)->sum('total'),
                'normal' => (int) $groups->where('productType', 'NORMAL')->sum('total'),
                'variable' => (int) $groups->where('productType', 'VARIABLE')->sum('total'),
            ],
        ];
    }

    private static function matching(Builder $query, string $search): Builder
    {
        $text = fn (Builder $q, string $term) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('subtitle', 'like', "%{$term}%")
            ->orWhere('sku', 'like', "%{$term}%")
            ->orWhere('brand', 'like', "%{$term}%")
            ->orWhere('productType', 'like', "%{$term}%")
            ->orWhere('description', 'like', "%{$term}%")
            ->orWhere('additionalInformation', 'like', "%{$term}%")
            ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$term}%"))
            ->orWhereHas('subcategory', fn ($c) => $c->where('name', 'like', "%{$term}%"))
            ->orWhereHas('variants', fn ($v) => $v->where(fn ($v) => $v->where('combinationText', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")));

        return $query->where(function (Builder $q) use ($search, $text) {
            $text($q, $search);

            $words = FuzzySearch::words($search);
            if (count($words) > 1) {
                $q->orWhere(function (Builder $all) use ($words, $text) {
                    foreach ($words as $word) {
                        $all->where(fn (Builder $one) => $text($one, $word));
                    }
                });
            }

            $number = trim(str_replace(',', '', preg_replace('/^[₹$\s]+/u', '', $search)));
            if ($number !== '' && is_numeric($number)) {
                $value = (float) $number;
                if (floor($value) === $value && $value > 0 && $value <= 2147483647) {
                    $q->orWhere('id', (int) $value);
                }
                if ($value >= 0 && $value <= 9999999999.99) {
                    $q->orWhere('mrp', $value)->orWhere('salePrice', $value)
                        ->orWhereHas('variants', fn ($v) => $v->where(fn ($v) => $v->where('mrp', $value)->orWhere('salePrice', $value)));
                }
            }

            $lower = mb_strtolower($search);
            if ($lower === 'active') {
                $q->orWhere('status', 1);
            } elseif ($lower === 'inactive') {
                $q->orWhere('status', 0);
            }
        });
    }

    public static function priceRange(Product $product, string $field): array
    {
        if ($product->productType === 'VARIABLE') {
            $values = $product->variants->pluck($field)->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v);

            return $values->isEmpty() ? [null, null] : [$values->min(), $values->max()];
        }
        $value = $product->{$field};

        return is_numeric($value) ? [(float) $value, (float) $value] : [null, null];
    }

    public static function toggle(int $businessId, int $productId, string $userName): Product
    {
        $product = Product::where('business_id', $businessId)->findOrFail($productId);
        $next = $product->status === 1 ? 0 : 1;
        if ($next === 1 && ! ProductImage::where('product_id', $product->id)->whereNull('product_variant_id')->where('isPrimary', 1)->exists()) {
            throw new ProductError('Primary image is required before activating the product.');
        }

        $product->update(['status' => $next]);
        ActivityLogger::log('STATUS_CHANGE', 'Products', $product->id,
            "Changed product '{$product->name}' status to ".($next === 1 ? 'Active' : 'Inactive'), $userName,
            oldData: ['status' => 1 - $next], newData: ['status' => $next]);

        return $product;
    }

    public static function delete(int $businessId, int $productId, string $userName): void
    {
        $product = Product::where('business_id', $businessId)->with(['images', 'category:id,name', 'subcategory:id,name', 'business:id,name'])->findOrFail($productId);
        $images = ProductImage::where('product_id', $product->id)->get();
        $audit = self::audit($product);
        $localFiles = [];

        DB::transaction(function () use ($product, $images, &$localFiles) {
            $now = now();
            DB::table('products')->where('id', $product->id)->update([
                'sku' => $product->sku.'__deleted_'.$product->id.'_'.$now->getTimestampMs(),
                'deletedAt' => $now->format('Y-m-d H:i:s.v'),
                'status' => 0,
                'updatedAt' => $now->format('Y-m-d H:i:s.v'),
            ]);
            ProductVariant::where('product_id', $product->id)->update(['deletedAt' => $now, 'status' => 0]);
            ProductImage::where('product_id', $product->id)->update(['deletedAt' => $now]);

            foreach ($images as $image) {
                if (preg_match('#^(?:/api)?/google-drive/#', (string) $image->image)) {
                    ProductImageJob::create([
                        'product_id' => $product->id, 'product_image_id' => $image->id, 'business_id' => $product->business_id,
                        'sku' => $product->sku, 'action' => 'DELETE', 'previousImage' => $image->image,
                        'status' => 'PENDING', 'attempts' => 0, 'nextRunAt' => $now,
                    ]);
                } else {
                    $localFiles[] = $image->image;
                }
            }
        });

        foreach ($localFiles as $file) {
            ProductImages::removeLocal($file);
        }

        ActivityLogger::log('DELETE', 'Products', $product->id, "Deleted product '{$product->name}'", $userName, oldData: $audit);
    }

    public static function audit(Product $product): array
    {
        return [
            'name' => $product->name,
            'subtitle' => $product->subtitle,
            'sku' => $product->sku,
            'productType' => $product->productType,
            'brand' => $product->brand ?: null,
            'business' => $product->business?->name,
            'business_id' => $product->business_id,
            'category' => $product->category?->name,
            'category_id' => $product->category_id,
            'subcategory' => $product->subcategory?->name,
            'subcategory_id' => $product->subcategory_id ?: null,
            'mrp' => $product->mrp !== null ? (float) $product->mrp : null,
            'salePrice' => $product->salePrice !== null ? (float) $product->salePrice : null,
            'status' => $product->status,
            'isReturnable' => $product->isReturnable,
            'returnDays' => $product->returnDays,
            'returnHours' => $product->returnHours,
            'offers' => ProductImages::offerText($product->offers),
            'demoUrls' => is_array($product->demoUrls) ? $product->demoUrls : [],
            'description' => $product->description ?: null,
            'additionalInformation' => $product->additionalInformation ?: null,
            'specifications' => is_array($product->specifications) ? $product->specifications : [],
            'images' => $product->images->map(fn ($img) => ['image' => $img->image, 'isPrimary' => $img->isPrimary, 'sortOrder' => $img->sortOrder])->all(),
        ];
    }
}
