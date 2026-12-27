<div class="dropdown d-inline-block" x-data="{ open: false, top: 0, right: 0 }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" x-on:scroll.window="open = false">
    <button
        type="button"
        class="btn btn-sm d-inline-flex align-items-center gap-1.5 action-dropdown-trigger"
        x-on:click="const box = $el.getBoundingClientRect(); top = box.bottom + 4; right = document.documentElement.clientWidth - box.right; open = !open"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        title="{{ __('Actions') }}"
    >
        <span>{{ __('Action') }}</span>
        <x-icon name="ChevronDown" :size="13" class="action-chevron" style="stroke-width:2.2" />
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-1" x-bind:class="{ show: open }" x-bind:style="'position:fixed;top:' + top + 'px;right:' + right + 'px;left:auto;min-width:130px;border-radius:10px'" x-on:click="open = false">
        {{ $slot }}
    </ul>
</div>
