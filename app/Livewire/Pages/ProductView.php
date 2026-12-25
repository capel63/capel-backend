<?php

namespace App\Livewire\Pages;

use App\Support\ProductDetails;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProductView extends Component
{
    private const MAX_ID = 2147483647;

    private const TABS = ['description', 'specifications', 'variants', 'additional', 'media'];

    #[Locked]
    public string $id;

    #[Locked]
    public string $shareUrl = '';

    public ?int $variantId = null;

    public string $gallery = 'all';

    public int $image = 0;

    public bool $lightbox = false;

    public string $tab = 'description';

    public function mount(string $id): void
    {
        $this->id = $id;
        $this->shareUrl = request()->fullUrl();

        if ($product = $this->product) {
            $this->variantId = $product['isVariable'] ? $product['variants'][0]['id'] : null;
            $this->tab = $product['initialTab'];
        }
    }

    #[Computed]
    public function product(): ?array
    {
        if (! preg_match('/^[1-9]\d*$/', $this->id) || (int) $this->id > self::MAX_ID) {
            return null;
        }

        $product = ProductDetails::find((int) $this->id);

        return $product ? ProductDetails::from($product) : null;
    }

    public function selectVariant(int $id): void
    {
        if (! collect($this->product['variants'] ?? [])->contains('id', $id)) {
            return;
        }
        $this->variantId = $id;
        $this->gallery = collect($this->product['images'])->contains('variantId', $id) ? (string) $id : 'all';
        $this->image = 0;
    }

    public function showGallery(string $filter): void
    {
        $this->gallery = $filter;
        $this->image = 0;
    }

    public function showImage(int $index): void
    {
        $this->image = max(0, $index);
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
        $this->lightbox = true;
    }

    public function closeLightbox(): void
    {
        $this->lightbox = false;
    }

    public function showTab(string $tab): void
    {
        if (in_array($tab, self::TABS, true)) {
            $this->tab = $tab;
        }
    }

    private function images(): array
    {
        $all = $this->product['images'] ?? [];
        if ($this->gallery === 'all') {
            return $all;
        }
        if ($this->gallery === 'main') {
            return array_values(array_filter($all, fn ($image) => $image['variantId'] === null));
        }
        $variantImages = array_values(array_filter($all, fn ($image) => (string) $image['variantId'] === $this->gallery));

        return $variantImages ?: $all;
    }

    private function tabs(array $product): array
    {
        $variants = count($product['variants']);
        $demos = count($product['demos']);

        return array_filter([
            'description' => $product['description'] !== '' ? ['FileText', __('Description'), null] : null,
            'specifications' => $product['specifications'] ? ['Sliders', __('Specifications'), null] : null,
            'variants' => $product['isVariable'] ? ['Layers', __('All Variants')." ($variants)", __('Variants')." ($variants)"] : null,
            'additional' => $product['additional'] !== '' ? ['Info', __('Additional Information'), __('Additional Info')] : null,
            'media' => $demos ? ['Video', __('Video & Demo')." ($demos)", __('Demo')." ($demos)"] : null,
        ]);
    }

    public function render()
    {
        $product = $this->product;
        if (! $product) {
            $error = preg_match('/^[1-9]\d*$/', $this->id) ? 'Product not found.' : 'Invalid product link.';

            return view('livewire.pages.product-view', ['product' => null, 'error' => $error])
                ->title(__('Product Details | Capel'));
        }

        $images = $this->images();
        $index = min($this->image, max(0, count($images) - 1));
        $variant = $product['isVariable']
            ? (collect($product['variants'])->firstWhere('id', $this->variantId) ?? $product['variants'][0])
            : null;

        $sale = (float) ($variant ? $variant['salePrice'] : ($product['salePrice'] ?: 0));
        $mrp = (float) ($variant ? $variant['mrp'] : ($product['mrp'] ?: 0));
        $sku = $variant ? $variant['sku'] : $product['sku'];

        $whatsapp = null;
        if ($digits = $product['phoneDigits']) {
            $message = 'Hi '.($product['businessName'] ?? '').', I am interested in "'.$product['name'].'" (SKU: '.$sku.') on Capel: '.$this->shareUrl;
            $whatsapp = 'https://wa.me/'.(strlen($digits) === 10 ? '91'.$digits : $digits).'?text='.rawurlencode($message);
        }

        return view('livewire.pages.product-view', [
            'product' => $product,
            'images' => $images,
            'index' => $index,
            'current' => $images[$index] ?? null,
            'variant' => $variant,
            'pricing' => [
                'sale' => $sale,
                'mrp' => $mrp,
                'discount' => ProductDetails::discountPercent($mrp, $sale),
                'savings' => $mrp > $sale ? $mrp - $sale : 0,
                'sku' => $sku,
            ],
            'whatsapp' => $whatsapp,
            'tabs' => $this->tabs($product),
        ])->title($product['name'].' | Capel');
    }
}
