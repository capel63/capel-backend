<div class="position-relative">
    <div class="authentication-wrapper authentication-basic capel-login-layout">
        <div class="authentication-inner capel-login-inner py-3 py-sm-4 mx-auto" style="max-width:480px">
            <div class="d-flex justify-content-end mb-2">
                <livewire:language-switcher />
            </div>

            <div class="card border-0 shadow-lg" style="border-radius:20px;overflow:hidden;background:#ffffff">
                <div class="p-4 text-center border-bottom" style="background:linear-gradient(180deg, #f8fafc 0%, #ffffff 100%)">
                    <div class="d-flex justify-content-center mb-3">
                        <img src="{{ \App\Models\SiteLogo::activeUrl() }}" alt="Capel Logo" onerror="this.onerror = null; this.src = '{{ config('capel.default_logo') }}'" style="height:42px;max-width:210px;object-fit:contain" />
                    </div>
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width:46px;height:46px;background:#eff6ff;color:#2563eb">
                        <x-icon name="Lock" :size="22" :stroke-width="2.2" />
                    </div>
                    <h5 class="mb-1 fw-bold text-heading" style="font-size:18px;letter-spacing:-0.3px">{{ __('Two-Factor Authentication') }}</h5>
                    <p class="text-muted small mb-0" style="font-size:12.5px">{{ __('Account:') }} <strong class="text-dark">{{ $email }}</strong></p>
                </div>

                <div class="p-3 p-sm-4 p-md-5">
                    <form wire:submit="verify" novalidate>
                        @if (! $recoveryMode)
                            <div class="mb-4 text-center" wire:key="otp-mode">
                                <div class="mb-3">
                                    <h6 class="fw-bold text-heading mb-1.5" style="font-size:16px;letter-spacing:-0.2px">{{ __('Enter Authenticator Code') }}</h6>
                                    <p class="text-muted small mb-0" style="font-size:12.5px">{{ __('Enter the current 6-digit code displayed in your Authenticator app:') }}</p>
                                </div>
                                <x-admin.otp-boxes model="code" class="my-4" />
                                <div class="d-flex align-items-center justify-content-center gap-2 text-muted" style="margin-top:16px;margin-bottom:8px">
                                    <x-icon name="Clock" :size="14" class="text-primary" />
                                    <span style="font-size:12px;color:#64748b">{{ __('Codes change every 30 seconds') }}</span>
                                </div>
                            </div>
                        @else
                            <div class="mb-4 text-center" wire:key="recovery-mode">
                                <div class="mb-3">
                                    <h6 class="fw-bold text-heading mb-1.5" style="font-size:16px;letter-spacing:-0.2px">{{ __('Enter Emergency Recovery Code') }}</h6>
                                    <p class="text-muted small mb-0" style="font-size:12.5px">{{ __('Enter any 1 unused backup code from your 8 saved codes:') }}</p>
                                </div>
                                <input type="text" class="form-control text-center font-monospace fw-bold text-uppercase my-3" placeholder="CPL-XXXX-XXXX" wire:model="recoveryCode"
                                    x-on:input="$el.value = $el.value.toUpperCase()" x-init="setTimeout(() => $el.focus(), 150)"
                                    style="font-size:18px;letter-spacing:2px;height:52px;border-radius:12px;max-width:320px;margin:0 auto;border:2px solid #2563EB;background:#f8fafc;box-shadow:0 0 0 4px rgba(37, 99, 235, 0.1)" />
                                <small class="text-muted d-block mt-2" style="font-size:11.5px">{{ __('Each recovery backup code can only be used once.') }}</small>
                            </div>
                        @endif

                        <div class="mb-3">
                            <x-business.captcha />
                        </div>

                        <div class="d-flex flex-column-reverse flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 gap-sm-3 mt-4 mb-3">
                            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center justify-content-center" wire:click="backToLogin" wire:loading.attr="disabled" wire:target="verify" style="min-width:130px;height:42px">
                                <x-icon name="ArrowLeft" :size="16" class="me-1.5" />
                                <span>{{ __('Back to Login') }}</span>
                            </button>
                            <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center" wire:loading.attr="disabled" wire:target="verify" style="flex:1;height:42px">
                                <span wire:loading.flex wire:target="verify" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>{{ __('Verifying...') }}</span></span>
                                <span wire:loading.remove wire:target="verify"><span class="d-inline-flex align-items-center"><x-icon name="ShieldCheck" :size="16" class="me-2" /><span>{{ $recoveryMode ? __('Verify Recovery Code') : __('Verify & Continue') }}</span></span></span>
                            </button>
                        </div>

                        <div class="text-center pt-2 pb-1">
                            <button type="button" class="fw-semibold d-inline-flex align-items-center justify-content-center gap-1.5 hover-primary" wire:click="toggleMode"
                                style="background:transparent;border:none;outline:none;box-shadow:none;padding:0;color:#2563EB;cursor:pointer;font-size:12.5px;text-decoration:none">
                                @if ($recoveryMode)
                                    <x-icon name="Smartphone" :size="15" />
                                    <span>{{ __('Use Authenticator App OTP instead') }}</span>
                                @else
                                    <x-icon name="Key" :size="15" />
                                    <span>{{ __("Don't have your phone? Use a Recovery Code") }}</span>
                                @endif
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
