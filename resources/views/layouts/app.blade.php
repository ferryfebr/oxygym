<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">

    <title>@hasSection('title')@yield('title') — @endif{{ config('app.name', 'OXYGYM') }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('brand/logo-mark.svg') }}">
    <link rel="icon" type="image/png" href="{{ asset('brand/logo-mark.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/logo-mark.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Michroma&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke konten</a>

    @php($portalShell = in_array(auth()->user()?->role, [\App\Enums\Role::MEMBER, \App\Enums\Role::TRAINER], true))

    <div class="app-shell @if ($portalShell) app-shell--portal @endif"
        x-data="{ mobileOpen: false }" @keydown.escape.window="mobileOpen = false">
        <div class="sidebar-backdrop" x-show="mobileOpen" x-cloak @click="mobileOpen = false" aria-hidden="true"></div>

        <aside id="app-sidebar" class="sidebar"
            :class="{ 'sidebar--open': mobileOpen }"
            aria-label="Navigasi utama">
            <div class="sidebar__header">
                <div class="brand">
                    @if (file_exists(public_path('brand/logo-mark.svg')))
                        <img src="{{ asset('brand/logo-mark.svg') }}" alt="OXYGYM" width="36" height="36">
                    @else
                        <span class="brand__mark" aria-hidden="true">OG</span>
                    @endif

                    <div class="brand__text">
                        <p class="brand__name">{{ config('app.name', 'OXYGYM') }}</p>
                        <p class="brand__tagline">Breathe. Train. Evolve.</p>
                    </div>
                </div>

                <button type="button" class="icon-btn sidebar-close" aria-label="Tutup menu"
                    @click="mobileOpen = false">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <nav class="sidebar__nav">
                @include('layouts.partials.nav')
            </nav>

            @hasSection('sidebar-footer')
                <div class="sidebar__footer">
                    @yield('sidebar-footer')
                </div>
            @endif
        </aside>

        <div class="app-main">
            <header class="topbar">
                <div class="topbar__start">
                    <button type="button" class="icon-btn mobile-menu-toggle" aria-label="Buka menu navigasi"
                        aria-controls="app-sidebar" :aria-expanded="mobileOpen.toString()"
                        @click="mobileOpen = true">
                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                            <path d="M2 5h14M2 9h14M2 13h9" stroke="currentColor" stroke-width="1.5"
                                stroke-linecap="round" />
                        </svg>
                    </button>

                    @yield('header')
                </div>

                <div class="topbar__end">
                    <div class="cluster">
                        <span class="caption text-muted">
                            {{ auth()->user()->name }}@if (auth()->user()->name !== auth()->user()->role->label())
                                · {{ auth()->user()->role->label() }}
                            @endif
                        </span>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-button variant="ghost" type="submit">Keluar</x-button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="main" class="content">
                @hasSection('page-title')
                    <div class="page-header">
                        <div class="page-header__title">
                            <span class="brand-stroke" aria-hidden="true"></span>
                            <h1 class="display-l">@yield('page-title')</h1>
                        </div>

                        @hasSection('page-actions')
                            <div>@yield('page-actions')</div>
                        @endif
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @if ($portalShell)
        @include('layouts.partials.bottom-nav')
    @endif

    <x-toast />

    @if (session('status'))
        <div x-data x-init="$store.toasts.push({ type: 'success', message: @js(session('status')) })"></div>
    @endif

    @if (isset($errors) && $errors->any())
        <div x-data x-init="$store.toasts.push({ type: 'danger', message: @js($errors->first()) })"></div>
    @endif

    @stack('scripts')
</body>
</html>
