@extends('layouts.app')

@section('title', 'Akun Saya')
@section('page-title', 'Akun Saya')

@section('content')
    <div class="stack">
        <x-card title="Akun Owner">
            <p class="caption text-muted" style="margin-bottom: var(--space-4);">
                Untuk mengganti email atau password, isi email dan password sebelumnya terlebih dahulu.
            </p>

            <form method="POST" action="{{ route('manage.account.update') }}" class="stack" style="gap: var(--space-4);">
                @csrf
                @method('PUT')

                <p class="stat-label">Verifikasi akun saat ini</p>

                <div class="grid-2">
                    <x-input name="current_email" label="Email sebelumnya" type="email"
                        :value="old('current_email')" :error="$errors->first('current_email')" required
                        autocomplete="username" />
                    <x-input name="current_password" label="Password sebelumnya" type="password"
                        :error="$errors->first('current_password')" required autocomplete="current-password" />
                </div>

                <div style="padding-top: var(--space-4); border-top: 1px solid var(--border-subtle);">
                    <p class="stat-label" style="margin-bottom: var(--space-3);">Perubahan akun</p>

                    <div class="grid-2">
                        <x-input name="email" label="Email baru" type="email"
                            :value="old('email')" :error="$errors->first('email')" required />
                        <x-input name="password" label="Password baru (opsional)" type="password"
                            :error="$errors->first('password')"
                            hint="Biarkan kosong jika hanya ingin mengganti email. Minimal 8 karakter, huruf dan angka."
                            autocomplete="off" />
                        <x-input name="password_confirmation" label="Ulangi password baru" type="password"
                            autocomplete="off" />
                    </div>

                    <p class="caption text-muted" style="margin-top: var(--space-2);">
                        Username: {{ $user->username ?? '—' }}
                    </p>
                </div>

                <div class="form-actions">
                    <x-button variant="primary" type="submit">Simpan Perubahan</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
