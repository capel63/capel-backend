@php
    $searchText = trim($search);
    $default = config('capel.default_logo');
    $dots = 'background-image:radial-gradient(#e2e8f0 1px, transparent 1px);background-color:#f8fafc';
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Image" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Site Logo Management') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Upload multiple brand logos and activate one logo across the website, admin panel, and business portal') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            <button type="button" class="btn btn-primary d-inline-flex align-items-center justify-content-center btn-mobile-full" data-sidepan="440" wire:click="openDrawer"><x-icon name="Plus" :size="18" class="me-1" />{{ __('Upload Logo') }}</button>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="border:1px solid #e2e8f0">
        <div style="height:3px;background:linear-gradient(90deg, #2563EB 0%, #3b82f6 60%, #10b981 100%)"></div>
        <div class="card-body p-3 p-sm-4 d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
            <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3 flex-grow-1 min-w-0">
                <div class="d-flex align-items-center justify-content-center rounded-3 border px-3 py-2 flex-shrink-0" style="width:150px;height:58px;{{ $dots }};background-size:12px 12px">
                    <img src="{{ \App\Models\SiteLogo::urlFor($activeLogo?->image) }}" alt="{{ $activeLogo?->name ?: __('Default Capel Logo') }}" onerror="this.onerror = null; this.src = '{{ $default }}'" style="max-height:40px;max-width:126px;object-fit:contain">
                </div>
                <div class="min-w-0">
                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle fw-semibold d-inline-flex align-items-center gap-1 mb-1" style="font-size:11px"><x-icon name="Sparkles" :size="11" /><span>{{ __('Currently Active Across Platform') }}</span></span>
                    <h6 class="fw-bold text-heading mb-0 text-truncate">{{ $activeLogo ? $activeLogo->name : __('Default Built-in Capel Logo') }}</h6>
                    <p class="text-muted small mb-0">{{ $activeLogo ? __('Turning on another logo automatically deactivates this one.') : __('No custom logo is active; the default built-in logo is displayed.') }}</p>
                </div>
            </div>
            @if ($activeLogo)
                <div class="header-actions-mobile-full flex-shrink-0">
                    <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center justify-content-center gap-2 px-3 fw-medium btn-mobile-full" style="height:38px;border-radius:8px;background-color:#eff6ff;border-color:#bfdbfe;color:#2563EB" wire:click="askReset({{ $activeLogo->id }})" data-confirm="askReset" data-confirm-name="{{ $activeLogo->name }}">
                        <x-icon name="RotateCcw" :size="15" /><span>{{ __('Reset to Default Logo') }}</span>
                    </button>
                </div>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $tab === $key]) wire:click="setTab('{{ $key }}')">{{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search logos...') }}" wire:model.live.debounce.250ms="search"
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
                        <th style="width:130px">{{ __('Logo Preview') }}</th>
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('Name') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:175px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:190px" class="sortable" wire:click="sortBy('createdAt')"><div class="d-flex align-items-center gap-1"><span>{{ __('Uploaded On') }}</span><x-business.sort-icon field="createdAt" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        @php
                            $isActive = $item->status === 1;
                        @endphp
                        <tr wire:key="logo-{{ $item->id }}">
                            <td class="text-muted fw-medium" style="font-size:13px;white-space:nowrap">{{ ($currentPage - 1) * $perPage + $index + 1 }}</td>
                            <td>
                                <a href="{{ \App\Support\WebImage::url($item->image) }}" target="_blank" rel="noopener noreferrer" class="d-inline-flex align-items-center justify-content-center p-1.5 rounded-2 border overflow-hidden" title="{{ __('Click to view full logo') }}" aria-label="{{ __('Open :name in a new tab', ['name' => $item->name]) }}"
                                    style="width:108px;height:44px;{{ $dots }};background-size:10px 10px;border-color:{{ $isActive ? '#86efac' : '#e2e8f0' }} !important;cursor:pointer">
                                    <img src="{{ \App\Models\SiteLogo::urlFor($item->image) }}" alt="{{ $item->name }}" onerror="this.onerror = null; this.src = '{{ $default }}'" loading="lazy" decoding="async" style="max-width:94px;max-height:32px;object-fit:contain">
                                </a>
                            </td>
                            <td><div class="d-flex align-items-center gap-2"><span class="fw-semibold text-heading" style="font-size:13.5px">{{ $item->name }}</span></div></td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2">
                                    <label class="custom-table-switch" title="{{ $isActive ? __('Turn off custom logo') : __('Set as active logo') }}">
                                        <input type="checkbox" @checked($isActive) wire:click="setStatus({{ $item->id }}, {{ $isActive ? 0 : 1 }})" wire:loading.attr="disabled" wire:target="setStatus" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $isActive ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $isActive ? 'active' : 'inactive' }}"></span>{{ $isActive ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            <td class="text-muted small" style="white-space:nowrap">{{ $item->createdAt ? $item->createdAt->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '-' }}</td>
                            <td class="text-end pe-4">
                                <x-business.action-menu>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 text-heading" wire:click="setStatus({{ $item->id }}, {{ $isActive ? 0 : 1 }})" style="font-size:13px;cursor:pointer"><x-icon name="CheckCircle2" :size="14" :class="$isActive ? 'text-warning' : 'text-success'" /><span>{{ $isActive ? __('Deactivate') : __('Set Active') }}</span></button></li>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete:{{ $isActive ? 1 : 0 }}" data-confirm-name="{{ $item->name }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" /><span>{{ __('Delete') }}</span></button></li>
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Image" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No site logos found') }}</h6>
                                <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No matching logos found for ":query".', ['query' => $searchText]) : ($tab !== 'all' ? __('No :status logos available.', ['status' => __($tab)]) : __('Click Upload Logo to add your first brand logo.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-business.pagination :page="$currentPage" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $tab !== 'all'" />
    </div>

    @if ($drawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" style="width:440px;max-width:94vw" role="dialog" aria-modal="true" aria-labelledby="siteLogoDrawerTitle" x-data="{ drag: false }" x-on:keydown.escape.window="$wire.closeDrawer()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background:#dbeafe;color:#2563eb"><x-icon name="Upload" :size="19" /></div>
                    <div>
                        <h5 id="siteLogoDrawerTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Upload Brand Logo') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ __('Upload PNG, JPEG or WebP (max 4 MB)') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeDrawer" wire:loading.attr="disabled" wire:target="uploadLogo" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="uploadLogo" class="d-flex flex-column flex-grow-1 overflow-hidden m-0" novalidate>
                <div class="custom-sidepan-body">
                    <input type="file" x-ref="logo" accept="image/png,image/jpeg,image/webp" class="d-none" wire:model="photo" />
                    <div class="rounded-4 border text-center p-4 mb-3 position-relative" x-bind:class="drag ? 'border-primary bg-primary-subtle' : 'bg-light-subtle'"
                        style="border-style:dashed !important;border-width:2px !important;border-color:{{ $uploadError ? '#ef4444' : '#cbd5e1' }} !important;cursor:pointer;transition:all 0.2s ease"
                        x-on:click="$refs.logo.click()" x-on:dragover.prevent="drag = true" x-on:dragleave="drag = false"
                        x-on:drop.prevent="drag = false; $event.dataTransfer.files.length && $wire.upload('photo', $event.dataTransfer.files[0])">
                        @if ($photo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                            <div class="position-relative d-flex flex-column align-items-center">
                                <button type="button" class="btn btn-sm btn-danger rounded-circle position-absolute top-0 end-0 p-1 d-flex align-items-center justify-content-center" style="width:26px;height:26px" x-on:click.stop="$wire.removePhoto()" aria-label="{{ __('Remove selected logo') }}"><x-icon name="X" :size="14" /></button>
                                <div class="rounded-3 border p-3 mb-2 d-flex align-items-center justify-content-center" style="max-width:240px;width:100%;height:116px;background-image:radial-gradient(#e2e8f0 1px, transparent 1px);background-size:12px 12px;background-color:#ffffff">
                                    <img src="{{ $photo->temporaryUrl() }}" alt="{{ __('Selected logo preview') }}" style="max-height:86px;max-width:100%;object-fit:contain">
                                </div>
                                <span class="small text-muted text-truncate" style="max-width:100%">{{ $photo->getClientOriginalName() }}</span>
                            </div>
                        @else
                            <div class="py-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width:48px;height:48px;background-color:#eff6ff;color:#2563EB"><x-icon name="Upload" :size="22" /></div>
                                <div class="fw-semibold text-heading small mb-1">{{ __('Click to browse or drag & drop logo') }}</div>
                                <div class="text-muted" style="font-size:12px">{{ __('PNG, JPG, WebP up to 4 MB (transparent background recommended)') }}</div>
                            </div>
                        @endif
                        <div wire:loading.flex wire:target="photo" class="align-items-center justify-content-center gap-2 small text-muted mt-2"><span class="spinner-border spinner-border-sm text-primary"></span>{{ __('Uploading...') }}</div>
                    </div>
                    @if ($uploadError)
                        <div class="alert alert-danger py-2 px-3 small mb-3" role="alert">{{ __($uploadError) }}</div>
                    @endif
                    <div class="form-floating form-floating-outline mb-3">
                        <input id="siteLogoName" type="text" class="form-control" placeholder="{{ __('Enter logo name') }}" maxlength="100" wire:model="name" />
                        <label for="siteLogoName">{{ __('Logo Name (optional)') }}</label>
                    </div>
                    <label for="activateLogoSwitch" @class(['sidepan-status-card mb-0', 'is-active' => $activate]) style="cursor:pointer">
                        <span class="status-label-group">
                            <span class="status-title">{{ __('Set as Active Logo') }}</span>
                            <span class="status-subtitle">{{ $activate ? __('Will become the active logo immediately after upload') : __('Save as inactive in your library and activate later') }}</span>
                        </span>
                        <span class="status-control-group">
                            <span class="custom-table-switch m-0"><input type="checkbox" role="switch" id="activateLogoSwitch" @checked($activate) wire:click="$set('activate', {{ $activate ? 'false' : 'true' }})" /><span class="slider"></span></span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeDrawer" wire:loading.attr="disabled" wire:target="uploadLogo"><x-icon name="RotateCcw" :size="15" class="me-2" /><span>{{ __('Cancel') }}</span></button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="uploadLogo,photo">
                        <span wire:loading.flex wire:target="uploadLogo" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span><span>{{ __('Uploading...') }}</span></span>
                        <span wire:loading.remove wire:target="uploadLogo"><span class="d-inline-flex align-items-center"><x-icon name="Upload" :size="16" class="me-2" /><span>{{ __('Upload Logo') }}</span></span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askReset' => ['kind' => 'reset'], 'askDelete:0' => ['kind' => 'delete', 'active' => false], 'askDelete:1' => ['kind' => 'delete', 'active' => true]]) as $preview => $confirm)
    @if ($confirm && $confirm['kind'] === 'reset')
        <x-business.confirm :preview="$preview" :title="__('Reset to Default Logo?')" confirm="resetLogo" cancel="cancelConfirm" confirm-label="Yes, Reset Logo" confirm-class="swal2-custom-primary-btn" icon-color="#3b82f6" confirm-icon="refresh">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to deactivate') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong> {{ __('and switch back to the default Capel logo?') }}
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('The uploaded logo will remain saved in your library and can be activated again anytime.') }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Logo')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('logo') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ $confirm['active'] ? __('The site will automatically revert to the default Capel logo.') : __('This uploaded logo will be permanently removed.') }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
