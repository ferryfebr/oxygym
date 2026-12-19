@extends('layouts.app')

@section('title', 'Paket')
@section('page-title', 'Paket')

@section('content')
    <div class="page-toolbar">
        <p class="caption text-muted">Paket gym nonaktif tidak muncul di POS. Paket & harga PT dikelola dari detail masing-masing PT.</p>
        @can('create', App\Models\Package::class)
            <x-button variant="primary" :href="route('manage.packages.create')">Tambah paket</x-button>
        @endcan
    </div>

    <x-table :headers="['Nama', 'Jenis', 'Durasi / Kuota', 'Masa berlaku', ['label' => 'Harga', 'numeric' => true], 'Status', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($packages as $package)
            <tr>
                <td data-label="Nama">
                    {{ $package->name }}
                    @if ($package->auto_register_member)
                        <span class="caption text-muted" style="display: block;">Otomatis jadi member</span>
                    @endif
                </td>
                <td data-label="Jenis">{{ $package->type->label() }}</td>
                <td data-label="Durasi / Kuota">
                    {{ $package->type->value === 'duration' ? $package->duration_days . ' hari' : $package->visit_quota . ' kunjungan' }}
                </td>
                <td data-label="Masa berlaku">{{ $package->valid_days ? $package->valid_days . ' hari' : '—' }}</td>
                <td data-label="Harga" class="is-numeric">{{ rupiah($package->price) }}</td>
                <td data-label="Status">
                    @if ($package->is_active)
                        <x-badge status="active" />
                    @else
                        <x-badge status="expired" label="NONAKTIF" />
                    @endif
                </td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        @can('update', $package)
                            <x-button variant="ghost" :href="route('manage.packages.edit', $package)">Ubah</x-button>
                        @endcan
                        @can('delete', $package)
                            <x-button variant="danger" @click="$store.modals.open('delete-package-{{ $package->id }}')">
                                Nonaktifkan
                            </x-button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <div class="empty-state">Belum ada paket.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $packages])

    @foreach ($packages as $package)
        @can('delete', $package)
            <x-confirm-delete name="delete-package-{{ $package->id }}" title="Nonaktifkan {{ $package->name }}?"
                :action="route('manage.packages.destroy', $package)" label="Nonaktifkan">
                <p class="caption text-secondary">Paket tidak akan muncul lagi di POS.</p>
            </x-confirm-delete>
        @endcan
    @endforeach
@endsection
