@extends('layouts.app')

@section('title', 'Ganti Kata Sandi')
@section('page-title', 'Ganti Kata Sandi')

@section('content')
    <x-card title="Kata Sandi Baru">
        <form method="POST" action="{{ route('password.change') }}" class="stack" style="gap: var(--space-4);">
            @csrf
            @method('PUT')

            <x-input name="current_password" label="Kata sandi saat ini" type="password"
                :error="$errors->first('current_password')" required autocomplete="current-password" />

            <x-input name="password" label="Kata sandi baru" type="password" :error="$errors->first('password')"
                hint="Minimal 8 karakter, mengandung huruf dan angka." required autocomplete="new-password" />

            <x-input name="password_confirmation" label="Ulangi kata sandi baru" type="password" required
                autocomplete="new-password" />

            <div class="form-actions">
                <x-button variant="primary" type="submit">Simpan kata sandi</x-button>
            </div>
        </form>
    </x-card>
@endsection
