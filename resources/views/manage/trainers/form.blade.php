@extends('layouts.app')

@section('title', $trainer->exists ? 'Ubah PT' : 'Tambah PT')
@section('page-title', $trainer->exists ? 'Ubah PT' : 'Tambah PT')

@section('content')
    <x-card>
        <form method="POST"
            action="{{ $trainer->exists ? route('manage.trainers.update', $trainer) : route('manage.trainers.store') }}"
            class="stack" style="gap: var(--space-4);">
            @csrf
            @if ($trainer->exists)
                @method('PUT')
            @endif

            @if ($trainerUsers->isEmpty() && ! $trainer->exists)
                <p class="caption" style="color: var(--warning);">
                    Belum ada akun berperan Personal Trainer yang belum terhubung. Buat akun PT dulu di menu Pengguna.
                </p>
            @endif

            <div class="grid-2">
                <div class="field">
                    <label for="user_id" class="field__label">Akun PT</label>
                    <select id="user_id" name="user_id" class="input" required>
                        @foreach ($trainerUsers as $user)
                            <option value="{{ $user->id }}" @selected((int) old('user_id', $trainer->user_id) === $user->id)>
                                {{ $user->name }} — {{ $user->email }}
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <x-input name="name" label="Nama tampilan" :value="old('name', $trainer->name)"
                    :error="$errors->first('name')" required />

                <x-input name="phone" label="Nomor HP" :value="old('phone', $trainer->phone)"
                    :error="$errors->first('phone')" required />

                <x-input name="bio" label="Bio (opsional)" :value="old('bio', $trainer->bio)"
                    :error="$errors->first('bio')" />
            </div>

            <label class="cluster caption text-secondary">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $trainer->exists ? $trainer->is_active : true))>
                PT aktif
            </label>

            <div class="form-actions">
                <x-button variant="secondary" :href="route('manage.trainers.index')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
