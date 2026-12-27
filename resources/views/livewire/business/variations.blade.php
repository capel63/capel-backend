@php
    $hasActions = $canUpdate || $canDelete;
    $columns = $hasActions ? 6 : 5;
    $searchText = trim($search);
@endphp
<div>
<x-business.panel :admin-business-id="$adminBusinessId">
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="Layers" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Variations') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create and manage business variations and their values') }}</p>
        </div>
        @if ($canCreate)
            <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-sidepan wire:click="create">
                <x-icon name="Plus" :size="18" />
                {{ __('Add Variation') }}
            </button>
        @endif
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All Variations', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">
                                {{ __($label) }}
                                <span class="pill-count-badge">{{ $counts[$key] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search variation, category or value...') }}"
                            wire:model.live.debounce.300ms="search"
                            style="height:38px;min-height:38px;max-height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }};padding-top:0;padding-bottom:0" />
                        @if ($search !== '')
                            <button type="button" class="datatable-search-clear-btn" wire:click="$set('search', '')" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:transparent;box-shadow:none;outline:none;padding:0;cursor:pointer;z-index:3">
                                <x-icon name="X" :size="16" />
                            </button>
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
                        @foreach ([['id', '#', 'width:60px'], ['name', 'Variation Name', null], ['category', 'Category', null]] as [$field, $label, $width])
                            <th @if ($width) style="{{ $width }}" @endif class="sortable" wire:click="sortBy('{{ $field }}')">
                                <div class="d-flex align-items-center gap-1"><span>{{ __($label) }}</span><x-business.sort-icon :field="$field" :sort="$sort" :direction="$direction" /></div>
                            </th>
                        @endforeach
                        <th style="width:160px"><div class="d-flex align-items-center gap-1"><span>{{ __('Values') }}</span></div></th>
                        <th style="width:160px" class="sortable" wire:click="sortBy('status')">
                            <div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div>
                        </th>
                        @if ($hasActions)
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $variation)
                        <tr wire:key="variation-{{ $variation->id }}">
                            <td class="text-muted">{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td class="fw-semibold text-heading" translate="no">{{ $variation->name }}</td>
                            <td>
                                @if ($variation->category)
                                    <span class="badge d-inline-flex align-items-center gap-1.5" style="background-color:#eff6ff;color:#2563EB;border:1px solid #bfdbfe;font-size:12px;font-weight:500;padding:4px 9px;border-radius:6px">
                                        <x-icon name="LayoutGrid" :size="12" />
                                        <span translate="no">{{ $variation->category->name }}</span>
                                    </span>
                                @else
                                    <span class="text-muted small">{{ __('Not assigned') }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="variation-count-badge" title="{{ $variation->values->pluck('value')->join(', ') }}" style="cursor:help">{{ $variation->values->count() }} {{ __('Values') }}</span>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2">
                                    <label class="custom-table-switch">
                                        <input type="checkbox" @checked($variation->status === 1) @disabled(! $canUpdate) wire:click="toggle({{ $variation->id }})" wire:loading.attr="disabled" wire:target="toggle({{ $variation->id }})" />
                                        <span class="slider"></span>
                                    </label>
                                    @if ($variation->status === 1)
                                        <span class="badge-status-active"><span class="status-dot active"></span>{{ __('Active') }}</span>
                                    @else
                                        <span class="badge-status-inactive"><span class="status-dot inactive"></span>{{ __('Inactive') }}</span>
                                    @endif
                                </div>
                            </td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    <x-business.action-menu>
                                        @if ($canUpdate)
                                            <li>
                                                <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $variation->id }})" style="font-size:13px;cursor:pointer">
                                                    <x-icon name="Pencil" :size="14" class="me-2 text-primary" />{{ __('Edit') }}
                                                </button>
                                            </li>
                                        @endif
                                        @if ($canDelete)
                                            <li>
                                                <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $variation->id }})" data-confirm="askDelete" data-confirm-name="{{ $variation->name }}" style="font-size:13px;cursor:pointer">
                                                    <x-icon name="Trash2" :size="14" class="me-2" />{{ __('Delete') }}
                                                </button>
                                            </li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $columns }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8">
                                    <x-icon name="Layers" :size="28" />
                                </div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No variations found') }}</h6>
                                <p class="text-muted small mb-0">
                                    @if ($searchText !== '')
                                        {{ __('No matching variations found for ":query".', ['query' => $searchText]) }}
                                    @elseif ($status !== 'all')
                                        {{ __('No :status variations available.', ['status' => __($status)]) }}
                                    @else
                                        {{ __('Get started by creating your first variation.') }}
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $status !== 'all'" />
    </div>

    @if ($drawer)
        @include('livewire.business.partials.variation-form')
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => ['kind' => 'delete']]) as $preview => $confirm)
    @if ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Variation')])" confirm="delete({{ $confirm['id'] }})" cancel="$set('confirm', null)">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('variation') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :entity record.', ['entity' => __('variation')]) }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'blocked')
        <x-business.confirm :preview="$preview" :title="__('Cannot Delete Variation')" confirm="$set('confirm', null)" confirm-label="Understood" confirm-class="swal2-custom-primary-btn" icon-color="#f59e0b" confirm-icon="check">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                @if ($confirm['message'])
                    {{ __($confirm['message']) }}
                @else
                    {{ __('Variation') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong> {{ __('cannot be deleted because its values are assigned to active product(s).') }}
                @endif
                <div style="background-color:#fffbeb;border:1px solid #fde68a;color:#b45309;padding:10px 14px;border-radius:8px;font-size:12.5px;margin-top:14px;text-align:left;font-weight:500">
                    ⚠️ <strong>{{ __('Notice:') }}</strong> {{ __('Variations assigned to products cannot be deleted. Please remove or update the variation from all products first.') }}
                </div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-business.panel>
</div>
