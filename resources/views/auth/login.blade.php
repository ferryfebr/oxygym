@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="stack" style="gap: var(--space-4);">
        <div>
            <h1 class="h1">Masuk</h1>
            <p class="caption text-muted">Gunakan akun yang diberikan oleh admin gym.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="stack" style="gap: var(--space-4);">
            @csrf

            <x-input name="email" label="Email" type="email" :value="old('email')"
                :error="$errors->first('email')" required autofocus autocomplete="username" />

            <x-input name="password" label="Kata sandi" type="password" :error="$errors->first('password')"
                required autocomplete="current-password" />

            <label class="cluster caption text-secondary">
                <input type="checkbox" name="remember" value="1">
                Ingat saya di perangkat ini
            </label>

            <x-button variant="primary" type="submit" class="btn--pos">Masuk</x-button>
        </form>

        <p class="caption text-muted">Lupa kata sandi? Hubungi owner atau super admin.</p>
    </div>
@endsection
