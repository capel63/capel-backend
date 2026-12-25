@props(['field', 'label', 'placeholder', 'type' => 'text', 'multiline' => false, 'error' => null])
@php
    $wrapper = ['x-data', 'x-init', 'x-on:resize.window', 'x-on:contact-sent.window'];
    $control = $attributes->except($wrapper)->merge([
        'id' => "contact-$field",
        'name' => $field,
        'class' => 'form-control'.($error ? ' is-invalid' : ''),
        'placeholder' => __($placeholder),
        'required' => true,
        'aria-invalid' => $error ? 'true' : 'false',
        'aria-describedby' => $error ? "contact-$field-error" : null,
        'wire:model.live.blur' => $field,
        'x-on:input.debounce.300ms' => "\$el.classList.contains('is-invalid') && \$wire.\$commit()",
    ]);
@endphp
<div class="form-floating form-floating-outline" {{ $attributes->only($wrapper) }}>
    @if ($multiline)
        <textarea {{ $control }}></textarea>
    @else
        <input type="{{ $type }}" {{ $control }} />
    @endif
    <label for="contact-{{ $field }}">{{ __($label) }} <span class="text-danger">*</span></label>
    @if ($error)
        <div id="contact-{{ $field }}-error" class="invalid-feedback d-block" role="alert">{{ __($error) }}</div>
    @endif
</div>
