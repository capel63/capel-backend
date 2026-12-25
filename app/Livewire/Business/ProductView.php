<?php

namespace App\Livewire\Business;

use App\Livewire\Business\Concerns\BusinessContext;
use App\Models\Product;
use App\Services\Business\ProductImages;
use App\Support\ProductDetails;
use App\Support\RichText;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProductView extends Component
{
    use BusinessContext;
    private const MAX_ID = 2147483647;

    #[Locked]
    public string $productId;

    public string $gallery = 'all';

    public int $image = 0;

    public bool $lightbox = false;

    public ?string $video = null;

    public string $tab = 'description';

    public function mount(string $productId): void
    {
        $this->productId = $productId;
        if ($product = $this->product) {
            $this->tab = $product['tabs'][0] ?? 'description';
        }
    }

    #[Computed]
    public function product(): ?array
    {
        if (! preg_match('/^[1-9]\d*$/', $this->productId) || (int) $this->productId > self::MAX_ID) {
            return null;
        }

        $product = Product::query()
            ->where('business_id', $this->businessId())
            ->with([
                'category:id,name',
                'subcategory:id,name',
                'images',
                'variants' => fn ($q) => $q->orderBy('id'),
                'variants.images',
            ])
            ->find((int) $this->productId);

        return $product ? $this->details($product) : null;
    }

    private function details(Product $product): array
    {
        $variants = $product->variants->map(function ($variant) {
            $combination = ProductDetails::splitCombination($variant->combinationText, $variant->sku);

            return [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'type' => $combination['type'],
                'value' => $combination['value'],
                'swatch' => $combination['value'] !== '' ? ProductDetails::swatch($combination['value']) : null,
                'mrp' => $variant->mrp,
                'salePrice' => $variant->salePrice,
                'discount' => ProductDetails::discountPercent($variant->mrp, $variant->salePrice),
                'images' => $variant->images
                    ->map(fn ($image) => ['id' => $image->id, 'image' => ProductDetails::safeImageUrl($image->image)])
                    ->filter(fn ($image) => $image['image'] !== null)->values()->all(),
            ];
        })->all();

        $images = [];
        foreach ($product->images as $image) {
            if ($src = ProductDetails::safeImageUrl($image->image)) {
                $primary = $image->isPrimary === 1;
                $images[] = ['id' => $image->id, 'image' => $src, 'label' => $primary ? 'Primary Image' : 'Product Image', 'isPrimary' => $primary, 'variantId' => null];
            }
        }
        foreach ($variants as $variant) {
            foreach ($variant['images'] as $image) {
                $images[] = $image + ['label' => $variant['value'], 'isPrimary' => false, 'variantId' => $variant['id']];
            }
        }

        $description = RichText::clean($product->description);
        $additional = RichText::clean($product->additionalInformation);
        $specifications = ProductDetails::specifications($product->specifications);
        $isVariable = $product->productType === 'VARIABLE';
        $isLocal = fn ($path) => is_string($path) && preg_match('#^(?:/api)?/uploads/#', $path);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'subtitle' => $product->subtitle && mb_strtolower(trim($product->subtitle)) !== mb_strtolower(trim($product->name)) ? $product->subtitle : null,
            'sku' => $product->sku,
            'isVariable' => $isVariable,
            'active' => $product->status === 1,
            'brand' => $product->brand ?: null,
            'category' => $product->category?->name,
            'subcategory' => $product->subcategory?->name,
            'returnLabel' => $product->isReturnable === 1
                ? ($product->returnHours && ! $product->returnDays ? __(':count Hours Return', ['count' => $product->returnHours]) : __(':count Days Return', ['count' => $product->returnDays ?: 7]))
                : null,
            'createdAt' => $product->createdAt ? Carbon::parse($product->getRawOriginal('createdAt'), 'UTC')->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '-',
            'mrp' => $product->mrp,
            'salePrice' => $product->salePrice,
            'discount' => ProductDetails::discountPercent($product->mrp, $product->salePrice),
            'savings' => $product->mrp && $product->salePrice && (float) $product->mrp > (float) $product->salePrice ? (float) $product->mrp - (float) $product->salePrice : 0,
            'range' => $isVariable ? $this->priceRange($variants) : null,
            'variants' => $variants,
            'images' => $images,
            'offer' => ProductImages::offerText($product->offers),
            'demos' => array_map(fn ($demo) => $demo['domain'] === 'External Link' ? ['domain' => 'Web Link'] + $demo : $demo, ProductDetails::demos($product->demoUrls)),
            'description' => $description,
            'additional' => $additional,
            'specifications' => $specifications,
            'tabs' => array_keys(array_filter(['description' => $description !== '', 'specifications' => $specifications !== [], 'additional' => $additional !== ''])),
            'pendingSync' => $product->images->contains(fn ($image) => $isLocal($image->image))
                || $product->variants->contains(fn ($variant) => $variant->images->contains(fn ($image) => $isLocal($image->image))),
        ];
    }

    private function priceRange(array $variants): ?array
    {
        $sale = collect($variants)->pluck('salePrice')->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v);
        if ($sale->isEmpty()) {
            return null;
        }
        $mrp = collect($variants)->pluck('mrp')->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v);

        return [
            'minSale' => $sale->min(),
            'maxSale' => $sale->max(),
            'minMrp' => $mrp->isEmpty() ? 0 : $mrp->min(),
            'maxMrp' => $mrp->isEmpty() ? 0 : $mrp->max(),
            'maxDiscount' => (int) collect($variants)->max('discount'),
        ];
    }

    private function images(): array
    {
        $all = $this->product['images'] ?? [];

        return array_values(match ($this->gallery) {
            'all' => $all,
            'main' => array_filter($all, fn ($image) => $image['variantId'] === null),
            default => array_filter($all, fn ($image) => (string) $image['variantId'] === $this->gallery),
        });
    }

    public function showGallery(string $gallery, int $image = 0): void
    {
        $variantIds = array_map(fn ($variant) => (string) $variant['id'], array_filter($this->product['variants'] ?? [], fn ($variant) => $variant['images'] !== []));
        $this->gallery = in_array($gallery, ['all', 'main', ...$variantIds], true) ? $gallery : 'all';
        $this->showImage($image);
    }

    public function showImage(int $index): void
    {
        $count = count($this->images());
        $this->image = $count && $index >= 0 && $index < $count ? $index : 0;
    }

    public function previous(): void
    {
        $count = count($this->images());
        if ($count > 1) {
            $this->image = $this->image <= 0 ? $count - 1 : $this->image - 1;
        }
    }

    public function next(): void
    {
        $count = count($this->images());
        if ($count > 1) {
            $this->image = $this->image >= $count - 1 ? 0 : $this->image + 1;
        }
    }

    public function openLightbox(): void
    {
        $this->lightbox = $this->images() !== [];
    }

    public function closeLightbox(): void
    {
        $this->lightbox = false;
    }

    public function playVideo(string $id): void
    {
        $ids = array_filter(array_column($this->product['demos'] ?? [], 'youtubeId'));
        $this->video = in_array($id, $ids, true) ? $id : null;
    }

    public function closeOverlays(): void
    {
        $this->video = null;
        $this->lightbox = false;
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, $this->product['tabs'] ?? [], true)) {
            $this->tab = $tab;
        }
    }

    public function render()
    {
        $product = $this->product;
        $images = $this->images();
        if ($this->image >= count($images)) {
            $this->image = 0;
        }

        return view('livewire.business.product-view', [
            'product' => $product,
            'images' => $images,
            'current' => $images[$this->image] ?? null,
            'canUpdate' => $this->actor()->can('products.update'),
            'base' => $this->base(),
        ])->layout($this->panelLayout())->title($product ? 'Capel - '.$product['name'] : __('Capel - Product View'));
    }
}
