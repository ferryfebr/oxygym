@extends('layouts.app')

@section('title', $member->exists ? 'Ubah Member' : 'Tambah Member')
@section('page-title', $member->exists ? 'Ubah Member' : 'Tambah Member')

@section('content')
    <x-card>
        <form method="POST" enctype="multipart/form-data"
            action="{{ $member->exists ? route('manage.members.update', $member) : route('manage.members.store') }}"
            class="stack" style="gap: var(--space-4);">
            @csrf
            @if ($member->exists)
                @method('PUT')
            @endif

            <div class="grid-2">
                <x-input name="name" label="Nama" :value="old('name', $member->name)" :error="$errors->first('name')"
                    required />

                <x-input name="phone" label="Nomor HP" :value="old('phone', $member->phone)"
                    :error="$errors->first('phone')" required placeholder="0812 3456 7890" />

                <x-input name="birth_date" label="Tanggal lahir" type="date"
                    :value="old('birth_date', $member->birth_date?->toDateString())" :error="$errors->first('birth_date')" />

                <x-input name="joined_at" label="Tanggal bergabung" type="date"
                    :value="old('joined_at', $member->joined_at?->toDateString())" :error="$errors->first('joined_at')"
                    required />

                <div class="field">
                    <label for="user_id" class="field__label">Akun portal (opsional)</label>
                    <select id="user_id" name="user_id" class="input">
                        <option value="">Tidak ada akun portal</option>
                        @foreach ($portalUsers as $portalUser)
                            <option value="{{ $portalUser->id }}" @selected((int) old('user_id', $member->user_id) === $portalUser->id)>
                                {{ $portalUser->name }} — {{ $portalUser->email }}
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="photo" class="field__label">Foto (jpg, png, webp — maks. 2 MB)</label>
                    <input id="photo" name="photo" type="file" class="input" accept="image/jpeg,image/png,image/webp">
                    @error('photo')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($member->photo_path)
                <img src="{{ Storage::url($member->photo_path) }}" alt="Foto {{ $member->name }}"
                    style="width: 96px; height: 96px; object-fit: cover; border-radius: var(--radius-md); border: 1px solid var(--border-default);">
            @endif

            <div class="field">
                <label for="note" class="field__label">Catatan</label>
                <textarea id="note" name="note" class="input" rows="3"
                    maxlength="2000">{{ old('note', $member->note) }}</textarea>
                @error('note')
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions">
                <x-button variant="secondary"
                    :href="$member->exists ? route('manage.members.show', $member) : route('manage.members.index')">
                    Batal
                </x-button>
                <x-button variant="primary" type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
