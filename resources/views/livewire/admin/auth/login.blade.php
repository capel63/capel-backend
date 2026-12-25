<div>
<x-business.login-layout home="/admin/login">
    <h4 class="mb-1 fw-semibold">{{ __('Welcome to Capel! 👋🏻') }}</h4>
    <p class="mb-4 text-muted small">{{ __('Please sign-in to your account and start the adventure') }}</p>

    <form id="formAuthentication" class="mb-4" wire:submit="login" novalidate>
        <div class="mb-3 text-start">
            <div class="form-floating form-floating-outline">
                <input type="email" @class(['form-control', 'is-invalid' => isset($fieldErrors['email'])]) id="email" name="email" placeholder="{{ __('Enter your email') }}"
                    wire:model="email" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" autofocus />
                <label for="email">{{ __('Email') }} <span class="text-danger">*</span></label>
            </div>
            @isset($fieldErrors['email'])
                <div class="invalid-feedback d-block mt-1 ps-1" style="font-size:12px">{{ __($fieldErrors['email']) }}</div>
            @endisset
        </div>

        <div class="mb-4 text-start" x-data="{ show: false }">
            <div class="form-floating form-floating-outline position-relative">
                <input x-bind:type="show ? 'text' : 'password'" type="password" id="password" @class(['form-control', 'is-invalid' => isset($fieldErrors['password'])]) name="password" placeholder="{{ __('Enter your password') }}"
                    wire:model="password" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" aria-describedby="password" />
                <label for="password">{{ __('Password') }} <span class="text-danger">*</span></label>
                <span role="button" class="password-toggle-btn" x-on:click="show = !show" x-on:mousedown.prevent x-bind:aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))">
                    <span x-show="show" x-cloak><x-icon name="EyeOff" :size="16" /></span>
                    <span x-show="!show"><x-icon name="Eye" :size="16" /></span>
                </span>
            </div>
            @isset($fieldErrors['password'])
                <div class="invalid-feedback d-block mt-1 ps-1" style="font-size:12px">{{ __($fieldErrors['password']) }}</div>
            @endisset
        </div>

        <div class="mb-3">
            <x-business.captcha />
        </div>

        <div class="mb-3">
            <button class="btn btn-primary d-flex align-items-center justify-content-center w-100 fw-medium" type="submit" style="height:44px" wire:loading.attr="disabled" wire:target="login">
                <span wire:loading.flex wire:target="login" class="align-items-center justify-content-center">
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                    {{ __('Signing in...') }}
                </span>
                <span wire:loading.remove wire:target="login"><span class="d-flex align-items-center">
                    <x-icon name="LogIn" :size="16" class="me-2" aria-hidden="true" /> {{ __('Login') }}
                </span></span>
            </button>
        </div>
    </form>
</x-business.login-layout>
</div>
