@php
    $label = ucfirst($resource);
@endphp
<div>
@if ($open)
    <style>body { overflow: hidden; }</style>
    <div class="custom-sidepan-backdrop open"></div>
    <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="{{ $resource }}BulkImageUploadTitle" style="max-width:600px;width:100%"
        x-data="{ drag: false, uploading: false, percent: 0 }"
        x-on:livewire-upload-start="uploading = true; percent = 0"
        x-on:livewire-upload-progress="percent = Math.min(99, $event.detail.progress)"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-error="uploading = false"
        x-on:livewire-upload-cancel="uploading = false">
        <div class="custom-sidepan-header">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="FileArchive" :size="20" /></div>
                <div>
                    <h5 id="{{ $resource }}BulkImageUploadTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Bulk Image Upload') }}</h5>
                    <small class="text-muted" style="font-size:12px">{{ __('Upload and update :resource images via ZIP archive', ['resource' => __($resource)]) }}</small>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="close" wire:loading.attr="disabled" wire:target="process" x-bind:disabled="uploading" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
        </div>

        <form wire:submit="process" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
            <div class="custom-sidepan-body p-4" style="overflow-y:auto">
                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ __(':label Images ZIP Archive', ['label' => __($label)]) }} <span class="text-danger">*</span></label>
                    <input type="file" x-ref="zip" accept=".zip,application/zip,application/x-zip-compressed" hidden wire:model="archiveUpload" />
                    @if (! $archive)
                        <div @class(['banner-upload-box', 'border-danger' => $fileError]) x-bind:class="drag && 'is-drag-active'" style="min-height:150px" role="button" tabindex="0"
                            x-on:click="!uploading && $refs.zip.click()" x-on:keydown.enter="!uploading && $refs.zip.click()"
                            x-on:dragenter.prevent="drag = !uploading" x-on:dragover.prevent="drag = !uploading" x-on:dragleave="if ($event.currentTarget === $event.target) drag = false"
                            x-on:drop.prevent="drag = false; if (!uploading && $event.dataTransfer.files.length) $event.dataTransfer.files.length === 1 ? $wire.upload('archiveUpload', $event.dataTransfer.files[0]) : $dispatch('toast', { type: 'error', message: @js(__('Please select a valid ZIP archive file (.zip).')) })">
                            <x-icon name="Upload" :size="26" class="text-primary mb-2" />
                            <span class="fw-semibold" style="font-size:13px">{{ __('Drag & drop a ZIP file here') }}</span>
                            <small>{{ __('or click to browse · ZIP file up to 250 MB') }}</small>
                        </div>
                    @else
                        <div class="border rounded-3 p-3 bg-white d-flex align-items-center justify-content-between gap-3 shadow-none" style="border-color:{{ $fileError ? '#ef4444' : '#e2e8f0' }} !important">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:42px;height:42px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="FileArchive" :size="22" /></div>
                                <div class="min-w-0">
                                    <div class="fw-semibold text-heading text-truncate" style="font-size:13.5px">{{ $archive->getClientOriginalName() }}</div>
                                    <small class="text-muted" style="font-size:12px">{{ number_format($archive->getSize() / (1024 * 1024), 2) }} MB · {{ __('ZIP Archive') }}</small>
                                </div>
                            </div>
                            <div class="flex-shrink-0" wire:loading.remove wire:target="process"><div class="d-flex align-items-center gap-2" x-show.important="!uploading">
                                <button type="button" class="preview-action-btn-edit" x-on:click="$refs.zip.click()" title="{{ __('Change ZIP file') }}" aria-label="{{ __('Change ZIP file') }}"><x-icon name="Pencil" :size="15" /></button>
                                <button type="button" class="preview-action-btn-remove" wire:click="removeArchive" title="{{ __('Remove file') }}" aria-label="{{ __('Remove file') }}"><x-icon name="Trash2" :size="15" /></button>
                            </div></div>
                        </div>
                    @endif
                    @if ($fileError)
                        <div class="invalid-feedback d-block mt-1 ps-1">{{ __($fileError) }}</div>
                    @elseif ($errors->has('archiveUpload'))
                        <div class="invalid-feedback d-block mt-1 ps-1">{{ __('The ZIP file cannot exceed 250 MB.') }}</div>
                    @endif
                </div>

                <div class="p-3 rounded-3 mb-3 border" style="background-color:#f8fafc;border-color:#e2e8f0">
                    <div class="d-flex align-items-start gap-2.5">
                        <x-icon name="Info" :size="18" class="text-primary flex-shrink-0 mt-0.5" />
                        <div class="small text-muted" style="font-size:12.5px;line-height:1.55">
                            <div class="fw-semibold text-heading mb-1" style="font-size:13px">{{ __('ZIP File Structure & Naming Rules:') }}</div>
                            <p class="mb-1.5">{{ __('Name each image file with the 6-digit :label Code', ['label' => __($label)]) }} ({{ __('e.g.') }} <code>518392.jpg</code>, <code>639201.png</code>).</p>
                            <ul class="mb-0 ps-3" style="list-style-type:disc">
                                <li>{{ __('If the code matches an existing :resource, its image will be', ['resource' => __($resource)]) }} <strong>{{ __('updated') }}</strong>.</li>
                                <li>{{ __('Images without a matching :resource code are skipped.', ['resource' => __($resource)]) }}</li>
                                <li>{{ __('Supported formats: JPG, JPEG, PNG, WebP (up to 4 MB per image; ZIP up to 250 MB).') }}</li>
                                <li>{{ __('Images are updated locally first and automatically queued for background Google Drive sync.') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 mb-3 border bg-white shadow-sm" style="border-color:#dbeafe" x-show="uploading" x-cloak>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-heading d-flex align-items-center gap-2"><span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>{{ __('Uploading ZIP archive…') }}</span>
                        <span class="small fw-bold text-primary" x-text="percent + '%'"></span>
                    </div>
                    <div class="progress" style="height:6px"><div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" x-bind:style="{ width: percent + '%' }"></div></div>
                    <div class="text-muted mt-2" style="font-size:11.5px">{{ __('Please do not close this side panel until processing completes.') }}</div>
                </div>
                <div class="p-3 rounded-3 mb-3 border bg-white shadow-sm" style="border-color:#dbeafe" wire:loading.block wire:target="process">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-heading d-flex align-items-center gap-2"><span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>{{ __('ZIP received. Extracting and synchronizing :resource images…', ['resource' => __($resource)]) }}</span>
                        <span class="small fw-bold text-primary">100%</span>
                    </div>
                    <div class="progress" style="height:6px"><div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width:100%"></div></div>
                    <div class="text-muted mt-2" style="font-size:11.5px">{{ __('Please do not close this side panel until processing completes.') }}</div>
                </div>
            </div>

            <div class="custom-sidepan-footer">
                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="close" wire:loading.attr="disabled" wire:target="process" x-bind:disabled="uploading"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" @disabled(! $archive) wire:loading.attr="disabled" wire:target="process,archiveUpload" x-bind:disabled="uploading || {{ $archive ? 'false' : 'true' }}">
                    <span wire:loading.flex wire:target="process" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>{{ __('Processing ZIP…') }}</span></span>
                    <span wire:loading.remove wire:target="process"><span class="d-inline-flex align-items-center"><x-icon name="Upload" :size="16" class="me-2" /><span>{{ __('Upload & Process ZIP') }}</span></span></span>
                </button>
            </div>
        </form>
    </div>
@endif
</div>
