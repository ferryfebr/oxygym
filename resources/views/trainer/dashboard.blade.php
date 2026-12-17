@extends('layouts.app')

@section('title', 'Portal PT')
@section('page-title', 'Portal PT')

@section('content')
    <div class="stack">
        <div class="grid-2">
            <x-card>
                <p class="stat-label">Member binaan aktif</p>
                <p class="stat-value">{{ $members->count() }}</p>
                <p class="caption text-muted">{{ $trainer->name }}</p>
            </x-card>

            <x-card>
                <p class="stat-label">Sesi selesai bulan ini</p>
                <p class="stat-value">{{ $doneThisMonth }}</p>
                <p class="caption text-muted">{{ $upcoming->count() }} sesi terjadwal berikutnya</p>
            </x-card>
        </div>

        <x-card title="Jadwal terdekat">
            @forelse ($upcoming as $session)
                <div class="calendar-agenda__item" style="margin-bottom: var(--space-2);">
                    <div>
                        <p class="h2">{{ $session->member->name }}</p>
                        <p class="caption text-muted">{{ tanggal_indonesia($session->starts_at, 'j M Y H:i') }}</p>
                    </div>
                    <x-badge status="info" label="TERJADWAL" />
                </div>
            @empty
                <div class="empty-state">Belum ada sesi terjadwal.</div>
            @endforelse
        </x-card>

        <x-card title="Member binaan">
            <form method="GET" action="{{ route('trainer.dashboard') }}" class="page-toolbar" style="margin-bottom: var(--space-4);">
                <div class="field" style="flex: 1;">
                    <label class="field__label" for="member-search">Cari member binaan (nama atau HP)</label>
                    <input id="member-search" name="q" type="search" class="input" value="{{ $search }}"
                        placeholder="Nama atau nomor HP">
                </div>
                <x-button variant="secondary" type="submit">Cari</x-button>
            </form>

            <x-table :headers="['Nama', 'HP', 'Kode', 'Status', ['label' => 'Aksi', 'numeric' => true]]">
                @forelse ($members as $member)
                    <tr>
                        <td data-label="Nama">{{ $member->name }}</td>
                        <td data-label="HP">{{ $member->phone }}</td>
                        <td data-label="Kode">{{ $member->member_code }}</td>
                        <td data-label="Status"><x-badge :status="$member->membership_status" /></td>
                        <td data-label="Aksi" class="is-numeric">
                            <x-button variant="ghost" :href="route('trainer.members.show', $member)">Kelola</x-button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">Belum ada member yang ditugaskan.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    </div>
@endsection
