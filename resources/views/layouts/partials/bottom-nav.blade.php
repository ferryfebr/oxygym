@php($isTrainer = auth()->user()->isTrainer())

<nav class="bottom-nav" aria-label="Navigasi bawah">
    <a class="bottom-nav__item @if (request()->routeIs('dashboard', 'trainer.dashboard', 'member.dashboard')) is-active @endif"
        href="{{ route('dashboard') }}">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
            <path d="M2 2h6v6H2zM10 2h6v6h-6zM2 10h6v6H2z" stroke="currentColor" stroke-width="1.5" />
        </svg>
        <span>Dasbor</span>
    </a>

    @if ($isTrainer)
        <a class="bottom-nav__item @if (request()->routeIs('trainer.sessions.*')) is-active @endif"
            href="{{ route('trainer.sessions.index') }}">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M3 4h12v12H3zM3 7h12M6 2v3M12 2v3" stroke="currentColor" stroke-width="1.5" />
            </svg>
            <span>Latihan</span>
        </a>
    @endif
</nav>
