@php($siteKey = app(\App\Services\Business\Captcha::class)->siteKey())
<div class="w-100 text-center" wire:ignore
    x-data="{
        message: '',
        widget: null,
        init() {
            const siteKey = @js($siteKey);
            if (!siteKey) { this.message = {{ \Illuminate\Support\Js::from(__('Google reCAPTCHA is unavailable.')) }}; return; }
            window.capelRecaptcha ??= new Promise((resolve, reject) => {
                window.capelRecaptchaLoaded = () => resolve(window.grecaptcha);
                const script = document.createElement('script');
                script.src = 'https://www.google.com/recaptcha/api.js?onload=capelRecaptchaLoaded&render=explicit';
                script.async = true;
                script.onerror = reject;
                document.head.append(script);
            });
            window.capelRecaptcha.then((api) => {
                this.widget = api.render(this.$refs.box, {
                    sitekey: siteKey,
                    size: this.$refs.box.clientWidth < 304 ? 'compact' : 'normal',
                    callback: (token) => { $wire.captchaToken = token; this.message = '' },
                    'expired-callback': () => { $wire.captchaToken = ''; this.message = {{ \Illuminate\Support\Js::from(__('Verification expired. Complete the checkbox again.')) }} },
                    'error-callback': () => { $wire.captchaToken = ''; this.message = {{ \Illuminate\Support\Js::from(__('Google reCAPTCHA could not connect.')) }} }
                });
            }).catch(() => { this.message = {{ \Illuminate\Support\Js::from(__('Google reCAPTCHA is unavailable.')) }} });
        }
    }"
    x-on:captcha-reset.window="if (widget !== null) window.grecaptcha.reset(widget); $wire.captchaToken = ''"
>
    <div x-ref="box" class="capel-captcha-wrap" style="min-height:78px"></div>
    <div class="small mt-2 mb-2" x-show="message">
        <p class="text-danger mb-0" role="status" x-text="message"></p>
    </div>
</div>
