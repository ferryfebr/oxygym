@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => null,
    'id' => null,
])

@php
    $inputId = $id ?? $name;
    $classes = 'input' . ($error ? ' is-invalid' : '');
@endphp

<div class="field">
    @if ($label)
        <label for="{{ $inputId }}" class="field__label">
            {{ $label }}@if ($required)<span class="field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($value !== null) value="{{ $value }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
        @required($required)
        {{ $attributes->merge(['class' => $classes]) }}
    >

    @if ($error)
        <p id="{{ $inputId }}-error" class="field__error">{{ $error }}</p>
    @elseif ($hint)
        <p class="field__hint">{{ $hint }}</p>
    @endif
</div>
