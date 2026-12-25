<div class="password-field-actions" x-data="{ copied: false }">
    <button type="button" class="password-field-action-btn generate-btn" wire:click="{{ $generate }}" x-on:mousedown.prevent title="{{ __('Generate 10-character strong password') }}" aria-label="{{ __('Generate 10-character strong password') }}">
        <x-icon name="Sparkles" :size="15" />
    </button>
    @if ($value !== '')
        <button type="button" class="password-field-action-btn" x-bind:class="{ 'copied-btn': copied }" x-on:mousedown.prevent
            x-on:click="navigator.clipboard.writeText($el.closest('.form-floating').querySelector('input').value).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => {})"
            x-bind:title="copied ? @js(__('Copied!')) : @js(__('Copy password'))" x-bind:aria-label="copied ? @js(__('Copied')) : @js(__('Copy password'))">
            <span x-show="copied" x-cloak><x-icon name="Check" :size="14" /></span>
            <span x-show="!copied"><x-icon name="Copy" :size="14" /></span>
        </button>
    @endif
    <button type="button" class="password-field-action-btn" x-on:click="show = !show" x-on:mousedown.prevent x-bind:title="show ? @js(__('Hide password')) : @js(__('Show password'))" x-bind:aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))">
        <span x-show="show" x-cloak><x-icon name="EyeOff" :size="16" /></span>
        <span x-show="!show"><x-icon name="Eye" :size="16" /></span>
    </button>
</div>
