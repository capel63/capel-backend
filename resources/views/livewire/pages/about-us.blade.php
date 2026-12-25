<div id="top" class="capel-landing capel-about">
    <x-catalog-header />

    <main>
        <x-page-hero
            :badge="__('About Capel')"
            :title="__('Bringing local businesses')"
            :highlight="__('closer to their customers.')"
            :subtitle="__('Capel is a product discovery and catalog platform by Capel Infosys. Sellers showcase their products online, and buyers contact them directly.')"
        >
            <x-slot:visual>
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
            </x-slot:visual>

            <div class="capel-hero-ctas">
                <a href="{{ config('capel.play_store_url') }}" target="_blank" rel="noopener noreferrer" class="capel-cta-primary">
                    <x-play-store-icon :size="20" />
                    {{ __('Download on Google Play') }}
                </a>
                <a wire:navigate href="/business/register" class="capel-cta-secondary">
                    {{ __('Register your business') }}
                    <x-icon name="ChevronRight" :size="16" />
                </a>
            </div>
            <div class="capel-hero-stats">
                <div>
                    <div class="capel-stat-value">50+</div>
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
        </x-page-hero>

        <section class="capel-section-tint">
            <div class="capel-container capel-about-split">
                <img class="capel-about-art" src="/assets/img/about/business.svg" alt="{{ __('A local shop with its owner') }}" width="560" height="440" loading="lazy" />
                <div>
                    <span class="capel-kicker">{{ __('Our Story') }}</span>
                    <h2 class="capel-section-title">{{ __('Why we built Capel') }}</h2>
                    <p class="capel-section-subtitle">{{ __('Many good local businesses have great products but no simple way to show them online. Building a website or running an online store takes time and money.') }}</p>
                    <p class="capel-section-subtitle">{{ __('Capel gives them a ready digital catalog. They keep their own customers, their own prices and their own way of doing business.') }}</p>
                    <div class="capel-about-goals">
                        @foreach ($goals as $goal)
                            <div class="capel-about-goal">
                                <span class="capel-icon-box {{ $goal['tone'] }}"><x-icon :name="$goal['icon']" :size="22" /></span>
                                <div>
                                    <h3>{{ __($goal['title']) }}</h3>
                                    <p>{{ __($goal['text']) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="capel-section-white">
            <div class="capel-container">
                <div class="capel-center-head">
                    <span class="capel-kicker">{{ __('Three Simple Steps') }}</span>
                    <h2 class="capel-section-title">{{ __('How Capel works') }}</h2>
                </div>
                <div class="capel-biz-grid">
                    @foreach ($steps as $step)
                        <div class="capel-biz-card">
                            <span class="capel-about-step-number" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <div class="capel-icon-box {{ $step['tone'] }}"><x-icon :name="$step['icon']" :size="24" /></div>
                                <h3>{{ __($step['title']) }}</h3>
                                <p>{{ __($step['text']) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="capel-section-tint">
            <div class="capel-container">
                <div class="capel-center-head">
                    <span class="capel-kicker">{{ __('Our Values') }}</span>
                    <h2 class="capel-section-title">{{ __('What we stand for') }}</h2>
                </div>
                <div class="capel-features-grid">
                    @foreach ($values as $value)
                        <div class="capel-feature-card">
                            <div class="capel-icon-box {{ $value['tone'] }}"><x-icon :name="$value['icon']" :size="24" /></div>
                            <h3>{{ __($value['title']) }}</h3>
                            <p>{{ __($value['text']) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="capel-section-white">
            <div class="capel-container">
                <div class="capel-about-contact">
                    <div>
                        <h2>{{ __('Have a question?') }}</h2>
                        <p>{{ __('We are happy to help buyers and businesses.') }}</p>
                    </div>
                    <div class="capel-about-actions">
                        <a href="mailto:info@capelinfosys.com" translate="no"><x-icon name="Mail" :size="17" /> info@capelinfosys.com</a>
                        <a href="tel:+919067678300" translate="no"><x-icon name="Phone" :size="17" /> +91 90676 78300</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <x-catalog-footer />
</div>
