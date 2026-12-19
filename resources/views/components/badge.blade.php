@props([
    'status' => 'void',
    'label' => null,
])

@php
    $statuses = [
        'active' => ['label' => 'AKTIF', 'class' => 'badge--success'],
        'expiring' => ['label' => 'HAMPIR HABIS', 'class' => 'badge--warning'],
        'expired' => ['label' => 'KEDALUWARSA', 'class' => 'badge--danger'],
        'not_member' => ['label' => 'BELUM MEMBER', 'class' => 'badge--info'],
        'info' => ['label' => 'INFO', 'class' => 'badge--info'],
        'void' => ['label' => 'DIBATALKAN', 'class' => 'badge--void'],
    ];

    $badge = $statuses[$status] ?? $statuses['void'];
@endphp

<span {{ $attributes->merge(['class' => 'badge ' . $badge['class']]) }}>
    {{ $label ?? $badge['label'] }}
</span>
