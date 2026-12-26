<div>
@if ($open)
    <style>body { overflow: hidden; }</style>
    <div class="custom-sidepan-backdrop open"></div>
    <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="changePasswordTitle" x-on:keydown.escape.window="$wire.close()">
        <div class="custom-sidepan-header">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB">
                    <x-icon name="Lock" :size="19" />
                </div>
                <div>
                    <h5 id="changePasswordTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Change Password') }}</h5>
                    <small class="text-muted" style="font-size:12px">{{ __('Update your account password safely') }}</small>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="close" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
                <x-icon name="X" :size="20" />
            </button>
        </div>

        <form id="changePasswordForm" wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
            <div class="custom-sidepan-body">
                @foreach ([
                    'currentPassword' => ['Current Password', 'Enter current password', 'mb-4'],
                    'newPassword' => ['New Password', 'At least 10 characters', 'mb-4'],
                    'confirmPassword' => ['Confirm New Password', 'Re-enter new password', 'mb-4 pb-2'],
                ] as $field => [$label, $placeholder, $spacing])
                    <div class="{{ $spacing }} text-start" x-data="{ show: {{ $showGenerated && $field !== 'currentPassword' ? 'true' : 'false' }} }" wire:key="{{ $field }}-{{ $showGenerated ? 'shown' : 'hidden' }}">
                        <div class="form-floating form-floating-outline position-relative">
                            <input x-bind:type="show ? 'text' : 'password'" type="password" id="{{ $field }}" name="{{ $field }}"
                                @class(['form-control', 'password-with-actions' => $field === 'newPassword', 'has-value' => $field === 'newPassword' && $newPassword !== '', 'is-invalid' => isset($fieldErrors[$field])])
                                placeholder="{{ __($placeholder) }}" wire:model="{{ $field }}" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                            <label for="{{ $field }}">{{ __($label) }} <span class="text-danger">*</span></label>
                            @if ($field === 'newPassword')
                                <div class="password-field-actions" x-data="{ copied: false }">
                                    <button type="button" class="password-field-action-btn generate-btn" wire:click="generate" x-on:mousedown.prevent title="{{ __('Generate 10-character strong password') }}" aria-label="{{ __('Generate 10-character strong password') }}">
                                        <x-icon name="Sparkles" :size="15" />
                                    </button>
                                    @if ($newPassword !== '')
                                        <button type="button" class="password-field-action-btn" x-bind:class="{ 'copied-btn': copied }" x-on:mousedown.prevent
                                            x-on:click="navigator.clipboard.writeText($wire.newPassword).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => {})"
                                            x-bind:title="copied ? @js(__('Copied!')) : @js(__('Copy password'))" x-bind:aria-label="copied ? @js(__('Copied')) : @js(__('Copy password'))">
                                            <span x-show="copied" x-cloak><x-icon name="Check" :size="14" /></span>
                                            <span x-show="!copied"><x-icon name="Copy" :size="14" /></span>
                                        </button>
                                    @endif
                                    <button type="button" class="password-field-action-btn" x-on:click="show = !show" x-on:mousedown.prevent x-bind:title="show ? @js(__('Hide password')) : @js(__('Show password'))" x-bind:aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))">
                                        <span x-show="show" x-cloak><x-icon name="EyeOff" :size="16" /></span>
                                        <span x-show="!show"><x-icon name="Eye" :size="16" /></span>
                                    </button>
                                </div>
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
                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="close" wire:loading.attr="disabled" wire:target="save">
                    <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
                </button>
                <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                    <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ __('Save Changes') }}</span></span>
                </button>
            </div>
        </form>
    </div>
@endif
</div>
