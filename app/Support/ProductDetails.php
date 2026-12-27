<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;

final class ProductDetails
{
    private const SWATCHES = [
        ['space gray', '#4b5563'], ['space grey', '#4b5563'],
        ['gray', '#64748b'], ['grey', '#64748b'],
        ['black', '#0f172a'], ['midnight', '#0f172a'], ['dark', '#0f172a'],
        ['silver', '#cbd5e1'], ['white', '#cbd5e1'], ['starlight', '#cbd5e1'],
        ['navy', '#1e3a8a'], ['deep blue', '#1e3a8a'],
        ['blue', '#2563eb'],
        ['alpine green', '#15803d'], ['emerald', '#15803d'],
        ['green', '#16a34a'],
        ['gold', '#ca8a04'], ['yellow', '#ca8a04'],
        ['red', '#dc2626'], ['crimson', '#dc2626'],
        ['purple', '#7c3aed'], ['violet', '#7c3aed'],
        ['pink', '#db2777'], ['rose', '#db2777'],
        ['orange', '#ea580c'],
    ];

    public static function find(int $id): ?Product
    {
        return Product::active()
            ->with([
                'business:id,business_id,name,phone',
                'category:id,name',
                'subcategory:id,name',
                'images',
                'variants' => fn ($query) => $query->active()->orderBy('id')->with('images'),
            ])
            ->find($id);
    }

