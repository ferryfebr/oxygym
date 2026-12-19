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

            <x-input name="email" label="Username" :value="old('email')"
                :error="$errors->first('email')" required autofocus autocomplete="username" />

            <x-input name="password" label="Kata sandi" type="password" :error="$errors->first('password')"
                required autocomplete="current-password" />

            <x-button variant="primary" type="submit" class="btn--pos">Masuk</x-button>
        </form>

        <div class="stack" style="gap: var(--space-2);">
            <a class="btn btn--ghost btn--pos" href="{{ route('register') }}">Daftar Member Baru</a>
            <p class="caption text-muted" style="text-align: center;">
                Belum punya akun? Daftar terlebih dahulu, lalu tunggu persetujuan owner atau kasir.
            </p>
        </div>

        <p class="caption text-muted">Lupa kata sandi? Hubungi owner.</p>
    </div>
@endsection
