@php
    $whatsApp = '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="#25D366" style="flex-shrink:0" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.05 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>';
@endphp
<div>
<x-business.login-layout>
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3 shadow-xs" style="width:54px;height:54px;background:#f0fdf4;border:1px solid #dcfce7">
            {!! sprintf($whatsApp, 28) !!}
        </div>
        <h4 class="mb-1 fw-semibold text-heading">{{ __('Two-Step Verification 💬') }}</h4>
        <p class="text-muted small mb-2">{{ __('We sent a verification code to your') }} <strong>WhatsApp</strong></p>

        <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill border mt-1" style="font-size:13px;background-color:#f0fdf4;border-color:#bbf7d0">
            {!! sprintf($whatsApp, 15) !!}
            <span class="fw-semibold text-dark font-monospace">+91 {{ substr($phone, 0, 2) }}••••••{{ substr($phone, -2) }}</span>
            <a wire:navigate href="/business/login" class="text-muted d-inline-flex align-items-center ms-0.5 p-0.5 rounded hover-primary" title="{{ __('Edit mobile number') }}" aria-label="{{ __('Edit mobile number') }}">
                <x-icon name="SquarePen" :size="14" />
            </a>
        </div>
    </div>

    <form wire:submit="verify" novalidate>
        <div
            class="mb-4"
            x-data="{
                code: '',
                focused: false,
                caret: 0,
                track() { this.caret = this.$refs.otp.selectionStart ?? this.code.length },
                focusAt(index) {
                    const position = Math.min(index, this.code.length);
                    this.$refs.otp.focus();
                    this.$refs.otp.setSelectionRange(position, position);
                    this.caret = position;
                },
                active(index) {
                    return this.focused && (this.caret === index || (index === this.code.length && this.caret >= this.code.length));
                }
            }"
            x-init="$nextTick(() => $refs.otp.focus())"
            x-on:otp-focus.window="$nextTick(() => $refs.otp.focus())"
        >
            <label class="form-label small fw-medium text-heading text-center d-block mb-3">{{ __('Type your 6 digit security code') }}</label>

            <input
                x-ref="otp"
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="6"
                autocomplete="one-time-code"
                x-model="code"
                x-on:input="code = $el.value.replace(/\D/g, '').slice(0, 6); $el.value = code; $wire.code = code; track()"
                x-on:focus="focused = true; track()"
                x-on:blur="focused = false"
                x-on:keyup="track()"
                x-on:select="track()"
                x-on:click="track()"
                style="position:absolute;opacity:0;pointer-events:none;top:-9999px;left:-9999px"
                aria-label="{{ __('Enter 6-digit OTP') }}"
                x-on:otp-cleared.window="code = ''"
            />

            <div class="capel-otp-grid mb-2" style="cursor:text" x-on:click="focusAt(caret)">
                @foreach (range(0, 5) as $index)
                    <div
                        class="capel-otp-box d-flex align-items-center justify-content-center fw-bold font-monospace"
                        x-on:click.stop="focusAt({{ $index }})"
                        x-bind:style="{
                            background: code[{{ $index }}] ? '#ffffff' : '#f8fafc',
                            border: active({{ $index }}) ? '2px solid #2563EB' : (code[{{ $index }}] ? '1.5px solid #3b82f6' : '1.5px solid #cbd5e1'),
                            boxShadow: active({{ $index }}) ? '0 0 0 3px rgba(37, 99, 235, 0.15)' : 'none',
                            color: '#1e293b',
                            transition: 'all 0.15s ease'
                        }"
                    >
                        <div class="d-flex align-items-center justify-content-center position-relative w-100 h-100" style="user-select:none">
                            <span x-show="code[{{ $index }}]" x-text="code[{{ $index }}]"></span>
                            <span class="otp-blinking-cursor" x-show="active({{ $index }})" x-bind:style="{ marginLeft: code[{{ $index }}] ? '2px' : '0' }"></span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div
                class="d-flex align-items-center justify-content-center gap-1.5 text-muted small mt-3 mb-1"
                style="background:transparent"
                x-data="{
                    resendAt: {{ $requestedAt + 60000 }},
                    now: Date.now(),
                    get seconds() { return Math.max(0, Math.ceil((this.resendAt - this.now) / 1000)) }
                }"
                x-init="setInterval(() => now = Date.now(), 1000)"
                wire:key="resend-{{ $requestedAt }}"
            >
                <div class="d-flex align-items-center gap-1.5" x-show.important="seconds > 0">
                    <x-icon name="Clock" :size="14" class="text-primary" />
                    <span>{{ __('Resend OTP in') }} <strong class="text-dark" x-text="seconds + 's'"></strong></span>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-center text-center gap-1" x-show.important="seconds === 0" x-cloak>
                    <span>{{ __("Didn't receive OTP on WhatsApp?") }}</span>
                    <button
                        type="button"
                        class="p-0 text-primary fw-semibold text-decoration-none d-inline-flex align-items-center gap-1 resend-otp-btn"
                        wire:click="resend"
                        wire:loading.attr="disabled"
                        style="background:transparent;border:none;box-shadow:none;outline:none;font-size:13px"
                    >
                        <x-icon name="RotateCw" :size="13" wire:loading.class="rotate-anim" wire:target="resend" />
                        <span wire:loading.remove wire:target="resend">{{ __('Resend OTP') }}</span>
                        <span wire:loading wire:target="resend">{{ __('Sending...') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <x-business.captcha />
        </div>

        <div class="mb-3">
            <button class="btn btn-primary d-flex align-items-center justify-content-center w-100 fw-medium" type="submit" style="height:44px">
                <span wire:loading.flex wire:target="verify" class="align-items-center">
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                    <span>{{ __('Verifying...') }}</span>
                </span>
                <span wire:loading.remove wire:target="verify"><span class="d-flex align-items-center">
                    <x-icon name="ShieldCheck" :size="16" class="me-2" aria-hidden="true" />
                    <span>{{ __('Verify & Proceed') }}</span>
                </span></span>
            </button>
        </div>

        <div class="text-center mt-3 pt-1">
            <a wire:navigate href="/business/login" class="d-inline-flex align-items-center text-muted small text-decoration-none hover-primary">
                <x-icon name="ArrowLeft" :size="14" class="me-1" /> {{ __('Back to Business Sign In') }}
            </a>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 text-muted mt-3 pt-1" style="font-size:12px">
            <a href="/privacy-policy" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none hover-primary">{{ __('Privacy Policy') }}</a>
            <span class="text-muted opacity-50">•</span>
            <a href="/terms-and-conditions" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none hover-primary">{{ __('Terms & Conditions') }}</a>
        </div>
    </form>
</x-business.login-layout>
</div>
