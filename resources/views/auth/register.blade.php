@extends('layouts.auth')

@section('title', 'Daftar Member')

@section('content')
    <div class="stack" style="gap: var(--space-4);">
        <div>
            <h1 class="h1">Daftar Member</h1>
            <p class="caption text-muted">
                Isi data diri dan akun login. Pendaftaran akan ditinjau owner atau kasir sebelum akun aktif.
            </p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="stack" style="gap: var(--space-4);"
            autocomplete="off">
            @csrf

            <x-input name="name" label="Nama lengkap" :value="old('name')" :error="$errors->first('name')"
                required autofocus autocomplete="name" maxlength="100" />

            <div class="grid-2">
                <x-input name="phone" label="Nomor HP" :value="old('phone')" :error="$errors->first('phone')"
                    required placeholder="0812 3456 7890" autocomplete="tel" maxlength="20" />

                <x-input name="age" label="Umur (opsional)" type="number" :value="old('age')"
                    :error="$errors->first('age')" min="1" max="120" placeholder="Contoh: 25" />
            </div>

            <x-input name="username" label="Username akun" :value="old('username')"
                :error="$errors->first('username')" required autocomplete="username" maxlength="50"
                hint="Username tidak boleh sama dengan akun lain." />

            <div class="grid-2">
                <x-input name="password" label="Password akun" type="password" :error="$errors->first('password')"
                    required autocomplete="off"
                    hint="Minimal 8 karakter, mengandung huruf dan angka." />

                <x-input name="password_confirmation" label="Ulangi password" type="password"
                    :error="$errors->first('password_confirmation')" required autocomplete="off" />
            </div>

            <x-button variant="primary" type="submit" class="btn--pos">Kirim Pendaftaran</x-button>
        </form>

        <p class="caption text-muted" style="text-align: center;">
            Sudah punya akun?
            <a href="{{ route('login') }}" style="color: var(--silver-300); text-decoration: underline;">Masuk di sini</a>
        </p>
    </div>
@endsection
