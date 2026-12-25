@use('App\Support\ProductDetails')
<div id="top" class="capel-product-page">
    <x-catalog-header />

    <main class="capel-product-main">
        @if (! $product)
            <div class="cp-state-card">
                <div class="cp-state-icon error">
                    <x-icon name="Package" :size="28" />
                </div>
                <h1 style="font-size:1.375rem;font-weight:700;margin-bottom:0.5rem">{{ __('Product Unavailable') }}</h1>
                <p style="font-size:0.9375rem;color:#64748b;margin-bottom:1.5rem">
                    {{ __($error ?: 'This product could not be found or may have been removed from the catalog.') }}
                </p>
                <div style="display:flex;flex-wrap:wrap;gap:0.75rem;justify-content:center">
                    <a wire:navigate href="/" class="cp-cta-btn cp-cta-call">
                        <x-icon name="ArrowLeft" :size="16" />
                        <span>{{ __('Back to Capel Home') }}</span>
                    </a>
                </div>
            </div>
        @else
            <nav class="cp-breadcrumb" aria-label="Breadcrumb">
                <a wire:navigate href="/">{{ __('Home') }}</a>
                <span>/</span>
                @if ($product['category'])
                    <span>{{ $product['category'] }}</span>
                    <span>/</span>
                @endif
                @if ($product['subcategory'])
                    <span>{{ $product['subcategory'] }}</span>
                    <span>/</span>
                @endif
                <span class="cp-breadcrumb-current">{{ $product['name'] }}</span>
            </nav>

            <section class="cp-hero-grid">
                <div class="cp-gallery-col">
                    <div class="cp-gallery-card">
                        <div class="cp-main-viewport">
                            @if ($pricing['discount'] > 0)
                                <div class="cp-discount-ribbon">
                                    <x-icon name="Sparkles" :size="13" />
                                    <span>{{ $pricing['discount'] }}{{ __('% OFF') }}</span>
                                </div>
                            @endif

                            @if ($current)
                                <img src="{{ $current['image'] }}" alt="{{ $product['name'] }}" data-overlay=".cp-lightbox" wire:click="openLightbox" />

                                @if (count($images) > 1)
                                    <button type="button" class="cp-nav-arrow prev" wire:click="previous" aria-label="{{ __('Previous image') }}">
                                        <x-icon name="ChevronLeft" :size="20" />
                                    </button>
                                    <button type="button" class="cp-nav-arrow next" wire:click="next" aria-label="{{ __('Next image') }}">
                                        <x-icon name="ChevronRight" :size="20" />
                                    </button>
                                    <div class="cp-img-counter">{{ $index + 1 }} / {{ count($images) }}</div>
                                @endif

                                <button type="button" class="cp-zoom-btn" data-overlay=".cp-lightbox" wire:click="openLightbox" title="{{ __('View full screen') }}" aria-label="{{ __('View full screen') }}">
                                    <x-icon name="Maximize2" :size="16" />
                                </button>
                            @else
                                <div style="text-align:center;color:#94a3b8;padding:2rem">
                                    <x-icon name="Package" :size="52" style="opacity:0.5;margin-bottom:0.5rem" />
                                    <div style="font-size:0.85rem;font-weight:500">{{ __('No image available') }}</div>
                                </div>
                            @endif
                        </div>

                        @if ($current && $current['variantLabel'])
                            <div class="cp-image-caption">
                                <x-icon name="Tag" :size="12" />
                                <span>{{ __($current['variantLabel']) }}</span>
                            </div>
                        @endif

                        @if ($product['isVariable'] && $product['hasVariantImages'])
                            <div class="cp-gallery-filters">
                                <button type="button" @class(['cp-gallery-pill', 'active' => $gallery === 'all']) wire:click="showGallery('all')">
                                    {{ __('All') }} ({{ count($product['images']) }})
                                </button>
                                <button type="button" @class(['cp-gallery-pill', 'active' => $gallery === 'main']) wire:click="showGallery('main')">
                                    {{ __('Main') }} ({{ $product['mainImageCount'] }})
                                </button>
                                @foreach ($product['variants'] as $option)
                                    @if ($option['imageCount'])
                                        <button type="button" wire:key="filter-{{ $option['id'] }}" @class(['cp-gallery-pill', 'active' => $gallery === (string) $option['id']]) wire:click="showGallery('{{ $option['id'] }}')">
                                            {{ $option['value'] }} ({{ $option['imageCount'] }})
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        @if (count($images) > 1)
                            <div class="cp-thumb-strip">
                                @foreach ($images as $i => $thumb)
                                    <button type="button" wire:key="thumb-{{ $gallery }}-{{ $i }}" @class(['cp-thumb-btn', 'active' => $i === $index]) wire:click="showImage({{ $i }})" aria-label="{{ __('View image :number', ['number' => $i + 1]) }}">
                                        <img src="{{ $thumb['image'] }}" alt="{{ $product['name'] }} thumbnail {{ $i + 1 }}" loading="lazy" />
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="cp-info-col">
                    <div class="cp-info-card">
                        <div class="cp-badges-row">
                            @if ($product['brand'])
                                <span class="cp-badge cp-badge-brand">
                                    <x-icon name="Sparkles" :size="12" />
                                    <span>{{ $product['brand'] }}</span>
                                </span>
                            @endif
                            @if ($product['category'])
                                <span class="cp-badge cp-badge-cat">
                                    <x-icon name="Folder" :size="12" />
                                    <span>{{ $product['category'] }}</span>
                                </span>
                            @endif
                            @if ($product['subcategory'])
                                <span class="cp-badge cp-badge-cat">
                                    <x-icon name="Layers" :size="12" />
                                    <span>{{ $product['subcategory'] }}</span>
                                </span>
                            @endif
                        </div>

                        <h1 class="cp-product-title">{{ $product['name'] }}</h1>
                        @if ($product['subtitle'] && mb_strtolower(trim($product['subtitle'])) !== mb_strtolower(trim($product['name'])))
                            <p class="cp-product-subtitle">{{ $product['subtitle'] }}</p>
                        @endif

                        <div class="cp-meta-bar">
                            <div class="cp-sku-chip" x-data="{ copied: false }">
                                <span>SKU:</span>
                                <span class="cp-sku-code" x-ref="sku">{{ $pricing['sku'] }}</span>
                                <button
                                    type="button"
                                    class="cp-icon-inline-btn"
                                    x-bind:class="{ copied }"
                                    x-on:click="navigator.clipboard.writeText($refs.sku.textContent.trim()).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => {})"
                                    title="{{ __('Copy SKU') }}"
                                >
                                    <x-icon name="Check" :size="12" x-show="copied" x-cloak />
                                    <x-icon name="Copy" :size="12" x-show="!copied" />
                                    <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('Copied')) }} : {{ \Illuminate\Support\Js::from(__('Copy')) }}">{{ __('Copy') }}</span>
                                </button>
                            </div>

                            <button
                                type="button"
                                class="cp-icon-inline-btn"
                                x-data="{ copied: false }"
                                x-bind:class="{ copied }"
                                data-title="{{ $product['name'] }}"
                                data-text="{{ $product['name'] }} — {{ ProductDetails::inr($pricing['sale']) }} on Capel"
                                x-on:click="
                                    const url = window.location.href;
                                    const copy = () => navigator.clipboard.writeText(url).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => {});
                                    if (navigator.share) navigator.share({ title: $el.dataset.title, text: $el.dataset.text, url }).catch(copy);
                                    else copy();
                                "
                            >
                                <x-icon name="Check" :size="13" x-show="copied" x-cloak />
                                <x-icon name="Share2" :size="13" x-show="!copied" />
                                <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('Link Copied')) }} : {{ \Illuminate\Support\Js::from(__('Share Product')) }}">{{ __('Share Product') }}</span>
                            </button>
                        </div>

                        <div class="cp-price-panel">
                            <div class="cp-price-label">
                                {{ $variant ? __('Selected Variant Price (:option)', ['option' => $variant['value']]) : __('Price') }}
                            </div>
                            <div class="cp-price-row">
                                <span class="cp-sale-price">{{ ProductDetails::inr($pricing['sale']) }}</span>
                                @if ($pricing['mrp'] > $pricing['sale'])
                                    <span class="cp-mrp-price">{{ ProductDetails::inr($pricing['mrp']) }}</span>
                                @endif
                                @if ($pricing['discount'] > 0)
                                    <span class="cp-discount-pill">{{ $pricing['discount'] }}{{ __('% OFF') }}</span>
                                @endif
                            </div>
                            @if ($pricing['savings'] > 0)
                                <div class="cp-savings-text">
                                    <x-icon name="Check" :size="14" />
                                    <span>{{ __('You save') }} {{ ProductDetails::inr($pricing['savings']) }}</span>
                                </div>
                            @endif
                        </div>

                        @if ($product['isVariable'])
                            <div class="cp-variants-section">
                                <div class="cp-section-heading">
                                    <span>{{ __('Select Option') }}</span>
                                    <span style="font-size:0.75rem;color:#64748b;font-weight:500">
                                        {{ count($product['variants']) }} {{ count($product['variants']) === 1 ? __('Variant') : __('Variants') }}
                                    </span>
                                </div>
                                <div class="cp-variant-chips">
                                    @foreach ($product['variants'] as $option)
                                        <button type="button" wire:key="chip-{{ $option['id'] }}" @class(['cp-variant-chip', 'active' => $variant['id'] === $option['id']]) wire:click="selectVariant({{ $option['id'] }})">
                                            @if ($option['swatch'])<span class="cp-color-dot" style="background-color:{{ $option['swatch'] }}"></span>@endif
                                            <span>{{ $option['value'] }}</span>
                                            <span class="cp-variant-chip-price">{{ ProductDetails::inr($option['salePrice']) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($product['offers'])
                            <div class="cp-offer-box">
                                <x-icon name="Tag" :size="18" style="flex-shrink:0;margin-top:2px;color:#d97706" />
                                <div>
                                    <div class="cp-offer-title">{{ __('Special Offer') }}</div>
                                    <div class="cp-offer-text">{{ $product['offers'] }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="cp-seller-box">
                            <div class="cp-seller-top" @if (! $whatsapp && ! $product['phoneDigits']) style="margin-bottom:0" @endif>
                                <div class="cp-seller-identity">
                                    <div class="cp-seller-avatar">
                                        <x-icon name="Building2" :size="18" />
                                    </div>
                                    <div>
                                        <div class="cp-seller-name">{{ $product['businessName'] ?: __('Verified Capel Seller') }}</div>
                                        <div class="cp-seller-sub">
                                            <x-icon name="ShieldCheck" :size="13" />
                                            <span>{{ __('Verified Merchant • 0% Commission') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <span class="cp-badge" style="background:{{ $product['isReturnable'] ? '#f0fdf4' : '#f1f5f9' }};color:{{ $product['isReturnable'] ? '#15803d' : '#475569' }};border:1px solid {{ $product['isReturnable'] ? '#bbf7d0' : '#e2e8f0' }}">
                                    <x-icon :name="$product['isReturnable'] ? 'ShieldCheck' : 'XCircle'" :size="13" />
                                    <span>{{ __($product['returnPolicyLabel']) }}</span>
                                </span>
                            </div>

                            @if ($whatsapp || $product['phoneDigits'])
                                <div class="cp-cta-grid">
                                    @if ($whatsapp)
                                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="cp-cta-btn cp-cta-whatsapp">
                                            <x-icon name="MessageCircle" :size="17" />
                                            <span>{{ __('WhatsApp Seller') }}</span>
                                        </a>
                                    @endif
                                    @if ($product['phoneDigits'])
                                        <a href="tel:{{ $product['phoneDigits'] }}" class="cp-cta-btn cp-cta-call">
                                            <x-icon name="Phone" :size="16" />
                                            <span>{{ __('Call Seller') }}</span>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="cp-highlights-grid">
                            <div class="cp-highlight-item">
                                <div class="cp-highlight-icon">
                                    <x-icon name="Package" :size="16" />
                                </div>
                                <div>
                                    <div class="cp-highlight-label">{{ __('Listing Type') }}</div>
                                    <div class="cp-highlight-val">{{ $product['productType'] === 'VARIABLE' ? __('Variable Options') : __('Standard Product') }}</div>
                                </div>
                            </div>
                            <div class="cp-highlight-item">
                                <div class="cp-highlight-icon">
                                    <x-icon :name="$product['isReturnable'] ? 'ShieldCheck' : 'XCircle'" :size="16" />
                                </div>
                                <div>
                                    <div class="cp-highlight-label">{{ __('Return Policy') }}</div>
                                    <div class="cp-highlight-val">{{ __($product['returnPolicyLabel']) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            @if ($product['hasTabs'])
                @php($scrollTab = "\$el.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' })")
                <section class="cp-details-card">
                    <div class="cp-tabs-header" role="tablist">
                        @foreach ($tabs as $name => [$icon, $label, $shortLabel])
                            <button type="button" role="tab" aria-selected="{{ $tab === $name ? 'true' : 'false' }}" @class(['cp-tab-btn', 'active' => $tab === $name]) wire:click="showTab('{{ $name }}')" x-on:click="{{ $scrollTab }}">
                                <x-icon :name="$icon" :size="15" />
                                @if ($shortLabel)
                                    <span class="cp-tab-label-full">{{ $label }}</span>
                                    <span class="cp-tab-label-short">{{ $shortLabel }}</span>
                                @else
                                    <span>{{ $label }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    <div class="cp-tabs-body">
                        @if ($tab === 'description' && $product['description'] !== '')
                            <div class="cp-rich-content" wire:key="tab-description">{!! $product['description'] !!}</div>
                        @elseif ($tab === 'specifications' && $product['specifications'])
                            <div class="cp-spec-table-wrap" wire:key="tab-specifications">
                                <table class="cp-spec-table">
                                    <tbody>
                                        @foreach ($product['specifications'] as $spec)
                                            <tr>
                                                <th>{{ $spec['name'] }}</th>
                                                <td>{{ $spec['value'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @elseif ($tab === 'variants' && $product['isVariable'])
                            <div class="cp-spec-table-wrap" wire:key="tab-variants">
                                <table class="cp-variants-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Option') }}</th>
                                            <th>SKU</th>
                                            <th>MRP</th>
                                            <th>{{ __('Sale Price') }}</th>
                                            <th>{{ __('Discount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($product['variants'] as $option)
                                            <tr wire:key="row-{{ $option['id'] }}" @class(['selected' => $variant['id'] === $option['id']]) wire:click="selectVariant({{ $option['id'] }})">
                                                <td>
                                                    <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap">
                                                        @if ($option['type'])
                                                            <span style="font-size:0.72rem;color:#64748b;font-weight:600">{{ $option['type'] }}:</span>
                                                        @endif
                                                        @if ($option['swatch'])<span class="cp-color-dot" style="background-color:{{ $option['swatch'] }}"></span>@endif
                                                        <span style="font-weight:600;color:#0f172a">{{ $option['value'] }}</span>
                                                    </div>
                                                </td>
                                                <td><span class="cp-sku-code">{{ $option['sku'] }}</span></td>
                                                <td style="color:#94a3b8;text-decoration:{{ $option['mrpStruck'] ? 'line-through' : 'none' }}">{{ ProductDetails::inr($option['mrp']) }}</td>
                                                <td style="font-weight:700;color:#2563eb">{{ ProductDetails::inr($option['salePrice']) }}</td>
                                                <td>
                                                    @if ($option['discount'] > 0)
                                                        <span class="cp-discount-pill">{{ $option['discount'] }}{{ __('% OFF') }}</span>
                                                    @else
                                                        <span style="color:#94a3b8">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @elseif ($tab === 'additional' && $product['additional'] !== '')
                            <div class="cp-rich-content" wire:key="tab-additional">{!! $product['additional'] !!}</div>
                        @elseif ($tab === 'media' && $product['demos'])
                            <div class="cp-media-grid" wire:key="tab-media">
                                @foreach ($product['demos'] as $demo)
                                    <a href="{{ $demo['url'] }}" target="_blank" rel="noopener noreferrer" class="cp-media-card">
                                        <div @class(['cp-media-thumb', 'web' => ! $demo['youtubeId']])>
                                            @if ($demo['youtubeId'])
                                                <img src="https://img.youtube.com/vi/{{ $demo['youtubeId'] }}/mqdefault.jpg" alt="Product video preview {{ $loop->iteration }}" loading="lazy" />
                                                <div class="cp-media-play">
                                                    <x-icon name="Play" :size="18" fill="currentColor" />
                                                </div>
                                            @else
                                                <x-icon name="Globe" :size="34" color="#ffffff" />
                                            @endif
                                        </div>
                                        <div class="cp-media-body">
                                            <div style="min-width:0">
                                                <div class="cp-media-title" style="display:flex;align-items:center;gap:0.4rem">
                                                    @if ($demo['youtubeId'])
                                                        <x-icon name="Youtube" :size="15" color="#dc2626" />
                                                        <span>{{ __('Video Showcase #:number', ['number' => $loop->iteration]) }}</span>
                                                    @else
                                                        <x-icon name="Globe" :size="15" color="#2563eb" />
                                                        <span>{{ __('Interactive Demo #:number', ['number' => $loop->iteration]) }}</span>
                                                    @endif
                                                </div>
                                                <div class="cp-media-sub">{{ $demo['domain'] }}</div>
                                            </div>
                                            <x-icon name="ExternalLink" :size="16" color="#64748b" />
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            @if ($lightbox && $current)
                <div
                    class="cp-lightbox"
                    wire:click.self="closeLightbox"
                    x-data="{ init() { document.body.style.overflow = 'hidden' }, destroy() { document.body.style.overflow = '' } }"
                    x-on:keydown.escape.window="$wire.closeLightbox()"
                    x-on:keydown.arrow-left.window="$wire.previous()"
                    x-on:keydown.arrow-right.window="$wire.next()"
                >
                    <button type="button" class="cp-lightbox-close" wire:click="closeLightbox" aria-label="{{ __('Close fullscreen view') }}">
                        <x-icon name="X" :size="20" />
                    </button>

                    <div class="cp-lightbox-inner">
                        <img src="{{ $current['image'] }}" alt="{{ $product['name'] }}" />
                        @if (count($images) > 1)
                            <button type="button" class="cp-nav-arrow prev" wire:click="previous" aria-label="{{ __('Previous image') }}">
                                <x-icon name="ChevronLeft" :size="22" />
                            </button>
                            <button type="button" class="cp-nav-arrow next" wire:click="next" aria-label="{{ __('Next image') }}">
                                <x-icon name="ChevronRight" :size="22" />
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </main>

    <x-catalog-footer />
</div>
