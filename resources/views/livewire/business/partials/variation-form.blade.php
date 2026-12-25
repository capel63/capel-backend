@php
    $categoryName = $this->categories[(int) $categoryId] ?? '';
    $categoryItems = collect($this->categories)->map(fn ($name, $id) => ['value' => (string) $id, 'label' => $name])->values();
@endphp
<div class="custom-sidepan-backdrop open"></div>
<div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="variationOffcanvasTitle"
    x-data x-init="document.body.style.overflow = 'hidden'" x-on:keydown.escape.window="document.body.style.overflow = ''; $wire.set('drawer', false)">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle variation-sidepan-icon"><x-icon name="Layers" :size="20" /></div>
            <div>
                <h5 id="variationOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit Variation') : __('Add New Variation') }}</h5>
                <small class="text-muted" style="font-size:12px">{{ __('Manage a variation and its available values') }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" x-on:click="document.body.style.overflow = ''" wire:click="$set('drawer', false)" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <form wire:submit="save" class="d-flex flex-column flex-grow-1 overflow-hidden m-0" novalidate>
        <div class="custom-sidepan-body">
            <div class="mb-4 position-relative"
                x-data="{
                    open: false,
                    query: '',
                    items: {{ \Illuminate\Support\Js::from($categoryItems) }},
                    get filtered() { const q = this.query.trim().toLowerCase(); return q ? this.items.filter((item) => item.label.toLowerCase().includes(q)) : this.items },
                    choose(item) { $wire.set('categoryId', item.value); this.open = false; this.query = '' }
                }"
                x-on:click.outside="open = false">
                <div class="form-floating form-floating-outline position-relative role-floating-select" x-bind:class="{ 'is-open': open }">
                    <button type="button" id="variationCategoryTrigger" @class(['form-control custom-searchable-select d-flex align-items-center justify-content-between text-start', 'is-invalid' => $errors->has('category_id')])
                        x-on:click="open = !open; $nextTick(() => $refs.search?.focus())" aria-haspopup="listbox">
                        <div class="d-flex align-items-center gap-2 text-truncate">
                            @if ($categoryName)
                                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:22px;height:22px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe;font-size:11px">{{ mb_strtoupper(mb_substr($categoryName, 0, 1)) }}</div>
                            @endif
                            <span class="{{ $categoryName ? 'fw-medium text-heading text-truncate' : 'text-muted' }}">{{ $categoryName ?: __('Select Category...') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1.5 flex-shrink-0 ms-2">
                            @if ($categoryId !== '')
                                <span role="button" class="text-muted p-0 me-1 d-flex align-items-center justify-content-center" title="{{ __('Clear category') }}" x-on:click.stop="$wire.set('categoryId', '')" style="cursor:pointer"><x-icon name="X" :size="14" /></span>
                            @endif
                            <x-icon name="ChevronDown" :size="16" class="text-muted flex-shrink-0" x-bind:style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease' }" />
                        </div>
                    </button>
                    <label for="variationCategoryTrigger">{{ __('Category') }} <span class="text-danger">*</span></label>
                </div>
                <template x-if="open">
                    <div class="position-absolute start-0 end-0 bg-white border rounded-3 shadow-lg" data-smart-dropdown="true" style="top:100%;margin-top:4px;z-index:1050;border-color:#e2e8f0;overflow:hidden">
                        <div class="p-2 border-bottom position-relative bg-white">
                            <x-icon name="Search" :size="15" class="text-muted position-absolute" style="left:18px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                            <input x-ref="search" type="text" class="form-control role-dropdown-search-input" placeholder="{{ __('Search category...') }}" x-model="query"
                                x-on:keydown.enter.prevent="filtered.length && choose(filtered[0])" x-on:keydown.escape.prevent.stop="open = false" />
                            <button type="button" class="role-dropdown-search-clear-btn" x-show="query" x-on:click="query = ''; $refs.search.focus()" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="15" /></button>
                        </div>
                        <div style="max-height:220px;overflow-y:auto">
                            <div class="p-3 text-center text-muted small" x-show="filtered.length === 0">{{ __('No categories found') }}</div>
                            <template x-for="item in filtered" x-bind:key="item.value">
                                <div class="d-flex align-items-center justify-content-between px-3 py-2 cursor-pointer role-dropdown-item"
                                    x-bind:class="item.value === {{ \Illuminate\Support\Js::from((string) $categoryId) }} ? 'active text-primary fw-medium' : 'text-heading'"
                                    style="cursor:pointer;font-size:13px" x-on:click="choose(item)">
                                    <div class="d-flex align-items-center gap-2 text-truncate">
                                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:24px;height:24px;font-size:11px"
                                            x-bind:style="item.value === {{ \Illuminate\Support\Js::from((string) $categoryId) }} ? 'background-color:#dbeafe;color:#1d4ed8' : 'background-color:#f1f5f9;color:#475569'"
                                            x-text="item.label.charAt(0).toUpperCase()"></div>
                                        <span class="text-truncate" x-text="item.label"></span>
                                    </div>
                                    <x-icon name="Check" :size="16" class="text-primary flex-shrink-0 ms-2" x-show="item.value === {{ \Illuminate\Support\Js::from((string) $categoryId) }}" />
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
                @error('category_id')<div class="invalid-feedback d-block">{{ __($message) }}</div>@enderror
            </div>

            <div class="form-floating form-floating-outline mb-4">
                <input id="variationName" @class(['form-control', 'is-invalid' => $errors->has('name')]) placeholder="{{ __('Variation name') }}" wire:model="name" maxlength="100" />
                <label for="variationName">{{ __('Variation Name') }} <span class="text-danger">*</span></label>
                @error('name')<div class="invalid-feedback d-block">{{ __($message) }}</div>@enderror
            </div>

            <section class="variation-values-section">
                <div class="variation-values-heading">
                    <div>
                        <h6>{{ __('Variation Values') }} <span class="text-danger">*</span></h6>
                        <p>{{ __('Add all values available for this variation.') }}</p>
                    </div>
                    <button type="button" class="variation-add-value-btn" wire:click="addValue">
                        <x-icon name="Plus" :size="16" />
                        <span>{{ __('Add Value') }}</span>
                    </button>
                </div>
                <div class="variation-value-list" x-data x-on:variation-value-added.window="$nextTick(() => document.getElementById('variationValue' + $event.detail.index)?.focus())">
                    @foreach ($values as $index => $value)
                        <div class="variation-value-row" wire:key="value-row-{{ $index }}">
                            <div class="form-floating form-floating-outline variation-value-input">
                                <input id="variationValue{{ $index }}" class="form-control" wire:model="values.{{ $index }}" maxlength="100" placeholder="{{ __('Value :number', ['number' => $index + 1]) }}"
                                    wire:keydown.enter.prevent="addValue({{ $index }})" />
                                <label for="variationValue{{ $index }}">{{ __('Value :number', ['number' => $index + 1]) }}</label>
                            </div>
                            <button type="button" class="btn btn-icon text-danger variation-value-remove" @disabled(count($values) === 1) wire:click="removeValue({{ $index }})" aria-label="{{ __('Remove value') }}">
                                <x-icon name="Trash2" :size="17" />
                            </button>
                        </div>
                    @endforeach
                </div>
                @error('values')<div class="invalid-feedback d-block mt-2">{{ __($message) }}</div>@enderror
            </section>

            <label @class(['sidepan-status-card mt-4', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                <span class="status-label-group">
                    <span class="status-title">{{ __('Status') }}</span>
                    <span class="status-subtitle">{{ __('Variation is available when active') }}</span>
                </span>
                <span class="status-control-group">
                    <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                    <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                        <input type="checkbox" role="switch" aria-label="{{ __('Variation status') }}" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                        <span class="slider"></span>
                    </span>
                </span>
            </label>
        </div>

        <div class="custom-sidepan-footer">
            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" x-on:click="document.body.style.overflow = ''" wire:click="$set('drawer', false)">
                <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
            </button>
            <button class="btn btn-sidepan-save d-inline-flex align-items-center">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-2"></span>
                <x-icon name="Save" :size="16" class="me-2" wire:loading.remove wire:target="save" />
                <span wire:loading.remove wire:target="save">{{ $editingId ? __('Update Variation') : __('Save Variation') }}</span>
                <span wire:loading wire:target="save">{{ __('Saving...') }}</span>
            </button>
        </div>
    </form>
</div>
