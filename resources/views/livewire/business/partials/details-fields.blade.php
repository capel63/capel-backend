@php
    $field = fn (string $name) => $errors->first($name);
    $noType = 'No business type matching ":query"';
    $noState = $states ? 'No state matching ":query"' : 'No active states available';
    $noCity = $cities ? 'No city matching ":query"' : 'No active cities available';
@endphp

<div class="form-floating form-floating-outline mb-3">
    <input type="text" id="businessName" name="name" @class(['form-control', 'is-invalid' => $field('name')]) placeholder="{{ __('Enter business name') }}" wire:model="name" maxlength="150" autofocus />
    <label for="businessName">{{ __('Business Name') }} <span class="text-danger">*</span></label>
    @if ($field('name'))<div class="invalid-feedback d-block">{{ __($field('name')) }}</div>@endif
</div>

<x-business.select
    wire:model="businessType"
    :options="$types"
    label="Business Type"
    placeholder="Select Business Type..."
    search="Search business type..."
    :empty="$noType"
    :error="$field('businessType')"
    required
/>

<div class="form-floating form-floating-outline mb-3">
    <input type="email" id="businessEmail" name="email" @class(['form-control', 'is-invalid' => $field('email')]) placeholder="name@business.com" wire:model="email" />
    <label for="businessEmail">{{ __('Email Address') }} <span class="text-danger">*</span></label>
    @if ($field('email'))<div class="invalid-feedback d-block">{{ __($field('email')) }}</div>@endif
</div>

<div class="form-floating form-floating-outline mb-3">
    <input id="businessOwnerName" type="text" name="ownerName" @class(['form-control', 'is-invalid' => $field('ownerName')]) placeholder="{{ __('Business Owner Name') }}" maxlength="100" wire:model="ownerName" />
    <label for="businessOwnerName">{{ __('Business Owner Name') }} <span class="text-danger">*</span></label>
    @if ($field('ownerName'))<div class="invalid-feedback d-block">{{ __($field('ownerName')) }}</div>@endif
</div>

@isset($phoneMode)
    <div class="form-floating form-floating-outline mb-3">
        <input type="tel" id="businessPhone" name="phone" maxlength="10" @class(['form-control', 'is-invalid' => $field('phone')]) placeholder="{{ __('Enter 10-digit phone number') }}" wire:model="phone" @disabled($phoneMode === 'readonly')
            x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 10); $wire.phone = $el.value" />
        <label for="businessPhone">{{ __('Phone Number') }} @if ($phoneMode !== 'readonly')<span class="text-danger">*</span>@endif</label>
        @if ($field('phone'))<div class="invalid-feedback d-block">{{ __($field('phone')) }}</div>@endif
    </div>
@endisset

<div class="form-floating form-floating-outline mb-3">
    <input type="text" id="businessPan" name="panNumber" maxlength="10" @class(['form-control text-uppercase', 'is-invalid' => $field('panNumber')]) placeholder="ABCDE1234F" wire:model="panNumber"
        x-on:input="$el.value = $el.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10); $wire.panNumber = $el.value" />
    <label for="businessPan">{{ __('PAN Number') }} <span class="text-danger">*</span></label>
    @if ($field('panNumber'))<div class="invalid-feedback d-block">{{ __($field('panNumber')) }}</div>@endif
</div>

<div class="row g-2 mb-3">
    <div class="col-sm-6">
        <div class="form-floating form-floating-outline">
            <input type="text" id="businessGst" name="gstNumber" maxlength="15" @class(['form-control text-uppercase', 'is-invalid' => $field('gstNumber')]) placeholder="24ABCDE1234F1Z5" wire:model="gstNumber"
                x-on:input="$el.value = $el.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 15); $wire.gstNumber = $el.value" />
            <label for="businessGst">{{ __('GST Number') }}</label>
        </div>
        @if ($field('gstNumber'))<div class="invalid-feedback d-block">{{ __($field('gstNumber')) }}</div>@endif
    </div>
    <div class="col-sm-6">
        <div class="form-floating form-floating-outline">
            <input type="text" id="businessFssai" name="fssaiNumber" inputmode="numeric" maxlength="14" @class(['form-control', 'is-invalid' => $field('fssaiNumber')]) placeholder="{{ __('14-digit FSSAI') }}" wire:model="fssaiNumber"
                x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 14); $wire.fssaiNumber = $el.value" />
            <label for="businessFssai">{{ __('FSSAI Number') }}</label>
        </div>
        @if ($field('fssaiNumber'))<div class="invalid-feedback d-block">{{ __($field('fssaiNumber')) }}</div>@endif
    </div>
</div>

<div class="form-floating form-floating-outline mb-3">
    <textarea id="businessAddress" name="address" @class(['form-control', 'is-invalid' => $field('address')]) placeholder="{{ __('Enter complete street address') }}" style="height:80px;min-height:80px;resize:none" wire:model="address"></textarea>
    <label for="businessAddress">{{ __('Address') }} <span class="text-danger">*</span></label>
    @if ($field('address'))<div class="invalid-feedback d-block">{{ __($field('address')) }}</div>@endif
</div>

<x-business.select
    wire:model.live="state"
    :options="$states"
    label="State"
    placeholder="Select State..."
    search="Search state..."
    :empty="$noState"
    :error="$field('state')"
    required
/>

<div wire:key="city-{{ md5($state) }}">
    <x-business.select
        wire:model="city"
        :options="$cities"
        label="City"
        placeholder="Select City..."
        :search="__('Search city in :state...', ['state' => $state ?: __('state')])"
        :empty="$noCity"
        :error="$field('city')"
        :disabled="$state === ''"
        required
    />
</div>

<div class="form-floating form-floating-outline mb-3">
    <input type="text" id="businessPincode" name="pincode" maxlength="10" @class(['form-control', 'is-invalid' => $field('pincode')]) placeholder="395001" wire:model="pincode" />
    <label for="businessPincode">{{ __('Pincode') }} <span class="text-danger">*</span></label>
    @if ($field('pincode'))<div class="invalid-feedback d-block">{{ __($field('pincode')) }}</div>@endif
</div>
