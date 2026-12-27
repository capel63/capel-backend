@php
    $searchText = trim($search);
    $canEdit = $actor->can('subcategories.update');
    $canDelete = $actor->can('subcategories.delete');
    $hasActions = $canEdit || $canDelete;
    $avatars = [['#eff6ff', '#2563eb', '#dbeafe'], ['#f0fdf4', '#16a34a', '#bbf7d0'], ['#fef3c7', '#d97706', '#fde68a'], ['#f3e8ff', '#9333ea', '#e9d5ff'], ['#ecfeff', '#0891b2', '#a5f3fc']];
    $columns = 5 + ($hasActions ? 1 : 0) + ($canEdit ? 1 : 0);
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Layers" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Subcategory Management') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create, configure and manage subcategories with parent categories') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            @if ($actor->can('subcategories.create'))
                <button type="button" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" data-sidepan wire:click="create"
                    style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                    <x-icon name="Plus" :size="18" class="me-1" />{{ __('Add Subcategory') }}
                </button>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    @if ($canEdit)
                        <x-admin.bulk-status />
                    @endif
                    <div class="table-filter-pills" x-data x-show.important="! $wire.selected.length">
                        @foreach (['all' => 'All Subcategories', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">{{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search subcategory...') }}" wire:model.live.debounce.350ms="search"
                            style="height:38px;min-height:38px;max-height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }};padding-top:0;padding-bottom:0" />
                        @if ($search !== '')
                            <button type="button" class="datatable-search-clear-btn" wire:click="$set('search', '')" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
                        @endif
                    </div>
                    <x-business.page-size :per-page="$perPage" />
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table @class(['modern-table', 'has-select' => $canEdit])>
                <thead>
                    <tr>
                        @if ($canEdit)
                            <x-admin.select-all :ids="$rows->pluck('id')" />
                        @endif
                        <th style="width:60px" class="sortable" wire:click="sortBy('id')"><div class="d-flex align-items-center gap-1"><span>#</span><x-business.sort-icon field="id" :sort="$sort" :direction="$direction" /></div></th>
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('Subcategory Name') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:200px" class="sortable" wire:click="sortBy('category_id')"><div class="d-flex align-items-center gap-1"><span>{{ __('Category') }}</span><x-business.sort-icon field="category_id" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:180px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:180px" class="sortable" wire:click="sortBy('createdAt')"><div class="d-flex align-items-center gap-1"><span>{{ __('Created At') }}</span><x-business.sort-icon field="createdAt" :sort="$sort" :direction="$direction" /></div></th>
                        @if ($hasActions)
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        @php
                            [$avatarBg, $avatarColor, $avatarBorder] = $avatars[$item->id % count($avatars)];
                        @endphp
                        <tr wire:key="subcategory-{{ $item->id }}">
                            @if ($canEdit)
                                <x-admin.select-row :id="$item->id" :name="$item->name" />
                            @endif
                            <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:38px;height:38px;background-color:{{ $avatarBg }};color:{{ $avatarColor }};border:1px solid {{ $avatarBorder }};font-size:13px">{{ mb_strtoupper(mb_substr($item->name ?: 'S', 0, 1)) }}</div>
                                    <div><span class="fw-semibold text-heading" style="font-size:14px">{{ $item->name }}</span></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge d-inline-flex align-items-center gap-1.5" style="background-color:#eff6ff;color:#2563EB;border:1px solid #bfdbfe;font-size:12px;font-weight:500;padding:4px 9px;border-radius:6px">
                                    <x-icon name="LayoutGrid" :size="12" /><span>{{ $item->category?->name ?: __('Unassigned') }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2.5">
                                    <label class="custom-table-switch" title="{{ $canEdit ? __('Click to toggle status') : __('You do not have permission to change status') }}">
                                        <input type="checkbox" @checked($item->status === 1) @disabled(! $canEdit) wire:click.prevent="askToggle({{ $item->id }})" data-confirm="askToggle:{{ $item->status === 1 ? 0 : 1 }}" data-confirm-name="{{ $item->name }}" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $item->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $item->status === 1 ? 'active' : 'inactive' }}"></span>{{ $item->status === 1 ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            <td><span class="text-muted" style="font-size:12.5px;white-space:nowrap">{{ $item->createdAt?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span></td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    <x-business.action-menu>
                                        @if ($canEdit)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $item->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                        @endif
                                        @if ($canDelete)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete" data-confirm-name="{{ $item->name }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $columns }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Layers" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No subcategories found') }}</h6>
                                <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No matching subcategories found for ":query".', ['query' => $searchText]) : ($status !== 'all' ? __('No :status subcategories available.', ['status' => __($status)]) : __('Get started by creating your first subcategory.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $status !== 'all'" />
    </div>

    @if ($drawer)
        @include('livewire.admin.partials.subcategory-form')
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askToggle:0' => ['kind' => 'status', 'activate' => false], 'askToggle:1' => ['kind' => 'status', 'activate' => true], 'askBulk:0' => ['kind' => 'bulk', 'activate' => false], 'askBulk:1' => ['kind' => 'bulk', 'activate' => true], 'askDelete' => ['kind' => 'delete']]) as $preview => $confirm)
    @if ($confirm && in_array($confirm['kind'], ['status', 'bulk'], true))
        <x-business.confirm :preview="$preview" :title="__('Are you sure?')" :confirm="$confirm['kind'] === 'bulk' ? 'bulkStatus' : 'toggle'" cancel="cancelConfirm" :confirm-label="$confirm['activate'] ? 'Yes, activate!' : 'Yes, deactivate!'" :confirm-class="$confirm['activate'] ? 'swal2-custom-primary-btn' : 'swal2-custom-confirm-btn'" :icon-color="$confirm['activate'] ? '#22c55e' : '#f59e0b'" :confirm-icon="$confirm['activate'] ? 'check-circle' : 'ban'">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                @if ($confirm['kind'] === 'bulk')
                    {{ __('Selected subcategories: :count.', ['count' => $confirm['name']]) }} {{ $confirm['activate'] ? __('Do you want to activate them?') : __('Do you want to deactivate them?') }}
                @else
                    {{ $confirm['activate'] ? __('Do you want to activate subcategory ":name"?', ['name' => $confirm['name']]) : __('Do you want to deactivate subcategory ":name"?', ['name' => $confirm['name']]) }}
                @endif
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Subcategory')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('subcategory') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('subcategory')]) }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && in_array($confirm['kind'], ['products', 'failed'], true))
        <x-business.confirm :preview="$preview" :title="__('Cannot Delete Subcategory')" confirm="cancelConfirm" confirm-label="Understood" confirm-class="swal2-custom-primary-btn" icon-color="#f59e0b" confirm-icon="check">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                @if ($confirm['kind'] === 'failed')
                    {{ $confirm['message'] }}
                @else
                    {{ __('Subcategory') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong> {{ __('cannot be deleted because it contains') }} <strong style="color:#2563eb">{{ $confirm['count'] }}</strong> {{ trans_choice('product|products', $confirm['count']) }}.
                @endif
                <div style="background-color:#fffbeb;border:1px solid #fde68a;color:#b45309;padding:10px 14px;border-radius:8px;font-size:12.5px;margin-top:14px;text-align:left;font-weight:500">
                    ⚠️ <strong>{{ __('Notice:') }}</strong> {{ __('Subcategories assigned to products cannot be deleted. Please delete or reassign all products first.') }}
                </div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
