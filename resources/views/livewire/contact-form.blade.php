<form class="capel-contact-form" wire:submit="send" novalidate x-on:contact-invalid.window="$el.querySelector('[name=' + $event.detail.field + ']')?.focus()">
    <h2>{{ __('Send us a message') }}</h2>
    <div class="capel-contact-row">
        <x-contact-us.field field="name" label="Full Name" placeholder="Enter your name" :error="$errors->first('name')" autocomplete="name" maxlength="100" />
        <x-contact-us.field
            field="phone"
            type="tel"
            label="Phone Number"
            placeholder="Enter your phone number"
            :error="$errors->first('phone')"
            autocomplete="tel"
            inputmode="numeric"
            x-on:input="let digits = $el.value.replace(/\D/g, ''); if (digits.length === 12 && digits.startsWith('91')) digits = digits.slice(2); else if (digits.length === 11 && digits.startsWith('0')) digits = digits.slice(1); $wire.phone = digits.slice(0, 10); $el.value = $wire.phone"
        />
    </div>
    <x-contact-us.field field="email" type="email" label="Email Address" placeholder="Enter your email" :error="$errors->first('email')" autocomplete="email" maxlength="150" />
    <x-contact-us.field field="subject" label="Subject" placeholder="What is this about?" :error="$errors->first('subject')" maxlength="150" />
    <x-contact-us.field
        field="message"
        label="Message"
        placeholder="Write your message here..."
        multiline
        :error="$errors->first('message')"
        maxlength="2000"
        x-ref="box"
        x-on:input="fit()"
        x-bind:style="height ? 'height: ' + height + 'px !important' : null"
        x-data="{
            height: null,
            fit() {
                const box = $refs.box;
                box.style.setProperty('height', 'auto', 'important');
                this.height = box.scrollHeight + box.offsetHeight - box.clientHeight;
                box.style.setProperty('height', this.height + 'px', 'important');
            }
        }"
        x-init="$nextTick(() => fit())"
        x-on:resize.window="fit()"
        x-on:contact-sent.window="$nextTick(() => fit())"
    />
    <button type="submit">
        <span wire:loading wire:target="send" class="capel-contact-spinner" aria-hidden="true"></span>
        <x-icon name="Send" :size="17" wire:loading.remove wire:target="send" />
        <span wire:loading.remove wire:target="send">{{ __('Send Message') }}</span>
        <span wire:loading wire:target="send">{{ __('Checking...') }}</span>
    </button>
    @if ($requestError)
        <p class="capel-contact-notice is-error" role="alert">{{ __($requestError) }}</p>
    @endif
    @if ($notice)
        <p class="capel-contact-notice is-success" role="status">{{ __($notice) }}</p>
    @endif
</form>
