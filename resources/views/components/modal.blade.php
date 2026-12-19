@props([
    'name',
    'title' => null,
    'description' => null,
    'dismissible' => true,
    'size' => 'default',
])

<div
    x-data
    x-cloak
    x-show="$store.modals.isOpen(@js($name))"
    x-transition.opacity.duration.200ms
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    @if ($title) aria-labelledby="modal-title-{{ $name }}" @endif
    @if ($dismissible)
        @click.self="$store.modals.close(@js($name))"
        @keydown.escape.window="$store.modals.close(@js($name))"
    @endif
>
    <div class="modal @if ($size === 'wide') modal--wide @endif">
        <header class="modal__header">
            <div>
                @if ($title)
                    <h2 class="h2" id="modal-title-{{ $name }}">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="caption text-muted">{{ $description }}</p>
                @endif
            </div>

            @if ($dismissible)
                <button type="button" class="icon-btn" aria-label="Tutup" @click="$store.modals.close(@js($name))">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                </button>
            @endif
        </header>

        <div class="modal__body">
            {{ $slot }}
        </div>

        @if (isset($footer))
            <footer class="modal__footer">
                {{ $footer }}
            </footer>
        @endif
    </div>
</div>
