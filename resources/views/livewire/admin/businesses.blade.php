@php
    $searchText = trim($search);
    $canView = $actor->can('businesses.read');
    $canEdit = $actor->can('businesses.update');
    $canDelete = $actor->can('businesses.delete');
    $hasActions = $canView || $canEdit || $canDelete;
    $avatars = [['#eff6ff', '#2563eb', '#dbeafe'], ['#f0fdf4', '#16a34a', '#bbf7d0'], ['#fef3c7', '#d97706', '#fde68a'], ['#f3e8ff', '#9333ea', '#e9d5ff'], ['#ecfeff', '#0891b2', '#a5f3fc'], ['#fdf2f8', '#db2777', '#fbcfe8']];
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Briefcase" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Business Management') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create, configure and manage registered businesses and vendors') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            @if ($actor->can('businesses.create'))
                <button type="button" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" data-sidepan wire:click="create"
                    style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                    <x-icon name="Plus" :size="18" class="me-1" />{{ __('Add Business') }}
                </button>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All Businesses', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">{{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search business, PAN, phone...') }}" wire:model.live.debounce.350ms="search"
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
            <table class="modern-table businesses-table">
                <thead>
                    <tr>
                        <th style="width:48px" class="sortable" wire:click="sortBy('id')"><div class="d-flex align-items-center gap-1"><span>#</span><x-business.sort-icon field="id" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:115px" class="sortable" wire:click="sortBy('business_id')"><div class="d-flex align-items-center gap-1"><span>{{ __('Business ID') }}</span><x-business.sort-icon field="business_id" :sort="$sort" :direction="$direction" /></div></th>
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('Business Name') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th>{{ __('Contact') }}</th>
                        <th style="width:130px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        @if ($hasActions)
                            <th style="width:95px" class="text-end pe-3">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $business)
                        @php
                            [$avatarBg, $avatarColor, $avatarBorder] = $avatars[$business->id % count($avatars)];
                        @endphp
                        <tr wire:key="business-{{ $business->id }}" @class(['business-dashboard-row' => $canView]) @if ($canView) x-on:dblclick="Livewire.navigate('/admin/businesses/{{ $business->id }}/dashboard')" title="{{ __('Double-click to view business') }}" @endif style="cursor:{{ $canView ? 'pointer' : 'default' }}">
                            <td class="text-muted small">{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td><span class="badge px-2.5 py-1.5 rounded-pill fw-bold" style="background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;letter-spacing:0.4px;font-size:11.5px">#{{ $business->business_id }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width:36px;height:36px;background-color:{{ $avatarBg }};color:{{ $avatarColor }};border:1px solid {{ $avatarBorder }};font-size:13px">{{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}</div>
                                    <div>
                                        <div class="fw-semibold text-heading text-nowrap mb-0.5">{{ $business->name }}</div>
                                        <span class="badge rounded-pill fw-medium" style="font-size:11px;background-color:#f1f5f9;color:#475569;border:1px solid #e2e8f0">{{ $business->business_type }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <div class="d-flex align-items-center gap-1.5" style="font-size:12.5px"><x-icon name="Mail" :size="13" class="text-primary flex-shrink-0" /><span class="text-heading fw-medium text-nowrap" title="{{ $business->email }}">{{ $business->email }}</span></div>
                                    <div class="d-flex align-items-center gap-1.5 text-muted" style="font-size:12px"><x-icon name="Phone" :size="12" class="text-muted flex-shrink-0" /><span class="text-nowrap">{{ $business->phone }}</span></div>
                                </div>
                            </td>
                            <td x-on:dblclick.stop>
                                <div class="d-inline-flex align-items-center gap-2.5">
                                    <label class="custom-table-switch m-0" title="{{ $canEdit ? __('Click to toggle status') : __('No permission') }}">
                                        <input type="checkbox" @checked($business->status === 1) @disabled(! $canEdit) wire:click.prevent="askToggle({{ $business->id }})" data-confirm="askToggle:{{ $business->status === 1 ? 0 : 1 }}" data-confirm-name="{{ $business->name }}" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $business->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $business->status === 1 ? 'active' : 'inactive' }}"></span>{{ $business->status === 1 ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            @if ($hasActions)
                                <td class="text-end pe-4" x-on:dblclick.stop>
                                    <x-business.action-menu>
                                        @if ($canView)
                                            <li><a wire:navigate href="/admin/businesses/{{ $business->id }}/dashboard" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"><x-icon name="Eye" :size="14" class="me-2 text-info" /><span>{{ __('View') }}</span></a></li>
                                        @endif
                                        @if ($canEdit)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $business->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                            <li>
                                                @if ($business->status === 1)
                                                    <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askToggle({{ $business->id }})" data-confirm="askToggle:{{ $business->status === 1 ? 0 : 1 }}" data-confirm-name="{{ $business->name }}" style="font-size:13px;cursor:pointer"><x-icon name="Ban" :size="14" class="me-2 text-danger" /><span>{{ __('Block Business') }}</span></button>
                                                @else
                                                    <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-success" wire:click="askToggle({{ $business->id }})" data-confirm="askToggle:{{ $business->status === 1 ? 0 : 1 }}" data-confirm-name="{{ $business->name }}" style="font-size:13px;cursor:pointer"><x-icon name="CheckCircle" :size="14" class="me-2 text-success" /><span>{{ __('Unblock Business') }}</span></button>
                                                @endif
                                            </li>
                                        @endif
                                        @if ($canDelete)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $business->id }})" data-confirm="askDelete" data-confirm-name="{{ $business->name }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $hasActions ? 6 : 5 }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Briefcase" :size="26" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No businesses found') }}</h6>
                                <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No businesses match your search ":query".', ['query' => $searchText]) : ($status !== 'all' ? __('No :status businesses found.', ['status' => __($status)]) : __('Get started by creating your first business.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $status !== 'all'" />
    </div>

    @if ($drawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="businessOffcanvasTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="Briefcase" :size="20" /></div>
                    <div>
                        <h5 id="businessOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editing ? __('Edit Business') : __('Add New Business') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ $editing ? __('Update details for ID #:id', ['id' => $editing->business_id]) : __('Register a new business account in the system') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeForm" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
                <div class="custom-sidepan-body">
                    @if ($editing)
                        <div class="mb-3 p-3 rounded-3 d-flex align-items-center justify-content-between" style="background-color:#f8fafc;border:1px solid #e2e8f0">
                            <div>
                                <div class="text-muted small fw-medium" style="font-size:11.5px">{{ __('Business Unique ID') }}</div>
                                <div class="fw-bold fs-6 text-primary">#{{ $editing->business_id }}</div>
                            </div>
                            <span class="badge bg-label-primary px-2.5 py-1.5 rounded-pill" style="font-size:11px">{{ __('Auto-Generated 8-Digit') }}</span>
                        </div>
                    @endif

                    @include('livewire.business.partials.details-fields', ['phoneMode' => 'edit'])

                    <label @class(['sidepan-status-card mb-4', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                        <span class="status-label-group">
                            <span class="status-title">{{ __('Status') }}</span>
                            <span class="status-subtitle">{{ $formStatus === 1 ? __('Business is active and can perform commercial operations') : __('Business is deactivated and restricted from operations') }}</span>
                        </span>
                        <span class="status-control-group">
                            <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                            <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                <input type="checkbox" role="switch" id="businessStatusSwitch" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                                <span class="slider"></span>
                            </span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $editing ? __('Update Business') : __('Save Business') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askToggle:0' => ['kind' => 'block'], 'askToggle:1' => ['kind' => 'unblock'], 'askDelete' => ['kind' => 'delete']]) as $preview => $confirm)
    @if ($confirm && in_array($confirm['kind'], ['block', 'unblock'], true))
        @php
            $blocking = $confirm['kind'] === 'block';
        @endphp
        <x-business.confirm :preview="$preview" :title="$blocking ? __('Block Business?') : __('Unblock Business?')" confirm="toggle" cancel="cancelConfirm" :confirm-label="$blocking ? 'Yes, Block' : 'Yes, Unblock'" :icon-color="$blocking ? '#f59e0b' : '#22c55e'" :confirm-icon="$blocking ? 'ban' : 'check-circle'">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ $blocking ? __('Are you sure you want to block business') : __('Are you sure you want to unblock business') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ $blocking ? __('Its products, variations and users will become inactive too.') : __('Its products, variations and users will become active again.') }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Business')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('business') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('business')]) }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
