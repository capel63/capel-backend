<div class="bulk-status-bar" x-data x-cloak x-show.important="$wire.selected.length" role="region" aria-label="{{ __('Selected') }}">
    <span class="bulk-status-selected">
        <span class="bulk-status-count" x-text="$wire.selected.length"></span>
        <span class="bulk-status-label">{{ __('Selected') }}</span>
        <button type="button" class="bulk-status-clear" x-on:click="$wire.selected = []" title="{{ __('Clear selection') }}" aria-label="{{ __('Clear selection') }}"><x-icon name="X" :size="14" /></button>
    </span>
    <button type="button" class="bulk-status-btn is-active" wire:click="askBulk(true)" data-confirm="askBulk:1" x-bind:data-confirm-name="$wire.selected.length"><x-icon name="CheckCircle2" :size="15" />{{ __('Mark Active') }}</button>
    <button type="button" class="bulk-status-btn is-inactive" wire:click="askBulk(false)" data-confirm="askBulk:0" x-bind:data-confirm-name="$wire.selected.length"><x-icon name="XCircle" :size="15" />{{ __('Mark Inactive') }}</button>
</div>
