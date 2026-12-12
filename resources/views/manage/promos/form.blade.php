@extends('layouts.app')

@section('title', $promo->exists ? 'Ubah Promo' : 'Tambah Promo')
@section('page-title', $promo->exists ? 'Ubah Promo' : 'Tambah Promo')

@section('content')
    <x-card>
        <form method="POST"
            action="{{ $promo->exists ? route('manage.promos.update', $promo) : route('manage.promos.store') }}"
            class="stack" style="gap: var(--space-4);">
            @csrf
            @if ($promo->exists)
                @method('PUT')
            @endif

            <x-input name="title" label="Judul" :value="old('title', $promo->title)" :error="$errors->first('title')"
                required />

            <div class="field">
                <label class="field__label" for="body">Isi promo</label>
                <textarea id="body" name="body" class="input" rows="5" maxlength="5000" required>{{ old('body', $promo->body) }}</textarea>
                @error('body')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid-2">
                <x-input name="start_date" label="Mulai tayang" type="date"
                    :value="old('start_date', $promo->start_date?->toDateString())" :error="$errors->first('start_date')"
                    required />

                <x-input name="end_date" label="Akhir tayang (opsional)" type="date"
                    :value="old('end_date', $promo->end_date?->toDateString())" :error="$errors->first('end_date')" />
            </div>

            <label class="cluster caption text-secondary">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $promo->exists ? $promo->is_active : true))>
                Promo aktif
            </label>

            <div class="form-actions">
                <x-button variant="secondary" :href="route('manage.promos.index')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
