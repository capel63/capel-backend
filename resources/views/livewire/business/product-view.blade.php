@php
    $inr = fn ($amount) => \App\Support\ProductDetails::inr($amount);
    $count = count($images);
@endphp
<div>
<x-business.panel :admin-business-id="$adminBusinessId">
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4"
    x-on:keydown.window="
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) || $event.target.isContentEditable) return;
        if ($event.key === 'ArrowLeft') $wire.previous();
        else if ($event.key === 'ArrowRight') $wire.next();
        else if ($event.key === 'Escape' && ($wire.lightbox || $wire.video)) $wire.closeOverlays();
    ">
@if (! $product)
    <div class="card shadow-sm border-0" style="border-radius:16px">
        <div class="card-body text-center py-5">
            <div class="text-danger mb-3"><x-icon name="ShieldAlert" :size="48" class="mx-auto" /></div>
            <h5 class="fw-bold text-heading mb-2">{{ __('Error Loading Product') }}</h5>
            <p class="text-muted mb-4">{{ __('Product not found.') }}</p>
            <a wire:navigate href="{{ $base }}/products" class="btn btn-primary d-inline-flex align-items-center gap-2" style="border-radius:8px">
                <x-icon name="ArrowLeft" :size="16" />
                <span>{{ __('Back to Products') }}</span>
            </a>
        </div>
    </div>
