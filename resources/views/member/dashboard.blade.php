@extends('layouts.app')

@section('title', 'Selamat datang')
@section('page-title')
    Selamat datang @if ($member) {{ $member->name }} @endif
@endsection

@section('page-actions')
    <x-button variant="secondary" :href="route('password.change')">Ganti Password</x-button>
@endsection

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
                'not_member' => 'BELUM MEMBER',
                default => 'KEDALUWARSA',
            };
            $isCheckedInToday = $todayVisit && ! $todayVisit->checked_out_at;
        @endphp

        <div class="stack">
            <div class="grid-2">
                <x-card title="Promo" class="member-highlight-card">
                    @forelse ($promos as $promo)
                        <div class="member-highlight-item">
                            <p class="h2">{{ $promo->title }}</p>
                            <p class="caption text-muted">
                                {{ tanggal_indonesia($promo->start_date) }} –
                                {{ $promo->end_date ? tanggal_indonesia($promo->end_date) : 'seterusnya' }}
                            </p>
                            <p class="body-lg text-secondary">{{ $promo->body }}</p>
                        </div>
                    @empty
                        <div class="empty-state">Belum ada promo.</div>
                    @endforelse
                </x-card>

                <x-card title="Pengumuman" class="member-highlight-card">
                    @forelse ($announcements as $announcement)
                        <div class="member-highlight-item">
                            <p class="h2">{{ $announcement->title }}</p>
                            <p class="caption text-muted">{{ tanggal_indonesia($announcement->published_at, 'j M Y H:i') }}</p>
                            <p class="body-lg text-secondary">{{ $announcement->body }}</p>
                        </div>
                    @empty
                        <div class="empty-state">Belum ada pengumuman.</div>
                    @endforelse
                </x-card>
            </div>

            <div class="grid-2">
                <div class="member-card member-card--{{ $tier }}">
                    <div class="cluster" style="justify-content: space-between;">
                        <span class="member-card__brand">{{ config('app.name', 'OXYGYM') }}</span>
                        <span class="member-card__code">{{ $member->member_code }}</span>
                    </div>

                    <div>
                        <p class="member-card__name">{{ $member->name }}</p>
                        <p class="caption">{{ $activeMembership ? $activeMembership->package->name : 'Tidak ada paket aktif' }}</p>
                    </div>

                    <div class="cluster" style="justify-content: space-between;">
                        <span class="caption">{{ $member->phone ?: "-" }}</span>
                        <span class="member-card__tier">{{ $tierLabel }}</span>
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

                    <div style="margin-top: var(--space-4); padding-top: var(--space-4); border-top: 1px solid var(--border-subtle);">
                        @if ($membershipStatus === 'not_member')
                            <p class="stat-label">Check-in mandiri</p>
                            <p class="caption text-muted">
                                Anda belum terdaftar sebagai member aktif. Pilih paket di kasir untuk aktif dan dapat
                                check-in.
                            </p>
                        @elseif ($membershipStatus === 'expired')
                            <p class="stat-label">Check-in mandiri</p>
                            <p class="caption text-muted">
                                Keanggotaan sudah kedaluwarsa. Perpanjang paket di kasir untuk dapat check-in.
                            </p>
                        @elseif ($isCheckedInToday)
                            <p class="stat-label">Aktivitas hari ini</p>
                            <p class="h2">Sedang latihan</p>
                            <p class="caption text-muted">
                                Check-in pukul {{ $todayVisit->checked_in_at->format('H:i') }} · checkout otomatis pukul 23:00.
                            </p>
                            <x-button variant="secondary" disabled style="margin-top: var(--space-3);">Sudah Check-in</x-button>
                        @elseif ($todayVisit)
                            <p class="stat-label">Aktivitas hari ini</p>
                            <p class="h2">Latihan selesai</p>
                            <p class="caption text-muted">
                                Check-in pukul {{ $todayVisit->checked_in_at->format('H:i') }} · checkout
                                {{ $todayVisit->checked_out_at?->format('H:i') }}.
                            </p>
                            <x-button variant="secondary" disabled style="margin-top: var(--space-3);">Sudah Check-in Hari Ini</x-button>
                        @else
                            <p class="stat-label">Check-in mandiri</p>
                            <p class="caption text-muted" style="margin-bottom: var(--space-3);">
                                Lakukan check-in saat tiba di gym. Sistem otomatis checkout pukul 23:00 WITA.
                            </p>
                            <form method="POST" action="{{ route('member.check-in') }}">
                                @csrf
                                <x-button variant="primary" size="pos" type="submit">Check-in Sekarang</x-button>
                            </form>
                        @endif
                    </div>
                </x-card>
            </div>

            <div class="grid-2">
                <x-card title="PT & kuota sesi">
                    @if ($activeTrainer)
                        <div class="cluster" style="justify-content: space-between; margin-bottom: var(--space-3);">
                            <div>
                                <p class="stat-label">Personal Trainer</p>
                                <p class="h2">{{ $activeTrainer->name }}</p>
                            </div>
                            @if ($activeTrainer->phone)
                                <a class="btn btn--secondary btn--wa" href="{{ whatsapp_url($activeTrainer->phone) }}"
                                    target="_blank" rel="noopener noreferrer"
                                    aria-label="Hubungi {{ $activeTrainer->name }} via WhatsApp">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-.9L3 21l1.9-4.9A8.4 8.4 0 1 1 21 11.5Z" />
                                        <path d="M8.5 10.5c.5 2.5 2.5 4.5 5 5l1.2-1.2-2-1-.8.8a5.5 5.5 0 0 1-2.5-2.5l.8-.8-1-2-1.2 1.2Z" />
                                    </svg>
                                    WhatsApp
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($activePtMembership)
                        <p class="stat-label">Sisa kuota pertemuan dengan PT</p>
                        <p class="stat-value num">{{ $activePtMembership->visits_remaining }} sesi</p>
                        <p class="caption text-muted">
                            {{ $activePtMembership->package->name }} · berlaku sampai
                            {{ tanggal_indonesia($activePtMembership->end_date) }}
                        </p>
                    @else
                        <div class="empty-state">
                            {{ $activeTrainer ? 'Belum ada paket sesi PT aktif.' : 'Belum ada PT yang ditugaskan.' }}
                        </div>
                    @endif
                </x-card>

                <x-card title="Riwayat latihan PT">
                    <x-table :headers="['Waktu', 'PT', 'Durasi']">
                        @forelse ($ptSessions as $session)
                            <tr>
                                <td data-label="Waktu">{{ tanggal_indonesia($session->starts_at, 'j M Y H:i') }}</td>
                                <td data-label="PT">{{ $session->trainer->name }}</td>
                                <td data-label="Durasi" class="is-numeric">
                                    {{ (int) $session->starts_at->diffInMinutes($session->ends_at) }} menit
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <div class="empty-state">Belum ada catatan latihan PT.</div>
                                </td>
                            </tr>
                        @endforelse
                    </x-table>
                </x-card>
            </div>

            <x-card title="Riwayat latihan">
                <x-table :headers="['Waktu', 'Paket', 'Checkout']">
                    @forelse ($visits as $visit)
                        <tr>
                            <td data-label="Waktu">{{ tanggal_indonesia($visit->checked_in_at, 'j M Y H:i') }}</td>
                            <td data-label="Paket">{{ $visit->membership?->package?->name ?? 'Drop-in' }}</td>
                            <td data-label="Checkout">
                                {{ $visit->checked_out_at ? $visit->checked_out_at->format('H:i') : 'Sedang berlangsung' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <div class="empty-state">Belum ada riwayat latihan.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>

        </div>
    @endif
@endsection
