@php
    $ready = $result['ready'] ?? 0;
    $queued = $result['queued'] ?? 0;
    $skipped = $result['skipped'] ?? 0;
    $allFiles = count($result['files'] ?? []);
    $columns = [['#', 'index', '65px', 'center'], ['File Name', 'filename', '280px', null], ['Product / Target', 'productName', '220px', null],
        ['Placement', 'placement', '140px', null], ['Status', 'status', '120px', 'center'], ['Details / Reason', 'reason', null, null]];
    $searchText = trim($search);
@endphp
<div>
@if ($uploadOpen || $reviewOpen)
    <style>body { overflow: hidden; }</style>
@endif

@if ($uploadOpen)
    <div class="custom-sidepan-backdrop open"></div>
    <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="bulkImageUploadTitle" style="max-width:600px;width:100%"
        x-data="{ drag: false, uploading: false, percent: 0 }"
        x-on:livewire-upload-start="uploading = true; percent = 0"
        x-on:livewire-upload-progress="percent = $event.detail.progress"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-error="uploading = false"
        x-on:livewire-upload-cancel="uploading = false">
        <div class="custom-sidepan-header">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="FileArchive" :size="20" />
                </div>
                <div>
                    <h5 id="bulkImageUploadTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Bulk Image Upload') }}</h5>
                    <small class="text-muted" style="font-size:12px">{{ __('Upload product and variation images via ZIP archive') }}</small>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeUpload" wire:loading.attr="disabled" wire:target="preview" x-bind:disabled="uploading"
                aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
                <x-icon name="X" :size="20" />
            </button>
        </div>

        <form wire:submit="preview" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
            <div class="custom-sidepan-body p-4" style="overflow-y:auto">
                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ __('Product Images ZIP Archive') }} <span class="text-danger">*</span></label>
                    <input type="file" x-ref="zip" accept=".zip,application/zip" hidden wire:model="archiveUpload" />
                    @if (! $archive)
                        <div @class(['banner-upload-box', 'border-danger' => $fileError]) x-bind:class="drag && 'is-drag-active'" style="min-height:150px" role="button" tabindex="0"
                            x-on:click="!uploading && $refs.zip.click()" x-on:keydown.enter="!uploading && $refs.zip.click()"
                            x-on:dragenter.prevent="drag = !uploading" x-on:dragover.prevent="drag = !uploading"
                            x-on:dragleave="if ($event.currentTarget === $event.target) drag = false"
                            x-on:drop.prevent="drag = false; if (!uploading && $event.dataTransfer.files.length) $event.dataTransfer.files.length === 1 ? (uploading = true, percent = 0, $wire.upload('archiveUpload', $event.dataTransfer.files[0], () => uploading = false, () => uploading = false, (e) => percent = e.detail.progress)) : $dispatch('toast', { type: 'error', message: @js(__('Please select a valid ZIP archive (.zip).')) })">
                            <x-icon name="Upload" :size="26" class="text-primary mb-2" />
                            <span class="fw-semibold" style="font-size:13px">{{ __('Drag & drop a ZIP file here') }}</span>
                            <small>{{ __('or click to browse · ZIP file up to 500 MB') }}</small>
                        </div>
                    @else
                        <div class="border rounded-3 p-3 bg-white d-flex align-items-center justify-content-between gap-3 shadow-none" style="border-color:{{ $fileError ? '#ef4444' : '#e2e8f0' }} !important">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:42px;height:42px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                                    <x-icon name="FileArchive" :size="22" />
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-semibold text-heading text-truncate" style="font-size:13.5px">{{ $archive->getClientOriginalName() }}</div>
                                    <small class="text-muted" style="font-size:12px">{{ number_format($archive->getSize() / (1024 * 1024), 2) }} MB · {{ __('ZIP Archive') }}</small>
                                </div>
                            </div>
                            <div class="flex-shrink-0" wire:loading.remove wire:target="preview"><div class="d-flex align-items-center gap-2" x-show.important="!uploading">
                                <button type="button" class="preview-action-btn-edit" x-on:click="$refs.zip.click()" title="{{ __('Change ZIP file') }}" aria-label="{{ __('Change ZIP file') }}"><x-icon name="Pencil" :size="15" /></button>
                                <button type="button" class="preview-action-btn-remove" wire:click="removeArchive" title="{{ __('Remove file') }}" aria-label="{{ __('Remove file') }}"><x-icon name="Trash2" :size="15" /></button>
                            </div></div>
                        </div>
                    @endif
                    @if ($fileError)
                        <div class="invalid-feedback d-block mt-1 ps-1">{{ __($fileError) }}</div>
                    @elseif ($errors->has('archiveUpload'))
                        <div class="invalid-feedback d-block mt-1 ps-1">{{ __('The ZIP file cannot exceed 500 MB.') }}</div>
                    @endif
                </div>

                <div class="p-3 rounded-3 mb-3 border" style="background-color:#f8fafc;border-color:#e2e8f0">
                    <div class="d-flex align-items-start gap-2.5">
                        <x-icon name="Info" :size="18" class="text-primary flex-shrink-0 mt-0.5" />
                        <div class="small text-muted" style="font-size:12.5px;line-height:1.55">
                            <div class="fw-semibold text-heading mb-1" style="font-size:13px">{{ __('ZIP File Structure & Naming Rules:') }}</div>
                            <p class="mb-1.5">{{ __('Images inside the ZIP must follow the pattern:') }} <code>&lt;SKU&gt;_&lt;number&gt;.&lt;ext&gt;</code> ({{ __('e.g.') }} <code>CAP-26119120-CRATES-10_1.jpg</code>).</p>
                            <ul class="mb-2 ps-3" style="list-style-type:disc">
                                <li><code>_1</code> {{ __('sets the') }} <strong>{{ __('Primary image') }}</strong> {{ __('(moves to additional if primary exists).') }}</li>
                                <li><code>_2</code> {{ __('to') }} <code>_9</code> {{ __('add as') }} <strong>{{ __('Additional images') }}</strong> {{ __('(max 8 per product).') }}</li>
                                <li>{{ __('Use Variation SKU for') }} <strong>{{ __('Variation images') }}</strong> {{ __('(max 2 per variation).') }}</li>
                                <li>{{ __('Formats: JPG, PNG, WebP (max 4 MB each; ZIP up to 500 MB & 250 entries).') }}</li>
                            </ul>
                            <a href="/sample-product-images.zip" download="sample-product-images.zip" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-2 py-1 px-2.5" style="font-size:12px">
                                <x-icon name="Download" :size="14" />
                                {{ __('Download Sample ZIP') }}
                            </a>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 mb-3 border bg-white shadow-sm" style="border-color:#dbeafe" x-show="uploading" x-cloak>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-heading d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                            <span>{{ __('Uploading ZIP Archive…') }} <span x-text="percent + '%'"></span></span>
                        </span>
                        <span class="badge bg-label-primary fw-bold" x-text="percent + '%'"></span>
                    </div>
                    <div class="progress" style="height:7px">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" x-bind:style="{ width: percent + '%' }"></div>
                    </div>
                </div>
                <div class="p-3 rounded-3 mb-3 border bg-white shadow-sm" style="border-color:#dbeafe" wire:loading.block wire:target="preview">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-heading d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                            {{ __('ZIP received. Validating & matching SKUs…') }}
                        </span>
                        <span class="badge bg-label-primary fw-bold">100%</span>
                    </div>
                    <div class="progress" style="height:7px"><div class="progress-bar progress-bar-striped progress-bar-animated bg-primary w-100" role="progressbar"></div></div>
                </div>
            </div>

            <div class="custom-sidepan-footer">
                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeUpload" wire:loading.attr="disabled" wire:target="preview" x-bind:disabled="uploading">
                    <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
                </button>
                <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" @disabled(! $archive) wire:loading.attr="disabled" wire:target="preview" x-bind:disabled="uploading || {{ $archive ? 'false' : 'true' }}">
                    <span wire:loading.remove wire:target="preview"><span class="d-inline-flex align-items-center"><x-icon name="FileArchive" :size="16" class="me-2" />{{ __('Preview ZIP') }}</span></span>
                    <span wire:loading.flex wire:target="preview" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Checking ZIP…') }}</span>
                </button>
            </div>
        </form>
    </div>
