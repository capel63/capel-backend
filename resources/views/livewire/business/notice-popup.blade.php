<div wire:poll.60s>
    @if ($popup)
        <dialog class="notice-popup-dialog" aria-labelledby="notice-popup-title" wire:key="notice-{{ $popup['revision'] }}"
            x-data x-init="$el.showModal(); document.body.style.overflow = 'hidden'"
            x-on:cancel.prevent="document.body.style.overflow = ''; $wire.close()">
            <div class="notice-popup-header">
                <button type="button" autofocus class="notice-popup-close" aria-label="{{ __('Close notice') }}" x-on:click="document.body.style.overflow = ''" wire:click="close"><x-icon name="X" :size="19" /></button>
                <div class="notice-popup-heading">
                    <div class="notice-popup-icon"><x-icon name="Bell" :size="27" :stroke-width="1.8" aria-hidden="true" /></div>
                    <div class="notice-popup-eyebrow">{{ __('A NOTE FROM CAPEL') }}</div>
                    <h2 id="notice-popup-title">{{ $popup['title'] }}</h2>
                </div>
            </div>
            <div class="notice-popup-content rich-text-preview-content">{!! $popup['content'] !!}</div>
            @if ($popup['href'])
                <div class="notice-popup-footer">
                    <a class="notice-popup-action" href="{{ $popup['href'] }}" wire:click="close"><span>{{ $popup['button'] }}</span><x-icon name="ArrowUpRight" :size="20" aria-hidden="true" /></a>
                </div>
            @endif
        </dialog>
    @endif
</div>
