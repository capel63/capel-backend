@php
    $query = trim($search);
    $canCreate = $actor->can('delivery_ranges.create');
    $canEdit = $actor->can('delivery_ranges.update');
    $canDelete = $actor->can('delivery_ranges.delete');
    $hasActions = $canEdit || $canDelete;
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Truck" :size="20" aria-hidden="true" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Delivery Ranges') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create and manage delivery distance ranges in kilometres') }}</p>
        </div>
        @if ($canCreate)
            <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1" data-sidepan wire:click="create"><x-icon name="Plus" :size="18" /> {{ __('Add Range') }}</button>
        @endif
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All Ranges', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) aria-pressed="{{ $status === $key ? 'true' : 'false' }}" wire:click="setStatus('{{ $key }}')">{{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                        <input type="text" inputmode="numeric" @class(['form-control form-control-sm modern-table-search-input', 'has-search-value' => $search !== '']) placeholder="{{ __('Search by km…') }}" aria-label="{{ __('Search delivery ranges by km') }}" maxlength="5"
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
                        @foreach ([['id', '#', 60], ['from_km', 'Distance', null], ['status', 'Status', 160]] as [$field, $label, $width])
                            <th scope="col" class="sortable" @if ($width) style="width:{{ $width }}px" @endif wire:click="sortBy('{{ $field }}')" @if ($sort === $field) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                <button type="button" class="d-flex w-100 align-items-center gap-1 p-0 border-0 bg-transparent text-reset text-uppercase fw-semibold" style="font:inherit" @if ($field === 'id') aria-label="{{ __('Sort by record ID') }}" @endif>
                                    {{ __($label) }} <x-business.sort-icon :field="$field" :sort="$sort" :direction="$direction" />
                                </button>
                            </th>
                        @endforeach
                        @if ($hasActions)
                            <th scope="col" class="text-end pe-4" style="width:120px">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        <tr wire:key="range-{{ $item->id }}">
                            <td class="fw-medium text-muted">{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td class="fw-semibold text-heading">{{ $item->from_km }} - {{ $item->to_km }} km</td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2">
                                    <label class="custom-table-switch" title="{{ $canEdit ? __('Click to toggle status') : __('You do not have permission to change status') }}">
                                        <input type="checkbox" @checked($item->status === 1) @disabled(! $canEdit) aria-label="{{ __('Status of :range', ['range' => "{$item->from_km} - {$item->to_km} km"]) }}" wire:click="toggle({{ $item->id }})" wire:loading.attr="disabled" wire:target="toggle" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $item->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $item->status === 1 ? 'active' : 'inactive' }}"></span>{{ $item->status === 1 ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    <x-business.action-menu>
                                        @if ($canEdit)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $item->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                        @endif
                                        @if ($canDelete)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete" data-confirm-name="{{ "{$item->from_km} - {$item->to_km} km" }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $hasActions ? 4 : 3 }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Truck" :size="28" aria-hidden="true" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No delivery ranges found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' ? __('No delivery ranges match “:query”.', ['query' => $query]) : ($status !== 'all' ? __('No :status delivery ranges available.', ['status' => __($status)]) : __('Add a delivery range to get started.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$query !== '' || $status !== 'all'" />
    </div>

    @if ($drawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="deliveryRangeDrawerTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="Truck" :size="20" aria-hidden="true" /></div>
                    <div>
                        <h5 id="deliveryRangeDrawerTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit Delivery Range') : __('Add Delivery Range') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ __('Set the distance range in kilometres.') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" aria-label="{{ __('Close') }}" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form class="d-flex flex-column flex-grow-1 overflow-hidden m-0" wire:submit="save" novalidate>
                <div class="custom-sidepan-body">
                    @if ($formError)
                        <div class="alert alert-danger" role="alert">{{ __($formError) }}</div>
                    @endif
                    @foreach ([['deliveryRangeFrom', 'from_km', 'fromKm', 'From (km)'], ['deliveryRangeTo', 'to_km', 'toKm', 'To (km)']] as [$id, $field, $model, $label])
                        <div class="form-floating form-floating-outline mb-3">
                            <input id="{{ $id }}" name="{{ $field }}" type="number" min="0" max="10000" step="1" @class(['form-control', 'is-invalid' => isset($fieldErrors[$field])]) placeholder="{{ __($label) }}" required
                                wire:model="{{ $model }}" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" @if (isset($fieldErrors[$field])) aria-invalid="true" aria-describedby="{{ $id }}Error" @endif />
                            <label for="{{ $id }}">{{ __($label) }} <span class="text-danger">*</span></label>
                            @isset($fieldErrors[$field])
                                <div id="{{ $id }}Error" class="invalid-feedback">{{ __($fieldErrors[$field]) }}</div>
                            @endisset
                        </div>
                    @endforeach
                    <p class="text-muted small mb-3">{{ __('For "under 5 km", enter From 0 and To 5.') }}</p>
                    <label @class(['sidepan-status-card', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                        <span class="status-label-group">
                            <span class="status-title">{{ __('Status') }}</span>
                            <span class="status-subtitle">{{ __('Use this delivery range when active') }}</span>
                        </span>
                        <span class="status-control-group">
                            <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                            <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                <input type="checkbox" role="switch" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                                <span class="slider"></span>
                            </span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" /> {{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> {{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" /> {{ $editingId ? __('Update Range') : __('Save Range') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => []]) as $preview => $confirm)
    @if ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Delivery Range')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('delivery range') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('delivery range')]) }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
