@php
    $searchText = trim($search);
    $canEdit = $actor->can('roles.update');
    $canDelete = $actor->can('roles.delete');
    $hasActions = $canEdit || $canDelete;
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="ShieldCheck" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Role Management') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create, configure and manage access roles with status switches') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            @if ($actor->can('roles.create'))
                <button type="button" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" data-sidepan wire:click="create"
                    style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                    <x-icon name="Plus" :size="18" class="me-1" />
                    {{ __('Add Role') }}
                </button>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All Roles', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">
                                {{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search role name...') }}" wire:model.live.debounce.300ms="search"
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
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="width:60px" class="sortable" wire:click="sortBy('id')"><div class="d-flex align-items-center gap-1"><span>#</span><x-business.sort-icon field="id" :sort="$sort" :direction="$direction" /></div></th>
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('Role Name') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:190px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        @if ($hasActions)
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $role)
                        @php
                            $super = $role->id === 1;
                            $all = $super || ($permissionTotal > 0 && $role->permissions_count >= $permissionTotal);
                        @endphp
                        <tr wire:key="role-{{ $role->id }}">
                            <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:36px;height:36px;background-color:{{ $super ? '#fef3c7' : '#eff6ff' }};color:{{ $super ? '#d97706' : '#2563EB' }};border:1px solid {{ $super ? '#fde68a' : '#dbeafe' }}">
                                        <x-icon name="ShieldCheck" :size="18" />
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-semibold text-heading" style="font-size:14px">{{ $role->name }}</span>
                                            @if ($super)
                                                <span class="badge" style="background-color:#fef3c7;color:#b45309;border:1px solid #fde68a;font-size:10.5px;font-weight:600;border-radius:6px">{{ __('System Default') }}</span>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center gap-1.5 mt-1 flex-wrap">
                                            @if ($all)
                                                <span class="badge" style="background-color:#eff6ff;color:#2563EB;border:1px solid #bfdbfe;font-size:11px;font-weight:500;border-radius:5px;padding:2px 8px">{{ __('All Permissions (:count/:total)', ['count' => $role->permissions_count, 'total' => $permissionTotal]) }}</span>
                                            @else
                                                <span class="badge" style="background-color:#f8fafc;color:#475569;border:1px solid #e2e8f0;font-size:11px;font-weight:500;border-radius:5px;padding:2px 8px">{{ __(':count / :total Permissions', ['count' => $role->permissions_count, 'total' => $permissionTotal]) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2.5">
                                    <label class="custom-table-switch" title="{{ $super ? __('Super Admin cannot be deactivated') : ($role->name === 'Business' ? __('Business role cannot be deactivated') : (! $canEdit ? __('You do not have permission to change status') : __('Click to toggle status'))) }}">
                                        <input type="checkbox" @checked($role->status === 1) @disabled($super || $role->name === 'Business' || ! $canEdit) wire:click="toggle({{ $role->id }})" wire:loading.attr="disabled" wire:target="toggle({{ $role->id }})" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $role->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}">
                                        <span class="status-dot {{ $role->status === 1 ? 'active' : 'inactive' }}"></span>
                                        {{ $role->status === 1 ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>
                            </td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    <x-business.action-menu>
                                        @if ($canEdit && ($role->name !== 'Business' || $actor->isSuperAdmin()))
                                            <li>
                                                <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $role->id }})" style="font-size:13px;cursor:pointer">
                                                    <x-icon :name="$super ? 'Eye' : 'Pencil'" :size="14" class="me-2 text-primary" /><span>{{ $super ? __('View') : __('Edit') }}</span>
                                                </button>
                                            </li>
                                        @endif
                                        @if (! $super && $role->name !== 'Business' && $canDelete)
                                            <li>
                                                <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $role->id }})" data-confirm="{{ $role->users_count ? '' : 'askDelete' }}" data-confirm-name="{{ $role->name }}" style="font-size:13px;cursor:pointer">
                                                    <x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span>
                                                </button>
                                            </li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $hasActions ? 4 : 3 }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="ShieldCheck" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No roles found') }}</h6>
                                <p class="text-muted small mb-0">
                                    {{ $searchText !== '' ? __('No matching role found for ":query".', ['query' => $searchText]) : ($status !== 'all' ? __('No :status roles available.', ['status' => __($status)]) : __('Get started by creating your first role.')) }}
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
        @include('livewire.admin.partials.role-form')
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => ['kind' => 'delete']]) as $preview => $confirm)
    @if ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Role')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('role') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action cannot be undone.') }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'blocked')
        <x-business.confirm :preview="$preview" :title="__('Cannot Delete Role')" confirm="cancelConfirm" confirm-label="Understood" confirm-class="swal2-custom-primary-btn" icon-color="#f59e0b" confirm-icon="check">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Role') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong> {{ __('cannot be deleted because it is assigned to') }} <strong style="color:#2563eb">{{ $confirm['users'] }}</strong> {{ $confirm['users'] === 1 ? __('user') : __('users') }}.
                <div style="background-color:#fffbeb;border:1px solid #fde68a;color:#b45309;padding:10px 14px;border-radius:8px;font-size:12.5px;margin-top:14px;text-align:left;font-weight:500">
                    ⚠️ <strong>{{ __('Notice:') }}</strong> {{ __('Roles with assigned users cannot be deleted. Please reassign those users to another role first.') }}
                </div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
