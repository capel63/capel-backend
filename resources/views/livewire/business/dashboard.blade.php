@php
    $rupees = fn ($amount) => '₹'.(new NumberFormatter('en_IN', NumberFormatter::DECIMAL))->format((float) $amount);
    $range = fn ($min, $max) => $min == $max ? $rupees($min) : $rupees($min).' – '.$rupees($max);
    $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value, 'UTC')->timezone('Asia/Kolkata')->format('d M Y') : '—';
    $now = now('Asia/Kolkata');
    $productRatio = $metrics['products']['total'] > 0 ? $metrics['products']['active'] / $metrics['products']['total'] * 100 : 100;
    $badge = 'border-radius:6px;font-size:11.5px;font-weight:600;padding:4px 9px;letter-spacing:0.04em';
    $metricCards = [
        ['products', 'Package', 'Catalog Products', 'listed items', 'Manage inventory & items', '#2563eb, #60a5fa', '#2563eb 0%, #1d4ed8 100%', 'rgba(37, 99, 235, 0.35)', 'color:#2563EB'],
        ['variations', 'Layers', 'Product Variations', 'configured options', 'Sizes, colors & specs', '#059669, #34d399', '#059669 0%, #047857 100%', 'rgba(5, 150, 105, 0.35)', 'color:#059669'],
    ];
    $pillars = [
        ['col-12 col-sm-6 col-xl-4', '#eff6ff', '#dbeafe', '#dbeafe', '#2563EB', 'Store', 'Merchant Portal', 'Full catalog management'],
        ['col-12 col-sm-6 col-xl-4', '#ecfdf5', '#bbf7d0', '#d1fae5', '#059669', 'CheckCircle2', 'Compliance Status', 'KYC & Tax verified'],
        ['col-12 col-sm-12 col-xl-4', '#fffbeb', '#fde68a', '#fef3c7', '#d97706', 'FileText', 'Tax Registration', 'GST & PAN on record'],
    ];
