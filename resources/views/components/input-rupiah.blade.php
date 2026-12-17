@props([
    'name',
    'label' => null,
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => null,
    'id' => null,
])

@php
    $inputId = $id ?? $name;
    $raw = preg_replace('/\D+/', '', (string) ($value ?? ''));
    $raw = preg_replace('/^0+(?=\d)/', '', $raw);
    $formatted = $raw === '' ? '' : number_format((int) $raw, 0, ',', '.');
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
        type="text"
        inputmode="numeric"
        autocomplete="off"
        value="{{ $formatted }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
        @required($required)
        data-rupiah-input
        {{ $attributes->merge(['class' => $classes]) }}
    >
    <input type="hidden" name="{{ $name }}" value="{{ $raw }}" data-rupiah-value>

    @if ($error)
        <p id="{{ $inputId }}-error" class="field__error">{{ $error }}</p>
    @elseif ($hint)
        <p class="field__hint">{{ $hint }}</p>
    @endif
</div>
