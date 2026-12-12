@extends('layouts.app')

@section('title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')
@section('page-title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')

@section('content')
    <x-card>
        <form method="POST"
            action="{{ $product->exists ? route('manage.products.update', $product) : route('manage.products.store') }}"
            class="stack" style="gap: var(--space-4);">
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            <div class="grid-2">
                <x-input name="name" label="Nama produk" :value="old('name', $product->name)"
                    :error="$errors->first('name')" required />

                <x-input name="price" label="Harga (Rupiah)" type="number" :value="old('price', $product->price)"
                    :error="$errors->first('price')" min="0" required />

                <x-input name="stock" label="Stok" type="number" :value="old('stock', $product->stock)"
                    :error="$errors->first('stock')" min="0" required />
            </div>

            <label class="cluster caption text-secondary">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $product->exists ? $product->is_active : true))>
                Produk aktif dan tampil di POS
            </label>

            <div class="form-actions">
                <x-button variant="secondary" :href="route('manage.products.index')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
