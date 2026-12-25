<div id="top" class="capel-landing capel-contact">
    <x-catalog-header />

    <main>
        <x-page-hero
            :badge="__('Contact Us')"
            :title="__('We would love')"
            :highlight="__('to hear from you.')"
            :subtitle="__('Questions about listing your business or finding products? Reach out to our team.')"
        >
            <x-slot:visual>
                <div class="capel-art">
                    <img class="capel-art-image" src="/assets/img/about/connect.svg" alt="{{ __('A buyer and a seller talking') }}" width="560" height="440" />
                    <span class="capel-art-chip is-top"><x-icon name="Mail" :size="16" /> {{ __('Email') }}</span>
                    <span class="capel-art-chip is-bottom"><x-icon name="Phone" :size="16" /> {{ __('Phone') }}</span>
                </div>
            </x-slot:visual>
        </x-page-hero>

        <section class="capel-contact-body">
            <div class="capel-container">
                <div class="capel-contact-cards">
                    <a href="mailto:info@capelinfosys.com" class="capel-contact-card is-blue">
                        <span class="capel-contact-icon"><x-icon name="Mail" :size="24" /></span>
                        <div class="capel-contact-text">
                            <h2>{{ __('Email') }}</h2>
                            <strong translate="no">info@<wbr />capelinfosys.com</strong>
                            <span class="capel-contact-meta">{{ __('Send an email') }}</span>
                        </div>
                        <span class="capel-contact-go" aria-hidden="true"><x-icon name="ArrowUpRight" :size="18" /></span>
                    </a>
                    <a href="tel:+919067678300" class="capel-contact-card is-green">
                        <span class="capel-contact-icon"><x-icon name="Phone" :size="24" /></span>
                        <div class="capel-contact-text">
                            <h2>{{ __('Phone') }}</h2>
                            <strong translate="no">+91 90676 78300</strong>
                            <span class="capel-contact-meta">{{ __('Call now') }}</span>
                        </div>
                        <span class="capel-contact-go" aria-hidden="true"><x-icon name="ArrowUpRight" :size="18" /></span>
                    </a>
                    <div class="capel-contact-card is-amber">
                        <span class="capel-contact-icon"><x-icon name="Clock" :size="24" /></span>
                        <div class="capel-contact-text">
                            <h2>{{ __('Working Hours') }}</h2>
                            <strong>{{ __('Monday to Saturday') }}</strong>
                            <span class="capel-contact-meta">{{ __('10:00 AM – 6:30 PM IST') }}</span>
                        </div>
                    </div>
                </div>

                <div class="capel-contact-panel">
                    <aside class="capel-contact-aside">
                        <h2>{{ __('Get in touch') }}</h2>
                        <p>{{ __('Choose the way that suits you best.') }}</p>
                        <ul>
                            <li><x-icon name="CheckCircle2" :size="17" /> {{ __('Help with business registration') }}</li>
                            <li><x-icon name="CheckCircle2" :size="17" /> {{ __('Help with your product catalog') }}</li>
                            <li><x-icon name="CheckCircle2" :size="17" /> {{ __('Report a fake or misleading listing') }}</li>
                        </ul>
                        <img src="/assets/img/about/support.svg" alt="{{ __('A support team member wearing a headset') }}" width="480" height="385" loading="lazy" />
                    </aside>

                    <livewire:contact-form />
                </div>

                <p class="capel-contact-faq">
                    {{ __('Looking for quick answers?') }} <a href="/#faq">{{ __('Read our FAQs') }}</a>
                </p>
            </div>
        </section>
    </main>

    <x-catalog-footer />
</div>
