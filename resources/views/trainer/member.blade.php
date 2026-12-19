@extends('layouts.app')

@section('title', $member->name)
@section('page-title', $member->name)

@section('page-actions')
    <x-button variant="secondary" :href="route('trainer.dashboard')">Kembali</x-button>
@endsection

@section('content')
    <div class="stack">
        <div class="grid-2">
            <x-card title="Profil member">
                <p class="label text-muted">{{ $member->member_code }}</p>
                <p class="h2">{{ $member->name }}</p>
                <p class="caption text-secondary">{{ $member->phone ?: '-' }}</p>
                <div class="cluster" style="margin-top: var(--space-3);">
                    <x-badge :status="$member->membership_status" />
                    @php($active = $member->activeMembership())
                    @if ($active)
                        <span class="caption text-secondary">{{ $active->package->name }}</span>
                    @endif
                </div>
                @if ($member->phone)
                    <div style="margin-top: var(--space-4);">
                        <a class="btn btn--secondary btn--wa" href="{{ whatsapp_url($member->phone) }}" target="_blank"
                            rel="noopener noreferrer" aria-label="Hubungi {{ $member->name }} via WhatsApp">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-.9L3 21l1.9-4.9A8.4 8.4 0 1 1 21 11.5Z" />
                                <path d="M8.5 10.5c.5 2.5 2.5 4.5 5 5l1.2-1.2-2-1-.8.8a5.5 5.5 0 0 1-2.5-2.5l.8-.8-1-2-1.2 1.2Z" />
                            </svg>
                            WhatsApp {{ $member->phone }}
                        </a>
                    </div>
                @endif
            </x-card>

            <x-card title="Kuota sesi PT">
                @if ($activePtMembership)
                    <p class="stat-label">{{ $activePtMembership->package->name }}</p>
                    <p class="stat-value num">{{ $activePtMembership->visits_remaining }} sesi</p>
                    <p class="caption text-muted">
                        Berlaku sampai {{ tanggal_indonesia($activePtMembership->end_date) }}
                    </p>
                @else
                    <div class="empty-state">Tidak ada paket sesi PT aktif.</div>
                @endif
            </x-card>
        </div>

        <x-card title="Riwayat latihan member">
            <x-table :headers="['Waktu', 'Durasi']">
                @forelse ($sessions as $session)
                    <tr>
                        <td data-label="Waktu">{{ tanggal_indonesia($session->starts_at, 'j M Y H:i') }}</td>
                        <td data-label="Durasi" class="is-numeric">
                            {{ (int) $session->starts_at->diffInMinutes($session->ends_at) }} menit
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">
                            <div class="empty-state">Belum ada catatan latihan.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    </div>
@endsection
