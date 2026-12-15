@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null])

@php
    // "seller[name]" → "seller.name" for error lookup, "seller-name" for the id.
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $hasError = $errors->has($key);
@endphp

<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
           @if ($hint) aria-describedby="{{ $id }}-hint" @endif
           @if ($hasError) aria-invalid="true" @endif
           {{ $attributes }}>
    @if ($hint)
        <small id="{{ $id }}-hint" class="hint">{{ $hint }}</small>
    @endif
    @error($key)
        <small class="field-error">{{ $message }}</small>
    @enderror
</div>
