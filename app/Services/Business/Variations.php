<?php

namespace App\Services\Business;

use App\Models\BusinessVariation;
use App\Models\BusinessVariationValue;
use App\Models\Category;
use App\Models\ProductVariantValue;
use Illuminate\Support\Facades\DB;

class Variations
{
    public const SORTS = ['id', 'name', 'category', 'status'];

    public static function page(int $businessId, string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $query = BusinessVariation::query()->where('business_variations.business_id', $businessId)
            ->when($status === 'active', fn ($q) => $q->where('business_variations.status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('business_variations.status', 0))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('business_variations.name', 'like', "%{$search}%")
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                ->orWhereHas('values', fn ($v) => $v->where('value', 'like', "%{$search}%"))));

        $total = (clone $query)->count();
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $query = $sort === 'category'
            ? $query->leftJoin('categories', 'categories.id', '=', 'business_variations.category_id')
                ->orderBy('categories.name', $direction)->select('business_variations.*')
            : $query->orderBy('business_variations.'.(in_array($sort, self::SORTS, true) ? $sort : 'name'), $direction);

        $rows = $query->orderBy('business_variations.id')
            ->with(['category:id,name', 'values:id,variation_id,value'])
            ->forPage($page, $perPage)
            ->get();

        $inUse = self::inUseCounts($rows->pluck('id')->all());
        $rows->each(fn (BusinessVariation $variation) => $variation->setAttribute('products_count', $inUse[$variation->id] ?? 0));

        $counts = BusinessVariation::where('business_id', $businessId)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $counts->sum(), 'active' => (int) ($counts[1] ?? 0), 'inactive' => (int) ($counts[0] ?? 0)],
        ];
    }

    public static function categories(): array
    {
        return Category::where('status', 1)->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function check(mixed $categoryId, string $name, array $values): array
    {
        $errors = [];
        $name = trim($name);
        $values = array_values(array_filter(array_map(fn ($value) => trim((string) $value), $values), fn ($value) => $value !== ''));

        if (! $categoryId) {
            $errors['category_id'] = 'Category is required.';
        }
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Variation name must contain at least 2 characters.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Variation name must contain 2 to 100 characters.';
        }
        if (! $values) {
            $errors['values'] = 'Add at least one variation value.';
        } elseif (count(array_unique(array_map('mb_strtolower', $values))) !== count($values)) {
            $errors['values'] = 'Variation values must be unique.';
        } elseif (count($values) > 100) {
            $errors['values'] = 'Add between 1 and 100 variation values.';
        } elseif (collect($values)->contains(fn ($value) => mb_strlen($value) > 100)) {
            $errors['values'] = 'Each variation value must contain 1 to 100 characters.';
        }

        return $errors;
    }

    public static function save(int $businessId, ?int $variationId, int $categoryId, string $name, array $values, int $status): BusinessVariation
    {
        $name = trim($name);
        $values = array_values(array_filter(array_map(fn ($value) => trim((string) $value), $values), fn ($value) => $value !== ''));

        if (! Category::whereKey($categoryId)->exists()) {
            throw new VariationError('Selected category not found.');
        }
        $duplicate = BusinessVariation::where('business_id', $businessId)->where('name', $name)->where('category_id', $categoryId)
            ->when($variationId, fn ($q) => $q->whereKeyNot($variationId))->exists();
        if ($duplicate) {
            throw new VariationError('A variation with this name already exists.');
        }

        return DB::transaction(function () use ($businessId, $variationId, $categoryId, $name, $values, $status) {
            if (! $variationId) {
                $variation = BusinessVariation::create(['business_id' => $businessId, 'category_id' => $categoryId, 'name' => $name, 'status' => $status]);
                foreach ($values as $value) {
                    BusinessVariationValue::create(['variation_id' => $variation->id, 'value' => $value]);
                }

                return $variation;
            }

            $variation = BusinessVariation::where('business_id', $businessId)->findOrFail($variationId);
            BusinessVariationValue::where('variation_id', $variationId)->delete();
            foreach ($values as $value) {
                $existing = BusinessVariationValue::withTrashed()->where('variation_id', $variationId)->where('value', $value)->first();
                $existing ? $existing->restore() : BusinessVariationValue::create(['variation_id' => $variationId, 'value' => $value]);
            }
            $variation->update(['category_id' => $categoryId, 'name' => $name, 'status' => $status]);

            return $variation;
        });
    }

    public static function toggle(int $businessId, int $variationId): BusinessVariation
    {
        $variation = BusinessVariation::where('business_id', $businessId)->findOrFail($variationId);
        $variation->update(['status' => $variation->status === 1 ? 0 : 1]);

        return $variation;
    }

    public static function delete(int $businessId, int $variationId): void
    {
        $variation = BusinessVariation::where('business_id', $businessId)->findOrFail($variationId);
        if ((self::inUseCounts([$variationId])[$variationId] ?? 0) > 0) {
            throw new VariationError("Cannot delete variation '{$variation->name}' because its values are in use by active products. Please remove it from all products first.");
        }

        DB::transaction(function () use ($variation) {
            $variation->delete();
            BusinessVariationValue::where('variation_id', $variation->id)->delete();
        });
    }

    public static function inUseCounts(array $variationIds): array
    {
        if (! $variationIds) {
            return [];
        }

        return ProductVariantValue::query()
            ->join('product_variants', 'product_variants.id', '=', 'product_variant_values.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereIn('product_variant_values.business_variation_id', $variationIds)
            ->whereNull('product_variants.deletedAt')
            ->whereNull('products.deletedAt')
            ->selectRaw('product_variant_values.business_variation_id AS id, COUNT(*) AS total')
            ->groupBy('product_variant_values.business_variation_id')
            ->pluck('total', 'id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
