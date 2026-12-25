@props(['field', 'sort', 'direction'])
@if ($sort !== $field)
    <x-icon name="ArrowUpDown" :size="11" class="text-muted opacity-50" />
@elseif ($direction === 'asc')
    <x-icon name="ArrowUp" :size="13" class="text-primary" />
@else
    <x-icon name="ArrowDown" :size="13" class="text-primary" />
@endif
