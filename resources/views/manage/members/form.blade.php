@extends('layouts.app')

@section('title', 'Ubah Member')
@section('page-title', 'Ubah Member')

@section('content')
    <x-card>
        <form method="POST" action="{{ route('manage.members.update', $member) }}"
            class="stack" style="gap: var(--space-4);">
            @csrf
            @method('PUT')

            <div class="grid-2">
                <x-input name="name" label="Nama" :value="old('name', $member->name)" :error="$errors->first('name')"
                    required />

                <x-input name="phone" label="Nomor HP" :value="old('phone', $member->phone)"
                    :error="$errors->first('phone')" required placeholder="0812 3456 7890" />

                <x-input name="joined_at" label="Tanggal bergabung" type="date"
                    :value="old('joined_at', $member->joined_at?->toDateString())" :error="$errors->first('joined_at')"
                    required />
            </div>

            @if (auth()->user()->isOwner())
                <div class="grid-2">
                    <x-input name="username" label="Username login member" :value="old('username', $portalUser?->username)"
                        :error="$errors->first('username')"
                        hint="Username dipakai member untuk login ke portal."
                        required autocomplete="off" />

                    <x-input name="password" label="Password login member" type="password"
                        :error="$errors->first('password')"
                        :hint="$portalUser ? 'Biarkan kosong jika tidak ingin mengubah password.' : 'Wajib diisi saat membuat akun login. Minimal 8 karakter, huruf dan angka.'"
                        :required="! $portalUser" autocomplete="new-password" />
                </div>
            @else
                <p class="caption text-muted">
                    Username dan password member hanya dapat diubah oleh owner.
                </p>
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
                <x-button variant="secondary" :href="route('manage.members.show', $member)">
                    Batal
                </x-button>
                <x-button variant="primary" type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
