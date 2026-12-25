<style>body { overflow: hidden; }</style>
<div class="custom-sidepan-backdrop open"></div>
<div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="subcategoryOffcanvasTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="Layers" :size="20" /></div>
            <div>
                <h5 id="subcategoryOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit Subcategory') : __('Add New Subcategory') }}</h5>
                <small class="text-muted" style="font-size:12px">{{ $editingId ? __('Update subcategory details and status') : __('Create a new subcategory linked to a category') }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeForm" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
    </div>

    <form wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
        <div class="custom-sidepan-body">
            <x-business.select wire:model.live="categoryId" :options="$categories" label="Category" placeholder="Select Category..." search="Search category..."
                empty="No category matching &quot;:query&quot;" :error="$fieldErrors['categoryId'] ?? null" avatar required />

            <div class="form-floating form-floating-outline mb-3">
                <input type="text" id="subcategoryName" name="name" @class(['form-control', 'is-invalid' => isset($fieldErrors['name'])]) placeholder="{{ __('Enter subcategory name') }}" maxlength="100" autofocus
                    wire:model="name" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                <label for="subcategoryName">{{ __('Subcategory Name') }} <span class="text-danger">*</span></label>
                @isset($fieldErrors['name'])
                    <div class="invalid-feedback d-block">{{ __($fieldErrors['name']) }}</div>
                @endisset
            </div>

            <label @class(['sidepan-status-card mb-4', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                <span class="status-label-group">
                    <span class="status-title">{{ __('Status') }}</span>
                    <span class="status-subtitle">{{ $formStatus === 1 ? __('Subcategory is active and visible in records') : __('Subcategory is deactivated and hidden in records') }}</span>
                </span>
                <span class="status-control-group">
                    <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                    <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                        <input type="checkbox" role="switch" id="subcategoryStatusSwitch" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                        <span class="slider"></span>
                    </span>
                </span>
            </label>
        </div>

        <div class="custom-sidepan-footer">
            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
            <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $editingId ? __('Update Subcategory') : __('Save Subcategory') }}</span></span>
            </button>
        </div>
    </form>
</div>
