@props([
    'status' => 'void',
    'label' => null,
])

@php
    $statuses = [
        'active' => ['label' => 'AKTIF', 'class' => 'badge--success'],
        'expiring' => ['label' => 'HAMPIR HABIS', 'class' => 'badge--warning'],
        'expired' => ['label' => 'KEDALUWARSA', 'class' => 'badge--danger'],
        'frozen' => ['label' => 'FREEZE', 'class' => 'badge--info'],
        'inactive' => ['label' => 'NONAKTIF', 'class' => 'badge--void'],
        'void' => ['label' => 'VOID', 'class' => 'badge--void'],
    ];

    $badge = $statuses[$status] ?? $statuses['void'];
@endphp

<span {{ $attributes->merge(['class' => 'badge ' . $badge['class']]) }}>
    {{ $label ?? $badge['label'] }}
</span>
