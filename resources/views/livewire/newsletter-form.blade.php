<form wire:submit="subscribe" novalidate x-data="{ typing: false }" x-on:input="typing = true" x-on:submit="typing = false">
    <div class="capel-subscribe-box">
        <x-icon name="Mail" :size="18" aria-hidden="true" />
        <input type="email" wire:model="email" placeholder="{{ __('Enter your email') }}" aria-label="{{ __('Email Address') }}" @if ($note && $failed) aria-invalid="true" @endif autocomplete="email" maxlength="150" />
        <button type="submit">
            <span wire:loading wire:target="subscribe" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            <x-icon name="Send" :size="16" wire:loading.remove wire:target="subscribe" />
            <span wire:loading.remove wire:target="subscribe">{{ __('Subscribe') }}</span>
            <span wire:loading wire:target="subscribe">{{ __('Sending...') }}</span>
        </button>
    </div>
    @if ($note)
        <p @class(['capel-subscribe-note', 'is-error' => $failed]) role="status" x-show="!typing">{{ __($note) }}</p>
    @endif
</form>
