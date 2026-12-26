<style>body { overflow: hidden; }</style>
<div class="custom-sidepan-backdrop open"></div>
<div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="userChangePasswordTitle" x-data x-on:keydown.escape.window="$wire.closePassword()">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                <x-icon name="KeyRound" :size="19" />
            </div>
            <div>
                <h5 id="userChangePasswordTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Change Password') }}</h5>
                <small class="text-muted" style="font-size:12px">{{ __('Set new password for this user account') }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closePassword" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <form wire:submit="savePassword" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
        <div class="custom-sidepan-body">
            <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded-3 border" style="background-color:#f8fafc;border-color:#e2e8f0 !important">
                <div class="d-flex align-items-center justify-content-center rounded-circle fw-bold text-white flex-shrink-0" style="width:38px;height:38px;background-color:#2563EB;font-size:13px">{{ $initials($passwordUser->name) }}</div>
                <div class="overflow-hidden">
                    <div class="fw-semibold text-heading text-truncate" style="font-size:13.5px" translate="no">{{ $passwordUser->name }}</div>
                    <div class="text-muted small text-truncate" style="font-size:12px">{{ $passwordUser->email }}</div>
                </div>
            </div>

            @foreach ([['newPassword', 'adminUserNewPassword', 'New Password', 'At least 10 characters'], ['confirmNewPassword', 'adminUserConfirmPassword', 'Confirm New Password', 'Re-enter new password']] as [$field, $id, $label, $placeholder])
                <div class="mb-4 text-start" x-data="{ show: {{ $showGenerated ? 'true' : 'false' }} }" wire:key="{{ $field }}-{{ $showGenerated ? 'shown' : 'hidden' }}">
                    <div class="form-floating form-floating-outline position-relative">
                        <input x-bind:type="show ? 'text' : 'password'" type="password" id="{{ $id }}" name="{{ $field }}" placeholder="{{ __($placeholder) }}"
                            @class(['form-control', 'password-with-actions' => $field === 'newPassword', 'has-value' => $field === 'newPassword' && $newPassword !== '', 'is-invalid' => isset($fieldErrors[$field])])
                            wire:model="{{ $field }}" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                        <label for="{{ $id }}">{{ __($label) }} <span class="text-danger">*</span></label>
                        @if ($field === 'newPassword')
                            @include('livewire.admin.partials.password-actions', ['value' => $newPassword, 'generate' => 'generateNewPassword'])
                        @else
                            <span role="button" class="password-toggle-btn" x-on:click="show = !show" x-on:mousedown.prevent x-bind:aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))">
                                <span x-show="show" x-cloak><x-icon name="Eye" :size="16" /></span>
                                <span x-show="!show"><x-icon name="EyeOff" :size="16" /></span>
                            </span>
                        @endif
                    </div>
                    @isset($fieldErrors[$field])
                        <div class="invalid-feedback d-block mt-1 ps-1" style="font-size:12px">{{ __($fieldErrors[$field]) }}</div>
                    @endisset
                    @if ($field === 'newPassword')
                        <small class="text-muted d-block mt-1 ps-1" style="font-size:11.5px">{{ __('Minimum 10 characters with letters and numbers.') }}</small>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="custom-sidepan-footer">
            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closePassword" wire:loading.attr="disabled" wire:target="savePassword">
                <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
            </button>
            <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="savePassword">
                <span wire:loading.flex wire:target="savePassword" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                <span wire:loading.remove wire:target="savePassword"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ __('Save Password') }}</span></span>
            </button>
        </div>
    </form>
</div>
