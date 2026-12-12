@props([
    'variant' => 'secondary',
    'size' => 'default',
    'type' => 'button',
    'disabled' => false,
    'href' => null,
])

@php
    $classes = 'btn btn--' . $variant . ($size === 'pos' ? ' btn--pos' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}
        @if ($disabled) aria-disabled="true" tabindex="-1" @endif>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @disabled($disabled)>
        {{ $slot }}
    </button>
@endif
