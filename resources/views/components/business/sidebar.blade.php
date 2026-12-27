@props(['user', 'business', 'base', 'logout' => '/business/logout'])
@php
    $path = '/'.trim(\Livewire\Livewire::originalPath(), '/');
    $dashboardActive = $path === "$base/dashboard";
    $variationsActive = str_starts_with($path, "$base/variations");
    $productsActive = str_starts_with($path, "$base/products");
    $canVariations = $user->can('variations.read');
    $canProducts = $user->can('products.read');
@endphp
<aside
    id="layout-menu"
    class="layout-menu menu-vertical menu business-layout-menu"
    x-bind:class="{ 'mobile-open': menuOpen }"
    style="background-color:#ffffff;border-right:1px solid #e7e7e8;box-shadow:0 0.125rem 0.375rem 0 rgba(0, 0, 0, 0.05);min-height:100vh;width:260px;overflow:hidden;display:flex;flex-direction:column"
>
    <div class="app-brand demo d-flex align-items-center justify-content-between px-3 py-2 position-relative" style="background-color:#ffffff;border-bottom:1px solid #e7e7e8;height:68px">
        <a wire:navigate.hover href="{{ $base }}/dashboard" class="app-brand-link d-flex align-items-center justify-content-center text-decoration-none w-100">
            <img src="{{ \App\Models\SiteLogo::activeUrl() }}" alt="Capel Logo" onerror="this.onerror = null; this.src = '{{ config('capel.default_logo') }}'" style="height:42px;max-width:185px;width:auto;object-fit:contain" />
        </a>
        <button type="button" x-on:click="menuOpen = false" class="btn btn-link p-1 text-muted position-absolute end-0 me-3 d-xl-none d-flex align-items-center justify-content-center" style="cursor:pointer;border:none;background:transparent" aria-label="{{ __('Close business navigation') }}">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <div class="px-3 pt-3 pb-1 flex-shrink-0">
        <a wire:navigate.hover href="{{ $base }}/dashboard" class="d-flex align-items-center p-2 rounded-3 text-decoration-none business-sidebar-card" style="background-color:#f8fafc;border:1px solid #e2e8f0" title="{{ $business->name }}">
            <div class="d-flex align-items-center justify-content-center rounded-2 me-2 flex-shrink-0" style="width:34px;height:34px;background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);box-shadow:0 2px 6px rgba(37, 99, 235, 0.25)">
                <x-icon name="Store" :size="18" :stroke-width="2.2" color="#ffffff" />
            </div>
            <div class="overflow-hidden flex-grow-1">
                <small class="text-muted d-block text-uppercase fw-semibold" style="font-size:9px;letter-spacing:0.6px;line-height:1.1">{{ __('Business') }}</small>
                <div class="fw-semibold text-truncate text-dark" style="font-size:13px;line-height:1.3" translate="no">{{ $business->name }}</div>
            </div>
        </a>
    </div>

    <ul class="menu-inner list-unstyled mb-0" x-init="$el.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest' })">
        <li class="menu-header small text-uppercase"><span class="menu-header-text">{{ __('MAIN') }}</span></li>
        <li @class(['menu-item', 'active' => $dashboardActive])>
            <a wire:navigate.hover href="{{ $base }}/dashboard" @if ($dashboardActive) aria-current="page" @endif class="menu-link text-decoration-none">
                <x-icon name="LayoutDashboard" :size="20" class="menu-icon me-3" style="stroke-width:2" />
                <div>{{ __('Dashboard') }}</div>
            </a>
        </li>

        @if ($canVariations || $canProducts)
            <li class="menu-header small text-uppercase"><span class="menu-header-text">{{ __('CATALOG') }}</span></li>
            @if ($canVariations)
                <li @class(['menu-item', 'active' => $variationsActive])>
                    <a wire:navigate.hover href="{{ $base }}/variations" @if ($variationsActive) aria-current="page" @endif class="menu-link text-decoration-none">
                        <x-icon name="Layers" :size="20" class="menu-icon me-3" style="stroke-width:2" />
                        <div>{{ __('Variations') }}</div>
                    </a>
                </li>
            @endif
            @if ($canProducts)
                <li @class(['menu-item mt-1', 'active' => $productsActive])>
                    <a wire:navigate.hover href="{{ $base }}/products" @if ($productsActive) aria-current="page" @endif class="menu-link text-decoration-none">
                        <x-icon name="Package" :size="20" class="menu-icon me-3" style="stroke-width:2" />
                        <div>{{ __('Products') }}</div>
                    </a>
                </li>
            @endif
        @endif
    </ul>

    <div class="p-3 border-top mt-auto flex-shrink-0" style="border-color:#e7e7e8;background-color:#ffffff">
        <form method="POST" action="{{ $logout }}" x-data="{ busy: false }" x-on:submit.prevent="busy = true; fetch($el.action, { method: 'POST', body: new FormData($el), headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then((response) => Livewire.navigate(response.ok ? new URL(response.url).pathname : '{{ str_replace('logout', 'login', $logout) }}')).catch(() => $el.submit())">
            @csrf
            <button type="submit" x-bind:disabled="busy" class="business-sidebar-logout-btn btn w-100 d-flex align-items-center justify-content-center rounded-3 border-0"
                style="height:42px;background-color:#f8fafc;border:1px solid #e2e8f0;transition:all 0.2s cubic-bezier(0.16, 1, 0.3, 1);box-shadow:0 1px 2px rgba(0, 0, 0, 0.03);gap:8px;padding:0 16px"
                x-bind:style="{ opacity: busy ? 0.7 : 1, cursor: busy ? 'not-allowed' : 'pointer' }">
                <div class="logout-icon-pill d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:28px;height:28px;background-color:#fee2e2;color:#ef4444;transition:all 0.2s ease">
                    <x-icon name="Loader2" :size="15" style="animation:businessLogoutSpin 1s linear infinite" x-show="busy" x-cloak />
                    <x-icon name="LogOut" :size="15" :stroke-width="2.2" x-show="!busy" />
                </div>
                <span class="logout-text fw-semibold" style="font-size:13.5px;color:#334155;transition:color 0.2s ease" x-text="busy ? {{ \Illuminate\Support\Js::from(__('Logging out...')) }} : {{ \Illuminate\Support\Js::from(__('Logout')) }}">{{ __('Logout') }}</span>
            </button>
        </form>
    </div>

    <style>
        .business-sidebar-logout-btn { border: 1px solid #e2e8f0 !important; }
        .business-sidebar-logout-btn:hover:not(:disabled) { background-color: #fef2f2 !important; border-color: #fca5a5 !important; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(220, 38, 38, 0.12) !important; }
        .business-sidebar-logout-btn:hover:not(:disabled) .logout-icon-pill { background-color: #dc2626 !important; color: #ffffff !important; }
        .business-sidebar-logout-btn:hover:not(:disabled) .logout-text { color: #dc2626 !important; }
        .business-sidebar-logout-btn:active:not(:disabled) { transform: translateY(0); box-shadow: 0 1px 3px rgba(220, 38, 38, 0.08) !important; }
        @keyframes businessLogoutSpin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    </style>
</aside>
