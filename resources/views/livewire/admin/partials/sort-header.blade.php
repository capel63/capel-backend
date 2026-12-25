@php
    $active = $sort === $field;
    $icon = $active ? ($direction === 'asc' ? 'ArrowUp' : 'ArrowDown') : 'ArrowUpDown';
@endphp
<th scope="col" class="sortable" @isset($width) style="width:{{ $width }}px" @endisset @if ($active) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <button type="button" class="d-inline-flex gap-1 align-items-center p-0 border-0 bg-transparent text-reset text-uppercase fw-semibold" style="font:inherit" wire:click="sortBy('{{ $field }}')">
        {{ __($label) }} <x-icon :name="$icon" :size="$active ? 13 : 11" :class="$active ? 'text-primary' : 'text-muted opacity-50'" aria-hidden="true" />
    </button>
</th>
