<div>
<x-business.login-layout>
    <div class="text-start mb-4">
        <h4 class="mb-1 fw-semibold text-heading">{{ __('Welcome to Capel Business!') }}</h4>
        <p class="mb-0 text-muted small">{{ __('Sign in or register your business with your mobile number') }}</p>
    </div>

    <form wire:submit="sendOtp" novalidate>
        <div class="mb-4 text-start">
            <div class="form-floating form-floating-outline position-relative">
                <input
                    id="businessMobile"
                    @class(['form-control', 'is-invalid' => $error])
                    type="tel"
                    inputmode="numeric"
                    autocomplete="tel-national"
                    maxlength="10"
                    placeholder="{{ __('Enter mobile number') }}"
                    wire:model="phone"
                    x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 10); $wire.phone = $el.value; $wire.error = ''"
                    x-bind:style="$wire.phone ? 'font-size:15px;letter-spacing:1px;font-weight:500' : 'font-size:15px'"
                    autofocus
                    aria-invalid="{{ $error ? 'true' : 'false' }}"
                    @if ($error) aria-describedby="businessMobileError" @endif
                />
                <label for="businessMobile">{{ __('Mobile Number') }}</label>
            </div>
            @if ($error)
                <div id="businessMobileError" class="invalid-feedback d-block mt-1 ps-1" style="font-size:12px">{{ __($error) }}</div>
            @endif
        </div>

        <div class="mb-3">
            <x-business.captcha />
        </div>

        <div class="mb-3">
            <button class="btn btn-primary d-flex align-items-center justify-content-center w-100 fw-medium" type="submit" style="height:44px">
                <span wire:loading.flex wire:target="sendOtp" class="align-items-center">
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                    <span>{{ __('Sending OTP...') }}</span>
                </span>
                <span wire:loading.remove wire:target="sendOtp"><span class="d-flex align-items-center">
                    <x-icon name="Send" :size="16" class="me-2" aria-hidden="true" />
                    <span>{{ __('Send OTP') }}</span>
                </span></span>
            </button>
        </div>

        <p class="text-center text-muted small mt-4 mb-0" style="font-size:12px;line-height:1.6">
            {{ __("By continuing, you agree to Capel's") }}
            <a href="/privacy-policy" target="_blank" rel="noopener noreferrer" class="text-primary fw-medium text-decoration-none">{{ __('Privacy Policy') }}</a>
            {{ __('and') }}
            <a href="/terms-and-conditions" target="_blank" rel="noopener noreferrer" class="text-primary fw-medium text-decoration-none">{{ __('Terms & Conditions') }}</a>.
        </p>
    </form>
</x-business.login-layout>
</div>
