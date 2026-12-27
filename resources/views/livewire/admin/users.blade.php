@php
    $searchText = trim($search);
    $palette = [['#eff6ff', '#2563eb', '#dbeafe'], ['#f0fdf4', '#16a34a', '#bbf7d0'], ['#fef3c7', '#d97706', '#fde68a'], ['#f3e8ff', '#9333ea', '#e9d5ff'], ['#ecfeff', '#0891b2', '#a5f3fc']];
    $initials = function (?string $name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        if (! $parts || $parts[0] === '') {
            return 'U';
        }

        return mb_strtoupper(count($parts) >= 2 ? mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1) : mb_substr($parts[0], 0, 2));
    };
    $canEdit = $actor->can('users.update');
    $canPassword = $actor->can('users.change_password');
    $canManage = $actor->can('users.manage_2fa');
    $canReset = $actor->can('users.reset_2fa');
    $canDelete = $actor->can('users.delete');
    $hasActions = $canEdit || $canPassword || $canManage || $canReset || $canDelete;
    $columns = $hasActions ? 6 : 5;
    $primaryEdit = $editing && $editing->id === 1 && $editing->isSuperAdmin();
    $selfEdit = $editing && $editing->id === $actor->id;
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="UserCheck" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('User Management') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create, configure and manage access users with status switches') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            @if ($actor->can('users.create'))
                <button type="button" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" data-sidepan wire:click="create"
                    style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                    <x-icon name="Plus" :size="18" class="me-1" />
                    {{ __('Add User') }}
                </button>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All Users', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">
                                {{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search user name, email, role...') }}" wire:model.live.debounce.300ms="search"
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
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('User') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:160px"><div class="d-flex align-items-center gap-1"><span>{{ __('Role') }}</span></div></th>
                        <th style="width:160px"><div class="d-flex align-items-center gap-1"><span>{{ __('Phone') }}</span></div></th>
                        <th style="width:190px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        @if ($hasActions)
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $user)
                        @php
                            $super = $user->isSuperAdmin();
                            $primary = $user->id === 1 && $super;
                            $self = $user->id === $actor->id;
                            [$background, $color, $border] = $super ? ['#fef3c7', '#d97706', '#fde68a'] : $palette[$user->id % count($palette)];
                        @endphp
                        <tr wire:key="user-{{ $user->id }}">
                            <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:38px;height:38px;background-color:{{ $background }};color:{{ $color }};border:1px solid {{ $border }};font-size:13px">{{ $initials($user->name) }}</div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-semibold text-heading" style="font-size:14px" translate="no">{{ $user->name }}</span>
                                            @if ($primary)
                                                <span class="badge" style="background-color:#fef3c7;color:#b45309;border:1px solid #fde68a;font-size:10.5px;font-weight:600;border-radius:6px">{{ __('System Default') }}</span>
                                            @endif
                                        </div>
                                        <small class="text-muted d-block" style="font-size:12px">{{ $user->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="{{ $super ? 'badge-role-super-admin' : 'badge-role-user' }}">
                                    <x-icon name="Shield" :size="13" style="stroke-width:2" />
                                    <span>{{ $user->role?->name ?? ($super ? 'Super Admin' : 'User') }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1.5 text-muted" style="font-size:13px">
                                    @if ($user->phone)
                                        <x-icon name="Phone" :size="13" class="opacity-75" />
                                        <span>{{ $user->phone }}</span>
                                    @else
                                        <span class="opacity-50">—</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2.5">
                                    <label class="custom-table-switch" title="{{ $primary ? __('Super Admin cannot be deactivated') : ($self ? __('You cannot deactivate your own account') : (! $canEdit ? __('You do not have permission to change status') : __('Click to toggle status'))) }}">
                                        <input type="checkbox" @checked($user->status === 1) @disabled($primary || $self || ! $canEdit) wire:click="toggle({{ $user->id }})" wire:loading.attr="disabled" wire:target="toggle({{ $user->id }})" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $user->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}">
                                        <span class="status-dot {{ $user->status === 1 ? 'active' : 'inactive' }}"></span>
                                        {{ $user->status === 1 ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>
                            </td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    @if (! $primary)
                                        <x-business.action-menu>
                                            @if ($canEdit)
                                                <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $user->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                            @endif
                                            @if ($canPassword)
                                                <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="openPassword({{ $user->id }})" style="font-size:13px;cursor:pointer"><x-icon name="KeyRound" :size="14" class="me-2 text-warning" /><span>{{ __('Change Password') }}</span></button></li>
                                            @endif
                                            @if ($canManage)
                                                <li><button type="button" @class(['dropdown-item d-flex align-items-center py-2 px-3', 'disabled text-muted' => ! $user->twoFactorEnabled, 'text-heading' => $user->twoFactorEnabled]) @disabled(! $user->twoFactorEnabled) data-sidepan wire:click="openRecovery({{ $user->id }})"
                                                    style="font-size:13px;cursor:{{ $user->twoFactorEnabled ? 'pointer' : 'not-allowed' }};opacity:{{ $user->twoFactorEnabled ? 1 : 0.45 }}" @unless ($user->twoFactorEnabled) title="{{ __('2FA is not enabled for this user') }}" @endunless>
                                                    <x-icon name="Key" :size="14" :class="'me-2 '.($user->twoFactorEnabled ? 'text-info' : 'text-muted')" /><span>{{ __('Recovery Codes') }}</span></button></li>
                                            @endif
                                            @if ($canReset)
                                                <li><button type="button" @class(['dropdown-item d-flex align-items-center py-2 px-3', 'disabled text-muted' => ! $user->twoFactorEnabled, 'text-heading' => $user->twoFactorEnabled]) @disabled(! $user->twoFactorEnabled) wire:click="askReset({{ $user->id }})" data-confirm="askReset" data-confirm-name="{{ $user->name }}"
                                                    style="font-size:13px;cursor:{{ $user->twoFactorEnabled ? 'pointer' : 'not-allowed' }};opacity:{{ $user->twoFactorEnabled ? 1 : 0.45 }}" @unless ($user->twoFactorEnabled) title="{{ __('2FA is not enabled for this user') }}" @endunless>
                                                    <x-icon name="RotateCcw" :size="14" :class="'me-2 '.($user->twoFactorEnabled ? 'text-warning' : 'text-muted')" /><span>{{ __('Reset 2FA') }}</span></button></li>
                                            @endif
                                            @if ($canDelete && ! $self)
                                                <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $user->id }})" data-confirm="askDelete" data-confirm-name="{{ $user->name }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                            @endif
                                        </x-business.action-menu>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $columns }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="UserCheck" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No users found') }}</h6>
                                <p class="text-muted small mb-0">
                                    {{ $searchText !== '' ? __('No matching user found for ":query".', ['query' => $searchText]) : ($status !== 'all' ? __('No :status users available.', ['status' => __($status)]) : __('Get started by creating your first user.')) }}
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
        @include('livewire.admin.partials.user-form')
    @endif

    @if ($passwordUser)
        @include('livewire.admin.partials.user-password')
    @endif

    @if ($recoveryUser)
        @include('livewire.admin.partials.user-recovery')
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => ['kind' => 'delete'], 'askReset' => ['kind' => 'reset']]) as $preview => $confirm)
    @if ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('User')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('user') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :entity record.', ['entity' => __('user')]) }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'reset')
        <x-business.confirm :preview="$preview" :title="__('Reset Two-Factor Authentication?')" confirm="resetTwoFactor" cancel="cancelConfirm" confirm-label="Yes, Reset 2FA" icon-color="#f59e0b" confirm-icon="refresh">
            <div style="font-size:13.5px;color:#475569;line-height:1.55;text-align:left;padding:4px 8px">
                {{ __('Are you sure you want to reset Two-Factor Authentication for') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:12px;padding:10px 14px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;font-size:12px;color:#92400e">
                    <div style="font-weight:600;margin-bottom:4px">⚠️ {{ __('What will happen:') }}</div>
                    • {{ __('All 2FA secret keys and backup recovery codes will be cleared.') }}<br />
                    • {{ __('The user will be immediately logged out of all active devices.') }}<br />
                    • {{ __('The user will be required to set up 2FA again upon next login.') }}
                </div>
            </div>
            @if ($confirm['error'])
                <div class="swal2-validation-message" style="display:flex;margin-top:12px">{{ __($confirm['error']) }}</div>
            @endif
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
