<div>
    @if ($open)
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" style="width:480px;max-width:92vw" role="dialog" aria-modal="true" aria-labelledby="businessOffcanvasTitle" x-on:keydown.escape.window="$wire.set('open', false)">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB">
                        <x-icon name="Briefcase" :size="20" />
                    </div>
                    <div>
                        <h5 id="businessOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Business Profile') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ __('Update details for ID #:id', ['id' => $business->business_id]) }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="$set('open', false)" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
                    <x-icon name="X" :size="20" />
                </button>
            </div>

            <form wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
                <div class="custom-sidepan-body">
                    <div class="mb-3 p-3 rounded-3 d-flex align-items-center justify-content-between" style="background-color:#f8fafc;border:1px solid #e2e8f0">
                        <div>
                            <div class="text-muted small fw-medium" style="font-size:11.5px">{{ __('Business Unique ID') }}</div>
                            <div class="fw-bold fs-6 text-primary">#{{ $business->business_id }}</div>
                        </div>
                        <span class="badge bg-label-primary px-2.5 py-1.5 rounded-pill" style="font-size:11px">{{ __('Auto-Generated 8-Digit') }}</span>
                    </div>

                    @include('livewire.business.partials.details-fields', ['phoneMode' => 'readonly'])
                </div>

                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="$set('open', false)">
                        <x-icon name="RotateCcw" :size="15" class="me-2" />
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center">
                        <span wire:loading.flex wire:target="save" class="align-items-center">
                            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                            {{ __('Saving...') }}
                        </span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center">
                            <x-icon name="Save" :size="16" class="me-2" />
                            {{ __('Save Profile') }}
                        </span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
