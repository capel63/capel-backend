@php
    $preview = $photo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile ? $photo->temporaryUrl() : (! $imageRemoved ? \App\Support\WebImage::url($editing?->image) : null);
@endphp
<style>body { overflow: hidden; }</style>
<div class="custom-sidepan-backdrop open"></div>
<div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="categoryOffcanvasTitle" x-data="{ drag: false }" x-on:keydown.escape.window="$wire.closeForm()">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="LayoutGrid" :size="20" /></div>
            <div>
                <h5 id="categoryOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit Category') : __('Add New Category') }}</h5>
                <small class="text-muted" style="font-size:12px">{{ $editingId ? __('Update existing category details and status') : __('Create a new category for classification') }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeForm" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
    </div>

    <form wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
        <div class="custom-sidepan-body">
            <div class="form-floating form-floating-outline mb-3">
                <input id="categoryCode" type="text" class="form-control" placeholder="{{ __('Code') }}" value="{{ $editing?->code ?? __('Generated on save') }}" readonly />
                <label for="categoryCode">{{ __('Code') }}</label>
            </div>
            <div class="form-floating form-floating-outline mb-3">
                <input type="text" id="categoryName" name="name" @class(['form-control', 'is-invalid' => isset($fieldErrors['name'])]) placeholder="{{ __('Enter category name') }}" maxlength="100" autofocus
                    wire:model="name" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                <label for="categoryName">{{ __('Category Name') }} <span class="text-danger">*</span></label>
                @isset($fieldErrors['name'])
                    <div class="invalid-feedback d-block">{{ __($fieldErrors['name']) }}</div>
                @endisset
            </div>

            <label class="form-label fw-semibold">{{ __('Category Image') }} <span class="text-danger">*</span></label>
            <input type="file" x-ref="photo" accept="image/png,image/jpeg,image/webp" hidden wire:model="photo" />
            <div @class(['banner-upload-box', 'border-danger' => isset($fieldErrors['image'])]) x-bind:class="drag && 'is-drag-active'" role="button" tabindex="0"
                x-on:click="$refs.photo.click()" x-on:keydown.enter="$refs.photo.click()"
                x-on:dragenter.prevent="drag = true" x-on:dragover.prevent="drag = true" x-on:dragleave="if ($event.currentTarget === $event.target) drag = false"
                x-on:drop.prevent="drag = false; $event.dataTransfer.files.length && $wire.upload('photo', $event.dataTransfer.files[0])">
                <x-icon name="Upload" :size="26" class="text-primary mb-2" />
                <span class="fw-semibold">{{ __('Drag & drop an image here') }}</span>
                <small>{{ __('or click to browse · PNG, JPEG or WebP up to 4 MB') }}</small>
            </div>
            <div wire:loading.flex wire:target="photo" class="align-items-center gap-2 mt-2 small text-muted"><span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>{{ __('Uploading...') }}</div>

            @if ($preview)
                <div class="mt-3 position-relative d-inline-block">
                    <div class="rounded-3 border overflow-hidden d-flex align-items-center justify-content-center" style="width:100px;height:100px;background-color:#f8fafc;border-color:#e2e8f0">
                        <img src="{{ $preview }}" alt="{{ __('Category preview') }}" style="width:100px;height:100px;object-fit:cover;display:block">
                    </div>
                    <button type="button" class="position-absolute d-flex align-items-center justify-content-center rounded-circle border-0 text-white shadow-sm" wire:click="removePhoto"
                        style="top:-6px;right:-6px;width:22px;height:22px;background-color:#ef4444;cursor:pointer;padding:0;z-index:2" aria-label="{{ __('Remove image') }}" title="{{ __('Remove image') }}">
                        <x-icon name="X" :size="13" stroke-width="2.5" />
                    </button>
                </div>
            @endif
            @isset($fieldErrors['image'])
                <div class="invalid-feedback d-block mt-1">{{ __($fieldErrors['image']) }}</div>
            @endisset

            <label @class(['sidepan-status-card mt-4 mb-4', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                <span class="status-label-group">
                    <span class="status-title">{{ __('Status') }}</span>
                    <span class="status-subtitle">{{ $formStatus === 1 ? __('Category is active and visible in records') : __('Category is deactivated and hidden in records') }}</span>
                </span>
                <span class="status-control-group">
                    <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                    <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                        <input type="checkbox" role="switch" id="categoryStatusSwitch" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                        <span class="slider"></span>
                    </span>
                </span>
            </label>
        </div>

        <div class="custom-sidepan-footer">
            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
            <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save,photo">
                <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $editingId ? __('Update Category') : __('Save Category') }}</span></span>
            </button>
        </div>
    </form>
</div>
