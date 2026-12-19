@extends('layouts.app')

@section('title', 'Akun Owner')
@section('page-title', 'Akun Owner')

@section('content')
    <div class="page-toolbar">
        <p class="caption text-muted">Kelola akun owner OXYGYM.</p>
        <x-button variant="primary" :href="route('admin.owners.create')">Tambah owner</x-button>
    </div>

    <x-table :headers="['Nama', 'Email', 'Status', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($owners as $owner)
            <tr>
                <td data-label="Nama">{{ $owner->name }}</td>
                <td data-label="Email">{{ $owner->email }}</td>
                <td data-label="Status">
                    @if ($owner->is_active)
                        <x-badge status="active" />
                    @else
                        <x-badge status="expired" label="NONAKTIF" />
                    @endif
                </td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        <x-button variant="ghost" :href="route('admin.owners.edit', $owner)">Ubah</x-button>

                        <form method="POST" action="{{ route('admin.owners.toggle', $owner) }}">
                            @csrf
                            <x-button variant="ghost" type="submit">
                                {{ $owner->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </x-button>
                        </form>

                        <x-button variant="danger" @click="$store.modals.open('delete-owner-{{ $owner->id }}')">
                            Hapus
                        </x-button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">
                    <div class="empty-state">Belum ada akun owner.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $owners])

    @foreach ($owners as $owner)
        <x-confirm-delete name="delete-owner-{{ $owner->id }}" title="Hapus akun owner {{ $owner->name }}?"
            :action="route('admin.owners.destroy', $owner)" label="Hapus akun">
            <p class="caption text-secondary">
                Akun akan dihapus dari daftar aktif. Riwayat transaksi tetap disimpan.
            </p>
        </x-confirm-delete>
    @endforeach
@endsection
