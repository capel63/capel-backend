<section id="features" class="capel-section-tint">
    <div class="capel-container">
        <div class="capel-features-top">
            <div style="max-width:36rem">
                <span class="capel-kicker">{{ __('Platform Capabilities') }}</span>
                <h2 class="capel-section-title">{{ __('What you can do with Capel') }}</h2>
                <p class="capel-section-subtitle">
                    {{ __('Built for both sides of Indian commerce—seamless catalog control for businesses and instant product discovery for buyers.') }}
                </p>
            </div>

            <div class="capel-tablist" role="tablist">
                <button type="button" role="tab" aria-selected="{{ $tab === 'sellers' ? 'true' : 'false' }}" wire:click="show('sellers')" @class(['capel-tab-btn', 'active' => $tab === 'sellers'])>
                    {{ __('For Sellers') }} <span class="capel-tab-hint">{{ __('(Business Portal)') }}</span>
                </button>
                <button type="button" role="tab" aria-selected="{{ $tab === 'buyers' ? 'true' : 'false' }}" wire:click="show('buyers')" @class(['capel-tab-btn', 'active' => $tab === 'buyers'])>
                    {{ __('For Buyers') }} <span class="capel-tab-hint">{{ __('(Mobile App)') }}</span>
                </button>
            </div>
        </div>

        <div class="capel-features-grid" wire:key="features-{{ $tab }}">
            @foreach ($cards as $card)
                <div class="capel-feature-card" wire:key="{{ $tab }}-{{ $loop->index }}">
                    <div class="capel-icon-box {{ $card['tone'] }}">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $card['icon'] }}"></path>
                        </svg>
                    </div>
                    <h3>{{ __($card['title']) }}</h3>
                    <p>{{ __($card['description']) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
