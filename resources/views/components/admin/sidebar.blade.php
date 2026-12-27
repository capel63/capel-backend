@props(['user', 'policyAudience' => null])
@php
    $path = '/'.trim(\Livewire\Livewire::originalPath(), '/');
    $at = fn (string $prefix) => $path === $prefix || str_starts_with($path, $prefix.'/');
    $policyAudience ??= request()->query('audience') === 'user' ? 'user' : 'business';
    $can = fn (string ...$names) => $user->can($names);
    $sections = [
        ['MAIN', [
            ['Dashboard', '/admin/dashboard', 'LayoutDashboard', $path === '/admin/dashboard', true],
        ]],
        ['CATALOG', [
            ['Categories', '/admin/categories', 'LayoutGrid', $at('/admin/categories'), $can('categories.read')],
            ['Subcategories', '/admin/subcategories', 'Layers', $at('/admin/subcategories'), $can('subcategories.read')],
        ]],
        ['BUSINESS', [
            ['Businesses', '/admin/businesses', 'Briefcase', $at('/admin/businesses'), $can('businesses.read')],
        ]],
        ['LOCATIONS', [
            ['States & Cities', '/admin/states', 'MapPinned', $at('/admin/states'), $can('states.read')],
        ]],
        ['DELIVERY', [
            ['Delivery Ranges', '/admin/delivery-ranges', 'Truck', $at('/admin/delivery-ranges'), $can('delivery_ranges.read')],
        ]],
        ['CONTENT', [
            ['Banners', '/admin/banners', 'Image', $at('/admin/banners'), $can('banners.read')],
            ['Slider', '/admin/slider', 'Tag', $at('/admin/slider'), $can('top_offers.read')],
            ['Policy Content', '/admin/policy-content', 'FileText', $at('/admin/policy-content'), $can('policy_content.read'), [
                ['Business', '/admin/policy-content', $at('/admin/policy-content') && $policyAudience === 'business'],
                ['Users', '/admin/policy-content?audience=user', $at('/admin/policy-content') && $policyAudience === 'user'],
            ]],
        ]],
        ['COMMUNICATION', [
            ['Notifications', '/admin/notifications', 'Bell', $at('/admin/notifications'), $can('notifications.read')],
            ['Registered Devices', '/admin/registered-devices', 'Smartphone', $path === '/admin/registered-devices', $can('fcm_tokens.read')],
            ['Subscribers', '/admin/subscribers', 'Mail', $at('/admin/subscribers') || $at('/admin/campaigns'), $can('subscribers.read'), [
                ['Subscribers', '/admin/subscribers', $at('/admin/subscribers')],
                ['Campaigns', '/admin/campaigns', $at('/admin/campaigns')],
            ]],
            ['Contact Messages', '/admin/contact-messages', 'MessageSquare', $at('/admin/contact-messages'), $can('contact_messages.read')],
        ]],
        ['SETTINGS', [
            ['System Settings', '/admin/settings/system', 'Sliders', $at('/admin/settings/system'), $user->isSuperAdmin()],
            ['Google Drive', '/admin/settings/google-drive', 'Settings', $at('/admin/settings/google-drive'), $can('google_drive.read')],
            ['Database Backup', '/admin/settings/database-backup', 'Database', $at('/admin/settings/database-backup'), $can('database_backup.read', 'google_drive.read')],
        ]],
        ['ACCESS CONTROL', [
            ['Users', '/admin/users', 'Users', $at('/admin/users'), $can('users.read')],
            ['Roles', '/admin/roles', 'ShieldCheck', $at('/admin/roles'), $can('roles.read')],
            ['Activities', '/admin/activities', 'Activity', $at('/admin/activities'), $can('activities.read')],
        ]],
    ];
    $sections = collect($sections)
        ->map(fn ($section) => [$section[0], array_values(array_filter($section[1], fn ($item) => $item[4]))])
        ->filter(fn ($section) => $section[1] !== [])
        ->values();
@endphp
<aside
    id="layout-menu"
    class="layout-menu menu-vertical menu"
    x-bind:class="{ 'mobile-open': menuOpen }"
    x-data="{ query: '', matches(text) { return !this.query.trim() || text.toLowerCase().includes(this.query.trim().toLowerCase()) }, heading(text) { return text.toLowerCase().startsWith(this.query.trim().toLowerCase()) } }"
    style="background-color:#ffffff;border-right:1px solid #e7e7e8;box-shadow:0 0.125rem 0.375rem 0 rgba(0, 0, 0, 0.05);min-height:100vh;width:260px;overflow:hidden;display:flex;flex-direction:column"
