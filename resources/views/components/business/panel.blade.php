@props(['adminBusinessId' => null])
@php
    $admin = $adminBusinessId !== null;
    $user = $admin ? auth('admin')->user() : auth('business')->user();
    $business = $admin ? \App\Models\Business::find($adminBusinessId) : $user->business;
    $base = ($admin ? '/admin' : '').'/businesses/'.$business->id;
@endphp
<div
    class="layout-wrapper layout-content-navbar"
    x-data="{ menuOpen: false }"
    x-bind:class="{ 'layout-menu-expanded': menuOpen }"
    x-effect="document.body.style.overflow = menuOpen ? 'hidden' : ''"
    x-on:resize.window="if (window.innerWidth >= 1200) menuOpen = false"
    @if ($admin) x-init="setTimeout(() => location.reload(), {{ max(0, ((int) session(\App\Services\Admin\SignIn::SESSION_EXPIRES_AT) - now()->getTimestamp()) * 1000 + 250) }})" @endif
    style="background-color:#f5f5f9;min-height:100vh"
>
    <div class="layout-container d-flex">
        @unless ($admin)
            <livewire:business.notice-popup />
        @endunless
        <x-business.sidebar :user="$user" :business="$business" :base="$base" :logout="$admin ? '/admin/logout' : '/business/logout'" />

        <div class="layout-page d-flex flex-column flex-grow-1" style="min-width:0">
            @if ($admin)
                <x-admin.navbar :user="$user" />
            @else
                <x-business.navbar :user="$user" />
            @endif

            <main class="content-wrapper flex-grow-1 app-main-content">
                <livewire:business.announcement />
                {{ $slot }}
            </main>

            <x-business.footer />
            <div class="content-backdrop fade"></div>
        </div>
    </div>

    <div class="layout-overlay layout-menu-toggle" x-bind:class="{ show: menuOpen }" x-on:click="menuOpen = false"></div>
</div>
