@extends('layouts.app')

@section('title', 'Pengumuman')
@section('page-title', 'Pengumuman')

@section('content')
    <div class="page-toolbar">
        <p class="caption text-muted">Pengumuman tampil di portal member selama masa tayang.</p>
        @can('create', App\Models\Announcement::class)
            <x-button variant="primary" :href="route('manage.announcements.create')">Tambah pengumuman</x-button>
        @endcan
    </div>

    <x-table :headers="['Judul', 'Terbit', 'Berakhir', 'Status', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($announcements as $announcement)
            <tr>
                <td data-label="Judul">{{ $announcement->title }}</td>
                <td data-label="Terbit">{{ tanggal_indonesia($announcement->published_at, 'j M Y H:i') }}</td>
                <td data-label="Berakhir">
                    {{ $announcement->expires_at ? tanggal_indonesia($announcement->expires_at, 'j M Y H:i') : '—' }}
                </td>
                <td data-label="Status">
                    @if ($announcement->is_active && $announcement->published_at->lte(now()) && (! $announcement->expires_at || $announcement->expires_at->gte(now())))
                        <x-badge status="active" label="TAYANG" />
                    @else
                        <x-badge status="expired" label="TIDAK TAYANG" />
                    @endif
                </td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        <x-button variant="ghost" :href="route('manage.announcements.edit', $announcement)">Ubah</x-button>
                        <x-button variant="danger"
                            @click="$store.modals.open('delete-announcement-{{ $announcement->id }}')">
                            Hapus
                        </x-button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <div class="empty-state">Belum ada pengumuman.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $announcements])

    @foreach ($announcements as $announcement)
        <x-confirm-delete name="delete-announcement-{{ $announcement->id }}"
            title="Hapus pengumuman {{ $announcement->title }}?"
            :action="route('manage.announcements.destroy', $announcement)" label="Hapus pengumuman" />
    @endforeach
@endsection
