@props(['home' => '/business/login'])
<div class="authentication-wrapper authentication-basic capel-login-layout">
    <div class="authentication-inner capel-login-inner">
        <div class="card capel-login-card p-sm-7 p-2">
            <div class="d-flex justify-content-end pe-3 pt-3">
                <livewire:language-switcher />
            </div>

            <div class="app-brand justify-content-center mt-5 mb-3">
                <a wire:navigate.hover href="{{ $home }}" class="app-brand-link text-decoration-none">
                    <img src="{{ \App\Models\SiteLogo::activeUrl() }}" alt="Capel Logo" onerror="this.onerror = null; this.src = '{{ config('capel.default_logo') }}'" style="height:46px;max-width:215px;width:auto;object-fit:contain" />
                </a>
            </div>

            <div class="card-body mt-1">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
