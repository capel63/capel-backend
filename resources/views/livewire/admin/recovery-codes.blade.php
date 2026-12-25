<div>
@if ($open)
    <style>body { overflow: hidden; }</style>
    <div class="custom-sidepan-backdrop open"></div>
    <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="recoveryCodesTitle" x-on:keydown.escape.window="$wire.close()">
        <div class="custom-sidepan-header">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB">
                    <x-icon name="Key" :size="19" />
                </div>
                <div>
                    <h5 id="recoveryCodesTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('2FA Recovery Codes') }}</h5>
                    <small class="text-muted" style="font-size:12px">{{ __('Manage emergency backup recovery codes') }}</small>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="close" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
                <x-icon name="X" :size="20" />
            </button>
        </div>

        <form id="recoveryCodesForm" wire:submit="generate" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
            <div class="custom-sidepan-body">
                <div class="p-3 mb-4 rounded-3 border" style="background:#f8fafc;border-color:#e2e8f0 !important">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">{{ __('Two-Factor Authentication') }}</span>
                        <span class="badge d-inline-flex align-items-center gap-1" style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:11.5px;font-weight:600;padding:4px 10px;border-radius:12px">
                            <x-icon name="ShieldCheck" :size="13" />
                            <span>{{ __('Active') }}</span>
                        </span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-muted small fw-medium">{{ __('Available Recovery Codes') }}</span>
                        <span class="fw-bold" style="font-size:13px;color:{{ $remaining <= 2 ? '#d97706' : '#2563eb' }}">{{ __(':remaining of :total remaining', ['remaining' => $remaining, 'total' => $total]) }}</span>
                    </div>
                </div>

                @if (! $codes)
                    <div class="p-3 mb-4 rounded-3 border d-flex gap-2.5" style="background:#fffbeb;border-color:#fde68a !important;color:#92400e">
                        <x-icon name="AlertTriangle" :size="18" class="flex-shrink-0 mt-0.5 text-warning" />
                        <div style="font-size:12px;line-height:1.45">
                            <strong>{{ __('Important Notice:') }}</strong> {{ __('Generating a new set of 8 recovery codes will immediately invalidate all your existing backup codes.') }}
                        </div>
                    </div>

                    <div class="mb-4 text-start" x-data="{ show: false }">
                        <div class="form-floating form-floating-outline position-relative">
                            <input x-bind:type="show ? 'text' : 'password'" type="password" id="currentPassword2FA" name="currentPassword" @class(['form-control', 'is-invalid' => $passwordError !== ''])
                                placeholder="{{ __('Enter your current password') }}" wire:model.live.debounce.250ms="password" x-init="setTimeout(() => $el.focus(), 100)" />
                            <label for="currentPassword2FA">{{ __('Confirm Current Password') }} <span class="text-danger">*</span></label>
                            <span role="button" class="password-toggle-btn" x-on:click="show = !show" x-on:mousedown.prevent x-bind:aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))">
                                <span x-show="show" x-cloak><x-icon name="Eye" :size="16" /></span>
                                <span x-show="!show"><x-icon name="EyeOff" :size="16" /></span>
                            </span>
                        </div>
                        @if ($passwordError !== '')
                            <div class="invalid-feedback d-block mt-1 ps-1" style="font-size:12px">{{ __($passwordError) }}</div>
                        @endif
                        <small class="text-muted d-block mt-1.5 ps-1" style="font-size:11.5px">{{ __('Required for security confirmation before generating new codes.') }}</small>
                    </div>
                @else
                    <div class="d-flex flex-column">
                        @include('livewire.admin.partials.recovery-codes', ['codes' => $codes, 'panel' => true])

                        <div class="d-flex align-items-center gap-3" x-data="{ copied: false }">
                            <button type="button" @class(['btn flex-fill d-inline-flex align-items-center justify-content-center gap-2 fw-semibold', 'btn-primary text-white' => $downloaded, 'btn-outline-primary' => ! $downloaded])
                                wire:click="download" style="height:42px;border-radius:8px;font-size:13.5px;font-weight:600">
                                <x-icon :name="$downloaded ? 'Check' : 'Download'" :size="16" />
                                <span>{{ $downloaded ? __('Downloaded (.txt)') : __('Download Codes (.Txt)') }}</span>
                            </button>
                            <button type="button" class="btn flex-fill d-inline-flex align-items-center justify-content-center gap-2 fw-semibold" x-bind:class="copied ? 'btn-outline-primary' : 'btn-outline-secondary'"
                                x-on:click="navigator.clipboard.writeText(@js(collect($codes)->map(fn ($c, $i) => ($i + 1).'. '.$c)->implode("\n"))); copied = true; setTimeout(() => copied = false, 2500)"
                                style="height:42px;border-radius:8px;font-size:13.5px;font-weight:600">
                                <span x-show="copied" x-cloak><x-icon name="Check" :size="16" class="text-primary" /></span>
                                <span x-show="!copied"><x-icon name="Copy" :size="16" /></span>
                                <span x-text="copied ? @js(__('All Copied!')) : @js(__('Copy All Codes'))"></span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="custom-sidepan-footer">
                @if (! $codes)
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="close" wire:loading.attr="disabled" wire:target="generate">
                        <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
                    </button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" @disabled(trim($password) === '') wire:loading.attr="disabled" wire:target="generate">
                        <span wire:loading.flex wire:target="generate" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Generating...') }}</span>
                        <span wire:loading.remove wire:target="generate"><span class="d-inline-flex align-items-center"><x-icon name="Key" :size="16" class="me-2" />{{ __('Generate 8 New Codes') }}</span></span>
                    </button>
                @else
                    <button type="button" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:click="close">
                        <x-icon name="Check" :size="16" class="me-2" />{{ __('Done') }}
                    </button>
                @endif
            </div>
        </form>
    </div>
@endif
</div>
