@php
    $searchText = trim($search);
@endphp
<div>
<x-admin.panel>
@if (! $canEdit)
    <div class="alert alert-warning">{{ $stateId ? __('You do not have permission to edit states.') : __('You do not have permission to add states.') }}</div>
@else
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="MapPinned" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ $stateId ? __('Edit State') : __('Add State') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Manage state details and cities on this page') }}</p>
        </div>
    </div>

    @if ($loadError)
        <div class="alert alert-danger" role="alert">
            {{ __($loadError) }}
            <button type="button" class="btn btn-sm btn-outline-danger ms-2" wire:click="load">{{ __('Retry') }}</button>
        </div>
    @else
        <form wire:submit="save" novalidate>
            <div class="card shadow-sm border-0 rounded-4 mb-4">
                <div class="card-header bg-transparent border-bottom"><h5 class="fw-semibold mb-0">{{ __('State Details') }}</h5></div>
                <div class="card-body p-4">
                    <div class="row g-4 align-items-start">
                        <div class="col-12 col-lg-6">
                            <div class="form-floating form-floating-outline">
                                <input id="stateName" @class(['form-control', 'is-invalid' => isset($fieldErrors['name'])]) placeholder="{{ __('Enter state name') }}" maxlength="100" autofocus
                                    wire:model="name" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                                <label for="stateName">{{ __('State Name') }} <span class="text-danger">*</span></label>
                                @isset($fieldErrors['name'])
                                    <div class="invalid-feedback d-block">{{ __($fieldErrors['name']) }}</div>
                                @endisset
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <label @class(['sidepan-status-card', 'is-active' => $formStatus === 1]) style="height:38px;min-height:38px;padding:0 16px;cursor:pointer">
                                <span class="status-label-group"><span class="status-title">{{ __('Status') }}</span></span>
                                <span class="status-control-group">
                                    <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                                    <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                        <input type="checkbox" role="switch" aria-label="{{ __('State active') }}" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                                        <span class="slider"></span>
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <section aria-label="{{ __('State cities') }}">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                    <div>
                        <h5 class="fw-semibold text-heading mb-1 d-flex align-items-center gap-2"><x-icon name="MapPin" :size="20" class="text-primary" />{{ __('Cities') }}</h5>
                        <p class="small text-muted mb-0">{{ __('Add, edit and manage cities. Save the state to apply your changes.') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" data-sidepan wire:click="addCity" @disabled(count($cities) >= 1000)>
                        <x-icon name="Plus" :size="18" class="me-1" />{{ __('Add City') }}
                    </button>
                </div>
                <div class="modern-datatable-card">
                    <div class="modern-datatable-toolbar">
                        <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <div class="table-filter-pills">
                                    @foreach (['all' => 'All Cities', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                                        <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">{{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                                <div class="position-relative table-search-box-wrapper">
                                    <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                                    <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search city name...') }}" wire:model.live.debounce.250ms="search" x-on:keydown.enter.prevent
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
                                    <th scope="col" style="width:60px">#</th>
                                    <th scope="col" class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1">{{ __('City Name') }} <x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                                    <th scope="col" style="width:180px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1">{{ __('Status') }} <x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                                    <th scope="col" style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($visible as $index => $city)
                                    <tr wire:key="city-row-{{ $city['key'] }}">
                                        <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($cityPage - 1) * $perPage + $index + 1 }}</span></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:38px;height:38px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe;font-size:13px">{{ mb_strtoupper(mb_substr($city['name'] ?: 'C', 0, 1)) }}</div>
                                                <span class="fw-semibold text-heading" style="font-size:14px">{{ $city['name'] ?: __('Unnamed city') }}</span>
                                            </div>
                                            @if (! empty($fieldErrors[$city['key']]))
                                                <div class="invalid-feedback d-block mt-1">{{ __($fieldErrors[$city['key']]) }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-inline-flex align-items-center gap-2.5">
                                                <label class="custom-table-switch" title="{{ __('Click to toggle status') }}">
                                                    <input type="checkbox" @checked($city['status'] === 1) aria-label="{{ __(':name active', ['name' => $city['name']]) }}" wire:click="toggleCity('{{ $city['key'] }}')" />
                                                    <span class="slider"></span>
                                                </label>
                                                <span class="{{ $city['status'] === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $city['status'] === 1 ? 'active' : 'inactive' }}"></span>{{ $city['status'] === 1 ? __('Active') : __('Inactive') }}</span>
                                            </div>
                                        </td>
                                        <td class="text-end pe-4">
                                            <x-business.action-menu>
                                                <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer" data-sidepan wire:click="editCity('{{ $city['key'] }}')"><x-icon name="Pencil" :size="14" class="me-2 text-primary" />{{ __('Edit') }}</button></li>
                                                <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" style="font-size:13px;cursor:pointer" wire:click="askDeleteCity('{{ $city['key'] }}')" data-confirm="askDeleteCity" data-confirm-name="{{ $city['name'] }}"><x-icon name="Trash2" :size="14" class="me-2" />{{ __('Delete') }}</button></li>
                                            </x-business.action-menu>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="MapPin" :size="28" /></div>
                                            <h6 class="fw-semibold text-heading mb-1">{{ __('No cities found') }}</h6>
                                            <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No matching cities found for ":query".', ['query' => $searchText]) : ($status !== 'all' ? __('No :status cities available.', ['status' => __($status)]) : __('Get started by creating your first city.')) }}</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <x-business.pagination :page="$cityPage" :total-pages="$totalPages" :total="$filteredCount" :per-page="$perPage" :filtered="$searchText !== '' || $status !== 'all'" />
                </div>
                @if ($rowErrors)
                    <p class="invalid-feedback d-block mt-2 mb-0" role="alert">{{ __('Some cities need correction. Clear the search and filters to review all cities.') }}</p>
                @endif
            </section>

            <div class="d-flex justify-content-end flex-wrap gap-2 mt-4">
                <a wire:navigate href="/admin/states" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:loading.class="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Saving...') }}</span>
                    <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $stateId ? __('Update State') : __('Save State') }}</span></span>
                </button>
            </div>
        </form>
    @endif

    @if ($cityDrawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="cityOffcanvasTitle" x-data x-on:keydown.escape.window="$wire.closeCity()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="MapPin" :size="20" /></div>
                    <div>
                        <h5 id="cityOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $cityKey ? __('Edit City') : __('Add New City') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ $cityKey ? __('Update city name and status') : __('Add a city to this state') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeCity" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="saveCity" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
                <div class="custom-sidepan-body">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" id="cityName" @class(['form-control', 'is-invalid' => $cityError]) placeholder="{{ __('Enter city name') }}" maxlength="100" autofocus
                            wire:model="cityName" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                        <label for="cityName">{{ __('City Name') }} <span class="text-danger">*</span></label>
                        @if ($cityError)
                            <div class="invalid-feedback d-block">{{ __($cityError) }}</div>
                        @endif
                    </div>
                    <label @class(['sidepan-status-card mb-4', 'is-active' => $cityStatus === 1]) style="cursor:pointer">
                        <span class="status-label-group">
                            <span class="status-title">{{ __('Status') }}</span>
                            <span class="status-subtitle">{{ $cityStatus === 1 ? __('City is active and visible in records') : __('City is deactivated and hidden in records') }}</span>
                        </span>
                        <span class="status-control-group">
                            <span class="status-badge-pill {{ $cityStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $cityStatus === 1 ? __('Active') : __('Inactive') }}</span>
                            <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                <input type="checkbox" role="switch" @checked($cityStatus === 1) wire:click="$set('cityStatus', {{ $cityStatus === 1 ? 0 : 1 }})" />
                                <span class="slider"></span>
                            </span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeCity"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="saveCity"><span wire:loading.flex wire:target="saveCity" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Saving...') }}</span><span wire:loading.remove wire:target="saveCity"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $cityKey ? __('Update City') : __('Save City') }}</span></span></button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDeleteCity' => []]) as $preview => $confirm)
    @if ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('City')])" confirm="deleteCity" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('city') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('The change will be applied when you save the state.') }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
@endif
</x-admin.panel>
</div>
