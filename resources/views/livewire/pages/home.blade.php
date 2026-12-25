@php($businessLogin = '/business/login')
<div id="top" class="capel-landing">
    <x-catalog-header landing />

    <main>
        <section class="capel-hero">
            <div class="capel-container">
                <div class="capel-hero-grid">
                    <div class="capel-hero-copy">
                        <div class="capel-hero-badge">
                            <span class="capel-pulse-dot"></span>
                            {{ __('Play Store App & Merchant Portal') }}
                        </div>

                        <h1 class="capel-hero-title">
                            {{ __('Your business catalog,') }} <span>{{ __('connected directly to buyers.') }}</span>
                        </h1>

                        <p class="capel-hero-lead">
                            {{ __('Manage your products, variations, and pricing in one Merchant Portal—while buyers discover your catalog on the Capel mobile app and connect with you instantly via') }}
                            <strong>{{ __('Call') }}</strong> {{ __('or') }}
                            <strong>WhatsApp</strong>.
                        </p>

                        <div class="capel-hero-ctas">
                            <a href="{{ config('capel.play_store_url') }}" target="_blank" rel="noopener noreferrer" class="capel-cta-primary">
                                <x-play-store-icon :size="20" />
                                {{ __('Download on Google Play') }}
                            </a>
                            <a wire:navigate href="{{ $businessLogin }}" class="capel-cta-secondary">
                                {{ __('Business Login') }}
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color:#94a3b8">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </a>
                        </div>

                        <div class="capel-hero-stats">
                            <div>
                                <div
                                    class="capel-stat-value"
                                    aria-label="50+"
                                    x-data="{ value: 50 }"
                                    x-init="if (!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) { const start = performance.now(); const tick = (now) => { const progress = Math.min((now - start) / 3000, 1); value = Math.round(50 * (1 - Math.pow(1 - progress, 3))); if (progress < 1) requestAnimationFrame(tick); }; value = 0; requestAnimationFrame(tick); }"
                                    x-text="value + '+'"
                                >50+</div>
                                <div class="capel-stat-label">{{ __('Categories') }}</div>
                            </div>
                            <div>
                                <div class="capel-stat-value is-blue">0%</div>
                                <div class="capel-stat-label">{{ __('Order Commission') }}</div>
                            </div>
                            <div>
                                <div class="capel-stat-value">{{ __('Direct') }}</div>
                                <div class="capel-stat-label">{{ __('Call & WhatsApp') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="capel-hero-visual">
                        <div class="capel-visual-glow"></div>

                        <div class="capel-mockup-wrap">
                            <div class="capel-phone-frame">
                                <div class="capel-phone-screen capel-app-preview">
                                    <img class="capel-app-preview-scroll" src="/assets/img/capel-app-home-screen.webp" alt="{{ __('Capel app home screen with categories, offers and best offer products') }}" width="428" height="2372" decoding="async" />
                                    <img class="capel-app-preview-statusbar" src="/assets/img/capel-app-home-statusbar.webp" alt="" aria-hidden="true" width="428" height="40" />
                                    <img class="capel-app-preview-navbar" src="/assets/img/capel-app-home-navbar.webp" alt="" aria-hidden="true" width="428" height="122" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <livewire:home.feature-tabs />

        <livewire:home.category-showcase />

        <section id="businesses" class="capel-section-tint">
            <div class="capel-container">
                <div style="max-width:42rem;margin-bottom:3rem">
                    <span class="capel-kicker">{{ __('Built for Indian Commerce') }}</span>
                    <h2 class="capel-section-title">{{ __('How businesses use Capel') }}</h2>
                    <p class="capel-section-subtitle">
                        {{ __('Whether you sell single pieces or bulk cartons, Capel adapts to your catalog structure and connects you directly to buyers.') }}
                    </p>
                </div>

                <div class="capel-biz-grid">
                    @foreach ($businessSegments as $segment)
                        <div class="capel-biz-card">
                            <div>
                                <div class="capel-icon-box {{ $segment['tone'] }}" style="border-radius:1rem">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $segment['icon'] }}"></path>
                                    </svg>
                                </div>
                                <h3>{{ __($segment['title']) }}</h3>
                                <p>{{ __($segment['description']) }}</p>
                            </div>
                            <div class="capel-biz-tags">
                                @foreach ($segment['tags'] as $tag)
                                    <span class="capel-biz-tag">{{ __($tag) }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <livewire:home.faq-list />

        <section class="capel-banner-section">
            <div class="capel-container">
                <div class="capel-banner-card">
                    <div class="capel-banner-glow"></div>
                    <div class="capel-banner-inner">
                        <div class="capel-banner-top">
                            <div>
                                <span class="capel-banner-kicker">{{ __('Launch in Minutes') }}</span>
                                <h2 class="capel-banner-title">{{ __('Getting started with Capel') }}</h2>
                            </div>
                            <a wire:navigate href="{{ $businessLogin }}" class="capel-banner-cta">{{ __('Register Your Business') }}</a>
                        </div>

                        <div class="capel-steps-grid">
                            @foreach ($gettingStartedSteps as $step)
                                <div>
                                    <div class="capel-step-heading">{{ __($step['title']) }}</div>
                                    <p class="capel-step-desc">{{ __($step['description']) }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <x-catalog-footer />
</div>