@endphp
<div>
@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/business/dashboard.css') }}" />
@endpush
<x-business.panel :admin-business-id="$adminBusinessId">
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="card border-0 rounded-4 shadow-sm mb-4 overflow-hidden position-relative" style="background:linear-gradient(120deg, #1e40af 0%, #2563eb 50%, #3b82f6 100%);box-shadow:0 8px 24px -4px rgba(37, 99, 235, 0.25)">
        <div class="card-body p-3 p-sm-4 p-md-5 position-relative" style="z-index:2">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div style="min-width:0;max-width:100%">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill mb-2.5" style="background-color:rgba(37, 99, 235, 0.35);border:1px solid rgba(255, 255, 255, 0.3);backdrop-filter:blur(8px);color:#ffffff;font-size:12px;font-weight:500">
                        <x-icon name="Sparkles" :size="14" style="color:#fde047" />
                        <span>{{ __('Capel Merchant Business Portal') }}</span>
                    </div>
                    <h3 class="fw-bold text-white mb-2" style="font-size:clamp(1.25rem, 2.5vw, 1.625rem);letter-spacing:-0.02em" translate="no">{{ $business->name ?: __('Business Dashboard') }}</h3>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-white" style="opacity:0.95;font-size:13.5px">
                        <span class="badge font-monospace" style="background-color:rgba(255, 255, 255, 0.22);border:1px solid rgba(255, 255, 255, 0.45);color:#ffffff;border-radius:6px;font-size:12px;font-weight:600;padding:4px 10px;letter-spacing:0.04em;backdrop-filter:blur(6px)">{{ $business->business_id }}</span>
                        <span>•</span>
                        <span>{{ __($business->business_type ?: 'Merchant Account') }}</span>
                        @if ($business->city)
                            <span>•</span>
                            <span class="d-inline-flex align-items-center gap-1"><x-icon name="MapPin" :size="13" />{{ $business->city }}, {{ $business->state }}</span>
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center mw-100">
                    <div class="dashboard-datetime-pill" x-data="{
                            date: @js($now->format('l, j M Y')),
                            time: @js(strtoupper($now->format('h:i:s a'))),
                            tick() {
                                const now = new Date();
                                this.date = new Intl.DateTimeFormat('en-IN', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' }).format(now);
                                this.time = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }).toUpperCase();
                            }
                        }" x-init="tick(); setInterval(() => tick(), 1000)">
                        <div class="d-flex align-items-center gap-1.5">
                            <x-icon name="Calendar" :size="15" style="color:#ffffff" />
                            <span x-text="date">{{ $now->format('l, j M Y') }}</span>
                        </div>
                        <span class="dashboard-datetime-divider" style="opacity:0.4;margin:0 2px">|</span>
                        <div class="d-flex align-items-center gap-2 font-monospace" style="font-weight:600">
                            <span class="d-inline-block rounded-circle" style="width:7px;height:7px;background-color:#4ade80;box-shadow:0 0 8px #4ade80"></span>
                            <x-icon name="Clock" :size="15" style="color:#ffffff" />
                            <span style="letter-spacing:0.04em" x-text="time">{{ strtoupper($now->format('h:i:s a')) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div style="position:absolute;width:320px;height:320px;right:-60px;top:-80px;border-radius:50%;background:radial-gradient(circle, rgba(255,255,255,0.14) 0%, rgba(255,255,255,0) 70%);pointer-events:none"></div>
        <div style="position:absolute;width:180px;height:180px;right:280px;bottom:-70px;border-radius:50%;background:radial-gradient(circle, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0) 70%);pointer-events:none"></div>
    </div>

    <div class="row g-3 g-md-4 mb-4">
        @foreach ($metricCards as [$key, $icon, $label, $unit, $footer, $accent, $gradient, $shadow, $arrowStyle])
            <div class="col-12 col-md-4">
                <a wire:navigate href="{{ $base }}/{{ $key }}" class="text-decoration-none">
                    <div class="card modern-stat-card border-0 rounded-4 shadow-sm h-100 bg-white position-relative overflow-hidden">
                        <div class="stat-accent-bar" style="background:linear-gradient(90deg, {{ $accent }})"></div>
                        <div class="card-body p-3 p-sm-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0 stat-icon-box" style="width:48px;height:48px;background:linear-gradient(135deg, {{ $gradient }});color:#ffffff;box-shadow:0 6px 14px -2px {{ $shadow }}">
                                    <x-icon :name="$icon" :size="22" />
                                </div>
                                <span class="badge rounded-pill d-inline-flex align-items-center gap-1.5" style="background-color:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-size:11.5px;padding:5px 10px;font-weight:600">
                                    <span class="d-inline-block rounded-circle" style="width:6px;height:6px;background-color:#10b981"></span>
                                    {{ $metrics[$key]['active'] }} {{ __('Active') }}
                                </span>
                            </div>
                            <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:11.5px;letter-spacing:0.04em">{{ __($label) }}</div>
                            <div class="d-flex flex-wrap align-items-baseline gap-2 mb-2">
                                <h2 class="fw-bold text-heading mb-0" style="font-size:30px;letter-spacing:-0.02em">{{ $metrics[$key]['total'] }}</h2>
                                <span class="text-muted small" style="font-size:12px">{{ __($unit) }}</span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top border-light stat-footer">
                                <span class="text-muted" style="font-size:12.5px">{{ __($footer) }}</span>
                                <div class="stat-arrow-circle d-flex align-items-center justify-content-center rounded-circle">
                                    <x-icon name="ArrowUpRight" :size="14" :style="$arrowStyle" />
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach

        <div class="col-12 col-md-4">
            <div class="card modern-stat-card border-0 rounded-4 shadow-sm h-100 bg-white position-relative overflow-hidden">
                <div class="stat-accent-bar" style="background:linear-gradient(90deg, #7c3aed, #a78bfa)"></div>
                <div class="card-body p-3 p-sm-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0 stat-icon-box" style="width:48px;height:48px;background:linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);color:#ffffff;box-shadow:0 6px 14px -2px rgba(124, 58, 237, 0.35)">
                            <x-icon name="CheckCircle2" :size="22" />
                        </div>
                        <span class="badge rounded-pill" style="background-color:{{ $business->status === 1 ? '#ecfdf5' : '#fef2f2' }};color:{{ $business->status === 1 ? '#059669' : '#dc2626' }};border:1px solid {{ $business->status === 1 ? '#a7f3d0' : '#fecaca' }};font-size:11.5px;padding:5px 10px;font-weight:600">
                            {{ $business->status === 1 ? __('100% Operational') : __('Inactive') }}
                        </span>
                    </div>
                    <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:11.5px;letter-spacing:0.04em">{{ __('Account Status') }}</div>
                    <div class="d-flex flex-wrap align-items-baseline gap-2 mb-2">
                        <h2 class="fw-bold text-heading mb-0" style="font-size:26px;letter-spacing:-0.02em">{{ $business->status === 1 ? __('Active') : __('Inactive') }}</h2>
                        <span class="text-muted small" style="font-size:12px">{{ __('merchant account') }}</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top border-light stat-footer">
                        <span class="text-muted" style="font-size:12.5px">{{ __('Registered') }} {{ $date($business->createdAt) }}</span>
                        <span class="badge rounded-pill bg-light text-muted border" style="font-size:11px">{{ __('Verified') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card border-0 rounded-4 shadow-sm bg-white mb-4 overflow-hidden">
                <div class="card-header bg-white border-bottom border-light py-3.5 px-3 px-sm-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2.5" style="min-width:0">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);color:#2563EB;border:1px solid #bfdbfe">
                            <x-icon name="Package" :size="18" />
                        </div>
                        <div style="min-width:0">
                            <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('Recent Catalog Products') }}</h6>
                            <small class="text-muted" style="font-size:12px">{{ __('Latest product additions and inventory') }}</small>
                        </div>
                    </div>
                    <a wire:navigate href="{{ $base }}/products" class="btn btn-primary d-inline-flex align-items-center gap-1.5 flex-shrink-0" style="font-size:13px;padding:0.45rem 1rem">
                        <span>{{ __('View All') }}</span>
                        <x-icon name="ChevronRight" :size="14" />
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 custom-dashboard-table">
                        <thead>
                            <tr>
                                <th class="ps-4">{{ __('Product Name') }}</th>
                                <th>{{ __('SKU Code') }}</th>
                                <th>{{ __('Pricing') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end pe-4">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recent as $product)
                                <tr class="dashboard-table-row" wire:key="recent-{{ $product['id'] }}">
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:34px;height:34px;background-color:#eff6ff;color:#2563EB">
                                                <x-icon name="Tag" :size="16" />
                                            </div>
                                            <div>
                                                <a wire:navigate href="{{ $base }}/products/{{ $product['id'] }}/view" class="fw-bold text-heading text-decoration-none hover-primary d-block" style="font-size:13.5px" translate="no">{{ $product['name'] }}</a>
                                                <span class="text-muted" style="font-size:11.5px">{{ __('Added on') }} {{ $date($product['createdAt']) }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge font-monospace" style="background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;{{ $badge }}">{{ $product['sku'] ?: '—' }}</span>
                                    </td>
                                    <td>
                                        @if ($product['variable'] && $product['minSale'] !== null)
                                            <div>
                                                <div class="fw-bold text-heading d-flex align-items-center gap-1.5" style="font-size:13px;white-space:nowrap">
                                                    <span>{{ $range($product['minSale'], $product['maxSale']) }}</span>
                                                    <span class="badge font-monospace" style="background-color:#faf5ff;color:#7c3aed;border:1px solid #f3e8ff;font-size:10px;padding:2px 5px;font-weight:600">{{ __('Variable') }}</span>
                                                </div>
                                                @if ($product['minMrp'] !== null && $product['minMrp'] > $product['minSale'])
                                                    <small class="text-muted text-decoration-line-through d-block" style="font-size:11px;white-space:nowrap">{{ $range($product['minMrp'], $product['maxMrp']) }}</small>
                                                @endif
                                            </div>
                                        @else
                                            <div>
                                                <div class="fw-bold text-heading" style="font-size:13.5px;white-space:nowrap">{{ $rupees($product['sale']) }}</div>
                                                @if ($product['mrp'] > $product['sale'])
                                                    <small class="text-muted text-decoration-line-through d-block" style="font-size:11px;white-space:nowrap">{{ $rupees($product['mrp']) }}</small>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="{{ $product['status'] === 1 ? 'badge-status-active' : 'badge-status-inactive' }}">
                                            <span class="status-dot {{ $product['status'] === 1 ? 'active' : 'inactive' }}"></span>
                                            {{ $product['status'] === 1 ? __('Active') : __('Inactive') }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <x-business.action-menu>
                                            <li>
                                                <a wire:navigate href="{{ $base }}/products/{{ $product['id'] }}/view" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading text-decoration-none" style="font-size:13px;cursor:pointer">
                                                    <x-icon name="Eye" :size="14" class="me-2 text-info" /><span>{{ __('View') }}</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a wire:navigate href="{{ $base }}/products/{{ $product['id'] }}/edit" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading text-decoration-none" style="font-size:13px;cursor:pointer">
                                                    <x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span>
                                                </a>
                                            </li>
                                        </x-business.action-menu>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted small">{{ __('No products listed yet. Click "Add Product" to create your first item.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 rounded-4 shadow-sm bg-white overflow-hidden">
                <div class="card-header bg-white border-bottom border-light py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2" style="min-width:0">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:38px;height:38px;background:linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);color:#059669;border:1px solid #bbf7d0">
                            <x-icon name="ShieldCheck" :size="18" />
                        </div>
                        <div style="min-width:0">
                            <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('Catalog & Operations Health') }}</h6>
                            <small class="text-muted" style="font-size:12px">{{ __('Inventory activation and variation coverage for') }} <span translate="no">{{ $business->name ?: __('this business') }}</span></small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3 p-sm-4">
                    <div class="row g-3 g-sm-4">
                        <div class="col-12 col-md-6">
                            <div class="p-3 p-sm-4 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <div class="d-flex align-items-center gap-2" style="min-width:0">
                                            <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:34px;height:34px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Package" :size="17" /></div>
                                            <span class="fw-bold text-heading" style="font-size:14.5px">{{ __('Product Activation') }}</span>
                                        </div>
                                        <span class="badge rounded-pill flex-shrink-0" style="background-color:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-size:11.5px;padding:5px 12px;font-weight:600">
                                            {{ $metrics['products']['total'] > 0 ? round($productRatio).'% '.__('Active') : __('Ready') }}
                                        </span>
                                    </div>
                                    <p class="text-muted mb-4" style="font-size:13px;line-height:1.6">
                                        {{ $metrics['products']['active'] }} {{ __('active products out of') }} {{ $metrics['products']['total'] }} {{ __('total catalog items published on the platform.') }}
                                    </p>
                                </div>
                                <div class="pt-2">
                                    <div class="progress rounded-pill mb-2" style="height:8px;background-color:#e2e8f0">
                                        <div class="progress-bar rounded-pill" style="width:{{ $productRatio }}%;background:linear-gradient(90deg, #2563eb, #38bdf8)"></div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 text-muted" style="font-size:12px">
                                        <span class="d-inline-flex align-items-center gap-2"><span class="d-inline-block rounded-circle" style="width:7px;height:7px;background-color:#2563eb"></span>{{ __('Inventory: Published') }}</span>
                                        <span class="fw-semibold text-heading">{{ $metrics['products']['active'] }} {{ __('live items') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="p-3 p-sm-4 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <div class="d-flex align-items-center gap-2" style="min-width:0">
                                            <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:34px;height:34px;background-color:#faf5ff;color:#7c3aed;border:1px solid #f3e8ff"><x-icon name="Layers" :size="17" /></div>
                                            <span class="fw-bold text-heading" style="font-size:14.5px">{{ __('Variation Coverage') }}</span>
                                        </div>
                                        <span class="badge rounded-pill flex-shrink-0" style="background-color:#f3e8ff;color:#7e22ce;border:1px solid #d8b4fe;font-size:11.5px;padding:5px 12px;font-weight:600">{{ $metrics['variations']['total'] }} {{ __('Options') }}</span>
                                    </div>
                                    <p class="text-muted mb-4" style="font-size:13px;line-height:1.6">{{ __('Configured product variations (attributes like sizes, colors, and material specs) for this merchant.') }}</p>
                                </div>
                                <div class="pt-2">
                                    <div class="progress rounded-pill mb-2" style="height:8px;background-color:#e2e8f0">
                                        <div class="progress-bar rounded-pill" style="width:100%;background:linear-gradient(90deg, #7c3aed, #a855f7)"></div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 text-muted" style="font-size:12px">
                                        <span class="d-inline-flex align-items-center gap-2"><span class="d-inline-block rounded-circle" style="width:7px;height:7px;background-color:#7c3aed"></span>{{ __('Variation Engine: Ready') }}</span>
                                        <span class="fw-semibold text-heading">{{ $metrics['variations']['active'] }} {{ __('active') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:24px">
                        <div class="row g-3">
                            @foreach ($pillars as [$cols, $background, $border, $iconBackground, $color, $icon, $title, $text])
                                <div class="{{ $cols }}">
                                    <div class="d-flex align-items-center gap-3 rounded-3 h-100" style="padding:16px 16px;background-color:{{ $background }};border:1px solid {{ $border }};border-radius:12px">
                                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:40px;height:40px;background-color:{{ $iconBackground }};color:{{ $color }}"><x-icon :name="$icon" :size="19" /></div>
                                        <div style="min-width:0">
                                            <div class="fw-bold text-heading mb-0.5" style="font-size:13.5px">{{ __($title) }}</div>
                                            <small class="text-muted" style="font-size:12px">{{ __($text) }}</small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card border-0 rounded-4 shadow-sm mb-4 bg-white overflow-hidden">
                <div class="card-header bg-white border-bottom border-light py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2" style="min-width:0">
                        <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);color:#2563EB;border:1px solid #bfdbfe"><x-icon name="Building2" :size="18" /></div>
                        <div style="min-width:0">
                            <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('Business Profile & Legal') }}</h6>
                            <small class="text-muted" style="font-size:12px">{{ __('Registered details and credentials') }}</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3 p-sm-4">
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3" style="background-color:#f8fafc;border:1px solid #f1f5f9">
                            <div class="d-flex align-items-center gap-2"><x-icon name="Mail" :size="16" class="text-primary flex-shrink-0" /><span class="text-muted small" style="font-size:12px">{{ __('Email') }}</span></div>
                            <span class="fw-semibold text-heading small" style="max-width:100%;min-width:0;overflow-wrap:anywhere" title="{{ $business->email }}" translate="no">{{ $business->email ?: '—' }}</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3" style="background-color:#f8fafc;border:1px solid #f1f5f9">
                            <div class="d-flex align-items-center gap-2"><x-icon name="Phone" :size="16" class="text-primary flex-shrink-0" /><span class="text-muted small" style="font-size:12px">{{ __('Phone') }}</span></div>
                            <span class="fw-semibold text-heading small">{{ $business->phone ?: '—' }}</span>
                        </div>
                        @foreach ([['GSTIN', $business->gst_number, 'Not Registered'], ['PAN Number', $business->pan_number, '—']] as [$label, $value, $empty])
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3" style="background-color:#f8fafc;border:1px solid #f1f5f9">
                                <div class="d-flex align-items-center gap-2"><x-icon name="FileText" :size="16" class="text-primary flex-shrink-0" /><span class="text-muted small" style="font-size:12px">{{ __($label) }}</span></div>
                                <span class="badge font-monospace" style="background-color:{{ $value ? '#eff6ff' : '#f1f5f9' }};color:{{ $value ? '#1d4ed8' : '#64748b' }};border:1px solid {{ $value ? '#bfdbfe' : '#e2e8f0' }};{{ $badge }}">{{ $value ?: __($empty) }}</span>
                            </div>
                        @endforeach
                        @if ($business->address)
                            <div class="p-3 rounded-3" style="background-color:#f8fafc;border:1px solid #f1f5f9">
                                <div class="d-flex align-items-center gap-2 text-muted small mb-1" style="font-size:12px"><x-icon name="MapPin" :size="14" class="text-primary" /><span>{{ __('Address') }}</span></div>
                                <div class="text-heading small" style="font-size:12.5px;line-height:1.5">{{ $business->address }}, {{ $business->city }}, {{ $business->state }} - {{ $business->pincode }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card border-0 rounded-4 shadow-sm bg-white overflow-hidden">
                <div class="card-header bg-white border-bottom border-light py-3 px-3 px-sm-4 d-flex align-items-center gap-2">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);color:#2563EB;border:1px solid #bfdbfe"><x-icon name="Layers" :size="18" /></div>
                    <div style="min-width:0">
                        <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('Quick Management') }}</h6>
                        <small class="text-muted" style="font-size:12px">{{ __('Merchant portal actions') }}</small>
                    </div>
                </div>
                <div class="card-body p-3 p-sm-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <a wire:navigate href="{{ $base }}/products/add" class="btn modern-quick-btn w-100 h-100 py-3 px-2 px-sm-3 d-flex flex-column align-items-center justify-content-center gap-2 text-center text-decoration-none rounded-3">
                                <div class="d-flex align-items-center justify-content-center rounded-3" style="width:42px;height:42px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Plus" :size="20" /></div>
                                <span class="fw-semibold text-heading" style="font-size:12.5px">{{ __('Add Product') }}</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a wire:navigate href="{{ $base }}/products" class="btn modern-quick-btn w-100 h-100 py-3 px-2 px-sm-3 d-flex flex-column align-items-center justify-content-center gap-2 text-center text-decoration-none rounded-3">
                                <div class="d-flex align-items-center justify-content-center rounded-3" style="width:42px;height:42px;background-color:#f0fdf4;color:#059669;border:1px solid #bbf7d0"><x-icon name="Package" :size="20" /></div>
                                <span class="fw-semibold text-heading" style="font-size:12.5px">{{ __('All Products') }}</span>
                            </a>
                        </div>
                        <div class="col-12">
                            <a wire:navigate href="{{ $base }}/variations" class="btn modern-quick-btn w-100 py-3 px-3 d-flex align-items-center justify-content-center gap-2 text-decoration-none rounded-3">
                                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:38px;height:38px;background-color:#faf5ff;color:#7c3aed;border:1px solid #f3e8ff"><x-icon name="Layers" :size="19" /></div>
                                <span class="fw-semibold text-heading" style="font-size:12.5px">{{ __('Configure Product Variations') }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</x-business.panel>
</div>
