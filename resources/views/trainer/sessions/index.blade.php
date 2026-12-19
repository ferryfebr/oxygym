@extends('layouts.app')

@section('title', 'Latihan PT')
@section('page-title', 'Latihan PT')

@section('content')
    @php
        $monthStart = \Illuminate\Support\Carbon::parse($month . '-01');
        $prev = $monthStart->copy()->subMonth()->format('Y-m');
        $next = $monthStart->copy()->addMonth()->format('Y-m');
    @endphp

    <div class="stack">
        <div class="calendar-toolbar">
            <div>
                <p class="stat-label">Kalender latihan PT</p>
                <p class="h2">{{ tanggal_indonesia($monthStart, 'F Y') }}</p>
            </div>
            <div class="cluster">
                <x-button variant="ghost" :href="route('trainer.sessions.index', ['month' => $prev])"
                    aria-label="Bulan sebelumnya">← Sebelumnya</x-button>
                <x-button variant="secondary" :href="route('trainer.sessions.index', ['month' => now()->format('Y-m')])">
                    Bulan ini
                </x-button>
                <x-button variant="ghost" :href="route('trainer.sessions.index', ['month' => $next])"
                    aria-label="Bulan berikutnya">Berikutnya →</x-button>
            </div>
        </div>

        @include('partials.pt-calendar')

        <x-card title="Input latihan hari ini">
            @include('partials.pt-training-form')
        </x-card>

        <x-card title="Daftar latihan bulan ini">
            <x-table :headers="['Waktu', 'Member', ['label' => 'Durasi', 'numeric' => true]]">
                @forelse ($sessions as $session)
                    <tr>
                        <td data-label="Waktu" class="is-nowrap">
                            {{ tanggal_indonesia($session->starts_at, 'j M Y') }}
                            {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}
                        </td>
                        <td data-label="Member">{{ $session->member->name }}</td>
                        <td data-label="Durasi" class="is-numeric">
                            {{ (int) $session->starts_at->diffInMinutes($session->ends_at) }} menit
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">
                            <div class="empty-state">Belum ada catatan latihan pada bulan ini.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    </div>
@endsection
