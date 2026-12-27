@php
    $query = trim($search);
    $maxSortOrder = $editingId ? $count : $nextSortOrder;
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <x-icon name="Sliders" :size="22" class="text-primary" aria-hidden="true" />
            <h4 class="fw-bold mb-0">{{ __('App Specifications') }}</h4>
        </div>
        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1" data-sidepan wire:click="create"><x-icon name="Plus" :size="18" /> {{ __('Add Specification') }}</button>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        <span class="table-filter-pill-btn active" aria-live="polite" style="cursor:default">{{ __('All Specifications') }} <span class="pill-count-badge">{{ $count }}</span></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                        <input type="text" @class(['form-control form-control-sm modern-table-search-input', 'has-search-value' => $search !== '']) placeholder="{{ __('Search specifications…') }}" aria-label="{{ __('Search specifications') }}" maxlength="150"
                            wire:model.live.debounce.300ms="search" style="height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }}" />
                        @if ($search !== '')
                            <button type="button" class="datatable-search-clear-btn position-absolute top-50 translate-middle-y border-0 bg-transparent p-0" style="right:12px;z-index:3" wire:click="$set('search', '')" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
                        @endif
                    </div>
                    <x-business.page-size :per-page="$perPage" />
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        @foreach ([['id', '#', 60], ['key', 'Key', null], ['value', 'Value', null], ['sortOrder', 'Sort Order', 130]] as [$field, $label, $width])
                            <th scope="col" class="sortable" @if ($width) style="width:{{ $width }}px" @endif wire:click="sortBy('{{ $field }}')" @if ($sort === $field) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                <button type="button" class="d-flex w-100 align-items-center gap-1 p-0 border-0 bg-transparent text-reset text-uppercase fw-semibold" style="font:inherit" @if ($field === 'id') aria-label="{{ __('Sort by record ID') }}" @endif>
                                    {{ __($label) }} <x-business.sort-icon :field="$field" :sort="$sort" :direction="$direction" />
                                </button>
                            </th>
                        @endforeach
                        <th scope="col" class="text-end pe-4" style="width:120px">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        <tr wire:key="specification-{{ $item->id }}">
                            <td class="fw-medium text-muted">{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td class="fw-semibold text-break">{{ $item->key }}</td>
                            <td class="text-break" style="white-space:pre-wrap;min-width:160px">{{ $item->value !== '' ? $item->value : '—' }}</td>
                            <td>{{ $item->sortOrder }}</td>
                            <td class="text-end pe-4">
                                <x-business.action-menu>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $item->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete" data-confirm-name="{{ $item->key }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Sliders" :size="28" aria-hidden="true" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No specifications found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' ? __('No specifications match “:query”.', ['query' => $query]) : __('Add a specification to get started.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$query !== ''" />
    </div>

    @if ($drawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="appSpecificationDrawerTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="Sliders" :size="20" aria-hidden="true" /></div>
                    <div>
                        <h5 id="appSpecificationDrawerTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit Specification') : __('Add New Specification') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ $editingId ? __('Update the key, value, and sort order.') : __('Set a key, value, and sort order.') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" aria-label="{{ __('Close') }}" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form class="d-flex flex-column flex-grow-1 overflow-hidden m-0" wire:submit="save" novalidate>
                <div class="custom-sidepan-body">
                    @if ($formError)
                        <div class="alert alert-danger" role="alert">{{ __($formError) }}</div>
                    @endif
                    <div class="form-floating form-floating-outline mb-3">
                        <input id="specificationKey" name="key" @class(['form-control', 'is-invalid' => isset($fieldErrors['key'])]) placeholder="{{ __('Key') }}" maxlength="100" required wire:model="key" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" @isset($fieldErrors['key']) aria-describedby="specificationKeyError" @endisset />
                        <label for="specificationKey">{{ __('Key') }} <span class="text-danger">*</span></label>
                        @isset($fieldErrors['key'])
                            <div id="specificationKeyError" class="invalid-feedback">{{ __($fieldErrors['key']) }}</div>
                        @endisset
                    </div>
                    <div class="form-floating form-floating-outline mb-3">
                        <input id="specificationValue" name="value" type="text" class="form-control" placeholder="{{ __('Value') }}" wire:model="value" />
                        <label for="specificationValue">{{ __('Value') }}</label>
                    </div>
                    <div class="form-floating form-floating-outline">
                        <input id="specificationSortOrder" name="sortOrder" type="number" min="1" max="{{ $maxSortOrder }}" step="1" @class(['form-control', 'is-invalid' => isset($fieldErrors['sortOrder'])]) placeholder="{{ __('Sort Order') }}" required @readonly(! $editingId)
                            wire:model="sortOrder" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" @isset($fieldErrors['sortOrder']) aria-describedby="specificationSortOrderError" @endisset />
                        <label for="specificationSortOrder">{{ __('Sort Order') }} <span class="text-danger">*</span></label>
                        @isset($fieldErrors['sortOrder'])
                            <div id="specificationSortOrderError" class="invalid-feedback">{{ __($fieldErrors['sortOrder']) }}</div>
                        @endisset
                    </div>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" /> {{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> {{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" /> {{ $editingId ? __('Update Specification') : __('Save Specification') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => []]) as $preview => $confirm)
    @if ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Specification')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('specification') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('specification')]) }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
