@props([
    'title' => null,
    'action' => null,
])

<section {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title)
        <header class="card__header">
            <h2 class="h2">{{ $title }}</h2>
            @if ($action)
                <div>{{ $action }}</div>
            @endif
        </header>
    @endif

    {{ $slot }}
</section>
