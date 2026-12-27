@php
    $searchText = trim($search);
    $canCreate = $actor->can($config['permission'].'.create');
    $canEdit = $actor->can($config['permission'].'.update');
    $canDelete = $actor->can($config['permission'].'.delete');
    $hasActions = $canEdit || $canDelete;
    $preview = $photo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile ? $photo->temporaryUrl() : (! $imageRemoved ? \App\Support\WebImage::url($editing?->image) : null);
@endphp
<div @if ($pendingImages) wire:poll.10s @endif>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon :name="$config['icon']" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __($config['title']) }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __($config['subtitle']) }}</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($actor->can($config['permission'].'.bulk_image_upload'))
                <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center" data-sidepan wire:click="openBulk"><x-icon name="Upload" :size="18" class="me-1" />{{ __('Bulk Upload Images') }}</button>
            @endif
            @if ($canCreate)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center" data-sidepan wire:click="create"><x-icon name="Plus" :size="18" class="me-1" />{{ __($config['add']) }}</button>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => $config['all'], 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">{{ __($label) }}<span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __($config['search']) }}" wire:model.live.debounce.300ms="search"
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
            <table class="modern-table" x-data="{ dragged: null, over: null }">
                <thead>
                    <tr>
                        <th style="width:{{ $config['numberWidth'] }}px;min-width:{{ $config['numberWidth'] }}px" class="sortable" wire:click="sortBy('id')"><div class="d-flex align-items-center gap-1"><span>#</span><x-business.sort-icon field="id" :sort="$sort" :direction="$direction" /></div></th>
                        <th class="sortable" style="width:110px" wire:click="sortBy('code')"><div class="d-flex align-items-center gap-1"><span>{{ __('Code') }}</span><x-business.sort-icon field="code" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:{{ $config['imageWidth'] }}px">{{ __($config['imageColumn']) }}</th>
                        <th class="sortable" wire:click="sortBy('category')"><div class="d-flex align-items-center gap-1"><span>{{ __('Category') }}</span><x-business.sort-icon field="category" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:130px" class="sortable" wire:click="sortBy('sortOrder')"><div class="d-flex align-items-center gap-1"><span>{{ __('Sort Order') }}</span><x-business.sort-icon field="sortOrder" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:160px" class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        @if ($hasActions)
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        @php
                            $categoryName = $item->category?->name;
                        @endphp
                        <tr wire:key="{{ $config['kind'] }}-{{ $item->id }}" x-bind:class="{ 'banner-row-dragging': dragged === {{ $item->id }}, 'banner-row-drag-over': over === {{ $item->id }} && dragged !== {{ $item->id }} }"
                            @if ($canDrag)
                                x-on:dragover="if (dragged && dragged !== {{ $item->id }}) { $event.preventDefault(); $event.dataTransfer.dropEffect = 'move' }"
                                x-on:dragenter="if (dragged && dragged !== {{ $item->id }}) { $event.preventDefault(); over = {{ $item->id }} }"
                                x-on:dragleave="if (!$el.contains($event.relatedTarget) && over === {{ $item->id }}) over = null"
                                x-on:drop.prevent.stop="const source = dragged || Number($event.dataTransfer.getData('text/plain')); if (source && source !== {{ $item->id }}) $wire.reorder(source, {{ $item->id }}); dragged = null; over = null"
                            @endif>
                            <td style="white-space:nowrap;width:{{ $config['numberWidth'] }}px">
                                <div class="d-inline-flex align-items-center gap-1.5 fw-medium text-muted" style="font-size:13px;white-space:nowrap">
                                    @if ($canDrag)
                                        <button type="button" class="banner-drag-handle d-inline-flex align-items-center justify-content-center p-0" draggable="true" title="{{ __($config['dragTitle']) }}" aria-label="{{ __('Move :name', ['name' => $categoryName ?: $config['entity'].' #'.$item->id]) }}"
                                            style="border:0;background:transparent;color:#94a3b8;cursor:grab;width:16px;height:16px;flex-shrink:0"
                                            x-on:dragstart.stop="$event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $item->id }}'); dragged = {{ $item->id }}" x-on:dragend="dragged = null; over = null">
                                            <x-icon name="GripVertical" :size="16" />
                                        </button>
                                    @endif
                                    <span style="min-width:16px">{{ ($page - 1) * $perPage + $index + 1 }}</span>
                                </div>
                            </td>
                            <td><span class="badge bg-label-primary px-2 py-1 font-monospace fw-semibold" style="letter-spacing:0.5px">{{ $item->code }}</span></td>
                            <td>
                                <a href="{{ \App\Support\WebImage::url($item->image) }}" target="_blank" rel="noopener noreferrer" @class(['banner-image-preview-trigger', 'd-inline-flex align-items-center justify-content-center p-0 rounded-2 border overflow-hidden' => $config['kind'] === 'banner'])
                                    title="{{ __('Click to view full banner') }}" aria-label="{{ __('Open :name in a new tab', ['name' => $categoryName ?: $config['entity'].' #'.$item->id]) }}"
                                    @if ($config['kind'] === 'banner') style="width:74px;height:42px;background-color:#f8fafc;border-color:#e2e8f0;cursor:pointer" @endif>
                                    <img src="{{ \App\Support\WebImage::url($item->image) }}" alt="" class="banner-table-image" loading="lazy" decoding="async" @if ($config['kind'] === 'banner') style="width:100%;height:100%;object-fit:cover" @endif>
                                </a>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:32px;height:32px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe;font-size:12px">{{ mb_strtoupper(mb_substr($categoryName ?: ($config['kind'] === 'banner' ? 'B' : 'U'), 0, 1)) }}</div>
                                    <span class="fw-semibold text-heading" style="font-size:13.5px">{{ $categoryName ?: __($config['fallback']) }}</span>
                                </div>
                            </td>
                            <td>{{ $item->sortOrder }}</td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2">
                                    <label class="custom-table-switch"><input type="checkbox" @checked($item->status === 1) @disabled(! $canEdit) wire:click="toggle({{ $item->id }})" wire:loading.attr="disabled" wire:target="toggle" /><span class="slider"></span></label>
                                    <span class="{{ $item->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $item->status === 1 ? 'active' : 'inactive' }}"></span>{{ $item->status === 1 ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            @if ($hasActions)
                                <td class="text-end pe-4">
                                    <x-business.action-menu>
                                        @if ($canEdit)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $item->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" />{{ __('Edit') }}</button></li>
                                        @endif
                                        @if ($canDelete)
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete" data-confirm-name="{{ $this->confirmName($item) }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2" />{{ __('Delete') }}</button></li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $hasActions ? 7 : 6 }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon :name="$config['icon']" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __($config['noRows']) }}</h6>
                                <p class="text-muted small mb-0">{{ $searchText !== '' ? __($config['noMatch'], ['query' => $searchText]) : ($status !== 'all' ? __($config['noStatus'], ['status' => __($status)]) : __($config['firstRow'])) }}</p>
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
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="{{ $config['kind'] }}OffcanvasTitle" x-data="{ drag: false }" x-on:keydown.escape.window="$wire.closeForm()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon :name="$config['icon']" :size="20" /></div>
                    <div>
                        <h5 id="{{ $config['kind'] }}OffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">
                            @if ($editing)
                                {{ $config['kind'] === 'slider' ? __('Edit Slider (Code: :code)', ['code' => $editing->code]) : __('Edit Banner') }}
                            @else
                                {{ __($config['addTitle']) }}
                            @endif
                        </h5>
                        <small class="text-muted" style="font-size:12px">{{ __($config['drawerSubtitle']) }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeForm" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
                <div class="custom-sidepan-body">
                    @if ($submitError)
                        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 small" role="alert"><x-icon name="AlertCircle" :size="16" class="flex-shrink-0" /><span>{{ __($submitError) }}</span></div>
                    @endif
                    <x-business.select wire:model.live="categoryId" :options="$categories" label="Category" placeholder="Select Category..." search="Search category..."
                        empty="No category matching &quot;:query&quot;" :error="$fieldErrors['categoryId'] ?? null" avatar required />

                    <label class="form-label fw-semibold">{{ __($config['imageLabel']) }} <span class="text-danger">*</span></label>
                    <input type="file" x-ref="image" accept="image/png,image/jpeg,image/webp" hidden wire:model="photo" />
                    <div @class(['banner-upload-box', 'border-danger' => isset($fieldErrors['image'])]) x-bind:class="drag && 'is-drag-active'" role="button" tabindex="0"
                        x-on:click="$refs.image.click()" x-on:keydown.enter="$refs.image.click()"
                        x-on:dragenter.prevent="drag = true" x-on:dragover.prevent="drag = true" x-on:dragleave="if ($event.currentTarget === $event.target) drag = false"
                        x-on:drop.prevent="drag = false; $event.dataTransfer.files.length && $wire.upload('photo', $event.dataTransfer.files[0])">
                        <x-icon name="Upload" :size="26" class="text-primary mb-2" />
                        <span class="fw-semibold">{{ __('Drag & drop an image here') }}</span>
                        <small>{{ __('or click to browse · PNG, JPEG or WebP up to 4 MB') }}</small>
                    </div>
                    <div wire:loading.flex wire:target="photo" class="align-items-center gap-2 mt-2 small text-muted"><span class="spinner-border spinner-border-sm text-primary"></span>{{ __('Uploading...') }}</div>
                    @if ($preview)
                        <div class="mt-3 position-relative d-inline-block">
                            <div class="rounded-3 border overflow-hidden d-flex align-items-center justify-content-center" style="width:180px;height:100px;background-color:#f8fafc;border-color:#e2e8f0">
                                <img src="{{ $preview }}" alt="{{ __($config['preview']) }}" style="width:180px;height:100px;object-fit:cover;display:block">
                            </div>
                            <button type="button" class="position-absolute d-flex align-items-center justify-content-center rounded-circle border-0 text-white shadow-sm" style="top:-6px;right:-6px;width:22px;height:22px;background-color:#ef4444;cursor:pointer;padding:0;z-index:2" wire:click="removePhoto" aria-label="{{ __('Remove image') }}" title="{{ __('Remove image') }}"><x-icon name="X" :size="13" stroke-width="2.5" /></button>
                        </div>
                    @endif
                    @isset($fieldErrors['image'])
                        <div class="invalid-feedback d-block mt-1">{{ __($fieldErrors['image']) }}</div>
                    @endisset

                    @if ($config['showCode'])
                        <div class="form-floating form-floating-outline my-3">
                            <input id="bannerCode" type="text" class="form-control" placeholder="{{ __('Code') }}" value="{{ $editing?->code ?? __('Generated on save') }}" readonly />
                            <label for="bannerCode">{{ __('Code') }}</label>
                        </div>
                    @endif
                    <div class="form-floating form-floating-outline my-3">
                        <input id="sortOrder" type="number" class="form-control" placeholder="{{ __('Sort order') }}" value="{{ $editing?->sortOrder ?? $nextSortOrder }}" disabled readonly />
                        <label for="sortOrder">{{ __('Sort Order') }} <span class="text-danger">*</span></label>
                    </div>
                    <label @class(['sidepan-status-card', 'mt-3' => $config['kind'] === 'slider', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                        <span class="status-label-group"><span class="status-title">{{ __('Status') }}</span><span class="status-subtitle">{{ __($config['statusSubtitle']) }}</span></span>
                        <span class="status-control-group">
                            <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                            <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer"><input type="checkbox" role="switch" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" /><span class="slider"></span></span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save,photo">
                        <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $editing ? __($config['update']) : __($config['saveLabel']) }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => []]) as $preview => $confirm)
    @if ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __($config['entity'])])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __(strtolower($config['entity'])) }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __(strtolower($config['entity']))]) }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach

    <livewire:admin.code-images />
</div>
</x-admin.panel>
</div>