>
    <div class="app-brand demo d-flex align-items-center justify-content-between px-3 py-2 position-relative flex-shrink-0" style="background-color:#ffffff;border-bottom:1px solid #e7e7e8;height:68px">
        <a wire:navigate.hover href="/admin/dashboard" class="app-brand-link d-flex align-items-center justify-content-center text-decoration-none w-100">
            <img src="{{ \App\Models\SiteLogo::activeUrl() }}" alt="Capel Logo" onerror="this.onerror = null; this.src = '{{ config('capel.default_logo') }}'" style="height:42px;max-width:185px;width:auto;object-fit:contain" />
        </a>
        <button type="button" x-on:click.stop="menuOpen = false" class="btn btn-link p-1 text-muted position-absolute end-0 me-3 d-xl-none d-flex align-items-center justify-content-center" style="cursor:pointer;border:none;background:transparent" aria-label="{{ __('Close navigation') }}">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <div class="px-3 pt-3 pb-2 flex-shrink-0">
        <div class="sidebar-search-wrapper">
            <x-icon name="Search" :size="15" class="sidebar-search-icon pointer-events-none" />
            <input type="text" class="sidebar-search-input" placeholder="{{ __('Search menu...') }}" x-model="query" />
            <button type="button" class="sidebar-search-clear" x-show="query" x-cloak x-on:click="query = ''" aria-label="{{ __('Clear search') }}">
                <x-icon name="X" :size="12" :stroke-width="2.5" />
            </button>
        </div>
    </div>

    <ul class="menu-inner sidebar-menu-scroll list-unstyled mb-0 flex-grow-1" x-init="$el.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest' })">
        @foreach ($sections as [$header, $items])
            @php
                $headerText = __($header);
                $words = fn ($item) => array_map(fn ($label) => __($label), [$item[0], ...array_column($item[5] ?? [], 0)]);
                $texts = collect($items)->flatMap($words)->all();
            @endphp
            <li class="menu-header small text-uppercase" x-show.important="heading(@js($headerText)) || {{ \Illuminate\Support\Js::from($texts) }}.some((text) => matches(text))">
                <span class="menu-header-text">{{ $headerText }}</span>
            </li>
            @foreach ($items as $index => $item)
                @php
                    [$label, $href, $icon, $active] = $item;
                    $children = $item[5] ?? null;
                    $text = __($label);
                @endphp
                <li @class(['menu-item', 'mt-1' => $index > 0, 'active' => $active]) x-show.important="heading(@js($headerText)) || {{ \Illuminate\Support\Js::from($words($item)) }}.some((text) => matches(text))"
                    @if ($children) x-data="{ open: null }" @endif>
                    @if ($children)
                        <button type="button" class="menu-link capel-submenu-toggle"
                            x-on:click="open = !(open ?? ({{ $active ? 'true' : 'false' }} || Boolean(query.trim())))"
                            x-bind:aria-expanded="(open ?? ({{ $active ? 'true' : 'false' }} || Boolean(query.trim()))) ? 'true' : 'false'">
                            <x-icon :name="$icon" :size="20" class="menu-icon me-3" style="stroke-width:2" />
                            <div>{{ $text }}</div>
                            <x-icon name="ChevronDown" :size="16" class="capel-submenu-chevron" />
                        </button>
                        <ul class="capel-submenu" x-show="open ?? ({{ $active ? 'true' : 'false' }} || Boolean(query.trim()))" @if (! $active) x-cloak @endif>
                            @foreach ($children as [$childLabel, $childHref, $childActive])
                                <li>
                                    <a wire:navigate.hover href="{{ $childHref }}" @class(['capel-submenu-link', 'is-active' => $childActive]) @if ($childActive) aria-current="page" @endif>{{ __($childLabel) }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <a wire:navigate.hover href="{{ $href }}" @if ($active) aria-current="page" @endif class="menu-link text-decoration-none">
                            <x-icon :name="$icon" :size="20" class="menu-icon me-3" style="stroke-width:2" />
                            <div>{{ $text }}</div>
                        </a>
                    @endif
                </li>
            @endforeach
        @endforeach

        <li class="w-100 d-flex flex-column align-items-center justify-content-center text-center py-5 px-3"
            x-show.important="{{ \Illuminate\Support\Js::from($sections->map(fn ($section) => __($section[0]))->values()) }}.every((text) => !heading(text)) && {{ \Illuminate\Support\Js::from($sections->flatMap(fn ($section) => [...collect($section[1])->flatMap(fn ($item) => array_map(fn ($label) => __($label), [$item[0], ...array_column($item[5] ?? [], 0)]))])->values()) }}.every((text) => !matches(text))"
            x-cloak>
            <div class="d-flex align-items-center justify-content-center rounded-circle mb-3" style="width:44px;height:44px;background-color:#f8fafc;border:1px solid #e2e8f0;color:#94a3b8">
                <x-icon name="Search" :size="18" :stroke-width="2.2" />
            </div>
            <p class="mb-1 fw-semibold text-heading" style="font-size:13px">{{ __('No matches for') }} "<span x-text="query"></span>"</p>
            <p class="text-muted small mb-3" style="font-size:11.5px;max-width:190px">{{ __('Try searching with another keyword') }}</p>
            <button type="button" class="btn btn-sm btn-label-primary d-inline-flex align-items-center gap-1.5 py-1 px-3" style="font-size:12px;border-radius:6px" x-on:click="query = ''">
                <x-icon name="RotateCcw" :size="12" />
                <span>{{ __('Clear search') }}</span>
            </button>
        </li>
    </ul>
</aside>
