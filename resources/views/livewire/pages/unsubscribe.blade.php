<div id="top" class="capel-landing">
    <x-catalog-header />
    <main class="capel-section-tint">
        <div class="capel-container" style="max-width:560px">
            <div class="capel-feature-card text-center" style="padding:2.5rem 1.5rem">
                <div class="capel-icon-box tone-blue mx-auto"><x-icon name="MailX" :size="26" aria-hidden="true" /></div>
                <h1 class="capel-section-title" style="font-size:1.6rem">{{ __('Unsubscribe') }}</h1>
                @if ($state === 'ready')
                    <p class="capel-section-subtitle" translate="no">{{ $email }}</p>
                    <p class="capel-section-subtitle">{{ __('Do you want to stop receiving emails from Capel?') }}</p>
                    <button type="button" class="capel-cta-primary mt-3 mx-auto" wire:click="unsubscribe" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="unsubscribe">{{ __('Unsubscribe') }}</span>
                        <span wire:loading wire:target="unsubscribe">{{ __('Please wait...') }}</span>
                    </button>
                @else
                    <p class="capel-section-subtitle" role="status">{{ __($message) }}</p>
                @endif
            </div>
        </div>
    </main>
    <x-catalog-footer />
</div>
