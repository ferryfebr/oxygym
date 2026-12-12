@extends('layouts.app')

@section('title', $announcement->exists ? 'Ubah Pengumuman' : 'Tambah Pengumuman')
@section('page-title', $announcement->exists ? 'Ubah Pengumuman' : 'Tambah Pengumuman')

@section('content')
    <x-card>
        <form method="POST"
            action="{{ $announcement->exists ? route('manage.announcements.update', $announcement) : route('manage.announcements.store') }}"
            class="stack" style="gap: var(--space-4);">
            @csrf
            @if ($announcement->exists)
                @method('PUT')
            @endif

            <x-input name="title" label="Judul" :value="old('title', $announcement->title)"
                :error="$errors->first('title')" required />

            <div class="field">
                <label class="field__label" for="body">Isi pengumuman</label>
                <textarea id="body" name="body" class="input" rows="5" maxlength="5000" required>{{ old('body', $announcement->body) }}</textarea>
                @error('body')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid-2">
                <x-input name="published_at" label="Waktu terbit" type="datetime-local"
                    :value="old('published_at', $announcement->published_at?->format('Y-m-d\TH:i'))"
                    :error="$errors->first('published_at')" required />

                <x-input name="expires_at" label="Berakhir (opsional)" type="datetime-local"
                    :value="old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i'))"
                    :error="$errors->first('expires_at')" />
            </div>

            <label class="cluster caption text-secondary">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $announcement->exists ? $announcement->is_active : true))>
                Pengumuman aktif
            </label>

            <div class="form-actions">
                <x-button variant="secondary" :href="route('manage.announcements.index')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
