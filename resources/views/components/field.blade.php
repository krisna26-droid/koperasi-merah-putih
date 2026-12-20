@props(['label' => null, 'name' => null, 'hint' => null, 'required' => false, 'for' => null])

@php
    $errorKey = $name ? str_replace(['[', ']'], ['.', ''], $name) : null;
@endphp

<div {{ $attributes }}>
    @if ($label)
        <label for="{{ $for ?? $name }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span class="text-rose-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif
    {{ $slot }}
    @if ($errorKey && $errors->has($errorKey))
        <p class="form-error" id="{{ $for ?? $name }}-error">{{ $errors->first($errorKey) }}</p>
    @elseif ($hint)
        <p class="form-hint">{{ $hint }}</p>
    @endif
</div>