@else
    @if ($product['pendingSync'])
        <div wire:poll.10s class="d-none"></div>
    @endif

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="Package" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Product Details') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('View detailed specifications, pricing, SKU codes, and media gallery') }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if ($canUpdate)
                <a wire:navigate href="{{ $base }}/products/{{ $product['id'] }}/edit" class="btn btn-primary d-inline-flex align-items-center shadow-sm" style="border-radius:8px;padding:0.5rem 1.25rem;font-weight:500;box-shadow:0 4px 12px rgba(37, 99, 235, 0.25)">
                    <x-icon name="Pencil" :size="15" class="me-2" />
                    <span>{{ __('Edit') }}</span>
                </a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-5 col-xl-5">
            <div class="card shadow-sm border-0 mb-4" style="border-radius:16px;overflow:hidden">
                <div class="card-body p-3">
                    <div class="product-slider-main">
                        @if ($current)
                            <img src="{{ $current['image'] }}" alt="{{ $product['name'] }} - {{ $image + 1 }}" wire:key="slide-{{ $current['id'] }}" decoding="async" data-overlay=".product-lightbox-backdrop" wire:click="openLightbox" style="cursor:zoom-in" />
                            @if ($count > 1)
                                <button type="button" class="product-slider-nav-btn prev" wire:click="previous" aria-label="{{ __('Previous image') }}"><x-icon name="ChevronLeft" :size="22" /></button>
                                <button type="button" class="product-slider-nav-btn next" wire:click="next" aria-label="{{ __('Next image') }}"><x-icon name="ChevronRight" :size="22" /></button>
                                <div class="product-slider-counter">{{ $image + 1 }} / {{ $count }}</div>
                            @endif
                            <button type="button" class="product-slider-zoom-btn" data-overlay=".product-lightbox-backdrop" wire:click="openLightbox" title="{{ __('View full screen') }}"><x-icon name="Maximize2" :size="16" /></button>
                        @else
                            <div class="text-center p-5 text-muted">
                                <x-icon name="Package" :size="54" class="mb-2 opacity-50" />
                                <div class="small fw-medium">{{ __('No images uploaded') }}</div>
                            </div>
                        @endif
                    </div>

                    @if ($current)
                        <div class="product-slider-image-label">
                            <x-icon :name="$current['isPrimary'] ? 'Sparkles' : 'Tag'" :size="14" aria-hidden="true" />
                            <span>{{ $current['variantId'] ? $current['label'] : __($current['label']) }}</span>
                        </div>
                    @endif

                    @if ($product['isVariable'] && collect($product['images'])->contains(fn ($img) => $img['variantId'] !== null))
                        <div class="product-variation-pills-bar mt-3 px-1">
                            <button type="button" @class(['product-variation-pill', 'active' => $gallery === 'all']) wire:click="showGallery('all')">
                                <span>{{ __('All') }}</span>
                                <span class="pill-count">({{ count($product['images']) }})</span>
                            </button>
                            <button type="button" @class(['product-variation-pill', 'active' => $gallery === 'main']) wire:click="showGallery('main')">
                                <span>{{ __('Main') }}</span>
                                <span class="pill-count">({{ collect($product['images'])->whereNull('variantId')->count() }})</span>
                            </button>
                            @foreach ($product['variants'] as $variant)
                                @if ($variant['images'])
                                    <button type="button" wire:key="pill-{{ $variant['id'] }}" @class(['product-variation-pill', 'active' => $gallery === (string) $variant['id']]) wire:click="showGallery('{{ $variant['id'] }}')">
                                        <span>{{ $variant['value'] }}</span>
                                        <span class="pill-count">({{ count($variant['images']) }})</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if ($count > 1)
                        <div class="product-thumbnail-wrapper mt-3"
                            x-data="{
                                left: false,
                                right: false,
                                update() {
                                    const strip = this.$refs.strip;
                                    if (!strip) return;
                                    this.left = strip.scrollLeft > 5;
                                    this.right = strip.scrollLeft + strip.clientWidth < strip.scrollWidth - 5;
                                },
                                center() {
                                    const strip = this.$refs.strip;
                                    const active = strip?.querySelector('.product-thumbnail-item.active');
                                    if (!active) return;
                                    const stripBox = strip.getBoundingClientRect();
                                    const thumbBox = active.getBoundingClientRect();
                                    strip.scrollTo({ left: Math.max(0, strip.scrollLeft + (thumbBox.left - stripBox.left) - stripBox.width / 2 + thumbBox.width / 2), behavior: 'smooth' });
                                    setTimeout(() => this.update(), 300);
                                },
                                refresh() { this.$nextTick(() => { this.center(); setTimeout(() => this.center(), 60); }); }
                            }"
                            x-init="update(); refresh(); $wire.$watch('image', () => refresh()); $wire.$watch('gallery', () => refresh())"
                            x-on:resize.window="update()">
                            <button type="button" class="product-thumbnail-nav-btn prev" x-show="left" x-cloak x-on:click="$refs.strip.scrollBy({ left: -220, behavior: 'smooth' })" aria-label="{{ __('Scroll thumbnails left') }}" title="{{ __('Scroll left') }}">
                                <x-icon name="ChevronLeft" :size="16" />
                            </button>
                            <div class="product-thumbnail-strip" x-ref="strip" x-on:scroll.passive="update()"
                                x-on:wheel="if ($event.deltaY !== 0) { $event.preventDefault(); $refs.strip.scrollBy({ left: $event.deltaY > 0 ? 120 : -120, behavior: 'smooth' }); }">
                                @foreach ($images as $index => $img)
                                    <button type="button" wire:key="thumb-{{ $img['id'] }}" @class(['product-thumbnail-item', 'active' => $index === $image]) wire:click="showImage({{ $index }})"
                                        title="{{ $img['variantId'] ? $img['label'].' · ' : ($img['label'] ? __($img['label']).' · ' : '') }}{{ __('Image') }} {{ $index + 1 }}{{ $img['isPrimary'] ? ' ('.__('Primary').')' : '' }}">
                                        <img src="{{ $img['image'] }}" alt="{{ __('Thumb') }} {{ $index + 1 }}" loading="lazy" decoding="async" />
                                    </button>
                                @endforeach
                            </div>
                            <button type="button" class="product-thumbnail-nav-btn next" x-show="right" x-cloak x-on:click="$refs.strip.scrollBy({ left: 220, behavior: 'smooth' })" aria-label="{{ __('Scroll thumbnails right') }}" title="{{ __('Scroll right') }}">
                                <x-icon name="ChevronRight" :size="16" />
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="product-detail-spec-card shadow-sm mb-4">
                <h6 class="fw-bold text-heading mb-3 d-flex align-items-center">
                    <x-icon name="Package" :size="18" class="text-primary me-2" />
                    <span>{{ __('Quick Specifications') }}</span>
                </h6>

                <div class="product-detail-spec-row">
                    <span class="text-muted">{{ __('SKU Code') }}</span>
                    <div class="d-flex align-items-center" x-data="{ copied: false }">
                        <span class="font-monospace fw-semibold text-heading">{{ $product['sku'] }}</span>
                        <button type="button" class="btn btn-link p-0 text-muted ms-2 d-inline-flex align-items-center" title="{{ __('Copy SKU') }}" style="border:none;background:transparent"
                            x-on:click="navigator.clipboard.writeText(@js($product['sku']))
                                .then(() => { copied = true; $dispatch('toast', { type: 'success', message: @js(__('SKU copied to clipboard successfully.')) }); setTimeout(() => copied = false, 2000); })
                                .catch(() => $dispatch('toast', { type: 'error', message: @js(__('Failed to copy SKU to clipboard.')) }))">
                            <span x-show="copied" x-cloak><x-icon name="Check" :size="14" class="text-success" /></span>
                            <span x-show="!copied"><x-icon name="Copy" :size="14" /></span>
                        </button>
                    </div>
                </div>

                <div class="product-detail-spec-row">
                    <span class="text-muted">{{ __('Product Type') }}</span>
                    <span @class(['badge', 'bg-label-info' => $product['isVariable'], 'bg-label-primary' => ! $product['isVariable']]) style="font-size:11.5px;border-radius:6px">
                        {{ $product['isVariable'] ? __('Variable') : __('Normal') }}
                    </span>
                </div>

                <div class="product-detail-spec-row">
                    <span class="text-muted">{{ __('Return Policy') }}</span>
                    <div>
                        @if ($product['returnLabel'])
                            <span class="badge bg-label-success d-inline-flex align-items-center" style="font-size:12px;padding:4px 10px;border-radius:20px">
                                <x-icon name="ShieldCheck" :size="13" class="me-2" />
                                <span>{{ $product['returnLabel'] }}</span>
                            </span>
                        @else
                            <span class="badge bg-label-secondary d-inline-flex align-items-center" style="font-size:12px;padding:4px 10px;border-radius:20px">
                                <x-icon name="XCircle" :size="13" class="me-2" />
                                <span>{{ __('Non-returnable') }}</span>
                            </span>
                        @endif
                    </div>
                </div>

                <div class="product-detail-spec-row">
                    <span class="text-muted">{{ __('Created') }}</span>
                    <span class="text-muted small">{{ $product['createdAt'] }}</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7 col-xl-7">
            <div class="card shadow-sm border-0 mb-4" style="border-radius:16px">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        @if ($product['brand'])
                            <span class="badge rounded-pill d-inline-flex align-items-center px-3 py-1.5" style="background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);color:#1d4ed8;border:1px solid #bfdbfe;font-size:12.5px;font-weight:600;letter-spacing:0.2px">
                                <x-icon name="Sparkles" :size="12" class="text-primary me-2" />
                                <span>{{ $product['brand'] }}</span>
                            </span>
                        @endif
                        @if ($product['category'])
                            <span class="badge rounded-pill d-inline-flex align-items-center px-3 py-1.5" style="background:#ffffff;color:#1e293b;border:1px solid #e2e8f0;font-size:12.5px;font-weight:500">
                                <x-icon name="Folder" :size="13" class="text-primary me-2" />
                                <span>{{ $product['category'] }}</span>
                            </span>
                        @endif
                        @if ($product['subcategory'])
                            <span class="badge rounded-pill d-inline-flex align-items-center px-3 py-1.5" style="background:#f8fafc;color:#475569;border:1px solid #e2e8f0;font-size:12.5px;font-weight:500">
                                <x-icon name="Layers" :size="13" class="text-secondary me-2" />
                                <span>{{ $product['subcategory'] }}</span>
                            </span>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2.5 mb-2">
                        <h2 class="fw-bold text-heading mb-0" style="font-size:1.75rem;letter-spacing:-0.02em;line-height:1.3">{{ $product['name'] }}</h2>
                        <span @class(['badge d-inline-flex align-items-center', 'bg-label-success' => $product['active'], 'bg-label-secondary' => ! $product['active']]) style="font-size:12px;padding:4px 10px;border-radius:20px">
                            <span @class(['status-dot me-2', 'active' => $product['active'], 'inactive' => ! $product['active']]) style="width:6px;height:6px"></span>
                            <span>{{ $product['active'] ? __('Active') : __('Inactive') }}</span>
                        </span>
                    </div>

                    @if ($product['subtitle'])
                        <p class="text-muted mb-4" style="font-size:0.95rem;line-height:1.6">{{ $product['subtitle'] }}</p>
                    @endif

                    @if (! $product['isVariable'])
                        <div class="product-price-widget mb-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <div class="text-muted small fw-medium mb-1">{{ __('Current Sale Price') }}</div>
                                    <div class="d-flex align-items-baseline gap-3">
                                        <div class="fw-bold text-heading" style="font-size:2.1rem;letter-spacing:-0.03em;line-height:1">{{ $inr($product['salePrice'] ?: 0) }}</div>
                                        @if ($product['mrp'] && (float) $product['mrp'] > (float) $product['salePrice'])
                                            <div class="text-muted text-decoration-line-through" style="font-size:1.15rem">{{ $inr($product['mrp']) }}</div>
                                        @endif
                                    </div>
                                    @if ($product['savings'] > 0)
                                        <div class="text-success small fw-semibold mt-1.5 d-flex align-items-center">
                                            <x-icon name="Check" :size="14" class="me-2" />
                                            <span>{{ __('You save :amount on this product!', ['amount' => $inr($product['savings'])]) }}</span>
                                        </div>
                                    @endif
                                </div>
                                @if ($product['discount'] > 0)
                                    <div>
                                        <span class="badge bg-success text-white px-3 py-2 fw-bold d-inline-flex align-items-center shadow-sm" style="font-size:14px;border-radius:10px">
                                            <x-icon name="Sparkles" :size="14" class="me-2" />
                                            <span>{{ __(':percent% OFF', ['percent' => $product['discount']]) }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($product['isVariable'] && ($range = $product['range']))
                        <div class="product-variable-price-card mb-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <div class="text-muted small fw-medium mb-1 d-flex align-items-center gap-1.5">
                                        <x-icon name="Sliders" :size="13" class="text-primary" />
                                        <span>{{ __('Price Range across Variations') }}</span>
                                    </div>
                                    <div class="d-flex align-items-baseline gap-3 flex-wrap">
                                        <div class="fw-bold text-heading" style="font-size:2rem;letter-spacing:-0.03em;line-height:1">
                                            {{ $range['minSale'] === $range['maxSale'] ? $inr($range['minSale']) : $inr($range['minSale']).' – '.$inr($range['maxSale']) }}
                                        </div>
                                        @if ($range['maxMrp'] > $range['minSale'])
                                            <div class="text-muted text-decoration-line-through" style="font-size:1.1rem">
                                                {{ $range['minMrp'] === $range['maxMrp'] ? $inr($range['minMrp']) : $inr($range['minMrp']).' – '.$inr($range['maxMrp']) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="text-muted small mt-1.5 d-flex align-items-center gap-1.5">
                                        <x-icon name="Check" :size="13" class="text-success" />
                                        <span>{{ __(':count variations configured with individual pricing & SKUs', ['count' => count($product['variants'])]) }}</span>
                                    </div>
                                </div>
                                @if ($range['maxDiscount'] > 0)
                                    <div>
                                        <span class="badge bg-success text-white px-3 py-2 fw-bold d-inline-flex align-items-center shadow-sm" style="font-size:13px;border-radius:10px">
                                            <x-icon name="Sparkles" :size="14" class="me-1.5" />
                                            <span>{{ __('Up to :percent% OFF', ['percent' => $range['maxDiscount']]) }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($product['isVariable'])
                        <div class="mt-4 pt-1 mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-1">
                                <h6 class="fw-bold text-heading mb-0 d-flex align-items-center">
                                    <x-icon name="Layers" :size="18" class="text-primary me-2" />
                                    <span>{{ __('Variation Pricing Table') }}</span>
                                </h6>
                                <span class="badge bg-label-primary rounded-pill px-2.5 py-1" style="font-size:11px;font-weight:600">{{ __(':count Variations', ['count' => count($product['variants'])]) }}</span>
                            </div>

                            <div class="modern-variation-card">
                                <div class="table-responsive">
                                    <table class="modern-variation-table mb-0 align-middle">
                                        <thead>
                                            <tr>
                                                <th style="width:80px">{{ __('Image') }}</th>
                                                <th>{{ __('Variation Option') }}</th>
                                                <th style="min-width:170px">{{ __('Variation SKU') }}</th>
                                                <th>{{ __('Original MRP') }}</th>
                                                <th>{{ __('Sale Price') }}</th>
                                                <th class="text-center" style="width:120px;min-width:105px;white-space:nowrap">{{ __('Discount') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($product['variants'] as $variant)
                                                @php
                                                    $selected = $gallery === (string) $variant['id'];
                                                    $hasImages = $variant['images'] !== [];
                                                    $typeName = strtolower((string) $variant['type']);
                                                @endphp
                                                <tr wire:key="variant-{{ $variant['id'] }}" style="{{ $selected ? 'background-color:#f0fdf4;' : '' }}cursor:{{ $hasImages ? 'pointer' : 'default' }};transition:background-color 0.15s ease"
                                                    @if ($hasImages) wire:click="showGallery('{{ $variant['id'] }}')" x-on:click="document.querySelector('.product-slider-main')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })" @endif>
                                                    <td style="width:80px">
                                                        @if ($hasImages)
                                                            <div class="d-flex align-items-center gap-1.5">
                                                                @foreach ($variant['images'] as $i => $img)
                                                                    <div class="rounded border overflow-hidden position-relative shadow-2xs" title="{{ __('Click to view :name photo :number', ['name' => $variant['value'], 'number' => $i + 1]) }}"
                                                                        style="width:38px;height:38px;flex-shrink:0;background-color:#f8fafc;border-color:{{ $selected ? '#10b981' : '#e2e8f0' }} !important;border-width:{{ $selected ? '2px' : '1px' }} !important"
                                                                        wire:click.stop="showGallery('{{ $variant['id'] }}', {{ $i }})" x-on:click="document.querySelector('.product-slider-main')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })">
                                                                        <img src="{{ $img['image'] }}" alt="{{ $variant['value'] }} {{ $i + 1 }}" class="w-100 h-100 object-fit-cover" />
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <div class="d-flex align-items-center justify-content-center rounded border bg-light text-muted" style="width:38px;height:38px;font-size:11px" title="{{ __('No image uploaded for this variation') }}">
                                                                <x-icon name="Image" :size="14" class="text-muted opacity-50" />
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            @if ($variant['type'])
                                                                <span class="variation-type-tag">
                                                                    @if (str_contains($typeName, 'color'))
                                                                        <x-icon name="Palette" :size="11" class="text-secondary" />
                                                                    @endif
                                                                    @if (str_contains($typeName, 'storage'))
                                                                        <x-icon name="HardDrive" :size="11" class="text-secondary" />
                                                                    @endif
                                                                    @if (str_contains($typeName, 'ram') || str_contains($typeName, 'processor'))
                                                                        <x-icon name="Cpu" :size="11" class="text-secondary" />
                                                                    @endif
                                                                    <span>{{ $variant['type'] }}</span>
                                                                </span>
                                                            @endif
                                                            <span class="variation-value-pill">
                                                                @if ($variant['swatch'])
                                                                    <span class="variation-color-swatch" style="background-color:{{ $variant['swatch'] }}" title="{{ $variant['value'] }}"></span>
                                                                @endif
                                                                <span>{{ $variant['value'] }}</span>
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-1.5">
                                                            <span class="variation-sku-badge">{{ $variant['sku'] }}</span>
                                                            <button type="button" class="variation-sku-copy-btn" title="{{ __('Copy SKU: :sku', ['sku' => $variant['sku']]) }}"
                                                                x-on:click.stop="navigator.clipboard.writeText(@js($variant['sku'])).then(() => $dispatch('toast', { type: 'success', message: @js(__('Copied SKU: :sku', ['sku' => $variant['sku']])) })).catch(() => {})">
                                                                <x-icon name="Copy" :size="13" />
                                                            </button>
                                                        </div>
                                                    </td>
                                                    <td><span class="variation-mrp-price">{{ $inr($variant['mrp']) }}</span></td>
                                                    <td><span class="variation-sale-price text-primary">{{ $inr($variant['salePrice']) }}</span></td>
                                                    <td class="text-center">
                                                        @if ($variant['discount'] > 0)
                                                            <span class="variation-discount-tag">{{ __(':percent% OFF', ['percent' => $variant['discount']]) }}</span>
                                                        @else
                                                            <span class="text-muted small">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center py-4 text-muted">{{ __('No variation prices configured.') }}</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($product['offer'])
                        <div class="product-offers-container mb-4">
                            <h6 class="fw-bold text-heading mb-3 d-flex align-items-center">
                                <x-icon name="Tag" :size="17" class="text-primary me-2" />
                                {{ __('Offer Highlight') }}
                            </h6>
                            <div class="product-offer-item">
                                <span class="fw-medium text-heading" style="line-height:1.45">{{ $product['offer'] }}</span>
                            </div>
                        </div>
                    @endif

                    @if ($product['demos'])
                        <div class="mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="fw-bold text-heading mb-0 d-flex align-items-center">
                                    <x-icon name="Video" :size="18" class="text-danger me-2" />
                                    <span>{{ __('Product Media & Video Previews') }}</span>
                                </h6>
                                <span class="badge bg-label-danger rounded-pill px-2.5 py-1" style="font-size:11px;font-weight:600">
                                    {{ count($product['demos']) }} {{ count($product['demos']) === 1 ? __('Preview') : __('Previews') }}
                                </span>
                            </div>

                            <div class="product-media-grid">
                                @foreach ($product['demos'] as $index => $demo)
                                    @if ($demo['youtubeId'])
                                        <div class="product-media-card product-media-card-video" wire:key="demo-{{ $index }}">
                                            <div class="product-media-thumb-box" data-overlay=".product-video-lightbox-backdrop" wire:click="playVideo('{{ $demo['youtubeId'] }}')" title="{{ __('Click to play video') }}">
                                                <img src="https://img.youtube.com/vi/{{ $demo['youtubeId'] }}/mqdefault.jpg" alt="{{ __('Video Preview') }} {{ $index + 1 }}" class="product-media-thumb-img" />
                                                <div class="product-media-play-overlay">
                                                    <div class="product-media-play-btn"><x-icon name="Play" :size="14" fill="currentColor" class="ms-0.5" /></div>
                                                </div>
                                                <span class="product-media-duration-badge">HD</span>
                                            </div>
                                            <div class="product-media-info">
                                                <div class="d-flex align-items-center justify-content-between mb-1">
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-flex align-items-center gap-1 px-2 py-0.5 rounded-pill" style="font-size:10.5px;font-weight:600">
                                                        <x-icon name="Youtube" :size="12" /> YouTube
                                                    </span>
                                                    <span class="text-muted" style="font-size:11px;font-weight:500">#{{ $index + 1 }}</span>
                                                </div>
                                                <h6 class="product-media-title" data-overlay=".product-video-lightbox-backdrop" wire:click="playVideo('{{ $demo['youtubeId'] }}')" title="{{ __('Click to watch video preview') }}">{{ __('Official Video Walkthrough') }}</h6>
                                                <div class="product-media-domain text-truncate">{{ $demo['domain'] }} &bull; {{ __('4K Video Showcase') }}</div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <button type="button" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1.5 py-1 px-2.5 rounded-pill" data-overlay=".product-video-lightbox-backdrop" wire:click="playVideo('{{ $demo['youtubeId'] }}')" style="font-size:11.5px;font-weight:600">
                                                        <x-icon name="Play" :size="12" fill="currentColor" />
                                                        <span>{{ __('Watch Video') }}</span>
                                                    </button>
                                                    <a href="{{ $demo['url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 py-1 px-2 rounded-pill" title="{{ __('Open in YouTube (new tab)') }}" style="font-size:11.5px">
                                                        <x-icon name="ExternalLink" :size="12" />
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="product-media-card product-media-card-web" wire:key="demo-{{ $index }}">
                                            <a href="{{ $demo['url'] }}" target="_blank" rel="noopener noreferrer" class="product-media-thumb-box web-gradient text-decoration-none" title="{{ __('Open live showcase') }}">
                                                <div class="web-gradient-icon"><x-icon name="Globe" :size="20" class="text-white" /></div>
                                                <span class="product-media-duration-badge">LIVE</span>
                                            </a>
                                            <div class="product-media-info">
                                                <div class="d-flex align-items-center justify-content-between mb-1">
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-inline-flex align-items-center gap-1 px-2 py-0.5 rounded-pill" style="font-size:10.5px;font-weight:600">
                                                        <x-icon name="Globe" :size="12" /> {{ __('Interactive Demo') }}
                                                    </span>
                                                    <span class="text-muted" style="font-size:11px;font-weight:500">#{{ $index + 1 }}</span>
                                                </div>
                                                <a href="{{ $demo['url'] }}" target="_blank" rel="noopener noreferrer" class="product-media-title text-decoration-none d-block" title="{{ $demo['url'] }}">{{ __('Live Interactive Showcase') }}</a>
                                                <div class="product-media-domain text-truncate" title="{{ $demo['url'] }}">{{ __($demo['domain']) }} &bull; {{ __('Web Demo Tour') }}</div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <a href="{{ $demo['url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 py-1 px-3 rounded-pill" style="font-size:11.5px;font-weight:600">
                                                        <x-icon name="ExternalLink" :size="12" />
                                                        <span>{{ __('Launch Demo') }}</span>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if ($product['tabs'])
                <div class="card shadow-sm border-0 mb-4" style="border-radius:16px;overflow:hidden">
                    <div class="card-header bg-white border-bottom p-0">
                        <div class="product-tabs-nav">
                            @if ($product['description'] !== '')
                                <button type="button" @class(['product-tab-btn', 'active' => $tab === 'description']) wire:click="setTab('description')">
                                    <x-icon name="FileText" :size="16" class="me-2" />
                                    <span>{{ __('Description') }}</span>
                                </button>
                            @endif
                            @if ($product['specifications'])
                                <button type="button" @class(['product-tab-btn', 'active' => $tab === 'specifications']) wire:click="setTab('specifications')">
                                    <x-icon name="Sliders" :size="16" class="me-2" />
                                    <span>{{ __('Specifications') }}</span>
                                </button>
                            @endif
                            @if ($product['additional'] !== '')
                                <button type="button" @class(['product-tab-btn', 'active' => $tab === 'additional']) wire:click="setTab('additional')">
                                    <x-icon name="Info" :size="16" class="me-2" />
                                    <span>{{ __('Additional Information') }}</span>
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="card-body p-4">
                        @if ($tab === 'description' && $product['description'] !== '')
                            <div class="rich-text-content">{!! $product['description'] !!}</div>
                        @elseif ($tab === 'specifications' && $product['specifications'])
                            <div class="table-responsive">
                                <table class="table table-bordered mb-0">
                                    <tbody>
                                        @foreach ($product['specifications'] as $spec)
                                            <tr>
                                                <th class="text-muted fw-semibold py-2 px-3" style="width:35%;background-color:#f8fafc;font-size:13.5px">{{ $spec['name'] }}</th>
                                                <td class="text-heading fw-medium py-2 px-3" style="font-size:13.5px">{{ $spec['value'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @elseif ($tab === 'additional' && $product['additional'] !== '')
                            <div class="rich-text-content">{!! $product['additional'] !!}</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    @teleport('body')
        <div>
            @if ($lightbox && $current)
                <style>body { overflow: hidden; }</style>
                <div class="product-lightbox-backdrop" wire:click.self="closeLightbox">
                    <div class="product-lightbox-content">
                        <button type="button" class="product-lightbox-close" wire:click="closeLightbox" aria-label="{{ __('Close fullscreen view') }}"><x-icon name="X" :size="20" /></button>
                        <img src="{{ $current['image'] }}" alt="{{ $product['name'] }}" />
                        @if ($count > 1)
                            <button type="button" class="product-slider-nav-btn prev" wire:click="previous" aria-label="{{ __('Previous image') }}"><x-icon name="ChevronLeft" :size="22" /></button>
                            <button type="button" class="product-slider-nav-btn next" wire:click="next" aria-label="{{ __('Next image') }}"><x-icon name="ChevronRight" :size="22" /></button>
                            <div class="product-slider-counter" style="top:16px;right:16px">{{ $image + 1 }} / {{ $count }}</div>
                        @endif
                    </div>
                </div>
            @endif

            @if ($video)
                <style>body { overflow: hidden; }</style>
                <div class="product-video-lightbox-backdrop" wire:click.self="closeOverlays">
                    <div class="product-video-lightbox-content">
                        <div class="d-flex align-items-center justify-content-between px-3 py-2.5 bg-dark text-white border-bottom border-secondary border-opacity-25">
                            <div class="d-flex align-items-center gap-2">
                                <x-icon name="Youtube" :size="20" class="text-danger" />
                                <span class="fw-semibold small">{{ __('Product Video Preview') }}</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-link text-white-50 p-1 text-decoration-none" wire:click="closeOverlays" aria-label="{{ __('Close video player') }}"><x-icon name="X" :size="20" /></button>
                        </div>
                        <div class="ratio ratio-16x9 bg-black">
                            <iframe src="https://www.youtube-nocookie.com/embed/{{ $video }}?autoplay=1&rel=0" title="{{ __('Product Video Demo') }}"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen class="w-100 h-100 border-0"></iframe>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endteleport
@endif
</div>
</x-business.panel>
</div>
