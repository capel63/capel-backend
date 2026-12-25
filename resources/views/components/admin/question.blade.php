@props(['title' => 'Are you sure?', 'confirm', 'cancel', 'confirmLabel', 'confirmColor' => '#16a34a'])
<div class="swal2-container swal2-center swal2-backdrop-show" style="overflow-y:auto" x-data x-on:keydown.escape.window="$wire.{{ $cancel }}" x-on:click.self="$wire.{{ $cancel }}">
    <div class="swal2-popup swal2-modal swal2-icon-question swal2-show" role="dialog" aria-modal="true" style="display:grid">
        <div class="swal2-icon swal2-question swal2-icon-show" style="display:flex"><div class="swal2-icon-content">?</div></div>
        <h2 class="swal2-title" style="display:block">{{ __($title) }}</h2>
        <div class="swal2-html-container" style="display:block">{{ $slot }}</div>
        <div class="swal2-actions" style="display:flex">
            <button type="button" class="swal2-confirm swal2-styled" style="display:inline-block;background-color:{{ $confirmColor }}" wire:click="{{ $confirm }}" wire:loading.attr="disabled" x-init="$el.focus()">{{ $confirmLabel }}</button>
            <button type="button" class="swal2-cancel swal2-styled" style="display:inline-block;background-color:#6b7280" wire:click="{{ $cancel }}">{{ __('Cancel') }}</button>
        </div>
    </div>
</div>
