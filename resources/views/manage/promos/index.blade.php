@extends('layouts.app')

@section('title', 'Promo')
@section('page-title', 'Promo')

@section('content')
    <div class="page-toolbar">
        <p class="caption text-muted">Promo tampil di portal member sesuai masa tayang. Diskon POS tetap diinput kasir.</p>
        @can('create', App\Models\Promo::class)
            <x-button variant="primary" :href="route('manage.promos.create')">Tambah promo</x-button>
        @endcan
    </div>

    <x-table :headers="['Judul', 'Mulai', 'Berakhir', 'Status', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($promos as $promo)
            <tr>
                <td data-label="Judul">{{ $promo->title }}</td>
                <td data-label="Mulai">{{ tanggal_indonesia($promo->start_date) }}</td>
                <td data-label="Berakhir">{{ $promo->end_date ? tanggal_indonesia($promo->end_date) : '—' }}</td>
                <td data-label="Status">
                    @if ($promo->is_active && $promo->start_date->lte(today()) && (! $promo->end_date || $promo->end_date->gte(today())))
                        <x-badge status="active" label="TAYANG" />
                    @else
                        <x-badge status="expired" label="TIDAK TAYANG" />
                    @endif
                </td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        <x-button variant="ghost" :href="route('manage.promos.edit', $promo)">Ubah</x-button>
                        <x-button variant="danger" @click="$store.modals.open('delete-promo-{{ $promo->id }}')">
                            Hapus
                        </x-button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <div class="empty-state">Belum ada promo.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $promos])

    @foreach ($promos as $promo)
        <x-confirm-delete name="delete-promo-{{ $promo->id }}" title="Hapus promo {{ $promo->title }}?"
            :action="route('manage.promos.destroy', $promo)" label="Hapus promo" />
    @endforeach
@endsection