@endif

@if ($reviewOpen && $result)
    <div class="custom-sidepan-backdrop open"></div>
    <div class="custom-sidepan bulk-image-review-sidepan open" role="dialog" aria-modal="true" aria-labelledby="bulkImageReviewTitle">
        <div class="custom-sidepan-header">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="FileCheck" :size="20" />
                </div>
                <div>
                    <h5 id="bulkImageReviewTitle" class="fw-semibold fs-6 mb-0 text-heading">
                        {{ $complete ? __(':count Images Queued for Drive Sync', ['count' => $queued]) : __(':count Images Ready to Upload', ['count' => $ready]) }}
                    </h5>
                    <small class="text-muted" style="font-size:12px">
                        {{ $skipped > 0 ? __(':count files skipped due to limits or unmatched SKUs', ['count' => $skipped]) : __('All images in ZIP matched successfully') }}
                    </small>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeReview" wire:loading.attr="disabled" wire:target="uploadImages"
                aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
                <x-icon name="X" :size="20" />
            </button>
        </div>

        <div class="custom-sidepan-body p-4 d-flex flex-column gap-3 overflow-y-auto">
            <div class="modern-datatable-card border rounded-3 overflow-hidden shadow-none flex-grow-1 d-flex flex-column">
                <div class="modern-datatable-toolbar">
                    <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <div class="table-filter-pills">
                                <button type="button" @class(['table-filter-pill-btn', 'active' => $tab === 'all']) wire:click="setTab('all')">{{ __('All Files') }} <span class="pill-count-badge">{{ $allFiles }}</span></button>
                                <button type="button" @class(['table-filter-pill-btn', 'active' => $tab === 'ready']) wire:click="setTab('ready')">{{ __('Ready') }} <span class="pill-count-badge">{{ $ready }}</span></button>
                                @if ($skipped > 0)
                                    <button type="button" @class(['table-filter-pill-btn', 'active' => $tab === 'skipped']) wire:click="setTab('skipped')">{{ __('Skipped') }} <span class="pill-count-badge">{{ $skipped }}</span></button>
                                @endif
                                @if ($queued > 0)
                                    <button type="button" @class(['table-filter-pill-btn', 'active' => $tab === 'queued']) wire:click="setTab('queued')">{{ __('Queued') }} <span class="pill-count-badge">{{ $queued }}</span></button>
                                @endif
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                            <div class="position-relative table-search-box-wrapper">
                                <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                                <input type="text" @class(['form-control form-control-sm modern-table-search-input', 'has-search-value' => $search !== '']) placeholder="{{ __('Search products...') }}" wire:model.live.debounce.300ms="search"
                                    style="height:38px;min-height:38px;max-height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }};padding-top:0;padding-bottom:0" />
                                @if ($search !== '')
                                    <button type="button" class="datatable-search-clear-btn" wire:click="$set('search', '')" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
                                @endif
                            </div>
                            <x-business.page-size :per-page="$perPage" />
                        </div>
                    </div>
                </div>

                <div class="table-responsive flex-grow-1" style="min-height:260px">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                @foreach ($columns as [$label, $field, $width, $align])
                                    <th class="sortable" @if ($width) style="width:{{ $width }}" @endif wire:click="sortBy('{{ $field }}')">
                                        <div @class(['d-flex align-items-center gap-1.5', 'justify-content-center' => $align === 'center'])>
                                            <span>{{ __($label) }}</span>
                                            <x-business.sort-icon :field="$field" :sort="$sort" :direction="$direction" />
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $number => $file)
                                @php
                                    $isSkipped = $file['status'] === 'skipped';
                                    $isQueued = $file['status'] === 'queued';
                                @endphp
                                <tr wire:key="file-{{ $file['index'] }}" style="background-color:{{ $isSkipped ? '#fffbfb' : '#ffffff' }}">
                                    <td class="text-center text-muted small">{{ ($page - 1) * $perPage + $number + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <x-icon name="FileImage" :size="16" :class="$isSkipped ? 'flex-shrink-0 text-danger' : 'flex-shrink-0 text-primary'" />
                                            <span class="fw-semibold text-heading text-nowrap" style="font-size:13px">{{ $file['filename'] }}</span>
                                        </div>
                                    </td>
                                    <td><span class="text-heading" style="font-size:13px">@if ($file['productName']){{ $file['productName'] }}@else<span class="text-muted">—</span>@endif</span></td>
                                    <td>
                                        @if ($file['placement'])
                                            <span class="badge bg-label-info text-capitalize" style="font-size:11.5px;font-weight:500">{{ __($file['placement']) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span @class(['badge', 'bg-label-danger' => $isSkipped, 'bg-label-success' => $isQueued, 'bg-label-primary' => ! $isSkipped && ! $isQueued]) style="font-size:11.5px;text-transform:capitalize">
                                            {{ $isSkipped ? __('Skipped') : ($isQueued ? __('Queued') : __('Ready')) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($isSkipped)
                                            <span class="text-danger d-flex align-items-center gap-1.5" style="font-size:12.5px"><x-icon name="AlertTriangle" :size="14" class="flex-shrink-0 text-danger" /><span>{{ __($file['reason']) }}</span></span>
                                        @else
                                            <span class="text-success d-flex align-items-center gap-1.5" style="font-size:12.5px">
                                                <x-icon name="CheckCircle2" :size="14" class="flex-shrink-0 text-success" />
                                                <span>{{ $isQueued ? __('Queued for Drive sync') : __('Ready as :placement image', ['placement' => __($file['placement'])]) }}</span>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Package" :size="26" /></div>
                                        <h6 class="fw-semibold text-heading mb-1">{{ __('No files match your search') }}</h6>
                                        <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No results found for ":query". Try a different keyword.', ['query' => $searchText]) : __('There are no files under the selected tab.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $tab !== 'all'" />
            </div>
        </div>

        <div class="custom-sidepan-footer justify-content-end gap-2">
            @if ($complete)
                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center gap-1.5" wire:click="closeReview"><x-icon name="RotateCcw" :size="15" />{{ __('Close') }}</button>
                <button type="button" class="btn btn-sidepan-save d-inline-flex align-items-center gap-1.5" wire:click="backToUpload"><x-icon name="Upload" :size="16" />{{ __('Upload Another ZIP') }}</button>
            @else
                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center gap-1.5" wire:click="backToUpload" wire:loading.attr="disabled" wire:target="uploadImages"><x-icon name="RotateCcw" :size="15" />{{ __('Back to Upload') }}</button>
                <button type="button" class="btn btn-sidepan-save d-inline-flex align-items-center gap-1.5" wire:click="uploadImages" @disabled($ready === 0) wire:loading.attr="disabled" wire:target="uploadImages">
                    <span wire:loading.remove wire:target="uploadImages"><span class="d-inline-flex align-items-center gap-1.5"><x-icon name="Save" :size="16" />{{ __('Upload :count Images', ['count' => $ready]) }}</span></span>
                    <span wire:loading.flex wire:target="uploadImages" class="align-items-center"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>{{ __('Uploading :count Images…', ['count' => $ready]) }}</span>
                </button>
            @endif
        </div>
    </div>
@endif
</div>
