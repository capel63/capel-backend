<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\BusinessVariation;
use App\Models\BusinessVariationValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ProductVariantValue;
use App\Models\Subcategory;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ProductForm
{
    public const MAX_PRICE = 9999999999.99;

    public static function categories(): array
    {
        return Category::where('status', 1)->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function subcategories(?int $categoryId): array
    {
        return $categoryId ? Subcategory::where('category_id', $categoryId)->where('status', 1)->orderBy('name')->pluck('name', 'id')->all() : [];
    }

    public static function variations(int $businessId, ?int $categoryId): array
    {
        if (! $categoryId) {
            return [];
        }

        return BusinessVariation::where('business_id', $businessId)->where('category_id', $categoryId)
            ->orderBy('name')->orderBy('id')->with('values:id,variation_id,value')->get()
            ->map(fn (BusinessVariation $variation) => [
                'id' => $variation->id,
                'name' => $variation->name,
                'values' => $variation->values->map(fn ($value) => ['id' => $value->id, 'value' => $value->value])->all(),
            ])->all();
    }

    public static function load(int $businessId, int $productId): ?array
    {
        $product = Product::where('business_id', $businessId)
            ->with(['images', 'variants' => fn ($q) => $q->orderBy('id'), 'variants.images', 'variants.values'])
            ->find($productId);
        if (! $product) {
            return null;
        }

        $prices = [];
        $variantImages = [];
        foreach ($product->variants as $variant) {
            $valueId = $variant->values->first()?->business_variation_value_id;
            if ($valueId && $variant->values->count() === 1) {
                $prices[(int) $valueId] = ['mrp' => self::plain($variant->mrp), 'salePrice' => self::plain($variant->salePrice)];
                $variantImages[(int) $valueId] = $variant->images->map(fn ($image) => ['id' => $image->id, 'image' => $image->image])->all();
            }
        }

        $mrp = self::plain($product->mrp);
        $sale = self::plain($product->salePrice);
        $firstDiscounted = collect($prices)->first(fn ($price) => self::isDiscounted($price['mrp'], $price['salePrice']));
        $enteredDiscount = match (true) {
            $product->productType === 'NORMAL' && self::isDiscounted($mrp, $sale) => self::discountFromPrices($mrp, $sale),
            $product->productType === 'VARIABLE' && $firstDiscounted !== null => self::discountFromPrices($firstDiscounted['mrp'], $firstDiscounted['salePrice']),
            default => null,
        };
        $hours = $product->returnHours && ! $product->returnDays;

        $demoUrls = array_values(array_filter(is_array($product->demoUrls) ? $product->demoUrls : [], fn ($url) => is_string($url) && $url !== ''));
        $specifications = collect(is_array($product->specifications) ? $product->specifications : [])
            ->filter(fn ($spec) => is_array($spec) && (($spec['name'] ?? '') !== '' || ($spec['value'] ?? '') !== ''))
            ->map(fn ($spec) => ['name' => (string) ($spec['name'] ?? ''), 'value' => (string) ($spec['value'] ?? '')])
            ->values()->all();
        $primary = $product->images->firstWhere('isPrimary', 1);

        return [
            'name' => (string) $product->name,
            'subtitle' => (string) $product->subtitle,
            'sku' => (string) $product->sku,
            'categoryId' => $product->category_id ? (string) $product->category_id : '',
            'subcategoryId' => $product->subcategory_id ? (string) $product->subcategory_id : '',
            'productType' => $product->productType === 'VARIABLE' ? 'VARIABLE' : 'NORMAL',
            'brand' => (string) $product->brand,
            'mrp' => $mrp,
            'salePrice' => $sale,
            'enteredDiscount' => $enteredDiscount,
            'prices' => $prices,
            'variantImages' => $variantImages,
            'status' => $product->status ?? 1,
            'isReturnable' => $product->isReturnable ?? 1,
            'returnUnit' => $hours ? 'HOURS' : 'DAYS',
            'returnDays' => $hours ? '' : ($product->returnDays !== null ? (string) $product->returnDays : '7'),
            'returnHours' => $product->returnHours !== null ? (string) $product->returnHours : '24',
            'description' => (string) $product->description,
            'additionalInformation' => (string) $product->additionalInformation,
            'offer' => (string) ProductImages::offerText($product->offers),
            'demoUrls' => $demoUrls ?: [''],
            'specifications' => $specifications ?: [['name' => '', 'value' => '']],
            'primaryImage' => $primary ? ['id' => $primary->id, 'image' => $primary->image] : null,
            'additionalImages' => $product->images->where('isPrimary', 0)->map(fn ($image) => ['id' => $image->id, 'image' => $image->image])->values()->all(),
        ];
    }

    private static function plain(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $text = (string) $value;

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    public static function isPrice(string $value): bool
    {
        $value = trim($value);

        return $value !== '' && is_numeric($value) && (float) $value >= 0 && (float) $value <= self::MAX_PRICE;
    }

    public static function isDiscounted(string $mrp, string $sale): bool
    {
        return $mrp !== '' && $sale !== '' && is_numeric($mrp) && is_numeric($sale)
            && (float) $mrp > 0 && (float) $sale >= 0 && (float) $sale < (float) $mrp;
    }

    public static function discountFromPrices(string $mrp, string $sale): string
    {
        return self::isDiscounted($mrp, $sale) ? (string) (int) round((1 - (float) $sale / (float) $mrp) * 100) : '';
    }

    public static function priceFromDiscount(string $mrp, string $discount): string
    {
        return $mrp !== '' && $discount !== '' && is_numeric($mrp) && is_numeric($discount) && (float) $mrp > 0
            ? number_format((float) $mrp * (1 - (float) $discount / 100), 2, '.', '')
            : '';
    }

    public static function salePriceError(string $mrp, string $sale): string
    {
        return $mrp !== '' && $sale !== '' && is_numeric($mrp) && is_numeric($sale) && (float) $sale > (float) $mrp
            ? 'Sale price cannot be greater than MRP.'
            : '';
    }

    public static function isUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/\s/', $url)) {
            return false;
        }
        $parts = parse_url($url);

        return is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) && ($parts['host'] ?? '') !== '';
    }

    public static function textLength(string $html): int
    {
        return mb_strlen(trim(str_replace('&nbsp;', ' ', preg_replace('/<[^>]*>/', '', $html))));
    }

    public static function check(array $form): array
    {
        $errors = [];
        $name = trim($form['name']);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = 'Product name must contain 2 to 150 characters.';
        }
        $subtitle = trim($form['subtitle']);
        if ($subtitle === '') {
            $errors['subtitle'] = 'Sub Title is required.';
        } elseif (mb_strlen($subtitle) > 255) {
            $errors['subtitle'] = 'Sub Title cannot exceed 255 characters.';
        }
        $sku = trim($form['sku']);
        if ($sku === '') {
            $errors['sku'] = 'Product Code / SKU is required.';
        } elseif (mb_strlen($sku) > 100) {
            $errors['sku'] = 'SKU cannot exceed 100 characters.';
        }
        if ($form['categoryId'] === '') {
            $errors['categoryId'] = 'Please select a category.';
        }
        if ($form['saleEnabled'] && $form['discount'] === '') {
            $errors['discount'] = 'Enter a discount percentage.';
        }

        if ($form['productType'] === 'NORMAL') {
            if (! self::isPrice($form['mrp'])) {
                $errors['mrp'] = 'Enter a valid MRP.';
            }
            if (! self::isPrice($form['salePrice'])) {
                $errors['salePrice'] = 'Enter a valid sale price.';
            } elseif ($message = self::salePriceError($form['mrp'], $form['salePrice'])) {
                $errors['salePrice'] = $message;
            }
        } elseif ($form['categoryId'] === '') {
            $errors['variations'] = 'Please select a Category first to configure variations.';
        } elseif ($form['variationCount'] === 0) {
            $errors['variations'] = 'No variations found for the selected category. Please add variations for this category first.';
        } elseif ($form['values'] === []) {
            $errors['variations'] = 'At least one variation value must be included for this product.';
        } else {
            $valid = 0;
            foreach ($form['values'] as $valueId) {
                $mrp = trim($form['prices'][$valueId]['mrp'] ?? '');
                $sale = trim($form['prices'][$valueId]['salePrice'] ?? '');
                if ($mrp === '' && $sale === '') {
                    continue;
                }
                $rowError = false;
                if (! self::isPrice($mrp) || (float) $mrp <= 0) {
                    $errors["variation-{$valueId}-mrp"] = 'Enter a valid MRP.';
                    $rowError = true;
                }
                if (! self::isPrice($sale)) {
                    $errors["variation-{$valueId}-sale"] = 'Enter a valid sale price.';
                    $rowError = true;
                } elseif (self::isPrice($mrp) && (float) $sale > (float) $mrp) {
                    $errors["variation-{$valueId}-sale"] = 'Sale price cannot exceed MRP.';
                    $rowError = true;
                }
                if (($form['imageCounts'][$valueId] ?? 0) > 2) {
                    $errors["variation-{$valueId}-images"] = 'A maximum of 2 images are allowed per variation.';
                    $rowError = true;
                }
                $valid += $rowError ? 0 : 1;
            }
            if ($valid === 0 && ! collect($errors)->keys()->contains(fn ($key) => str_starts_with($key, 'variation-'))) {
                $errors['variations'] = 'Enter prices for at least one variation value.';
            }
        }

        if ((int) $form['isReturnable'] === 1) {
            if ($form['returnUnit'] === 'DAYS') {
                if (trim($form['returnDays']) === '') {
                    $errors['returnDays'] = 'Return Window (Days) is required.';
                } elseif (! is_numeric($form['returnDays']) || (float) $form['returnDays'] < 1) {
                    $errors['returnDays'] = 'Return days must be at least 1 day.';
                }
            } elseif (trim($form['returnHours']) === '') {
                $errors['returnHours'] = 'Return Window (Hours) is required.';
            } elseif (! is_numeric($form['returnHours']) || (float) $form['returnHours'] < 1) {
                $errors['returnHours'] = 'Return hours must be at least 1 hour.';
            }
        }

        $length = self::textLength($form['description']);
        if ($length === 0) {
            $errors['description'] = 'Product Description is required.';
        } elseif ($length > 5000) {
            $errors['description'] = 'Product Description cannot exceed 5,000 characters.';
        }
        $length = self::textLength($form['additionalInformation']);
        if ($length === 0) {
            $errors['additionalInformation'] = 'Additional Information is required.';
        } elseif ($length > 3000) {
            $errors['additionalInformation'] = 'Additional Information cannot exceed 3,000 characters.';
        }

        if ((int) $form['status'] === 1 && ! $form['hasPrimary']) {
            $errors['primaryImage'] = 'Primary image is required when product is active.';
        }
        if ($form['additionalCount'] > 8) {
            $errors['additionalImages'] = 'A maximum of 8 additional images are allowed.';
        }

        if (count(array_filter($form['demoUrls'], fn ($url) => trim($url) !== '')) > 3) {
            $errors['demoUrls'] = 'A maximum of 3 demo / video URLs are allowed.';
        }
        foreach ($form['demoUrls'] as $index => $url) {
            $url = trim($url);
            if ($url !== '' && ! self::isUrl($url)) {
                $errors["demoUrl-{$index}"] = 'Enter a valid URL starting with http:// or https:// (e.g. https://example.com/video)';
            } elseif (mb_strlen($url) > 2048) {
                $errors["demoUrl-{$index}"] = 'URL cannot exceed 2,048 characters.';
            }
        }
        if (mb_strlen(trim($form['offer'])) > 300) {
            $errors['offers'] = 'Offer text cannot exceed 300 characters.';
        }

        if (count(array_filter($form['specifications'], fn ($spec) => trim($spec['name']) !== '' || trim($spec['value']) !== '')) > 5) {
            $errors['specifications'] = 'A maximum of 5 specifications are allowed.';
        }
        foreach ($form['specifications'] as $index => $spec) {
            $specName = trim($spec['name']);
            $specValue = trim($spec['value']);
            if ($specName !== '' && $specValue === '') {
                $errors["spec-val-{$index}"] = 'Specification value is required.';
            } elseif ($specName === '' && $specValue !== '') {
                $errors["spec-name-{$index}"] = 'Specification name is required.';
            } elseif (mb_strlen($specName) > 150) {
                $errors["spec-name-{$index}"] = 'Name cannot exceed 150 characters.';
            } elseif (mb_strlen($specValue) > 500) {
                $errors["spec-val-{$index}"] = 'Value cannot exceed 500 characters.';
            }
        }

        return $errors;
    }

    public static function save(int $businessId, ?int $productId, array $input, string $userName): Product
    {
        $data = self::fields($input);
        if (! Category::where('id', $data['category_id'])->where('status', 1)->exists()) {
            throw new ProductError('Select an active category.');
        }
        if ($data['subcategory_id'] && ! Subcategory::where('id', $data['subcategory_id'])->where('category_id', $data['category_id'])->where('status', 1)->exists()) {
            throw new ProductError('Select an active subcategory of the selected category.');
        }
        $business = Business::find($businessId) ?? throw new ProductError('Business not found.');
        $prices = self::variantPrices($businessId, $data, $input['variantPrices'] ?? []);

        $written = [];
        $discarded = [];
        try {
            [$product, $before] = DB::transaction(function () use ($business, $productId, $data, $prices, $input, &$written, &$discarded) {
                $old = null;
                $before = null;
                if ($productId !== null) {
                    $old = Product::where('business_id', $business->id)->lockForUpdate()->find($productId) ?? throw new ProductError('Product not found.');
                    $old->load(['images', 'category:id,name', 'subcategory:id,name', 'business:id,name']);
                    $before = Products::audit($old);
                }
                self::freeSku($business->id, $data['sku'], $old);

                $primaryFile = $input['primaryFile'] ?? null;
                $additionalFiles = $input['additionalFiles'] ?? [];
                $kept = array_map('intval', $input['keptImageIds'] ?? []);
                $removePrimary = (bool) ($input['removePrimaryImage'] ?? false);
                $existingPrimary = $old?->images->firstWhere('isPrimary', 1);
                $keptAdditional = $old ? $old->images->where('isPrimary', 0)->filter(fn ($image) => in_array($image->id, $kept, true)) : collect();
                $hasPrimary = $primaryFile || ($existingPrimary && in_array($existingPrimary->id, $kept, true) && ! $removePrimary);
                if ($data['status'] === 1 && ! $hasPrimary) {
                    throw new ProductError('Primary image is required when product is active.');
                }
                if ($keptAdditional->count() + count($additionalFiles) > 8) {
                    throw new ProductError('A maximum of 8 additional images are allowed.');
                }

                $primaryPath = null;
                if ($primaryFile) {
                    $written[] = $primaryPath = ProductImages::store($business->business_id, $data['sku'], $primaryFile, 'primary');
                }
                $additionalPaths = [];
                foreach (array_values($additionalFiles) as $index => $file) {
                    $written[] = $additionalPaths[] = ProductImages::store($business->business_id, $data['sku'], $file, 'additional-'.($index + 1));
                }

                if ($old) {
                    foreach ($old->images as $image) {
                        $remove = $image->isPrimary === 1 ? ($primaryFile || $removePrimary || ! in_array($image->id, $kept, true)) : ! in_array($image->id, $kept, true);
                        if ($remove && ($file = ProductImages::discard($image, $business->id, $data['sku']))) {
                            $discarded[] = $file;
                        }
                    }
                    $old->update($data);
                    $product = $old;
                } else {
                    $product = Product::create(['business_id' => $business->id] + $data);
                }

                if ($primaryPath) {
                    $image = ProductImage::create(['product_id' => $product->id, 'image' => $primaryPath, 'isPrimary' => 1, 'sortOrder' => 0]);
                    ProductImages::job($image, $business->id, $data['sku'], 'UPLOAD', local: $primaryPath,
                        previous: ProductImages::isDrive($existingPrimary?->image) ? $existingPrimary->image : null);
                }
                foreach ($additionalPaths as $index => $path) {
                    $image = ProductImage::create(['product_id' => $product->id, 'image' => $path, 'isPrimary' => 0, 'sortOrder' => $keptAdditional->count() + $index + 1]);
                    ProductImages::job($image, $business->id, $data['sku'], 'UPLOAD', local: $path);
                }

                self::saveVariantPrices($product, $prices, $business, $data['sku'], $written, $discarded);

                return [$product, $before];
            });
        } catch (Throwable $e) {
            foreach ($written as $file) {
                ProductImages::removeLocal($file);
            }
            throw $e;
        }

        foreach ($discarded as $file) {
            ProductImages::removeLocal($file);
        }

        $product = Product::with(['images', 'category:id,name', 'subcategory:id,name', 'business:id,name'])->find($product->id);
        $productId === null
            ? ActivityLogger::log('CREATE', 'Products', $product->id, "Created product '{$product->name}' for business '{$business->name}'", $userName, newData: Products::audit($product))
            : ActivityLogger::log('UPDATE', 'Products', $product->id, "Updated product '{$product->name}'", $userName, oldData: $before, newData: Products::audit($product));

        return $product;
    }

    private static function freeSku(int $businessId, string $sku, ?Product $old): void
    {
        if ($old && $old->sku === $sku) {
            return;
        }
        Product::onlyTrashed()->where('business_id', $businessId)->where('sku', $sku)
            ->when($old, fn ($q) => $q->whereKeyNot($old->id))
            ->update(['sku' => $sku.'__deleted_'.now()->getTimestampMs()]);

        if (Product::where('business_id', $businessId)->where('sku', $sku)->when($old, fn ($q) => $q->whereKeyNot($old->id))->exists()) {
            throw new ProductError("A product with SKU '{$sku}' already exists.");
        }
    }

    private static function fields(array $in): array
    {
        $type = strtoupper((string) ($in['productType'] ?? ''));
        $name = trim((string) ($in['name'] ?? ''));
        $subtitle = trim((string) ($in['subtitle'] ?? ''));
        $sku = trim((string) ($in['sku'] ?? ''));
        $categoryId = filter_var($in['category_id'] ?? null, FILTER_VALIDATE_INT);

        if (! in_array($type, ['NORMAL', 'VARIABLE'], true)) {
            throw new ProductError('Select a valid product type.');
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            throw new ProductError('Product name must contain 2 to 150 characters.');
        }
        if ($subtitle === '') {
            throw new ProductError('Sub Title is required.');
        }
        if (mb_strlen($subtitle) > 255) {
            throw new ProductError('Sub Title cannot exceed 255 characters.');
        }
        if ($sku === '' || mb_strlen($sku) > 100) {
            throw new ProductError('Product SKU is required.');
        }
        if ($categoryId === false || $categoryId < 1) {
            throw new ProductError('Select a category.');
        }
        if ($type === 'NORMAL') {
            self::verifyPrices($in['mrp'] ?? null, $in['salePrice'] ?? null);
        }

        $demoUrls = array_values(array_unique(array_filter(array_map(fn ($url) => trim((string) $url), $in['demoUrls'] ?? []), fn ($url) => $url !== '')));
        if (count($demoUrls) > 3) {
            throw new ProductError('A maximum of 3 demo / video URLs are allowed.');
        }
        foreach ($demoUrls as $url) {
            if (! self::isUrl($url)) {
                throw new ProductError("Invalid demo URL: '{$url}'. URL must start with http:// or https://.");
            }
            if (mb_strlen($url) > 2048) {
                throw new ProductError('Demo URL cannot exceed 2048 characters.');
            }
        }

        $offers = ProductImages::offerText($in['offers'] ?? null);
        if ($offers !== null && mb_strlen($offers) > 300) {
            throw new ProductError('Offer text cannot exceed 300 characters.');
        }

        $specifications = [];
        foreach ($in['specifications'] ?? [] as $item) {
            $specName = trim((string) ($item['name'] ?? ''));
            $specValue = trim((string) ($item['value'] ?? ''));
            if ($specName === '' && $specValue === '') {
                continue;
            }
            if (mb_strlen($specName) > 150) {
                throw new ProductError("Specification name '{$specName}' cannot exceed 150 characters.");
            }
            if (mb_strlen($specValue) > 500) {
                throw new ProductError('Specification value cannot exceed 500 characters.');
            }
            $specifications[] = ['name' => $specName, 'value' => $specValue];
        }
        if (count($specifications) > 5) {
            throw new ProductError('A maximum of 5 specifications are allowed.');
        }

        $returnable = (int) ($in['isReturnable'] ?? 1) === 0 ? 0 : 1;
        $subcategoryId = filter_var($in['subcategory_id'] ?? null, FILTER_VALIDATE_INT);

        return [
            'productType' => $type,
            'name' => $name,
            'subtitle' => $subtitle,
            'sku' => $sku,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId ?: null,
            'brand' => trim((string) ($in['brand'] ?? '')) ?: null,
            'offers' => $offers,
            'demoUrls' => $demoUrls,
            'specifications' => $specifications ?: null,
            'description' => trim((string) ($in['description'] ?? '')) ?: null,
            'additionalInformation' => trim((string) ($in['additionalInformation'] ?? '')) ?: null,
            'mrp' => $type === 'NORMAL' ? (float) $in['mrp'] : null,
            'salePrice' => $type === 'NORMAL' ? (float) $in['salePrice'] : null,
            'status' => (int) ($in['status'] ?? 1) === 0 ? 0 : 1,
            'isReturnable' => $returnable,
            'returnDays' => $returnable && ! empty($in['returnDays']) ? (int) $in['returnDays'] : null,
            'returnHours' => $returnable && ! empty($in['returnHours']) ? (int) $in['returnHours'] : null,
        ];
    }

    private static function verifyPrices(mixed $mrp, mixed $sale): void
    {
        $valid = fn ($value) => (is_int($value) || is_float($value) || (is_string($value) && trim($value) !== ''))
            && is_numeric($value) && (float) $value >= 0 && (float) $value <= self::MAX_PRICE;
        if (! $valid($mrp) || ! $valid($sale) || (float) $sale > (float) $mrp) {
            throw new ProductError('Enter valid prices. Sale price cannot exceed MRP.');
        }
    }

    private static function variantPrices(int $businessId, array $data, array $raw): array
    {
        if ($data['productType'] !== 'VARIABLE') {
            return [];
        }
        if ($raw === []) {
            throw new ProductError('Enter prices for at least one variation value.');
        }
        $ids = [];
        foreach ($raw as $price) {
            $id = $price['valueId'] ?? null;
            if (! is_int($id) || $id < 1 || isset($ids[$id])) {
                throw new ProductError('Select distinct variation values.');
            }
            self::verifyPrices($price['mrp'] ?? null, $price['salePrice'] ?? null);
            $ids[$id] = true;
        }

        $values = BusinessVariationValue::whereIn('id', array_keys($ids))
            ->whereHas('variation', fn ($q) => $q->where('business_id', $businessId)->where('category_id', $data['category_id']))
            ->with('variation:id,name')
            ->get()->keyBy('id');
        if ($values->count() !== count($ids)) {
            throw new ProductError('Selected variation values must belong to the selected product category.');
        }

        return array_map(function (array $price) use ($values) {
            $value = $values[$price['valueId']];
            $kept = array_values(array_filter(array_map('intval', $price['keptImageIds'] ?? [])));
            $files = array_values($price['files'] ?? []);
            if (count($kept) + count($files) > 2) {
                throw new ProductError("A maximum of 2 images are allowed per variation ({$value->variation->name}: {$value->value}).");
            }

            return [
                'valueId' => $price['valueId'],
                'value' => $value,
                'combinationText' => "{$value->variation->name}: {$value->value}",
                'mrp' => (float) $price['mrp'],
                'salePrice' => (float) $price['salePrice'],
                'keptImageIds' => $kept,
                'files' => $files,
            ];
        }, $raw);
    }

    private static function saveVariantPrices(Product $product, array $prices, Business $business, string $sku, array &$written, array &$discarded): void
    {
        $all = ProductVariant::withTrashed()->where('product_id', $product->id)->orderBy('id')->with(['values', 'images'])->get();
        $skuFor = fn (int $number) => $sku.str_pad((string) $number, 2, '0', STR_PAD_LEFT);

        $renamed = [];
        foreach ($all->values() as $index => $variant) {
            if ($variant->sku !== $skuFor($index + 1)) {
                $renamed[$variant->id] = $skuFor($index + 1);
            }
        }
        if ($renamed) {
            $temporary = (string) Str::uuid();
            foreach (array_keys($renamed) as $id) {
                ProductVariant::withTrashed()->whereKey($id)->update(['sku' => "{$temporary}-{$id}"]);
            }
            foreach ($renamed as $id => $newSku) {
                ProductVariant::withTrashed()->whereKey($id)->update(['sku' => $newSku]);
            }
        }

        $existing = collect();
        foreach ($all->values() as $index => $variant) {
            if (! $variant->trashed()) {
                $variant->sku = $skuFor($index + 1);
                $variant->syncOriginalAttribute('sku');
                $existing->push($variant);
            }
        }
        $next = $all->count() + 1;
        $valueOf = fn (ProductVariant $variant) => (int) $variant->values->first()?->business_variation_value_id;
        $active = array_column($prices, 'valueId');

        foreach ($existing as $variant) {
            if (! $valueOf($variant) || ! in_array($valueOf($variant), $active, true)) {
                $variant->forceFill(['status' => 0, 'deletedAt' => now()])->save();
                foreach ($variant->images as $image) {
                    if ($file = ProductImages::discard($image, $business->id, $variant->sku)) {
                        $discarded[] = $file;
                    }
                }
            }
        }

        foreach ($prices as $price) {
            $variant = $existing->first(fn (ProductVariant $variant) => $valueOf($variant) === $price['valueId']);
            $variantSku = $variant?->sku ?? $skuFor($next++);
            $values = ['sku' => $variantSku, 'combinationText' => $price['combinationText'], 'mrp' => $price['mrp'], 'salePrice' => $price['salePrice'], 'status' => 1];

            if ($variant) {
                $variant->update($values);
                foreach ($variant->images as $image) {
                    if (! in_array($image->id, $price['keptImageIds'], true) && ($file = ProductImages::discard($image, $business->id, $variantSku))) {
                        $discarded[] = $file;
                    }
                }
            } else {
                $variant = ProductVariant::create(['product_id' => $product->id] + $values);
                ProductVariantValue::create([
                    'product_variant_id' => $variant->id,
                    'business_variation_id' => $price['value']->variation_id,
                    'business_variation_value_id' => $price['value']->id,
                ]);
            }

            $start = count(array_unique($price['keptImageIds']));
            foreach ($price['files'] as $index => $file) {
                $written[] = $path = ProductImages::store($business->business_id, $sku, $file, "variant-{$price['valueId']}-".($index + 1));
                $image = ProductImage::create(['product_id' => $product->id, 'product_variant_id' => $variant->id, 'image' => $path, 'isPrimary' => 0, 'sortOrder' => $start + $index]);
                ProductImages::job($image, $business->id, $variantSku, 'UPLOAD', local: $path);
            }
        }
    }
}
