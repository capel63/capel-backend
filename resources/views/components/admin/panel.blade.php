@props(['policyAudience' => null])
@php($user = auth('admin')->user())
<div
    class="layout-wrapper layout-content-navbar"
    x-data="{ menuOpen: false }"
    x-bind:class="{ 'layout-menu-expanded': menuOpen }"
    x-effect="document.body.style.overflow = menuOpen ? 'hidden' : ''"
    x-on:resize.window="if (window.innerWidth >= 1200) menuOpen = false"
    x-init="setTimeout(() => location.reload(), {{ max(0, ((int) session(\App\Services\Admin\SignIn::SESSION_EXPIRES_AT) - now()->getTimestamp()) * 1000 + 250) }})"
    style="background-color:#f5f5f9;min-height:100vh"
>
    <div class="layout-container d-flex">
        <x-admin.sidebar :user="$user" :policy-audience="$policyAudience" />

        <div class="layout-page d-flex flex-column flex-grow-1" style="min-width:0">
            <x-admin.navbar :user="$user" />

            <main class="content-wrapper flex-grow-1 app-main-content">
                {{ $slot }}
            </main>

            <x-business.footer />
            <div class="content-backdrop fade"></div>
        </div>
    </div>

    <div class="layout-overlay layout-menu-toggle" x-bind:class="{ show: menuOpen }" x-on:click="menuOpen = false"></div>
</div>
