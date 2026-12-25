@props(['perPage'])
<div class="dropdown d-inline-block flex-shrink-0 position-relative" x-data="{ open: false }" x-bind:class="{ show: open }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <button type="button" class="btn btn-sm d-inline-flex align-items-center justify-content-between page-size-dropdown-trigger" x-bind:class="{ show: open }" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="open = !open" title="{{ __('Rows per page') }}">
        <span>{{ $perPage }}</span>
        <x-icon name="ChevronDown" :size="13" class="page-size-chevron" x-bind:style="{ transform: open ? 'rotate(180deg)' : 'none', transition: 'transform 0.2s ease', strokeWidth: 2.2 }" />
    </button>
    <ul data-smart-dropdown="true" class="dropdown-menu dropdown-menu-end page-size-dropdown-menu shadow-sm py-1 show" x-show="open" x-cloak style="position:absolute;top:calc(100% + 4px);right:0;min-width:80px;width:80px;border-radius:8px;z-index:1050;display:block">
        @foreach ([10, 25, 50, 100] as $size)
            <li>
                <button type="button" @class(['dropdown-item page-size-item', 'active' => $perPage === $size]) wire:click="setPerPage({{ $size }})" x-on:click="open = false">{{ $size }}</button>
            </li>
        @endforeach
    </ul>
</div>
