<div>
<x-admin.panel>
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/admin/registered-devices.css') }}" />
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-1">
            <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe"><x-icon name="Smartphone" :size="20" aria-hidden="true" /></div>
            <h4 class="fw-bold mb-0 text-heading">{{ __('Registered Devices') }}</h4>
        </div>
        <p class="text-muted small mb-0 ms-1">{{ __('View devices registered for push notifications') }}</p>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        <span class="table-filter-pill-btn active" style="cursor:default" aria-live="polite">{{ __('Registered Tokens') }} <span class="pill-count-badge">{{ $registeredTotal }}</span></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                        <input type="text" @class(['form-control form-control-sm modern-table-search-input', 'has-search-value' => $search !== '']) placeholder="{{ __('Search by device name or type') }}" aria-label="{{ __('Search by device name or type') }}" maxlength="150"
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
                        <th scope="col" style="width:60px" aria-label="{{ __('Row number') }}">#</th>
                        @include('livewire.admin.partials.sort-header', ['field' => 'device_name', 'label' => 'Device Name'])
                        @include('livewire.admin.partials.sort-header', ['field' => 'device_type', 'label' => 'Device Type'])
                        <th scope="col">{{ __('FCM Token') }}</th>
                        @include('livewire.admin.partials.sort-header', ['field' => 'createdAt', 'label' => 'Created At'])
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $device)
                        <tr wire:key="device-{{ $device->id }}">
                            <td class="fw-medium text-muted">{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td>{{ $device->device_name }}</td>
                            <td>{{ $device->device_type }}</td>
                            <td>
                                <div class="registered-device-token">
                                    <div class="registered-device-token-controls">
                                        <code class="registered-device-token-value">{{ $device->preview }}</code>
                                        @if ($canReveal)
                                            <button type="button" class="btn btn-sm btn-label-primary registered-device-token-toggle" wire:click="toggleToken({{ $device->id }})" wire:loading.attr="disabled" wire:target="toggleToken({{ $device->id }})"
                                                aria-label="{{ $device->token !== null ? __('Hide token') : __('Reveal token') }}" aria-expanded="{{ $device->token !== null ? 'true' : 'false' }}" aria-controls="device-token-{{ $device->id }}">
                                                <span wire:loading wire:target="toggleToken({{ $device->id }})" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                                                <span wire:loading.remove wire:target="toggleToken({{ $device->id }})"><x-icon :name="$device->token !== null ? 'EyeOff' : 'Eye'" :size="16" aria-hidden="true" /></span>
                                            </button>
                                        @endif
                                    </div>
                                    @if ($canReveal)
                                        <code id="device-token-{{ $device->id }}" class="registered-device-token-value registered-device-token-full" @if ($device->token === null) hidden @endif>{{ $device->token }}</code>
                                    @endif
                                </div>
                            </td>
                            <td class="text-nowrap">{{ \App\Services\Admin\Campaigns::ist($device->createdAt) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Smartphone" :size="28" aria-hidden="true" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No registered devices found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' ? __('No devices match “:query”.', ['query' => $query]) : __('Devices appear here when the app registers an FCM token.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$query !== ''" />
    </div>
</div>
</x-admin.panel>
</div>
