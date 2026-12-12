@extends('layouts.app')

@section('title', 'Personal Trainer')
@section('page-title', 'Personal Trainer')

@section('content')
    <div class="page-toolbar">
        <p class="caption text-muted">Akun PT dibuat dari menu Pengguna dengan peran Personal Trainer.</p>
        @can('create', App\Models\Trainer::class)
            <x-button variant="primary" :href="route('manage.trainers.create')">Tambah PT</x-button>
        @endcan
    </div>

    <x-table :headers="['Nama', 'Akun', 'HP', ['label' => 'Member aktif', 'numeric' => true], 'Status', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($trainers as $trainer)
            <tr>
                <td data-label="Nama">{{ $trainer->name }}</td>
                <td data-label="Akun">{{ $trainer->user?->email ?? '—' }}</td>
                <td data-label="HP">{{ $trainer->phone }}</td>
                <td data-label="Member aktif" class="is-numeric">{{ $trainer->active_members_count }}</td>
                <td data-label="Status">
                    @if ($trainer->is_active)
                        <x-badge status="active" />
                    @else
                        <x-badge status="expired" label="NONAKTIF" />
                    @endif
                </td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        @can('update', $trainer)
                            <x-button variant="ghost" :href="route('manage.trainers.edit', $trainer)">Ubah</x-button>
                        @endcan
                        @can('delete', $trainer)
                            <x-button variant="danger" @click="$store.modals.open('delete-trainer-{{ $trainer->id }}')">
                                Nonaktifkan
                            </x-button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <div class="empty-state">Belum ada PT.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $trainers])

    @foreach ($trainers as $trainer)
        @can('delete', $trainer)
            <x-confirm-delete name="delete-trainer-{{ $trainer->id }}" title="Nonaktifkan {{ $trainer->name }}?"
                :action="route('manage.trainers.destroy', $trainer)" label="Nonaktifkan" />
        @endcan
    @endforeach
@endsection
