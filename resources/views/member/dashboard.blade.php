@extends('layouts.app')

@section('title', 'Portal Member')
@section('page-title', 'Portal Member')

@section('content')
    @if (! $member)
        <x-card>
            <div class="empty-state">
                Akun ini belum terhubung ke data member. Hubungi admin gym untuk menautkan akun.
            </div>
        </x-card>
    @else
        @php
            $statusLabel = match ($membershipStatus) {
                'active' => 'AKTIF',
                'expiring' => 'HAMPIR HABIS',
                'expired' => 'KEDALUWARSA',
                'frozen' => 'FREEZE',
                default => 'NONAKTIF',
            };
        @endphp

        <div class="stack">
            <div class="grid-2">
                <div class="member-card @if (! $activeMembership) member-card--inactive @endif">
                    <div class="cluster" style="justify-content: space-between;">
                        <span class="member-card__brand">{{ config('app.name', 'OXYGYM') }}</span>
                        <span class="member-card__code">{{ $member->member_code }}</span>
                    </div>

                    <div>
                        <p class="member-card__name">{{ $member->name }}</p>
                        <p class="caption">{{ $activeMembership ? $activeMembership->package->name : 'Tidak ada paket aktif' }}</p>
                    </div>

                    <div class="cluster" style="justify-content: space-between;">
                        <span class="caption">{{ $member->phone }}</span>
                        <span class="caption">{{ $statusLabel }}</span>
                    </div>
                </div>

                <x-card title="Status keanggotaan">
                    <div class="cluster" style="margin-bottom: var(--space-3);">
                        <x-badge :status="$membershipStatus" />
                    </div>

                    @if ($activeMembership)
                        <p class="stat-label">
                            {{ $activeMembership->visits_remaining === null ? 'Sisa hari' : 'Sisa kuota' }}
                        </p>
                        <p class="stat-value">
                            {{ $activeMembership->visits_remaining === null
                                ? max(0, (int) today()->diffInDays($activeMembership->end_date)) . ' hari'
                                : $activeMembership->visits_remaining . ' kunjungan' }}
                        </p>
                        <p class="caption text-muted">
                            Berlaku sampai {{ tanggal_indonesia($activeMembership->end_date) }}
                        </p>
                    @else
                        <div class="empty-state">Tidak ada paket aktif. Tanyakan paket baru di kasir.</div>
                    @endif
                </x-card>
            </div>

            <div class="grid-2">
                <x-card title="Jadwal PT berikutnya">
                    @forelse ($sessions as $session)
                        <div class="calendar-agenda__item" style="margin-bottom: var(--space-2);">
                            <div>
                                <p class="h2">{{ $session->trainer->name }}</p>
                                <p class="caption text-muted">{{ tanggal_indonesia($session->starts_at, 'j M Y H:i') }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">Belum ada jadwal PT.</div>
                    @endforelse
                </x-card>

                <x-card title="Program latihan">
                    @forelse ($programs as $program)
                        <div style="padding: var(--space-3) 0; border-bottom: 1px solid var(--border-subtle);">
                            <p class="h2">{{ $program->title }}</p>
                            <p class="caption text-muted">{{ $program->trainer->name ?? '—' }}</p>
                            <p class="body-lg text-secondary" style="margin-top: var(--space-2);">{{ $program->content }}</p>
                        </div>
                    @empty
                        <div class="empty-state">Belum ada program latihan.</div>
                    @endforelse
                </x-card>
            </div>

            @include('partials.progress-chart')

            <div class="grid-2">
                <x-card title="Riwayat pembayaran">
                    <x-table :headers="['Kode', 'Tanggal', ['label' => 'Total', 'numeric' => true]]">
                        @forelse ($payments as $payment)
                            <tr>
                                <td data-label="Kode">{{ $payment->code }}</td>
                                <td data-label="Tanggal">{{ tanggal_indonesia($payment->paid_at) }}</td>
                                <td data-label="Total" class="is-numeric">{{ rupiah($payment->total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <div class="empty-state">Belum ada pembayaran.</div>
                                </td>
                            </tr>
                        @endforelse
                    </x-table>
                </x-card>

                <x-card title="Riwayat kunjungan">
                    <x-table :headers="['Waktu', 'Paket']">
                        @forelse ($visits as $visit)
                            <tr>
                                <td data-label="Waktu">{{ tanggal_indonesia($visit->checked_in_at, 'j M Y H:i') }}</td>
                                <td data-label="Paket">{{ $visit->membership?->package?->name ?? 'Drop-in' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2">
                                    <div class="empty-state">Belum ada kunjungan.</div>
                                </td>
                            </tr>
                        @endforelse
                    </x-table>
                </x-card>
            </div>

            <div class="grid-2">
                <x-card title="Promo">
                    @forelse ($promos as $promo)
                        <div style="padding: var(--space-3) 0; border-bottom: 1px solid var(--border-subtle);">
                            <p class="h2">{{ $promo->title }}</p>
                            <p class="caption text-muted">
                                {{ tanggal_indonesia($promo->start_date) }} –
                                {{ $promo->end_date ? tanggal_indonesia($promo->end_date) : 'seterusnya' }}
                            </p>
                            <p class="body-lg text-secondary" style="margin-top: var(--space-2);">{{ $promo->body }}</p>
                        </div>
                    @empty
                        <div class="empty-state">Belum ada promo.</div>
                    @endforelse
                </x-card>

                <x-card title="Pengumuman">
                    @forelse ($announcements as $announcement)
                        <div style="padding: var(--space-3) 0; border-bottom: 1px solid var(--border-subtle);">
                            <p class="h2">{{ $announcement->title }}</p>
                            <p class="caption text-muted">{{ tanggal_indonesia($announcement->published_at, 'j M Y H:i') }}</p>
                            <p class="body-lg text-secondary" style="margin-top: var(--space-2);">{{ $announcement->body }}</p>
                        </div>
                    @empty
                        <div class="empty-state">Belum ada pengumuman.</div>
                    @endforelse
                </x-card>
            </div>
        </div>
    @endif
@endsection
