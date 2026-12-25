@props(['model'])
<div
    x-data="{
        code: '',
        focused: false,
        caret: 0,
        track() { this.caret = this.$refs.otp.selectionStart ?? this.code.length },
        focusAt(index) {
            const position = index === 5 && this.code.length === 6 ? 6 : Math.min(index, this.code.length);
            this.$refs.otp.focus();
            this.$refs.otp.setSelectionRange(position, position);
            this.caret = position;
        },
        active(index) {
            return this.focused && Math.min(Math.max(this.caret, 0), 5) === index;
        }
    }"
    x-init="setTimeout(() => $refs.otp.focus(), 150)"
>
    <input
        x-ref="otp"
        type="text"
        inputmode="numeric"
        pattern="[0-9]*"
        maxlength="6"
        autocomplete="one-time-code"
        x-on:input="code = $el.value.replace(/\D/g, '').slice(0, 6); $el.value = code; $wire.{{ $model }} = code; track()"
        x-on:focus="focused = true; track()"
        x-on:blur="focused = false"
        x-on:keyup="track()"
        x-on:select="track()"
        x-on:click="track()"
        style="position:absolute;opacity:0;pointer-events:none;top:-9999px;left:-9999px"
        aria-label="{{ __('Enter 6-digit code') }}"
    />

    <div {{ $attributes->class(['capel-otp-grid']) }} style="cursor:text" x-on:click="$refs.otp.focus(); focused = true">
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
</div>
