@props(['activePolicy' => null])
<footer class="capel-footer capel-footer-large">
    <div class="capel-container">
        <div class="capel-subscribe">
            <span class="capel-subscribe-icon" aria-hidden="true"><x-icon name="BellRing" :size="28" /></span>
            <div class="capel-subscribe-text">
                <h3>{{ __('Stay updated with Capel') }}</h3>
                <p>{{ __('Get news about new features and offers in your inbox.') }}</p>
                <ul class="capel-subscribe-tags">
                    <li><x-icon name="Sparkles" :size="14" /> {{ __('New features') }}</li>
                    <li><x-icon name="Tag" :size="14" /> {{ __('Offers') }}</li>
                    <li><x-icon name="Store" :size="14" /> {{ __('Business tips') }}</li>
                </ul>
            </div>
            <livewire:newsletter-form />
        </div>

        <div class="capel-footer-grid">
            <div class="capel-footer-about">
                <a href="{{ $activePolicy ? '/#top' : '#top' }}" class="capel-footer-brand"><x-capel-logo /></a>
                <p>{{ __('Capel is a product discovery and catalog platform that connects local businesses directly with buyers.') }}</p>
                <a href="{{ config('capel.play_store_url') }}" target="_blank" rel="noopener noreferrer" class="capel-footer-store">
                    <x-play-store-icon /> {{ __('Get on Play Store') }}
                </a>
            </div>

            <nav aria-label="{{ __('Explore') }}">
                <h4>{{ __('Explore') }}</h4>
                <a href="/#features">{{ __('Features') }}</a>
                <a href="/#categories">{{ __('Categories') }}</a>
                <a href="/#businesses">{{ __('For Businesses') }}</a>
                <a href="/#faq">{{ __('FAQ') }}</a>
            </nav>

            <nav aria-label="{{ __('Company') }}">
                <h4>{{ __('Company') }}</h4>
                <a wire:navigate.hover href="/about-us">{{ __('About Us') }}</a>
                <a wire:navigate.hover href="/contact-us">{{ __('Contact Us') }}</a>
                <a wire:navigate.hover href="/business/login">{{ __('Business Login') }}</a>
                <a wire:navigate.hover href="/privacy-policy" @if ($activePolicy === 'privacy') aria-current="page" @endif>{{ __('Privacy Policy') }}</a>
                <a wire:navigate.hover href="/terms-and-conditions" @if ($activePolicy === 'terms') aria-current="page" @endif>{{ __('Terms & Conditions') }}</a>
            </nav>

            <div>
                <h4>{{ __('Get in touch') }}</h4>
                <a href="mailto:info@capelinfosys.com" translate="no"><x-icon name="Mail" :size="16" /> info@capelinfosys.com</a>
                <a href="tel:+919067678300" translate="no"><x-icon name="Phone" :size="16" /> +91 90676 78300</a>
                <span><x-icon name="Clock" :size="16" /> {{ __('Monday to Saturday') }}</span>
            </div>
        </div>

        <p class="capel-footer-bottom">
            &copy; {{ now('Asia/Kolkata')->year }} <strong>Capel</strong>{{ __('. All Rights Reserved | Developed by') }} <strong>Capel Infosys</strong>
        </p>
    </div>
</footer>
