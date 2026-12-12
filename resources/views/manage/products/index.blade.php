@extends('layouts.app')

@section('title', 'Produk')
@section('page-title', 'Produk')

@section('content')
    <div class="page-toolbar">
        <p class="caption text-muted">Stok tidak boleh negatif dan berkurang otomatis saat checkout.</p>
        @can('create', App\Models\Product::class)
            <x-button variant="primary" :href="route('manage.products.create')">Tambah produk</x-button>
        @endcan
    </div>

    <x-table :headers="['Nama', ['label' => 'Harga', 'numeric' => true], ['label' => 'Stok', 'numeric' => true], 'Status', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($products as $product)
            <tr>
                <td data-label="Nama">{{ $product->name }}</td>
                <td data-label="Harga" class="is-numeric">{{ rupiah($product->price) }}</td>
                <td data-label="Stok" class="is-numeric">{{ number_format($product->stock, 0, ',', '.') }}</td>
                <td data-label="Status">
                    @if ($product->is_active)
                        <x-badge status="active" />
                    @else
                        <x-badge status="expired" label="NONAKTIF" />
                    @endif
                </td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        @can('update', $product)
                            <x-button variant="ghost" :href="route('manage.products.edit', $product)">Ubah</x-button>
                        @endcan
                        @can('delete', $product)
                            <x-button variant="danger" @click="$store.modals.open('delete-product-{{ $product->id }}')">
                                Nonaktifkan
                            </x-button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <div class="empty-state">Belum ada produk.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $products])

    @foreach ($products as $product)
        @can('delete', $product)
            <x-confirm-delete name="delete-product-{{ $product->id }}" title="Nonaktifkan {{ $product->name }}?"
                :action="route('manage.products.destroy', $product)" label="Nonaktifkan">
                <p class="caption text-secondary">Produk tidak akan muncul lagi di POS.</p>
            </x-confirm-delete>
        @endcan
    @endforeach
@endsection
