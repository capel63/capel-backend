@props(['landing' => false])
@php
    $sections = ['features' => 'Features', 'categories' => 'Categories', 'businesses' => 'For Businesses', 'faq' => 'FAQ'];
    $pages = ['/about-us' => 'About Us', '/contact-us' => 'Contact Us'];
    $path = '/'.trim(request()->path(), '/');
    $businessLogin = '/business/login';
@endphp
<header
    class="capel-header"
    x-data="{
        mobileMenuOpen: false,
        activeSection: null,
        spy() {
            const line = window.innerHeight / 3;
            const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
            let current = null;
            for (const id of ['features', 'categories', 'businesses', 'faq']) {
                const top = document.getElementById(id)?.getBoundingClientRect().top;
                if (top !== undefined && (top <= line || (atBottom && top < window.innerHeight))) current = id;
            }
            this.activeSection = current;
        }
    }"
    @if ($landing)
        x-init="spy()"
        x-on:scroll.window.passive.throttle.50ms="spy()"
        x-on:resize.window.throttle.50ms="spy()"
    @endif
>
    <div class="capel-container">
        <div class="capel-header-inner">
            <a href="{{ $landing ? '#top' : '/' }}" class="capel-brand">
                <x-capel-logo />
            </a>
            <nav class="capel-nav-links" aria-label="Primary">
                @foreach ($sections as $id => $label)
                    @if ($landing)
                        <a href="#{{ $id }}" x-bind:class="{ 'is-active': activeSection === '{{ $id }}' }" x-bind:aria-current="activeSection === '{{ $id }}' ? 'location' : null">{{ __($label) }}</a>
                    @else
                        <a href="/#{{ $id }}">{{ __($label) }}</a>
                    @endif
                @endforeach
                @foreach ($pages as $href => $label)
                    <a wire:navigate.hover href="{{ $href }}" @class(['is-active' => $path === $href]) @if ($path === $href) aria-current="page" @endif>{{ __($label) }}</a>
                @endforeach
            </nav>
            <div class="capel-header-right">
                <livewire:language-switcher />
                <div class="capel-header-actions">
                    <a wire:navigate.hover href="{{ $businessLogin }}" class="capel-btn-outline-blue">{{ __('Business Login') }}</a>
                    <a href="{{ config('capel.play_store_url') }}" target="_blank" rel="noopener noreferrer" class="capel-btn-solid-blue">
                        <x-play-store-icon /> {{ __('Get on Play Store') }}
                    </a>
                </div>
                <button type="button" aria-label="{{ __('Toggle Menu') }}" x-bind:aria-expanded="mobileMenuOpen ? 'true' : 'false'" x-on:click="mobileMenuOpen = !mobileMenuOpen" class="capel-mobile-toggle">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" x-bind:d="mobileMenuOpen ? 'M6 18L18 6M6 6l12 12' : 'M4 6h16M4 12h16M4 18h16'"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
    <div class="capel-mobile-menu" x-show="mobileMenuOpen" x-cloak>
        <nav class="capel-mobile-menu-links" aria-label="Primary">
            @foreach ($sections as $id => $label)
                @if ($landing)
                    <a href="#{{ $id }}" class="capel-mobile-link" x-bind:class="{ 'is-active': activeSection === '{{ $id }}' }" x-bind:aria-current="activeSection === '{{ $id }}' ? 'location' : null" x-on:click="mobileMenuOpen = false">{{ __($label) }}</a>
                @else
                    <a href="/#{{ $id }}" class="capel-mobile-link" x-on:click="mobileMenuOpen = false">{{ __($label) }}</a>
                @endif
            @endforeach
            @foreach ($pages as $href => $label)
                <a wire:navigate.hover href="{{ $href }}" @class(['capel-mobile-link', 'is-active' => $path === $href]) @if ($path === $href) aria-current="page" @endif x-on:click="mobileMenuOpen = false">{{ __($label) }}</a>
            @endforeach
            <div class="capel-mobile-actions">
                <a wire:navigate.hover href="{{ $businessLogin }}" x-on:click="mobileMenuOpen = false" class="capel-btn-outline-blue">{{ __('Business Login') }}</a>
                <a href="{{ config('capel.play_store_url') }}" target="_blank" rel="noopener noreferrer" x-on:click="mobileMenuOpen = false" class="capel-btn-solid-blue">{{ __('Get on Play Store') }}</a>
            </div>
        </nav>
    </div>
</header>
