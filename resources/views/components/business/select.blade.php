@props([
    'options' => [],
    'label',
    'placeholder' => '',
    'search' => '',
    'empty' => 'No results found',
    'error' => null,
    'required' => false,
    'clearable' => true,
    'disabled' => false,
    'avatar' => false,
])
@php
    $id = 'select-'.\Illuminate\Support\Str::random(8);
    $items = collect($options)->map(fn ($text, $value) => ['value' => array_is_list($options) ? $text : (string) $value, 'label' => (string) $text])->values();
@endphp
<div
    class="mb-3 position-relative"
    x-data="{
        value: null,
        open: false,
        query: '',
        upward: false,
        items: {{ \Illuminate\Support\Js::from($items) }},
        get selected() { return this.items.find((item) => String(item.value) === String(this.value)) },
        get filtered() {
            const query = this.query.trim().toLowerCase();
            return query ? this.items.filter((item) => item.label.toLowerCase().includes(query)) : this.items;
        },
        toggle() {
            if (this.open) return this.close();
            const box = this.$el.getBoundingClientRect();
            this.upward = window.innerHeight - box.bottom < 260 && box.top > window.innerHeight - box.bottom;
            this.open = true;
            this.$nextTick(() => {
                this.$refs.search?.focus();
                this.$refs.list?.querySelector('.bg-primary-subtle')?.scrollIntoView({ block: 'nearest' });
            });
        },
        close() { this.open = false; this.query = '' },
        choose(item) { this.value = item.value; this.close() }
    }"
    x-modelable="value"
    {{ $attributes->whereStartsWith('wire:model') }}
    x-on:click.outside="close()"
    x-on:keydown.escape="close()"
>
    <div class="form-floating form-floating-outline position-relative role-floating-select" x-bind:class="{ 'is-open': open }">
        <button
            type="button"
            id="{{ $id }}"
            @class(['form-control custom-searchable-select d-flex align-items-center justify-content-between text-start', 'is-invalid' => $error])
            x-bind:class="{ 'is-open': open }"
            x-on:click="toggle()"
            aria-haspopup="listbox"
            x-bind:aria-expanded="open ? 'true' : 'false'"
            @disabled($disabled)
        >
            <div class="d-flex align-items-center gap-2 text-truncate">
                @if ($avatar)
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" x-show.important="selected" x-text="selected?.label.charAt(0).toUpperCase()" style="width:22px;height:22px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe;font-size:11px"></div>
                @endif
                <span class="fw-medium text-heading text-truncate" x-show="selected" x-text="selected?.label"></span>
                <span class="text-muted" x-show="!selected">{{ __($placeholder) }}</span>
            </div>
            <div class="d-flex align-items-center gap-1.5 flex-shrink-0 ms-2">
                @if ($clearable)
                    <span role="button" class="text-muted p-0 me-1 d-flex align-items-center justify-content-center" title="{{ __('Clear') }}" x-show.important="selected" x-on:click.stop="value = ''" style="cursor:pointer">
                        <x-icon name="X" :size="14" />
                    </span>
                @endif
                <x-icon name="ChevronDown" :size="16" class="text-muted flex-shrink-0" x-bind:style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease' }" />
            </div>
        </button>
        <label for="{{ $id }}">{{ __($label) }} @if ($required)<span class="text-danger">*</span>@endif</label>
    </div>
    @if ($error)
        <div class="invalid-feedback d-block">{{ __($error) }}</div>
    @endif

    <template x-if="open">
        <div>
            <div class="custom-dropdown-mobile-backdrop d-sm-none" x-on:click="close()"></div>
            <div
                class="custom-dropdown-mobile-popup position-absolute start-0 end-0 bg-white border rounded-3 shadow-lg"
                data-smart-dropdown="true"
                x-bind:style="upward ? 'bottom: 100%; margin-bottom: 4px; z-index: 1050; border-color: #e2e8f0; overflow: hidden' : 'top: 100%; margin-top: 4px; z-index: 1050; border-color: #e2e8f0; overflow: hidden'"
            >
                <div class="custom-dropdown-mobile-header d-flex d-sm-none align-items-center justify-content-between">
                    <span class="fw-semibold text-heading" style="font-size:15px">{{ __($placeholder) }}</span>
                    <button type="button" class="btn-close" style="font-size:11px;cursor:pointer" x-on:click="close()" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="custom-dropdown-search-wrapper p-2 border-bottom position-relative bg-white">
                    <x-icon name="Search" :size="15" class="text-muted position-absolute" style="left:18px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                    <input
                        x-ref="search"
                        type="text"
                        class="form-control role-dropdown-search-input"
                        placeholder="{{ __($search) }}"
                        x-model="query"
                        x-on:keydown.enter.prevent="filtered.length && choose(filtered[0])"
                    />
                    <button type="button" class="role-dropdown-search-clear-btn" x-show="query" x-on:click="query = ''; $refs.search.focus()" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}">
                        <x-icon name="X" :size="15" />
                    </button>
                </div>
                <div x-ref="list" class="custom-dropdown-list-wrapper" style="max-height:210px;overflow-y:auto" role="listbox">
                    <div class="text-center py-3 text-muted small" x-show="filtered.length === 0" x-text="{{ \Illuminate\Support\Js::from(__($empty)) }}.replace(':query', query)"></div>
                    <template x-for="item in filtered" x-bind:key="item.value">
                        <div
                            class="custom-dropdown-list-item d-flex align-items-center justify-content-between px-3 py-2"
                            x-bind:class="String(item.value) === String(value) ? 'bg-primary-subtle text-primary fw-semibold' : 'text-heading'"
                            style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease"
                            role="option"
                            x-on:click="choose(item)"
                        >
                            <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                @if ($avatar)
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" x-text="item.label.charAt(0).toUpperCase()"
                                        x-bind:style="{ backgroundColor: String(item.value) === String(value) ? '#dbeafe' : '#eff6ff' }" style="width:24px;height:24px;color:#2563EB;border:1px solid #bfdbfe;font-size:11px"></div>
                                @endif
                                <span class="text-truncate" x-text="item.label"></span>
                            </div>
                            <x-icon name="Check" :size="16" class="text-primary flex-shrink-0" x-show="String(item.value) === String(value)" />
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>
