<div class="form-floating form-floating-outline mb-3">
    <input id="noticeTitle" name="title" @class(['form-control', 'is-invalid' => isset($popupErrors['title'])]) placeholder="{{ __('Title') }}" required maxlength="150" wire:model="popupTitle" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
    <label for="noticeTitle">{{ __('Title') }} <span class="text-danger">*</span></label>
    @isset($popupErrors['title'])<div id="noticeTitleError" class="invalid-feedback d-block">{{ __($popupErrors['title']) }}</div>@endisset
</div>
<x-business.rich-text wire:model="popupContent" id="noticeContent" label="Content" required :min-height="220" :max-length="5000" :error="$popupErrors['content'] ?? null" />
<div class="form-floating form-floating-outline mt-3 mb-3">
    <input id="noticeButton" name="button_text" @class(['form-control', 'is-invalid' => isset($popupErrors['button_text'])]) placeholder="{{ __('Button Text') }}" maxlength="80" wire:model="popupButton" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
    <label for="noticeButton">{{ __('Button Text') }}</label>
    @isset($popupErrors['button_text'])<div id="noticeButtonError" class="invalid-feedback d-block">{{ __($popupErrors['button_text']) }}</div>@endisset
</div>
<div class="form-floating form-floating-outline mb-3">
    <input id="noticeUrl" name="redirect_url" type="url" @class(['form-control', 'is-invalid' => isset($popupErrors['redirect_url'])]) placeholder="https://example.com" maxlength="2048" wire:model="popupUrl" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
    <label for="noticeUrl">{{ __('Redirect URL') }}</label>
    @isset($popupErrors['redirect_url'])<div id="noticeUrlError" class="invalid-feedback d-block">{{ __($popupErrors['redirect_url']) }}</div>@endisset
</div>
