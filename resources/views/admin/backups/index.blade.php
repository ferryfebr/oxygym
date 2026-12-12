@extends('layouts.app')

@section('title', 'Backup Database')
@section('page-title', 'Backup Database')

@section('content')
    <div class="stack">
        <div class="page-toolbar">
            <p class="caption text-muted">Empat backup terakhir disimpan di luar folder publik.</p>

            <form method="POST" action="{{ route('admin.backups.run') }}">
                @csrf
                <x-button variant="primary" type="submit">Buat backup sekarang</x-button>
            </form>
        </div>

        <x-card title="Daftar backup">
            <x-table :headers="['File', 'Ukuran', 'Dibuat', ['label' => 'Aksi', 'numeric' => true]]">
                @forelse ($backups as $backup)
                    <tr>
                        <td data-label="File">{{ $backup['name'] }}</td>
                        <td data-label="Ukuran">{{ number_format($backup['size'] / 1024, 1, ',', '.') }} KB</td>
                        <td data-label="Dibuat">{{ tanggal_indonesia(\Illuminate\Support\Carbon::createFromTimestamp($backup['modified']), 'j M Y H:i') }}</td>
                        <td data-label="Aksi" class="is-numeric">
                            <x-button variant="ghost" :href="route('admin.backups.download', $backup['name'])">
                                Unduh
                            </x-button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">Belum ada backup. Jalankan backup pertama.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    </div>
@endsection
