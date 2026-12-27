@props(['title', 'confirm', 'cancel' => null, 'confirmLabel' => 'Yes, Delete', 'confirmClass' => 'swal2-custom-confirm-btn', 'iconColor' => '#ef4444', 'confirmIcon' => 'trash', 'cancelLabel' => 'Cancel', 'preview' => ''])
@if ($preview !== '')<template data-confirm-preview="{{ $preview }}">@endif
<div class="swal2-container swal2-center swal2-backdrop-show swal2-custom-container" style="overflow-y:auto" x-data x-on:keydown.escape.window="@if ($cancel) $wire.{{ $cancel }} @else $wire.{{ $confirm }} @endif" x-on:click.self="@if ($cancel) $wire.{{ $cancel }} @endif">
    <div class="swal2-popup swal2-modal swal2-icon-warning swal2-show swal2-custom-popup" role="dialog" aria-modal="true" style="display:grid">
        <div class="swal2-icon swal2-warning swal2-icon-show" style="display:flex;border-color:{{ $iconColor }};color:{{ $iconColor }}">
            <div class="swal2-icon-content">!</div>
        </div>
        <h2 class="swal2-title swal2-custom-title" style="display:block">{{ $title }}</h2>
        <div class="swal2-html-container" style="display:block">{{ $slot }}</div>
        <div class="swal2-actions swal2-custom-actions" style="display:flex">
            @if ($cancel)
                <button type="button" class="swal2-cancel swal2-custom-cancel-btn" style="display:inline-block" wire:click="{{ $cancel }}" x-init="$el.focus()">
                    <span style="display:inline-flex;align-items:center;gap:6px"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg> {{ __($cancelLabel) }}</span>
                </button>
            @endif
            <button type="button" class="swal2-confirm {{ $confirmClass }}" style="display:inline-block" wire:click="{{ $confirm }}" wire:loading.attr="disabled" @if (! $cancel) x-init="$el.focus()" @endif>
                <span style="display:inline-flex;align-items:center;gap:6px">
                    <span wire:loading wire:target="{{ \Illuminate\Support\Str::before($confirm, '(') }}" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span wire:loading.remove wire:target="{{ \Illuminate\Support\Str::before($confirm, '(') }}"><span style="display:inline-flex">
                    @if ($confirmIcon === 'trash')
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                    @elseif ($confirmIcon === 'ban')
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                    @elseif ($confirmIcon === 'check-circle')
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    @elseif ($confirmIcon === 'x-circle')
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    @elseif ($confirmIcon === 'download')
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    @elseif ($confirmIcon === 'send')
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    @elseif ($confirmIcon === 'refresh')
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 21h5v-5"/></svg>
                    @else
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    @endif
                    </span></span>
                    {{ __($confirmLabel) }}
                </span>
            </button>
        </div>
    </div>
</div>
@if ($preview !== '')</template>@endif
