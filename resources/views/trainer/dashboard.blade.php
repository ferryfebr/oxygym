@extends('layouts.app')

@section('title', 'Portal PT')
@section('page-title', 'Portal PT')

@section('content')
    <div class="stack">
        <div class="grid-3">
            <x-card>
                <p class="stat-label">Member binaan aktif</p>
                <p class="stat-value">{{ $members->count() }}</p>
                <p class="caption text-muted">{{ $trainer->name }}</p>
            </x-card>

            <x-card>
                <p class="stat-label">Latihan hari ini</p>
                <p class="stat-value">{{ $todaySessions->count() }}</p>
                <p class="caption text-muted">Sesi tercatat hari ini</p>
            </x-card>

            <x-card>
                <p class="stat-label">Sesi bulan ini</p>
                <p class="stat-value">{{ $doneThisMonth }}</p>
                <p class="caption text-muted">Total catatan latihan</p>
            </x-card>
        </div>

        <x-card title="Input latihan hari ini">
            @include('partials.pt-training-form')
        </x-card>

        <x-card title="Latihan hari ini">
            @forelse ($todaySessions as $session)
                <div class="calendar-agenda__item" style="margin-bottom: var(--space-2);">
                    <div>
                        <p class="h2">{{ $session->member->name }}</p>
                        <p class="caption text-muted">
                            {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}
                            · {{ (int) $session->starts_at->diffInMinutes($session->ends_at) }} menit
                        </p>
                    </div>
                    <x-badge status="active" label="SELESAI" />
                </div>
            @empty
                <div class="empty-state">Belum ada catatan latihan hari ini.</div>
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

            <x-table :headers="['Nama', 'HP', 'Kode', 'Status', 'Sisa kuota PT', ['label' => 'Aksi', 'numeric' => true]]">
                @forelse ($members as $member)
                    @php
                        $quota = $memberQuotas[$member->id] ?? null;
                    @endphp
                    <tr>
                        <td data-label="Nama">{{ $member->name }}</td>
                        <td data-label="HP">{{ $member->phone ?: "-" }}</td>
                        <td data-label="Kode">{{ $member->member_code }}</td>
                        <td data-label="Status"><x-badge :status="$member->membership_status" /></td>
                        <td data-label="Sisa kuota PT" class="num">
                            {{ $quota !== null ? $quota.' sesi' : '—' }}
                        </td>
                        <td data-label="Aksi" class="is-numeric">
                            <div class="table-actions">
                                @if ($member->phone)
                                    <a class="btn btn--ghost btn--wa" href="{{ whatsapp_url($member->phone) }}"
                                        target="_blank" rel="noopener noreferrer"
                                        aria-label="Hubungi {{ $member->name }} via WhatsApp">WhatsApp</a>
                                @endif
                                <x-button variant="ghost" :href="route('trainer.members.show', $member)">Kelola</x-button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">Belum ada member yang ditugaskan.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    </div>
@endsection
