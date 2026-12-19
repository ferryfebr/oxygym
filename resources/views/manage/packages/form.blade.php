@extends('layouts.app')

@section('title', $package->exists ? 'Ubah Paket' : 'Tambah Paket')
@section('page-title', $package->exists ? 'Ubah Paket' : 'Tambah Paket')

@section('content')
    <x-card>
        <div x-data="{ type: @js(old('type', $package->type?->value ?? 'duration')) }">
            <form method="POST"
                action="{{ $package->exists ? route('manage.packages.update', $package) : route('manage.packages.store') }}"
                class="stack" style="gap: var(--space-4);">
                @csrf
                @if ($package->exists)
                    @method('PUT')
                @endif

                <div class="grid-2">
                    <x-input name="name" label="Nama paket" :value="old('name', $package->name)"
                        :error="$errors->first('name')" required />

                    <div class="field">
                        <label for="type" class="field__label">Jenis paket</label>
                        <select id="type" name="type" class="input" x-model="type" required>
                            @foreach (App\Enums\PackageType::cases() as $packageType)
                                @continue($packageType === App\Enums\PackageType::PT_SESSION)
                                <option value="{{ $packageType->value }}">
                                    {{ $packageType->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('type')
                            <p class="field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="type === 'duration'" x-cloak>
                        <x-input name="duration_days" label="Durasi (hari)" type="number"
                            :value="old('duration_days', $package->duration_days)"
                            :error="$errors->first('duration_days')" min="1" />
                    </div>

                    <div x-show="type === 'visit_pack' || type === 'pt_session'" x-cloak>
                        <x-input name="visit_quota" label="Kuota kunjungan / sesi" type="number"
                            :value="old('visit_quota', $package->visit_quota)"
                            :error="$errors->first('visit_quota')" min="1" />
                    </div>

                    <div x-show="type === 'visit_pack' || type === 'pt_session'" x-cloak>
                        <x-input name="valid_days" label="Masa berlaku kuota (hari)" type="number"
                            :value="old('valid_days', $package->valid_days)"
                            :error="$errors->first('valid_days')" min="1" />
                    </div>

                    <x-input-rupiah name="price" label="Harga (Rupiah)" :value="old('price', $package->price)"
                        :error="$errors->first('price')" required />
                </div>

                <div class="stack" style="gap: var(--space-2);">
                    <label class="cluster caption text-secondary">
                        <input type="checkbox" name="is_active" value="1"
                            @checked(old('is_active', $package->exists ? $package->is_active : true))>
                        Paket aktif dan tampil di POS
                    </label>

                    <label class="cluster caption text-secondary">
                        <input type="checkbox" name="auto_register_member" value="1"
                            @checked(old('auto_register_member', $package->exists ? $package->auto_register_member : false))>
                        Otomatis jadi member setelah checkout
                    </label>

                    <p class="caption text-muted" style="max-width: 68ch;">
                        Jika aktif, paket ini bisa dibeli tanpa memilih member dan POS akan membuat data member baru
                        setelah pembayaran. Jika nonaktif, kasir harus memilih member yang sudah terdaftar terlebih
                        dahulu.
                    </p>
                </div>

                <div class="form-actions">
                    <x-button variant="secondary" :href="route('manage.packages.index')">Batal</x-button>
                    <x-button variant="primary" type="submit">Simpan</x-button>
                </div>
            </form>
        </div>
    </x-card>
@endsection
