@props(['model', 'label', 'error' => null, 'required' => false, 'live' => false, 'type' => 'text', 'id' => null, 'wrapper' => ''])
@php
    $id = $id ?: 'input-'.str_replace('.', '-', $model);
@endphp
<div class="form-floating form-floating-outline {{ $wrapper }}">
    <input
        id="{{ $id }}"
        type="{{ $type }}"
        placeholder="{{ __($label) }}"
        @if ($live)
            wire:model.live.debounce.300ms="{{ $model }}"
        @else
            wire:model="{{ $model }}"
            x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()"
        @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $error]) }}
    />
    <label for="{{ $id }}">{{ __($label) }}@if ($required) <span class="text-danger">*</span>@endif</label>
    @if (is_string($error) && $error !== '')
        <div class="invalid-feedback d-block">{{ __($error) }}</div>
    @endif
</div>
