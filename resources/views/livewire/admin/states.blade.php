@php
    $searchText = trim($search);
    $canEdit = $actor->can('states.update');
    $canDelete = $actor->can('states.delete');
    $hasActions = $canEdit || $canDelete;
    $avatars = [['#eff6ff', '#2563eb', '#dbeafe'], ['#f0fdf4', '#16a34a', '#bbf7d0'], ['#fef3c7', '#d97706', '#fde68a'], ['#f3e8ff', '#9333ea', '#e9d5ff'], ['#ecfeff', '#0891b2', '#a5f3fc']];
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="MapPinned" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('State Management') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create, configure and manage states and their cities with status switches') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            @if ($actor->can('states.create'))
                <a wire:navigate href="/admin/states/add" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full"
                    style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                    <x-icon name="Plus" :size="18" class="me-1" />{{ __('Add State') }}
                </a>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All States', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">{{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search state or city...') }}" wire:model.live.debounce.350ms="search"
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
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('State Name') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:180px"><div class="d-flex align-items-center gap-1"><span>{{ __('Cities') }}</span></div></th>
                        <th style="width:180px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        @if ($hasActions)
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $state)
                        @php
                            [$avatarBg, $avatarColor, $avatarBorder] = $avatars[$state->id % count($avatars)];
                            $cities = (int) $state->cities_count;
                        @endphp
                        <tr wire:key="state-{{ $state->id }}">
                            <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:38px;height:38px;background-color:{{ $avatarBg }};color:{{ $avatarColor }};border:1px solid {{ $avatarBorder }};font-size:13px">{{ mb_strtoupper(mb_substr($state->name ?: 'C', 0, 1)) }}</div>
                                    <div><span class="fw-semibold text-heading" style="font-size:14px">{{ $state->name }}</span></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge d-inline-flex align-items-center gap-1.5" style="background-color:{{ $cities > 0 ? '#eff6ff' : '#f8fafc' }};color:{{ $cities > 0 ? '#2563EB' : '#64748b' }};border:{{ $cities > 0 ? '1px solid #bfdbfe' : '1px solid #e2e8f0' }};font-size:12px;font-weight:500;padding:4px 9px;border-radius:6px">
                                    <x-icon name="MapPin" :size="12" /><span>{{ $cities }} {{ $cities === 1 ? __('City') : __('Cities') }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2.5">
                                    <label class="custom-table-switch" title="{{ $canEdit ? __('Click to toggle status') : __('You do not have permission to change status') }}">
                                        <input type="checkbox" @checked($state->status === 1) @disabled(! $canEdit) wire:click="toggle({{ $state->id }})" wire:loading.attr="disabled" wire:target="toggle({{ $state->id }})" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $state->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $state->status === 1 ? 'active' : 'inactive' }}"></span>{{ $state->status === 1 ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    <x-business.action-menu>
                                        @if ($canEdit)
                                            <li><a wire:navigate href="/admin/states/{{ $state->id }}/edit" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></a></li>
                                        @endif
                                        @if ($canDelete)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $state->id }})" data-confirm="{{ $cities ? '' : 'askDelete' }}" data-confirm-name="{{ $state->name }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $hasActions ? 5 : 4 }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="MapPinned" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No states found') }}</h6>
                                <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No matching states found for ":query".', ['query' => $searchText]) : ($status !== 'all' ? __('No :status states available.', ['status' => __($status)]) : __('Get started by creating your first state.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $status !== 'all'" />
    </div>

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => ['kind' => 'delete']]) as $preview => $confirm)
    @if ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('State')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('state') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('state')]) }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'cities')
        <x-business.confirm :preview="$preview" :title="__('Cannot Delete State')" confirm="cancelConfirm" confirm-label="Understood" confirm-class="swal2-custom-primary-btn" icon-color="#f59e0b" confirm-icon="check">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('State') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong> {{ __('cannot be deleted because it contains') }} <strong style="color:#2563eb">{{ $confirm['count'] }}</strong> {{ trans_choice('city|cities', $confirm['count']) }}.
                <div style="background-color:#fffbeb;border:1px solid #fde68a;color:#b45309;padding:10px 14px;border-radius:8px;font-size:12.5px;margin-top:14px;text-align:left;font-weight:500">
                    ⚠️ <strong>{{ __('Notice:') }}</strong> {{ __('States with assigned cities cannot be deleted. Please delete or reassign all cities first.') }}
                </div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
