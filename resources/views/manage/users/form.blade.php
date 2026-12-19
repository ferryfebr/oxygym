@extends('layouts.app')

@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('page-title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
    <x-card>
        <form method="POST"
            action="{{ $user->exists ? route('manage.users.update', $user) : route('manage.users.store') }}"
            class="stack" style="gap: var(--space-4);">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <div class="grid-2">
                <x-input name="name" label="Nama" :value="old('name', $user->name)" :error="$errors->first('name')"
                    required />
                <x-input name="username" label="Username" :value="old('username', $user->username)"
                    :error="$errors->first('username')" :hint="$user->exists ? 'Username dipakai untuk login.' : 'Username tidak boleh sama dengan akun lain.'"
                    required autocomplete="off" />
                <x-input name="email" label="Email" type="email" :value="old('email', $user->email)"
                    :error="$errors->first('email')" required />

                <div class="field">
                    <label for="role" class="field__label">Peran</label>
                    <select id="role" name="role" class="input" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <x-input name="password" label="Kata sandi" type="password"
                    :error="$errors->first('password')" :hint="$user->exists ? 'Isi hanya jika ingin mereset kata sandi.' : 'Minimal 8 karakter, huruf dan angka.'"
                    :required="! $user->exists" autocomplete="off" />

                <x-input name="password_confirmation" label="Ulangi kata sandi" type="password"
                    autocomplete="off" />
            </div>

            <label class="cluster caption text-secondary">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $user->exists ? $user->is_active : true))>
                Akun aktif dan boleh login
            </label>

            <div class="form-actions">
                <x-button variant="secondary" :href="route('manage.users.index')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