    public static function from(Product $product): array
    {
        $variants = $product->variants->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'mrp' => $variant->mrp,
            'salePrice' => $variant->salePrice,
            ...self::splitCombination($variant->combinationText, $variant->sku),
        ])->values();

        $variants = $variants->map(fn (array $variant) => $variant + [
            'swatch' => self::swatch($variant['value']),
            'discount' => self::discountPercent($variant['mrp'], $variant['salePrice']),
            'mrpStruck' => (float) $variant['mrp'] > (float) $variant['salePrice'],
        ]);
        $imageCounts = collect(self::images($product))->countBy('variantId');
        $variants = $variants->map(fn (array $variant) => $variant + ['imageCount' => $imageCounts[$variant['id']] ?? 0]);
        $specifications = self::specifications($product->specifications);
        $demos = self::demos($product->demoUrls);
        $description = RichText::clean($product->description, allowTarget: true);
        $additional = RichText::clean($product->additionalInformation, allowTarget: true);
        $isVariable = $product->productType === 'VARIABLE' && $variants->isNotEmpty();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'subtitle' => $product->subtitle,
            'sku' => $product->sku,
            'brand' => $product->brand,
            'productType' => $product->productType,
            'isVariable' => $isVariable,
            'mrp' => $product->mrp,
            'salePrice' => $product->salePrice,
            'offers' => self::offerText($product->offers),
            'category' => $product->category?->name,
            'subcategory' => $product->subcategory?->name,
            'businessName' => $product->business?->name,
            'phoneDigits' => preg_replace('/\D/', '', (string) $product->business?->phone),
            'isReturnable' => $product->isReturnable === 1,
            'returnPolicyLabel' => self::returnPolicyLabel($product),
            'description' => $description,
            'additional' => $additional,
            'specifications' => $specifications,
            'demos' => $demos,
            'variants' => $variants->all(),
            'images' => $images = self::images($product),
            'hasVariantImages' => collect($images)->contains(fn (array $image) => $image['variantId'] !== null),
            'mainImageCount' => collect($images)->whereNull('variantId')->count(),
            'initialTab' => match (true) {
                (bool) $product->description => 'description',
                $specifications !== [] => 'specifications',
                $isVariable => 'variants',
                (bool) $product->additionalInformation => 'additional',
                $demos !== [] => 'media',
                default => 'description',
            },
            'hasTabs' => $description !== '' || $specifications !== [] || $isVariable || $additional !== '' || $demos !== [],
        ];
    }

    private static function images(Product $product): array
    {
        $images = [];

        foreach ($product->images as $image) {
            if ($src = self::safeImageUrl($image->image)) {
                $images[] = self::image($image, $src, $image->isPrimary === 1 ? 'Primary Image' : 'Product Image', null);
            }
        }

        foreach ($product->variants as $variant) {
            $label = self::splitCombination($variant->combinationText, $variant->sku)['value'];

            foreach ($variant->images as $image) {
                if ($src = self::safeImageUrl($image->image)) {
                    $images[] = self::image($image, $src, $label, $variant->id);
                }
            }
        }

        return $images;
    }

    private static function image(ProductImage $image, string $src, string $label, ?int $variantId): array
    {
        return ['id' => $image->id, 'image' => $src, 'variantLabel' => $label, 'variantId' => $variantId];
    }

    public static function safeImageUrl(mixed $value): ?string
    {
        if (! is_string($value) || ($value = trim($value)) === '') {
            return null;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return WebImage::url($value);
        }

        return self::safeExternalUrl($value);
    }

    private static function safeExternalUrl(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    private static function decoded(mixed $value): mixed
    {
        return is_string($value) ? json_decode($value, true) : $value;
    }

    public static function specifications(mixed $value): array
    {
        $items = self::decoded($value);

        if (! is_array($items)) {
            return [];
        }

        return collect($items)
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item) => [
                'name' => trim((string) ($item['name'] ?? '')),
                'value' => trim((string) ($item['value'] ?? '')),
            ])
            ->filter(fn (array $item) => $item['name'] !== '' || $item['value'] !== '')
            ->values()
            ->all();
    }

    public static function demos(mixed $value): array
    {
        $items = self::decoded($value);

        if (! is_array($items)) {
            return [];
        }

        return collect($items)
            ->map(fn ($item) => self::safeExternalUrl($item))
            ->filter()
            ->map(fn (string $url) => [
                'url' => $url,
                'youtubeId' => preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/', $url, $match) ? $match[1] : null,
                'domain' => ($host = parse_url($url, PHP_URL_HOST)) ? preg_replace('/^www\./', '', $host) : 'External Link',
            ])
            ->values()
            ->all();
    }

    private static function offerText(mixed $value): ?string
    {
        $offer = is_array($value)
            ? collect($value)->first(fn ($item) => is_string($item) && trim($item) !== '')
            : $value;

        return is_string($offer) && trim($offer) !== '' ? trim($offer) : null;
    }

    public static function splitCombination(?string $combinationText, ?string $fallbackSku): array
    {
        $raw = trim((string) ($combinationText ?: $fallbackSku));
        $colon = strpos($raw, ':');

        if ($colon === false) {
            return ['type' => null, 'value' => $raw];
        }

        return [
            'type' => trim(substr($raw, 0, $colon)) ?: null,
            'value' => trim(substr($raw, $colon + 1)) ?: $raw,
        ];
    }

    public static function swatch(string $value): ?string
    {
        $value = strtolower(trim($value));

        foreach (self::SWATCHES as [$name, $color]) {
            if (str_contains($value, $name)) {
                return $color;
            }
        }

        return null;
    }

    public static function discountPercent(mixed $mrp, mixed $sale): int
    {
        $mrp = (float) $mrp;
        $sale = (float) $sale;

        return ! $mrp || ! $sale || $sale >= $mrp ? 0 : (int) round(($mrp - $sale) / $mrp * 100);
    }

    public static function inr(mixed $amount): string
    {
        $number = is_numeric($amount) ? (float) $amount : 0.0;
        [$whole, $fraction] = explode('.', number_format(abs($number), 2, '.', ''));
        $grouped = strlen($whole) > 3
            ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($whole, 0, -3)).','.substr($whole, -3)
            : $whole;

        return ($number < 0 ? '-' : '').'₹'.$grouped.'.'.$fraction;
    }

    private static function returnPolicyLabel(Product $product): string
    {
        if ($product->isReturnable !== 1) {
            return 'Non-returnable';
        }

        $returnDays = (int) $product->returnDays;
        $returnHours = (int) $product->returnHours;
        $returnType = $returnDays > 0 ? 'days' : ($returnHours > 0 ? 'hours' : null);

        if ($returnType === 'hours' || ($returnHours && ! $returnDays)) {
            return "{$product->returnHours} Hours Return";
        }

        return ($returnDays ?: 7).' Days Return';
    }
}
