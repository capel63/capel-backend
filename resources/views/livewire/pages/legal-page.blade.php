<div class="capel-policy-page">
    <x-catalog-header />

    <x-page-hero :badge="__('Capel Legal & Compliance')" :highlight="__($copy['heading'])" :subtitle="__($copy['subtitle'])">
        <x-slot:visual>
            <div class="capel-art">
                <div class="capel-art-card" aria-hidden="true">
                    <span class="capel-art-icon"><x-icon :name="$copy['icon']" :size="38" /></span>
                    <div class="capel-art-line"></div>
                    <div class="capel-art-line"></div>
                    <div class="capel-art-line"></div>
                    <div class="capel-art-line"></div>
                </div>
                <span class="capel-art-chip is-top"><x-icon name="CheckCircle2" :size="16" /> {{ __($copy['topChip']) }}</span>
                <span class="capel-art-chip is-bottom"><x-icon name="CheckCircle2" :size="16" /> {{ __($copy['bottomChip']) }}</span>
            </div>
        </x-slot:visual>
    </x-page-hero>

    <main class="capel-policy-container">
        <div class="capel-policy-card">
            <div class="capel-policy-card-header">
                <div>
                    <div class="capel-policy-card-title">{{ __($copy['cardTitle']) }}</div>
                    <div class="capel-policy-card-sub">{{ __($copy['cardSubtitle']) }}</div>
                </div>
                @if ($updatedAt)
                    <div class="capel-policy-revised-tag">{{ __('Last Revised:') }} {{ $updatedAt }}</div>
                @endif
            </div>

            <div class="capel-policy-card-body">
                @if (trim($content) !== '')
                    <div class="capel-policy-document" lang="{{ $contentLanguage }}">{!! $content !!}</div>
                @else
                    <div class="capel-policy-state">
                        <div class="capel-policy-pending-icon">
                            <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <h2 class="capel-policy-pending-title">{{ __($copy['pendingTitle']) }}</h2>
                        <p class="capel-policy-pending-desc">
                            {{ __('This document is currently being updated by the administrator. Please check back shortly or contact support for any questions.') }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </main>

    <x-catalog-footer :active-policy="$page" />
</div>
