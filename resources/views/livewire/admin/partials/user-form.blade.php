<style>body { overflow: hidden; }</style>
<div class="custom-sidepan-backdrop open"></div>
<div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="userOffcanvasTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                <x-icon name="UserCheck" :size="20" />
            </div>
            <div>
                <h5 id="userOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit User') : __('Add New User') }}</h5>
                <small class="text-muted" style="font-size:12px">{{ $editingId ? __('Update existing user profile and access details') : __('Create a new user account with role access') }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeForm" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <form wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
        <div class="custom-sidepan-body">
            @foreach ([['name', 'userName', 'Full Name', 'Enter full name', 'text', 100], ['email', 'userEmail', 'Email Address', 'Enter email address', 'email', 150], ['phone', 'userPhone', 'Phone Number', 'Enter 10-digit phone number', 'tel', 10]] as [$field, $id, $label, $placeholder, $type, $max])
                <div class="mb-4 text-start">
                    <div class="form-floating form-floating-outline">
                        <input type="{{ $type }}" id="{{ $id }}" name="{{ $field }}" @class(['form-control', 'is-invalid' => isset($fieldErrors[$field])]) placeholder="{{ __($placeholder) }}" maxlength="{{ $max }}"
                            wire:model="{{ $field }}" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()"
                            @if ($field === 'phone') inputmode="numeric" x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 10)" @endif />
                        <label for="{{ $id }}">{{ __($label) }} <span class="text-danger">*</span></label>
                    </div>
                    @isset($fieldErrors[$field])
                        <div class="invalid-feedback d-block mt-1 ps-1" style="font-size:11.5px">{{ __($fieldErrors[$field]) }}</div>
                    @endisset
                </div>
            @endforeach

            <div class="mb-4 text-start">
                @if ($primaryEdit)
                    <div class="form-floating form-floating-outline">
                        <input type="text" class="form-control" value="Super Admin" disabled />
                        <label>{{ __('Role') }} <span class="text-danger">*</span></label>
                    </div>
                @else
                    <x-business.select wire:model.live="roleId" :options="$roles" label="Role" placeholder="Select Role..." search="Search role..." empty="No role matching &quot;:query&quot;"
                        :error="$fieldErrors['roleId'] ?? null" :disabled="$selfEdit" :clearable="! $selfEdit" required />
                @endif
                @if ($primaryEdit)
                    <small class="text-muted d-block mt-1" style="font-size:11.5px">{{ __('Super Admin role cannot be changed.') }}</small>
                @elseif ($selfEdit)
                    <small class="text-muted d-block mt-1" style="font-size:11.5px">{{ __('You cannot change your own role.') }}</small>
                @elseif ((int) $roleId === 1)
                    <small class="text-primary d-block mt-1" style="font-size:11.5px">{{ __('Super Admin automatically has full access to all system permissions.') }}</small>
                @endif
            </div>

            @unless ($editingId)
                @foreach ([['password', 'userPassword', 'Password', 'Enter strong password (min 6 chars)'], ['confirmPassword', 'userConfirmPassword', 'Confirm Password', 'Confirm your password']] as [$field, $id, $label, $placeholder])
                    <div class="mb-4 text-start" x-data="{ show: {{ $showGenerated ? 'true' : 'false' }} }" wire:key="{{ $field }}-{{ $showGenerated ? 'shown' : 'hidden' }}">
                        <div class="form-floating form-floating-outline position-relative">
                            <input x-bind:type="show ? 'text' : 'password'" type="password" id="{{ $id }}" name="{{ $field }}" placeholder="{{ __($placeholder) }}"
                                @class(['form-control', 'password-with-actions' => $field === 'password', 'has-value' => $field === 'password' && $password !== '', 'is-invalid' => isset($fieldErrors[$field])])
                                wire:model="{{ $field }}" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                            <label for="{{ $id }}">{{ __($label) }} <span class="text-danger">*</span></label>
                            @if ($field === 'password')
                                @include('livewire.admin.partials.password-actions', ['value' => $password, 'generate' => 'generatePassword'])
                            @else
                                <span role="button" class="password-toggle-btn" x-on:click="show = !show" x-on:mousedown.prevent x-bind:aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))">
                                    <span x-show="show" x-cloak><x-icon name="Eye" :size="16" /></span>
                                    <span x-show="!show"><x-icon name="EyeOff" :size="16" /></span>
                                </span>
                            @endif
                        </div>
                        @isset($fieldErrors[$field])
                            <div class="invalid-feedback d-block mt-1 ps-1" style="font-size:11.5px">{{ __($fieldErrors[$field]) }}</div>
                        @endisset
                    </div>
                @endforeach
            @endunless

            @php($locked = $primaryEdit || $selfEdit)
            <label @class(['sidepan-status-card mb-4', 'is-active' => $formStatus === 1]) style="cursor:{{ $locked ? 'not-allowed' : 'pointer' }}">
                <span class="status-label-group">
                    <span class="status-title">{{ __('Status') }}</span>
                    <span class="status-subtitle">{{ $formStatus === 1 ? __('User account is active and can log in') : __('User account is deactivated and cannot log in') }}</span>
                    @if ($primaryEdit)
                        <small class="text-muted d-block mt-1" style="font-size:11px">{{ __('Super Admin user status cannot be deactivated.') }}</small>
                    @elseif ($selfEdit)
                        <small class="text-muted d-block mt-1" style="font-size:11px">{{ __('You cannot deactivate your own account.') }}</small>
                    @endif
                </span>
                <span class="status-control-group">
                    <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                    <span class="custom-table-switch m-0" title="{{ $primaryEdit ? __('Super Admin status cannot be changed') : ($selfEdit ? __('You cannot deactivate your own account') : __('Click to toggle status')) }}" style="cursor:{{ $locked ? 'not-allowed' : 'pointer' }}">
                        <input type="checkbox" role="switch" id="userStatusSwitch" @checked($formStatus === 1) @disabled($locked) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                        <span class="slider"></span>
                    </span>
                </span>
            </label>
        </div>

        <div class="custom-sidepan-footer">
            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save">
                <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
            </button>
            <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $editingId ? __('Update User') : __('Save User') }}</span></span>
            </button>
        </div>
    </form>
</div>
