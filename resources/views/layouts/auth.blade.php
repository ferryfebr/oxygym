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
    <main class="auth-shell">
        <div class="auth-card @hasSection('cut') cut-corner @endif">
            <div class="auth-brand">
                @if (file_exists(public_path('brand/logo-full.svg')))
                    <img src="{{ asset('brand/logo-full.svg') }}"
                        alt="{{ config('app.name', 'OXYGYM') }} — Breathe. Train. Evolve."
                        class="auth-logo" width="280" height="91">
                @elseif (file_exists(public_path('brand/logo-mark.svg')))
                    <img src="{{ asset('brand/logo-mark.svg') }}" alt="OXYGYM" width="72" height="72">
                @else
                    <span class="brand__mark" aria-hidden="true">OG</span>
                @endif
            </div>

            @if (session('status'))
                <p class="caption" style="color: var(--success); margin-bottom: var(--space-4);">
                    {{ session('status') }}
                </p>
            @endif

            @yield('content')
        </div>
    </main>

    <x-toast />
</body>
</html>
