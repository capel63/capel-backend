@props(['page', 'totalPages', 'total', 'perPage', 'filtered' => false])
@php
    $start = $total === 0 ? 0 : ($page - 1) * $perPage + 1;
    $end = min($page * $perPage, $total);
    $items = match (true) {
        $totalPages <= 7 => range(1, max(1, $totalPages)),
        $page <= 4 => [1, 2, 3, 4, 5, '…', $totalPages],
        $page >= $totalPages - 3 => [1, '…', $totalPages - 4, $totalPages - 3, $totalPages - 2, $totalPages - 1, $totalPages],
        default => [1, '…', $page - 1, $page, $page + 1, '…', $totalPages],
    };
    $number = fn ($value) => number_format($value);
@endphp
<div class="modern-datatable-footer d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 px-3 px-sm-4 py-3" style="border-top:1px solid #f1f5f9;background-color:#ffffff;border-bottom-left-radius:14px;border-bottom-right-radius:14px">
    <div class="text-muted small text-center text-md-start">
        @if ($total > 0)
            {{ __('Showing') }} <strong class="text-heading">{{ $number($start) }}</strong> {{ __('to') }}
            <strong class="text-heading">{{ $number($end) }}</strong> {{ __('of') }}
            <strong class="text-heading">{{ $number($total) }}</strong> {{ __('entries') }}{{ $filtered ? ' '.__('(filtered)') : '' }}
        @else
            {{ __('Showing 0 entries') }}
        @endif
    </div>

    @if ($totalPages > 1)
        <div class="d-flex align-items-center gap-1 justify-content-center flex-wrap">
            <div class="modern-pagination-container">
                <button type="button" class="modern-pagination-btn" @disabled($page <= 1) wire:click="gotoPage(1)" aria-label="{{ __('First page') }}" title="{{ __('First page') }}"><x-icon name="ChevronsLeft" :size="15" /></button>
                <button type="button" class="modern-pagination-btn" @disabled($page <= 1) wire:click="gotoPage({{ max(1, $page - 1) }})" aria-label="{{ __('Previous page') }}" title="{{ __('Previous page') }}"><x-icon name="ChevronLeft" :size="15" /></button>
                @foreach ($items as $item)
                    @if ($item === '…')
                        <span class="modern-pagination-ellipsis">…</span>
                    @else
                        <button type="button" @class(['modern-pagination-btn', 'active' => $page === $item]) wire:click="gotoPage({{ $item }})" @if ($page === $item) aria-current="page" @endif>{{ $item }}</button>
                    @endif
                @endforeach
                <button type="button" class="modern-pagination-btn" @disabled($page >= $totalPages) wire:click="gotoPage({{ min($totalPages, $page + 1) }})" aria-label="{{ __('Next page') }}" title="{{ __('Next page') }}"><x-icon name="ChevronRight" :size="15" /></button>
                <button type="button" class="modern-pagination-btn" @disabled($page >= $totalPages) wire:click="gotoPage({{ $totalPages }})" aria-label="{{ __('Last page') }}" title="{{ __('Last page') }}"><x-icon name="ChevronsRight" :size="15" /></button>
            </div>
            @if ($totalPages > 3)
                <div class="modern-pagination-jump d-none d-sm-inline-flex align-items-center">
                    <span>{{ __('Go to:') }}</span>
                    <input type="number" min="1" max="{{ $totalPages }}" value="{{ $page }}" wire:key="jump-{{ $page }}" class="modern-pagination-jump-input"
                        x-data x-on:keydown.enter.prevent="const value = parseInt($el.value, 10); if (value >= 1 && value <= {{ $totalPages }}) $wire.gotoPage(value)"
                        x-on:blur="const value = parseInt($el.value, 10); if (value >= 1 && value <= {{ $totalPages }} && value !== {{ $page }}) $wire.gotoPage(value)"
                        title="{{ __('Enter page 1 - :pages', ['pages' => $totalPages]) }}" aria-label="{{ __('Jump to page number') }}" />
                    <span>/ {{ $number($totalPages) }}</span>
                </div>
            @endif
        </div>
    @endif
</div>
