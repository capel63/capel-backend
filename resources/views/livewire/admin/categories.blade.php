@php
    $searchText = trim($search);
    $canEdit = $actor->can('categories.update');
    $canDelete = $actor->can('categories.delete');
    $hasActions = $canEdit || $canDelete;
    $avatars = [['#eff6ff', '#2563eb', '#dbeafe'], ['#f0fdf4', '#16a34a', '#bbf7d0'], ['#fef3c7', '#d97706', '#fde68a'], ['#f3e8ff', '#9333ea', '#e9d5ff'], ['#ecfeff', '#0891b2', '#a5f3fc']];
    $columns = 7 + ($hasActions ? 1 : 0) + ($canEdit ? 1 : 0);
@endphp
<div @if ($pendingImages) wire:poll.10s @endif>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="LayoutGrid" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Category Management') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create, configure and manage product categories with status switches') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0 d-flex flex-wrap gap-2">
            @if ($actor->can('categories.bulk_image_upload'))
                <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center btn-mobile-full" data-sidepan wire:click="openBulk">
                    <x-icon name="Upload" :size="18" class="me-1" />{{ __('Bulk Upload Images') }}
                </button>
            @endif
            @if ($actor->can('categories.create'))
                <button type="button" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" data-sidepan wire:click="create"
                    style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                    <x-icon name="Plus" :size="18" class="me-1" />{{ __('Add Category') }}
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
                        @foreach (['all' => 'All Categories', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">
                                {{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search by category name or code') }}" wire:model.live.debounce.350ms="search"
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
                        <th style="width:110px" class="sortable" wire:click="sortBy('code')"><div class="d-flex align-items-center gap-1"><span>{{ __('Code') }}</span><x-business.sort-icon field="code" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:92px">{{ __('Image') }}</th>
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('Category Name') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:180px"><div class="d-flex align-items-center gap-1"><span>{{ __('Subcategories') }}</span></div></th>
                        <th style="width:180px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:180px" class="sortable" wire:click="sortBy('createdAt')"><div class="d-flex align-items-center gap-1"><span>{{ __('Created At') }}</span><x-business.sort-icon field="createdAt" :sort="$sort" :direction="$direction" /></div></th>
                        @if ($hasActions)
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $category)
                        @php
                            [$avatarBg, $avatarColor, $avatarBorder] = $avatars[$category->id % count($avatars)];
                            $subcategories = (int) $category->subcategories_count;
                        @endphp
                        <tr wire:key="category-{{ $category->id }}">
                            @if ($canEdit)
                                <x-admin.select-row :id="$category->id" :name="$category->name" />
                            @endif
                            <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                            <td><span class="badge bg-label-primary px-2 py-1 font-monospace fw-semibold" style="letter-spacing:0.5px">{{ $category->code }}</span></td>
                            <td>
                                @if ($category->image)
                                    <img src="{{ \App\Support\WebImage::url($category->image) }}" alt="{{ __(':name category', ['name' => $category->name]) }}" class="rounded-3 border" loading="lazy" decoding="async" style="width:42px;height:42px;object-fit:cover;border-color:#e2e8f0">
                                @else
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:38px;height:38px;background-color:{{ $avatarBg }};color:{{ $avatarColor }};border:1px solid {{ $avatarBorder }};font-size:13px">{{ mb_strtoupper(mb_substr($category->name ?: 'C', 0, 1)) }}</div>
                                @endif
                            </td>
                            <td><div class="d-flex align-items-center gap-3"><div><span class="fw-semibold text-heading" style="font-size:14px">{{ $category->name }}</span></div></div></td>
                            <td>
                                <span class="badge d-inline-flex align-items-center gap-1.5" style="background-color:{{ $subcategories > 0 ? '#eff6ff' : '#f8fafc' }};color:{{ $subcategories > 0 ? '#2563EB' : '#64748b' }};border:{{ $subcategories > 0 ? '1px solid #bfdbfe' : '1px solid #e2e8f0' }};font-size:12px;font-weight:500;padding:4px 9px;border-radius:6px">
                                    <x-icon name="Layers" :size="12" /><span>{{ trans_choice(':count Subcategory|:count Subcategories', $subcategories, ['count' => $subcategories]) }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2.5">
                                    <label class="custom-table-switch" title="{{ $canEdit ? __('Click to toggle status') : __('You do not have permission to change status') }}">
                                        <input type="checkbox" @checked($category->status === 1) @disabled(! $canEdit) wire:click.prevent="askToggle({{ $category->id }})" data-confirm="askToggle:{{ $category->status === 1 ? 0 : 1 }}" data-confirm-name="{{ $category->name }}" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $category->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $category->status === 1 ? 'active' : 'inactive' }}"></span>{{ $category->status === 1 ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            <td><span class="text-muted" style="font-size:12.5px;white-space:nowrap">{{ $category->createdAt?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span></td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    <x-business.action-menu>
                                        @if ($canEdit)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $category->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                        @endif
                                        @if ($canDelete)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $category->id }})" data-confirm="{{ $subcategories ? '' : 'askDelete' }}" data-confirm-name="{{ $category->name }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $columns }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="LayoutGrid" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No categories found') }}</h6>
                                <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No matching categories found for ":query".', ['query' => $searchText]) : ($status !== 'all' ? __('No :status categories available.', ['status' => __($status)]) : __('Get started by creating your first category.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $status !== 'all'" />
    </div>

    @if ($drawer)
        @include('livewire.admin.partials.category-form')
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askToggle:0' => ['kind' => 'status', 'activate' => false], 'askToggle:1' => ['kind' => 'status', 'activate' => true], 'askBulk:0' => ['kind' => 'bulk', 'activate' => false], 'askBulk:1' => ['kind' => 'bulk', 'activate' => true], 'askDelete' => ['kind' => 'delete']]) as $preview => $confirm)
    @if ($confirm && in_array($confirm['kind'], ['status', 'bulk'], true))
        <x-business.confirm :preview="$preview" :title="__('Are you sure?')" :confirm="$confirm['kind'] === 'bulk' ? 'bulkStatus' : 'toggle'" cancel="cancelConfirm" :confirm-label="$confirm['activate'] ? 'Yes, activate!' : 'Yes, deactivate!'" :confirm-class="$confirm['activate'] ? 'swal2-custom-primary-btn' : 'swal2-custom-confirm-btn'" :icon-color="$confirm['activate'] ? '#22c55e' : '#f59e0b'" :confirm-icon="$confirm['activate'] ? 'check-circle' : 'ban'">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                @if ($confirm['kind'] === 'bulk')
                    {{ __('Selected categories: :count.', ['count' => $confirm['name']]) }} {{ $confirm['activate'] ? __('Do you want to activate them?') : __('Do you want to deactivate them?') }}
                @else
                    {{ $confirm['activate'] ? __('Do you want to activate category ":name"?', ['name' => $confirm['name']]) : __('Do you want to deactivate category ":name"?', ['name' => $confirm['name']]) }}
                @endif
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Category')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('category') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('category')]) }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && in_array($confirm['kind'], ['subcategories', 'products', 'failed'], true))
        <x-business.confirm :preview="$preview" :title="__('Cannot Delete Category')" confirm="cancelConfirm" confirm-label="Understood" confirm-class="swal2-custom-primary-btn" icon-color="#f59e0b" confirm-icon="check">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                @if ($confirm['kind'] === 'failed')
                    {{ $confirm['message'] }}
                @else
                    {{ __('Category') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong> {{ __('cannot be deleted because it contains') }} <strong style="color:#2563eb">{{ $confirm['count'] }}</strong>
                    {{ $confirm['kind'] === 'subcategories' ? trans_choice('subcategory|subcategories', $confirm['count']) : trans_choice('product|products', $confirm['count']) }}.
                @endif
                <div style="background-color:#fffbeb;border:1px solid #fde68a;color:#b45309;padding:10px 14px;border-radius:8px;font-size:12.5px;margin-top:14px;text-align:left;font-weight:500">
                    ⚠️ <strong>{{ __('Notice:') }}</strong>
                    {{ match ($confirm['kind']) {
                        'subcategories' => __('Categories with assigned subcategories cannot be deleted. Please delete or reassign all subcategories first.'),
                        'products' => __('Categories assigned to products cannot be deleted. Please delete or reassign all products first.'),
                        default => __('Categories assigned to products or subcategories cannot be deleted.'),
                    } }}
                </div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach

    <livewire:admin.code-images />
</div>
</x-admin.panel>
</div>
