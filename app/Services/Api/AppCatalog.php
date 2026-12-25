<?php

namespace App\Services\Api;

use App\Support\ApiJson;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class AppCatalog
{
    public static function referralBusinessId(mixed $deviceId): ?int
    {
        if (! is_string($deviceId) || trim($deviceId) === '') {
            return null;
        }
        $id = DB::table('app_device_categories as d')->join('businesses as b', 'b.id', '=', 'd.business_id')
            ->where('d.device_id', mb_substr(trim($deviceId), 0, 191))->whereNull('b.deletedAt')->where('b.status', 1)
            ->orderByDesc('d.updatedAt')->orderByDesc('d.id')->value('d.business_id');

        return $id === null ? null : (int) $id;
    }

    public static function dashboard(array $input): array
    {
        $limit = min(50, max(1, self::parseInt($input['limit'] ?? 8) ?: 8));
        $seed = isset($input['seed']) && is_string($input['seed']) && mb_strlen(trim($input['seed'])) > 0 && mb_strlen(trim($input['seed'])) <= 100 ? trim($input['seed']) : null;
        $referral = self::referralBusinessId($input['device_id'] ?? null);
        $refBiz = $referral ?? 0;

        $categories = DB::table('categories as c')->whereNull('c.deletedAt')->where('c.status', 1)->orderBy('c.id')
            ->select('c.id', 'c.code', 'c.name', 'c.image', 'c.status')
            ->selectSub(fn (Builder $q) => $q->from('products as p')->selectRaw('COUNT(*)')->whereColumn('p.category_id', 'c.id')->whereNull('p.deletedAt')->where('p.status', 1), 'products_count')
            ->selectSub(fn (Builder $q) => $q->from('subcategories as s')->selectRaw('COUNT(*)')->whereColumn('s.category_id', 'c.id')->whereNull('s.deletedAt')->where('s.status', 1), 'subcategories_count')
            ->get()->map(fn ($c) => ['id' => (int) $c->id, 'code' => (int) $c->code, 'name' => $c->name, 'image' => $c->image, 'status' => (int) $c->status,
                'products_count' => (int) $c->products_count, 'subcategories_count' => (int) $c->subcategories_count])->all();
        $referralCounts = $referral
            ? DB::table('products')->where('business_id', $referral)->whereNull('deletedAt')->where('status', 1)->groupBy('category_id')->pluck(DB::raw('COUNT(*)'), 'category_id')->map(fn ($n) => (int) $n)->all()
            : [];

        $withProducts = array_values(array_filter($categories, fn ($c) => $c['products_count'] > 0));
        $prioritized = array_values(array_filter($withProducts, fn ($c) => isset($referralCounts[$c['id']])));
        usort($prioritized, fn ($a, $b) => ($referralCounts[$b['id']] - $referralCounts[$a['id']]) ?: ($a['id'] <=> $b['id']));
        $prioritized = array_slice($prioritized, 0, $limit);
        $prioritizedIds = array_column($prioritized, 'id');
        $rest = array_values(array_filter($withProducts, fn ($c) => ! in_array($c['id'], $prioritizedIds, true)));
        usort($rest, fn ($a, $b) => $b['products_count'] <=> $a['products_count']);
        $rest = array_slice($rest, 0, $limit - count($prioritized));
        $list = [...$prioritized, ...SeededShuffle::shuffle($rest, $seed !== null ? "{$seed}:categories:with_products" : null)];
        $ids = array_column($list, 'id');

        $banners = [];
        if ($ids) {
            foreach (DB::table('banners')->whereIn('category_id', $ids)->whereNull('deletedAt')->where('status', 1)->orderBy('sortOrder')->orderBy('id')->get() as $b) {
                $banners[$b->category_id][] = ['id' => (int) $b->id, 'code' => (int) $b->code, 'category_id' => (int) $b->category_id, 'image' => $b->image, 'sortOrder' => (int) $b->sortOrder, 'status' => (int) $b->status];
            }
        }
        $business = array_map(fn ($b) => ['id' => (int) $b->id, 'name' => $b->name], DB::select(
            'SELECT b.id, b.name FROM businesses b LEFT JOIN products p ON p.business_id = b.id AND p.deletedAt IS NULL AND p.status = 1
             WHERE b.deletedAt IS NULL AND b.status = 1 GROUP BY b.id, b.name ORDER BY COUNT(p.id) DESC, b.id ASC LIMIT 8'
        ));
        $sliders = DB::table('sliders')->whereNull('deletedAt')->where('status', 1)->orderBy('sortOrder')->orderBy('id')->get()
            ->map(fn ($s) => ['id' => (int) $s->id, 'code' => (int) $s->code, 'category_id' => $s->category_id === null ? null : (int) $s->category_id, 'image' => $s->image, 'sortOrder' => (int) $s->sortOrder, 'status' => (int) $s->status])->all();

        $offers = [];
        $products = [];
        foreach ($list as $category) {
            $offers[$category['id']] = DB::select(
                "SELECT id, name, discountPercentage FROM (
                    SELECT p.id, p.name, p.business_id,
                      CASE WHEN p.productType = 'VARIABLE' THEN (
                        SELECT MAX((v.mrp - v.salePrice) * 100.000000 / NULLIF(v.mrp, 0)) FROM product_variants v
                        WHERE v.product_id = p.id AND v.deletedAt IS NULL AND v.status = 1 AND v.mrp > 0 AND v.salePrice >= 0
                      ) ELSE (p.mrp - p.salePrice) * 100.000000 / NULLIF(p.mrp, 0) END AS discountPercentage
                    FROM products p
                    WHERE p.category_id = ? AND p.deletedAt IS NULL AND p.status = 1 AND (p.productType = 'VARIABLE' OR (p.mrp > 0 AND p.salePrice >= 0))
                  ) AS discounts WHERE discountPercentage > 0 ORDER BY (business_id = ?) DESC, discountPercentage DESC LIMIT 5",
                [$category['id'], $refBiz]
            );
            $productIds = array_map(fn ($row) => (int) $row->id, $seed !== null
                ? DB::select("SELECT id FROM products WHERE category_id = ? AND deletedAt IS NULL AND status = 1 ORDER BY (business_id = ?) DESC, SHA2(CONCAT(?, ':products:', ?, ':', id), 256), id LIMIT 5", [$category['id'], $refBiz, $seed, $category['id']])
                : DB::select('SELECT id FROM products WHERE category_id = ? AND deletedAt IS NULL AND status = 1 ORDER BY (business_id = ?) DESC, RAND() LIMIT 5', [$category['id'], $refBiz]));
            $products[$category['id']] = $productIds;
        }
        $offerIds = [];
        foreach ($offers as $rows) {
            foreach ($rows as $offer) {
                $offerIds[(int) $offer->id] = (int) $offer->id;
            }
        }
        $offerImages = self::firstImages(array_values($offerIds));
        $cards = self::cardRows(array_values(array_unique(array_merge([], ...array_values($products)))), [], 1);

        $category = array_map(function ($c) use ($banners, $offers, $products, $offerImages, $cards) {
            return $c + [
                'banner' => $banners[$c['id']] ?? [],
                'topofferse' => array_map(fn ($o) => ['id' => (int) $o->id, 'name' => $o->name, 'image' => $offerImages[(int) $o->id] ?? null, 'discountPercentage' => (int) round((float) $o->discountPercentage)], $offers[$c['id']] ?? []),
                'products' => array_values(array_filter(array_map(function ($id) use ($cards) {
                    if (! isset($cards[$id])) {
                        return null;
                    }
                    $card = self::card($cards[$id]);
                    if ($card['image'] === null) {
                        unset($card['image']);
                    }

                    return $card;
                }, $products[$c['id']] ?? []))),
            ];
        }, $list);

        return ['status' => true, 'data' => ['slider' => $sliders, 'category' => $category, 'business' => $business]];
    }

    private static function parseInt(mixed $value): int
    {
        $text = ApiJson::jsString($value) ?? '';

        return preg_match('/^\s*([+-]?\d+)/', $text, $m) ? (int) $m[1] : 0;
    }

    public static function categories(array $input): array
    {
        $perPageText = ApiJson::jsString($input['per_page'] ?? '10');
        $pageText = ApiJson::jsString($input['page_no'] ?? '1');
        $seed = ApiJson::jsString($input['seed'] ?? '0');
        $perPage = (int) $perPageText;
        $page = (int) $pageText;
        if ($perPageText === null || ! preg_match('/^\d+$/', $perPageText) || $perPage < 1 || $perPage > 100
            || $pageText === null || ! preg_match('/^\d+$/', $pageText) || $page < 1 || ! ApiJson::safeInteger((float) ($page - 1) * $perPage)
            || $seed === null || mb_strlen($seed) > 100) {
            return [400, ['status' => false, 'message' => 'Use per_page from 1 to 100, a positive page_no, and a seed of up to 100 characters.']];
        }
        $includeEmpty = ($input['include_empty'] ?? null) === '1' ? 1 : 0;
        $referral = self::referralBusinessId($input['device_id'] ?? null) ?? 0;
        $rows = DB::select(
            "SELECT c.id, c.code, c.name, c.image, c.status FROM categories c
             WHERE c.deletedAt IS NULL AND c.status = 1
               AND (? = 1 OR EXISTS (SELECT 1 FROM products p WHERE p.category_id = c.id AND p.deletedAt IS NULL AND p.status = 1))
             ORDER BY CASE WHEN EXISTS (SELECT 1 FROM products p WHERE p.category_id = c.id AND p.business_id = ? AND p.deletedAt IS NULL AND p.status = 1) THEN 0 ELSE 1 END ASC,
               SHA2(CONCAT(?, ':', c.id), 256), c.id
             LIMIT ? OFFSET ?",
            [$includeEmpty, $referral, $seed, $perPage + 1, ($page - 1) * $perPage]
        );
        $pageRows = array_slice($rows, 0, $perPage);
        $ids = array_map(fn ($r) => (int) $r->id, $pageRows);
        $counts = $ids ? DB::table('products')->whereIn('category_id', $ids)->whereNull('deletedAt')->where('status', 1)->groupBy('category_id')->pluck(DB::raw('COUNT(*)'), 'category_id')->all() : [];
        $subs = $ids ? DB::table('subcategories as s')->whereIn('s.category_id', $ids)->whereNull('s.deletedAt')->where('s.status', 1)->orderBy('s.name')->orderBy('s.id')
            ->select('s.id', 's.category_id', 's.name', 's.status')
            ->selectSub(fn (Builder $q) => $q->from('products as p')->selectRaw('COUNT(*)')->whereColumn('p.subcategory_id', 's.id')->whereNull('p.deletedAt')->where('p.status', 1), 'products_count')
            ->get()->groupBy('category_id') : collect();
        $data = array_map(fn ($r) => [
            'id' => (int) $r->id, 'code' => (int) $r->code, 'name' => $r->name, 'image' => $r->image, 'status' => (int) $r->status,
            'products_count' => (int) ($counts[$r->id] ?? 0),
            'subcategories' => ($subs[$r->id] ?? collect())->map(fn ($s) => ['id' => (int) $s->id, 'name' => $s->name, 'status' => (int) $s->status, 'products_count' => (int) $s->products_count])->values()->all(),
        ], $pageRows);

        return [200, ['status' => true, 'data' => $data, 'hasMore' => count($rows) > $perPage]];
    }

    public static function filters(array $query): array
    {
        foreach (['category_id' => 'category', 'subcategory_id' => 'subcategory'] as $key => $label) {
            if (array_key_exists($key, $query) && ! ApiJson::queryId($query[$key])) {
                return [400, ['status' => false, 'message' => "Provide a valid {$label} ID."]];
            }
        }
        $categoryId = isset($query['category_id']) ? (int) $query['category_id'] : null;
        $subcategoryId = isset($query['subcategory_id']) ? (int) $query['subcategory_id'] : null;
        $scope = function (Builder $q, string $alias) use ($categoryId, $subcategoryId) {
            $q->whereNull("{$alias}.deletedAt")->where("{$alias}.status", 1);
            if ($categoryId !== null) {
                $q->where("{$alias}.category_id", $categoryId);
            }
            if ($subcategoryId !== null) {
                $q->where("{$alias}.subcategory_id", $subcategoryId)->whereExists(fn (Builder $e) => $e->selectRaw('1')->from('subcategories as fs')->whereColumn('fs.id', "{$alias}.subcategory_id")->whereNull('fs.deletedAt')->where('fs.status', 1));
            }
        };
        $productPrices = DB::table('products as p')->tap(fn ($q) => $scope($q, 'p'))->where('p.productType', '!=', 'VARIABLE')->where('p.salePrice', '>=', 0)
            ->selectRaw('MIN(p.salePrice) AS min, MAX(p.salePrice) AS max')->first();
        $variantPrices = DB::table('product_variants as v')->join('products as p', 'p.id', '=', 'v.product_id')->whereNull('v.deletedAt')->where('v.status', 1)
            ->tap(fn ($q) => $scope($q, 'p'))->where('p.productType', 'VARIABLE')->where('v.salePrice', '>=', 0)
            ->selectRaw('MIN(v.salePrice) AS min, MAX(v.salePrice) AS max')->first();
        $brands = DB::table('products as p')->tap(fn ($q) => $scope($q, 'p'))->whereNotNull('p.brand')->groupBy('p.brand')->orderBy('p.brand')->pluck('p.brand');
        $values = DB::table('business_variation_values as bvv')->join('business_variations as bv', 'bv.id', '=', 'bvv.variation_id')
            ->whereNull('bvv.deletedAt')->where('bv.status', 1)->whereNull('bv.deletedAt')
            ->whereExists(fn (Builder $e) => $e->selectRaw('1')->from('product_variant_values as pvv')->join('product_variants as v', 'v.id', '=', 'pvv.product_variant_id')
                ->join('products as p', 'p.id', '=', 'v.product_id')->whereColumn('pvv.business_variation_value_id', 'bvv.id')
                ->whereNull('v.deletedAt')->where('v.status', 1)->tap(fn ($q) => $scope($q, 'p'))->where('p.productType', 'VARIABLE'))
            ->orderBy('bv.name')->orderBy('bvv.value')->get(['bvv.value', 'bv.name']);
        $prices = array_map('floatval', array_values(array_filter([$productPrices->min, $productPrices->max, $variantPrices->min, $variantPrices->max], fn ($p) => $p !== null)));
        $variations = [];
        foreach ($values as $row) {
            $variations[$row->name] ??= [];
            if (! in_array($row->value, $variations[$row->name], true)) {
                $variations[$row->name][] = $row->value;
            }
        }

        return [200, ['status' => true, 'data' => [
            'minPrice' => $prices ? ApiJson::number(min($prices)) : null,
            'maxPrice' => $prices ? ApiJson::number(max($prices)) : null,
            'brand' => array_values(array_unique(array_filter($brands->map(fn ($b) => trim($b))->all(), fn ($b) => $b !== ''))),
            'variations' => array_map(fn ($name) => ['name' => (string) $name, 'values' => $variations[$name]], array_keys($variations)),
        ]]];
    }

    private static function readFilters(array $body): array
    {
        foreach (['business_id' => 'business', 'category_id' => 'category', 'subcategory_id' => 'subcategory'] as $key => $label) {
            if (array_key_exists($key, $body) && ! ApiJson::queryId($body[$key])) {
                return ['error' => "Provide a valid {$label} ID."];
            }
        }
        $search = $body['search'] ?? null;
        if ($search !== null && ! is_string($search)) {
            return ['error' => 'Search must contain up to 150 characters.'];
        }
        $search = is_string($search) ? trim($search) : '';
        if (mb_strlen($search) > 150) {
            return ['error' => 'Search must contain up to 150 characters.'];
        }
        $minPrice = ApiJson::jsNumber($body['minPrice'] ?? null);
        $maxPrice = ApiJson::jsNumber($body['maxPrice'] ?? null);
        if (! is_finite($minPrice) || ! is_finite($maxPrice) || $minPrice < 0 || $maxPrice < 0 || ($minPrice && $maxPrice && $minPrice > $maxPrice)) {
            return ['error' => 'Provide valid non-negative prices and a minimum no greater than the maximum.'];
        }
        $minDiscount = ApiJson::jsNumber($body['minDiscountPercentage'] ?? null);
        $rawOffer = $body['hasOffer'] ?? null;
        $hasOffer = $rawOffer === null || $rawOffer === '' ? false : (is_bool($rawOffer) ? $rawOffer : null);
        if (! is_finite($minDiscount) || $minDiscount < 0 || $minDiscount > 100 || $hasOffer === null) {
            return ['error' => 'Provide a discount percentage from 0 to 100 and a boolean hasOffer.'];
        }
        $brand = self::brands($body['brand'] ?? null);
        if ($brand === null) {
            return ['error' => 'Brand must be an array of up to 100 valid brand names.'];
        }
        $variations = self::variations($body['variations'] ?? null);
        if ($variations === null) {
            return ['error' => 'Provide up to 20 variations with a name and 1 to 100 values each.'];
        }

        return [
            'business' => array_key_exists('business_id', $body) ? (int) $body['business_id'] : null,
            'category' => array_key_exists('category_id', $body) ? (int) $body['category_id'] : null,
            'subcategory' => array_key_exists('subcategory_id', $body) ? (int) $body['subcategory_id'] : null,
            'search' => $search, 'minPrice' => $minPrice, 'maxPrice' => $maxPrice, 'minDiscount' => $minDiscount, 'hasOffer' => $hasOffer,
            'brand' => $brand, 'variations' => $variations, 'device' => $body['device_id'] ?? null,
        ];
    }

    private static function brands(mixed $raw): ?array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if (! is_array($raw) || ! array_is_list($raw) || count($raw) > 100) {
            return null;
        }
        $out = [];
        foreach ($raw as $item) {
            if ($item === null) {
                continue;
            }
            if (! is_string($item) || mb_strlen(trim($item)) > 100) {
                return null;
            }
            if (trim($item) !== '' && ! in_array(trim($item), $out, true)) {
                $out[] = trim($item);
            }
        }

        return $out;
    }

    private static function variations(mixed $raw): ?array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if (! is_array($raw) || ! array_is_list($raw) || count($raw) > 20) {
            return null;
        }
        $out = [];
        foreach ($raw as $variation) {
            if ($variation === null) {
                continue;
            }
            if (! is_array($variation) || ($variation !== [] && array_is_list($variation))) {
                return null;
            }
            $name = $variation['name'] ?? null;
            if ($name !== null && ! is_string($name)) {
                return null;
            }
            $name = is_string($name) ? trim($name) : '';
            if (mb_strlen($name) > 100) {
                return null;
            }
            $values = $variation['values'] ?? null;
            if ($values === null || $values === '') {
                continue;
            }
            if (! is_array($values) || ! array_is_list($values) || count($values) > 100) {
                return null;
            }
            $list = [];
            foreach ($values as $value) {
                if ($value === null) {
                    continue;
                }
                if (! is_string($value) || mb_strlen(trim($value)) > 100) {
                    return null;
                }
                if (trim($value) !== '' && ! in_array(trim($value), $list, true)) {
                    $list[] = trim($value);
                }
            }
            if (! $list) {
                continue;
            }
            if ($name === '') {
                return null;
            }
            $out[] = ['name' => $name, 'values' => $list];
        }

        return $out;
    }

    private static function selectedCategory(?int $category, ?int $subcategory, array $columns = ['c.id']): ?object
    {
        return DB::table('categories as c')->whereNull('c.deletedAt')->where('c.status', 1)
            ->when($category !== null, fn ($q) => $q->where('c.id', $category))
            ->when($subcategory !== null, fn ($q) => $q->whereExists(fn (Builder $e) => $e->selectRaw('1')->from('subcategories as s')->whereColumn('s.category_id', 'c.id')->whereNull('s.deletedAt')->where('s.status', 1)->where('s.id', $subcategory)))
            ->orderBy('c.id')->first($columns);
    }

    private static function variantScope(array $filters): \Closure
    {
        $price = self::priceRange($filters);

        return function (Builder $q) use ($filters, $price) {
            $q->whereNull('v.deletedAt')->where('v.status', 1);
            if ($price) {
                $price($q, 'v.salePrice');
            }
            foreach ($filters['variations'] as $variation) {
                $q->whereExists(fn (Builder $e) => $e->selectRaw('1')->from('product_variant_values as pvv')
                    ->join('business_variations as bv', 'bv.id', '=', 'pvv.business_variation_id')
                    ->join('business_variation_values as bvv', 'bvv.id', '=', 'pvv.business_variation_value_id')
                    ->whereColumn('pvv.product_variant_id', 'v.id')->where('bv.name', $variation['name'])->where('bv.status', 1)->whereNull('bv.deletedAt')
                    ->whereIn('bvv.value', $variation['values'])->whereNull('bvv.deletedAt'));
            }
        };
    }

    private static function priceRange(array $filters): ?\Closure
    {
        [$min, $max] = [$filters['minPrice'], $filters['maxPrice']];
        if (! $min && ! $max) {
            return null;
        }

        return function (Builder $q, string $column) use ($min, $max) {
            if ($min) {
                $q->where($column, '>=', $min);
            }
            if ($max) {
                $q->where($column, '<=', $max);
            }
        };
    }

    private static function productQuery(array $filters, ?int $categoryId): Builder
    {
        $query = DB::table('products as p')->whereNull('p.deletedAt')->where('p.status', 1);
        if ($categoryId !== null) {
            $query->where('p.category_id', $categoryId);
        }
        if ($filters['search'] !== '') {
            $query->where('p.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%');
        }
        if ($filters['business'] !== null) {
            $query->where('p.business_id', $filters['business']);
        }
        if ($filters['subcategory'] !== null) {
            $query->where('p.subcategory_id', $filters['subcategory'])->whereExists(fn (Builder $e) => $e->selectRaw('1')->from('subcategories as ps')->whereColumn('ps.id', 'p.subcategory_id')->whereNull('ps.deletedAt')->where('ps.status', 1));
        }
        if ($filters['brand']) {
            $query->whereIn('p.brand', $filters['brand']);
        }
        if (self::variantFiltered($filters)) {
            $variants = self::variantScope($filters);
            $variable = fn (Builder $q) => $q->where('p.productType', 'VARIABLE')->whereExists(fn (Builder $e) => $e->selectRaw('1')->from('product_variants as v')->whereColumn('v.product_id', 'p.id')->tap($variants));
            if ($filters['variations']) {
                $query->where($variable);
            } else {
                $price = self::priceRange($filters);
                $query->where(fn (Builder $q) => $q->where(function (Builder $q) use ($price) {
                    $q->where('p.productType', '!=', 'VARIABLE');
                    if ($price) {
                        $price($q, 'p.salePrice');
                    }
                })->orWhere($variable));
            }
        }

        return $query;
    }

    private static function variantFiltered(array $filters): bool
    {
        return $filters['minPrice'] || $filters['maxPrice'] || $filters['variations'] || $filters['minDiscount'];
    }

    private static function cardRows(array $ids, array $filters, ?int $variantTake): array
    {
        if (! $ids) {
            return [];
        }
        $rows = DB::table('products as p')->whereIn('p.id', $ids)->get(['p.id', 'p.business_id', 'p.name', 'p.productType', 'p.mrp', 'p.salePrice', 'p.offers'])->keyBy('id');
        $scope = $filters && self::variantFiltered($filters) ? self::variantScope($filters) : fn (Builder $q) => $q->whereNull('v.deletedAt')->where('v.status', 1);
        $variants = DB::table('product_variants as v')->whereIn('v.product_id', $ids)->tap($scope)
            ->orderBy('v.product_id')->orderBy('v.salePrice')->orderBy('v.id')->get(['v.product_id', 'v.mrp', 'v.salePrice'])->groupBy('product_id');
        $images = self::firstImages($ids);
        $out = [];
        foreach ($rows as $id => $row) {
            $list = ($variants[$id] ?? collect())->values()->all();
            $out[(int) $id] = ['row' => $row, 'variants' => $variantTake ? array_slice($list, 0, $variantTake) : $list, 'image' => $images[(int) $id] ?? null];
        }

        return $out;
    }

    private static function firstImages(array $productIds): array
    {
        if (! $productIds) {
            return [];
        }
        $rows = DB::table('product_images as i')->whereIn('i.product_id', $productIds)->whereNull('i.deletedAt')
            ->where(fn (Builder $q) => $q->whereNull('i.product_variant_id')->orWhereExists(fn (Builder $e) => $e->selectRaw('1')->from('product_variants as iv')->whereColumn('iv.id', 'i.product_variant_id')->whereNull('iv.deletedAt')->where('iv.status', 1)))
            ->orderBy('i.product_id')->orderByDesc('i.isPrimary')->orderBy('i.product_variant_id')->orderBy('i.sortOrder')->orderBy('i.id')->get(['i.product_id', 'i.image']);
        $first = [];
        foreach ($rows as $row) {
            $first[(int) $row->product_id] ??= $row->image;
        }

        return $first;
    }

    private static function discount(?string $mrp, ?string $sale): float
    {
        if ($mrp === null || $sale === null) {
            return 0.0;
        }
        [$original, $price] = [(float) $mrp, (float) $sale];

        return $original > 0 && $price >= 0 && $price < $original ? ($original - $price) / $original * 100 : 0.0;
    }

    private static function card(array $item, ?object $variant = null): array
    {
        $row = $item['row'];
        $pricing = $row->productType === 'VARIABLE' ? ($variant ?? ($item['variants'][0] ?? $row)) : $row;

        return [
            'id' => (int) $row->id, 'name' => $row->name, 'image' => $item['image'],
            'salePrice' => $pricing->salePrice === null ? null : ApiJson::number($pricing->salePrice),
            'mrp' => $pricing->mrp === null ? null : ApiJson::number($pricing->mrp),
            'discountPercentage' => (int) round(self::discount($pricing->mrp, $pricing->salePrice)),
        ];
    }

    public static function offerText(mixed $value): ?string
    {
        $offer = is_array($value) && array_is_list($value)
            ? collect($value)->first(fn ($item) => is_string($item) && trim($item) !== '')
            : $value;

        return is_string($offer) ? (trim($offer) !== '' ? trim($offer) : null) : null;
    }

    private static function cards(array $ordered, array $items, array $filters): array
    {
        $cards = [];
        foreach ($ordered as $id) {
            $item = $items[$id] ?? null;
            if (! $item) {
                continue;
            }
            if ($filters['hasOffer'] && ! self::offerText(ApiJson::column($item['row']->offers))) {
                continue;
            }
            if ($filters['minDiscount'] && $item['row']->productType === 'VARIABLE') {
                $variant = collect($item['variants'])->first(fn ($v) => self::discount($v->mrp, $v->salePrice) >= $filters['minDiscount']);
                if ($variant) {
                    $cards[] = self::card($item, $variant);
                }

                continue;
            }
            if (! $filters['minDiscount'] || self::discount($item['row']->mrp, $item['row']->salePrice) >= $filters['minDiscount']) {
                $cards[] = self::card($item);
            }
        }

        return $cards;
    }

    public static function products(array $body): array
    {
        $perPage = self::pageNumber($body['per_page'] ?? null, 10);
        $page = self::pageNumber($body['page_no'] ?? null, 1);
        if (! is_int($perPage) || $perPage < 1 || $perPage > 100 || ! is_int($page) || $page < 1 || ! ApiJson::safeInteger((float) ($page - 1) * $perPage)) {
            return [400, ['status' => false, 'message' => 'Use per_page from 1 to 100 and a positive page_no.']];
        }
        $filters = self::readFilters($body);
        if (isset($filters['error'])) {
            return [400, ['status' => false, 'message' => $filters['error']]];
        }
        $offset = ($page - 1) * $perPage;
        $categoryId = null;
        if ($filters['category'] !== null || $filters['subcategory'] !== null) {
            $selected = self::selectedCategory($filters['category'], $filters['subcategory']);
            if (! $selected) {
                return [200, ['status' => true, 'data' => [], 'hasMore' => false]];
            }
            $categoryId = (int) $selected->id;
        }
        $afterLoad = $filters['hasOffer'] || (bool) $filters['minDiscount'];
        $referral = $filters['business'] === null ? self::referralBusinessId($filters['device']) : null;
        $base = fn () => self::productQuery($filters, $categoryId);
        if ($afterLoad || ! $referral) {
            $ids = $base()->orderByDesc('p.id')->when(! $afterLoad, fn ($q) => $q->offset($offset)->limit($perPage + 1))->pluck('p.id')->map(fn ($id) => (int) $id)->all();
            if ($referral) {
                $businesses = DB::table('products')->whereIn('id', $ids)->pluck('business_id', 'id');
                $ids = [...array_values(array_filter($ids, fn ($id) => (int) $businesses[$id] === $referral)), ...array_values(array_filter($ids, fn ($id) => (int) $businesses[$id] !== $referral))];
            }
        } else {
            $referralTotal = $base()->where('p.business_id', $referral)->count();
            $referralTake = max(0, min($perPage + 1, $referralTotal - $offset));
            $otherTake = $perPage + 1 - $referralTake;
            $ids = [
                ...($referralTake > 0 ? $base()->where('p.business_id', $referral)->orderByDesc('p.id')->offset($offset)->limit($referralTake)->pluck('p.id')->all() : []),
                ...($otherTake > 0 ? $base()->where('p.business_id', '!=', $referral)->orderByDesc('p.id')->offset(max(0, $offset - $referralTotal))->limit($otherTake)->pluck('p.id')->all() : []),
            ];
            $ids = array_map('intval', $ids);
        }
        $items = self::cardRows($ids, $filters, $filters['minDiscount'] ? null : 1);
        $cards = self::cards($ids, $items, $filters);
        $pageCards = $afterLoad ? array_slice($cards, $offset, $perPage + 1) : $cards;

        return [200, ['status' => true, 'data' => array_slice($pageCards, 0, $perPage), 'hasMore' => count($pageCards) > $perPage]];
    }

    private static function pageNumber(mixed $value, int $fallback): int|float
    {
        if ($value === null || $value === '') {
            return $fallback;
        }
        $text = ApiJson::jsString($value);

        return is_string($text) && preg_match('/^\d+$/', $text) ? (int) $text : NAN;
    }

    public static function search(array $body): array
    {
        $filters = self::readFilters($body);
        if (isset($filters['error'])) {
            return [400, ['status' => false, 'message' => $filters['error']]];
        }
        $empty = ['status' => true, 'data' => ['products' => [], 'categories' => []]];
        $scoped = $filters['category'] !== null || $filters['subcategory'] !== null;
        if (! $scoped && $filters['business'] === null && $filters['search'] === '' && ! $filters['minPrice'] && ! $filters['maxPrice'] && ! $filters['brand'] && ! $filters['variations'] && ! $filters['minDiscount'] && ! $filters['hasOffer']) {
            return [200, $empty];
        }
        $columns = ['c.id', 'c.code', 'c.name', 'c.image', 'c.status'];
        $selected = $scoped ? self::selectedCategory($filters['category'], $filters['subcategory'], $columns) : null;
        if ($scoped && ! $selected) {
            return [200, $empty];
        }
        $ids = self::productQuery($filters, $selected ? (int) $selected->id : null)->orderBy('p.name')->orderBy('p.id')->pluck('p.id')->map(fn ($id) => (int) $id)->all();
        $categoryShape = fn ($c) => ['id' => (int) $c->id, 'code' => (int) $c->code, 'name' => $c->name, 'image' => $c->image, 'status' => (int) $c->status];
        $categories = $selected ? [$categoryShape($selected)] : ($filters['search'] !== ''
            ? DB::table('categories as c')->whereNull('c.deletedAt')->where('c.status', 1)->where('c.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%')->orderBy('c.name')->orderBy('c.id')->get($columns)->map($categoryShape)->all()
            : []);
        $referral = $filters['business'] === null ? self::referralBusinessId($filters['device']) : null;
        if ($referral && $ids) {
            $businesses = DB::table('products')->whereIn('id', $ids)->pluck('business_id', 'id');
            $ids = [...array_values(array_filter($ids, fn ($id) => (int) $businesses[$id] === $referral)), ...array_values(array_filter($ids, fn ($id) => (int) $businesses[$id] !== $referral))];
        }
        $items = self::cardRows($ids, $filters, $filters['minDiscount'] ? null : 1);

        return [200, ['status' => true, 'data' => ['products' => self::cards($ids, $items, $filters), 'categories' => $categories]]];
    }

    public static function product(string $raw): array
    {
        $missing = [404, ['status' => false, 'message' => 'Product not found.']];
        if (! preg_match('/^\d+$/', $raw) || (int) $raw < 1 || (int) $raw > 2147483647) {
            return $missing;
        }
        $id = (int) $raw;
        $product = DB::table('products')->where('id', $id)->whereNull('deletedAt')->where('status', 1)->first();
        if (! $product) {
            return $missing;
        }
        $business = DB::table('businesses')->where('id', $product->business_id)->first(['id', 'business_id', 'name', 'phone']);
        $category = DB::table('categories')->where('id', $product->category_id)->first(['id', 'name']);
        $subcategory = $product->subcategory_id ? DB::table('subcategories')->where('id', $product->subcategory_id)->first(['id', 'name']) : null;
        $variants = DB::table('product_variants')->where('product_id', $id)->whereNull('deletedAt')->where('status', 1)->orderBy('id')->get();
        $variantIds = $variants->pluck('id')->all();
        $variantImages = $variantIds ? DB::table('product_images')->whereIn('product_variant_id', $variantIds)->whereNull('deletedAt')->orderBy('sortOrder')->orderBy('id')->get()->groupBy('product_variant_id') : collect();
        $values = $variantIds ? DB::table('product_variant_values as pvv')
            ->leftJoin('business_variations as bv', 'bv.id', '=', 'pvv.business_variation_id')
            ->leftJoin('business_variation_values as bvv', 'bvv.id', '=', 'pvv.business_variation_value_id')
            ->whereIn('pvv.product_variant_id', $variantIds)->orderBy('pvv.id')
            ->get(['pvv.*', 'bv.id as variation_id_value', 'bv.name as variation_name', 'bvv.id as value_id', 'bvv.value as value_text'])->groupBy('product_variant_id') : collect();
        $images = DB::table('product_images')->where('product_id', $id)->whereNull('deletedAt')->whereNull('product_variant_id')->orderByDesc('isPrimary')->orderBy('sortOrder')->orderBy('id')->get();
        $image = fn ($i) => ['id' => (int) $i->id, 'product_id' => (int) $i->product_id, 'product_variant_id' => $i->product_variant_id === null ? null : (int) $i->product_variant_id,
            'image' => $i->image, 'isPrimary' => (int) $i->isPrimary, 'sortOrder' => (int) $i->sortOrder];
        $returnable = (int) $product->isReturnable === 1;
        $returnDays = $product->returnDays === null ? null : (int) $product->returnDays;
        $returnHours = $product->returnHours === null ? null : (int) $product->returnHours;
        $returnType = $returnable ? ($returnDays > 0 ? 'days' : ($returnHours > 0 ? 'hours' : null)) : null;
        $data = [
            'id' => $id, 'category_id' => (int) $product->category_id, 'subcategory_id' => $product->subcategory_id === null ? null : (int) $product->subcategory_id,
            'productType' => $product->productType, 'name' => $product->name, 'subtitle' => $product->subtitle, 'sku' => $product->sku, 'brand' => $product->brand,
            'offers' => self::offerText(ApiJson::column($product->offers)), 'demoUrls' => ApiJson::column($product->demoUrls),
            'description' => $product->description, 'additionalInformation' => $product->additionalInformation, 'specifications' => ApiJson::column($product->specifications),
            'mrp' => ApiJson::decimal($product->mrp), 'salePrice' => ApiJson::decimal($product->salePrice), 'status' => (int) $product->status,
            'business' => $business ? ['id' => (int) $business->id, 'business_id' => $business->business_id, 'name' => $business->name, 'phone' => $business->phone] : null,
            'category' => $category ? ['id' => (int) $category->id, 'name' => $category->name] : null,
            'subcategory' => $subcategory ? ['id' => (int) $subcategory->id, 'name' => $subcategory->name] : null,
            'variants' => $variants->map(fn ($v) => [
                'id' => (int) $v->id, 'product_id' => (int) $v->product_id, 'sku' => $v->sku, 'combinationText' => $v->combinationText,
                'mrp' => ApiJson::decimal($v->mrp), 'salePrice' => ApiJson::decimal($v->salePrice), 'status' => (int) $v->status,
                'images' => ($variantImages[$v->id] ?? collect())->map($image)->values()->all(),
                'values' => ($values[$v->id] ?? collect())->map(fn ($pvv) => [
                    'id' => (int) $pvv->id, 'product_variant_id' => (int) $pvv->product_variant_id, 'business_variation_id' => (int) $pvv->business_variation_id,
                    'business_variation_value_id' => (int) $pvv->business_variation_value_id,
                    'variation' => $pvv->variation_id_value === null ? null : ['id' => (int) $pvv->variation_id_value, 'name' => $pvv->variation_name],
                    'variationValue' => $pvv->value_id === null ? null : ['id' => (int) $pvv->value_id, 'value' => $pvv->value_text],
                ])->values()->all(),
            ])->all(),
            'images' => $images->map($image)->all(),
            'isReturnable' => $returnable,
        ];
        if ($returnType) {
            $data['returnType'] = $returnType;
        }

        return [200, ['status' => true, 'data' => $data + ['returnDays' => $returnDays, 'returnHours' => $returnHours, 'link' => "https://capelinfosys.com/product/{$id}"]]];
    }
}
