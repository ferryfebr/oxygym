@extends('layouts.app')

@section('title', $member->name)
@section('page-title', $member->name)

@section('page-actions')
    <div class="cluster">
        <x-button variant="secondary" :href="route('manage.members.index')">Kembali</x-button>
        @can('update', $member)
            <x-button variant="secondary" :href="route('manage.members.edit', $member)">Ubah member</x-button>
        @endcan
    </div>
@endsection

@section('content')
    @php
        $memberWhatsappUrl = whatsapp_url($member->phone, $whatsappDraft ?? null);
    @endphp

    <div class="stack">
        <div class="grid-2">
            <x-card title="Profil">
                <div class="cluster" style="align-items: flex-start;">
                    <div class="stack" style="gap: var(--space-2);">
                        <p class="label text-muted">{{ $member->member_code }}</p>
                        <div class="cluster">
                            <x-badge :status="$membershipStatus" />
                            <span class="badge badge--info">{{ $tierLabel }}</span>
                        </div>
                        <p class="caption text-secondary">
                            HP:
                            @if ($member->phone)
                                <a href="{{ whatsapp_url($member->phone) }}" target="_blank" rel="noopener noreferrer">
                                    {{ $member->phone }}
                                </a>
                            @else
                                —
                            @endif
                        </p>
                        <p class="caption text-secondary">
                            Umur: {{ $member->age ? $member->age.' tahun' : '-' }}
                        </p>
                        @if ($member->phone)
                            <div class="stack" style="gap: var(--space-2);">
                                <a class="btn btn--secondary btn--wa" href="{{ $memberWhatsappUrl }}"
                                    target="_blank" rel="noopener noreferrer"
                                    aria-label="Hubungi {{ $member->name }} via WhatsApp">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-.9L3 21l1.9-4.9A8.4 8.4 0 1 1 21 11.5Z" />
                                        <path d="M8.5 10.5c.5 2.5 2.5 4.5 5 5l1.2-1.2-2-1-.8.8a5.5 5.5 0 0 1-2.5-2.5l.8-.8-1-2-1.2 1.2Z" />
                                    </svg>
                                    WhatsApp
                                </a>
                                @if ($whatsappDraft)
                                    <p class="caption text-muted">
                                        Draft pesan pengingat sisa hari paket sudah terisi otomatis.
                                    </p>
                                @endif
                            </div>
                        @endif
                        <p class="caption text-secondary">
                            Username login: {{ $portalUser?->username ?? '—' }}
                        </p>
                        <p class="caption text-secondary">Bergabung {{ tanggal_indonesia($member->joined_at) }}</p>
                    </div>
                </div>

                @if ($member->note)
                    <p class="body-lg text-secondary" style="margin-top: var(--space-4);">{{ $member->note }}</p>
                @endif

                <div style="margin-top: var(--space-4); padding-top: var(--space-3); border-top: 1px solid var(--border-subtle);">
                    <p class="stat-label">Aktivitas hari ini</p>
                    @if ($todayVisit)
                        <div class="cluster" style="margin-top: var(--space-2);">
                            <x-badge status="info" label="SEDANG LATIHAN" />
                            <span class="caption text-secondary">
                                Check-in pukul {{ $todayVisit->checked_in_at->format('H:i') }}
                            </span>
                        </div>
                    @else
                        <p class="caption text-muted" style="margin-top: var(--space-2);">Belum check-in hari ini.</p>
                    @endif
                </div>
            </x-card>

            <x-card title="Keanggotaan aktif">
                @if ($activeMembership)
                    <p class="h2">{{ $activeMembership->package->name }}</p>
                    <p class="caption text-secondary">
                        {{ tanggal_indonesia($activeMembership->start_date) }} –
                        {{ tanggal_indonesia($activeMembership->end_date) }}
                    </p>
                    <p class="stat-label" style="margin-top: var(--space-4);">
                        {{ $activeMembership->visits_remaining === null ? 'Sisa hari' : 'Sisa kuota' }}
                    </p>
                    <p class="stat-value num">
                        {{ $activeMembership->visits_remaining === null
                            ? max(0, (int) today()->diffInDays($activeMembership->end_date)) . ' hari'
                            : $activeMembership->visits_remaining . ' kunjungan' }}
                    </p>
                @else
                    <div class="empty-state">Tidak ada keanggotaan aktif.</div>
                @endif

                <div style="margin-top: var(--space-4); padding-top: var(--space-3); border-top: 1px solid var(--border-subtle);">
                    <p class="stat-label">Sisa kuota sesi PT</p>
                    @if ($activePtMembership)
                        <p class="h2 num">{{ $activePtMembership->visits_remaining }} sesi</p>
                        <p class="caption text-muted">
                            {{ $activePtMembership->package->name }} · sampai
                            {{ tanggal_indonesia($activePtMembership->end_date) }}
                        </p>
                    @else
                        <p class="caption text-muted">Tidak ada paket sesi PT aktif.</p>
                    @endif
                </div>
            </x-card>
        </div>

        @if (auth()->user()->isOwner())
            <x-card title="Draft WhatsApp Pengingat">
                <form method="POST" action="{{ route('manage.members.reminder-template.update') }}" class="stack"
                    style="gap: var(--space-4);">
                    @csrf
                    @method('PUT')

                    <p class="caption text-muted">
                        Draft ini otomatis terisi pada tombol WhatsApp member ketika sisa hari paket 5 hari lagi atau
                        sudah kedaluwarsa. Placeholder yang tersedia:
                        <strong>{nama}</strong>, <strong>{sisa_hari}</strong>, <strong>{tanggal_habis}</strong>,
                        <strong>{paket}</strong>.
                    </p>

                    <div class="field">
                        <label class="field__label" for="whatsapp_reminder_template">Template pesan WhatsApp</label>
                        <textarea id="whatsapp_reminder_template" name="whatsapp_reminder_template" class="input" rows="4"
                            maxlength="1000" required>{{ old('whatsapp_reminder_template', $reminderTemplate) }}</textarea>
                        @error('whatsapp_reminder_template')
                            <p class="field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-actions" style="margin-top: 0;">
                        <x-button variant="secondary" type="submit">Simpan template</x-button>
                    </div>
                </form>
            </x-card>
        @endif

        <div class="grid-2">
            <x-card title="Personal Trainer">
                @if ($assignment)
                    <p class="h2">{{ $assignment->name }}</p>
                    <p class="caption text-muted">
                        Sejak {{ tanggal_indonesia($assignment->pivot->started_at) }}
                    </p>
                    <div class="cluster" style="margin-top: var(--space-4);">
                        @if ($assignment->phone)
                            <a class="btn btn--ghost btn--wa" href="{{ whatsapp_url($assignment->phone) }}" target="_blank"
                                rel="noopener noreferrer">WhatsApp PT</a>
                        @endif
                        @if (auth()->user()->isOwner())
                            <form method="POST" action="{{ route('manage.members.trainers.end', [$member, $assignment->pivot->id]) }}">
                                @csrf
                                @method('DELETE')
                                <x-button variant="secondary" type="submit">Akhiri penugasan</x-button>
                            </form>
                        @endif
                    </div>
                @else
                    @if (auth()->user()->isOwner())
                        <form method="POST" action="{{ route('manage.members.trainers.store', $member) }}" class="cluster"
                            style="align-items: flex-end; margin-bottom: var(--space-4);">
                            @csrf
                            <div class="field" style="flex: 1;">
                                <label class="field__label" for="trainer_id">Pilih PT</label>
                                <select id="trainer_id" name="trainer_id" class="input">
                                    @foreach ($trainers as $trainer)
                                        <option value="{{ $trainer->id }}">{{ $trainer->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-button variant="secondary" type="submit">Tugaskan</x-button>
                        </form>
                    @endif
                    <p class="caption text-muted">Belum ada PT aktif untuk member ini.</p>
                @endif
            </x-card>

            <x-card title="Akumulasi latihan per bulan">
                <x-table :headers="['Bulan', ['label' => 'Kunjungan Gym', 'numeric' => true], ['label' => 'Sesi PT', 'numeric' => true], ['label' => 'Total', 'numeric' => true]]">
                    @foreach ($monthlyActivity as $row)
                        <tr>
                            <td data-label="Bulan">{{ tanggal_indonesia($row->month, 'M Y') }}</td>
                            <td data-label="Kunjungan Gym" class="is-numeric">{{ $row->visits }}</td>
                            <td data-label="Sesi PT" class="is-numeric">{{ $row->pt_sessions }}</td>
                            <td data-label="Total" class="is-numeric">{{ $row->total }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>
        </div>

        <x-card title="Riwayat latihan PT">
            <x-table :headers="['Waktu', 'PT', ['label' => 'Durasi', 'numeric' => true]]">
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

        <x-card title="Riwayat keanggotaan">
            <x-table :headers="['Paket', 'Mulai', 'Berakhir', 'Sisa', 'Status']">
                @forelse ($memberships as $membership)
                    <tr>
                        <td data-label="Paket">{{ $membership->package->name }}</td>
                        <td data-label="Mulai">{{ tanggal_indonesia($membership->start_date) }}</td>
                        <td data-label="Berakhir">{{ tanggal_indonesia($membership->end_date) }}</td>
                        <td data-label="Sisa" class="is-numeric">
                            {{ $membership->visits_remaining === null ? '—' : $membership->visits_remaining . ' kunjungan' }}
                        </td>
                        <td data-label="Status">
                            @if ($membership->status === App\Enums\MembershipStatus::VOID)
                                <x-badge status="void" />
                            @elseif ($membership->status === App\Enums\MembershipStatus::ACTIVE && $membership->end_date->gte(today()))
                                <x-badge status="active" />
                            @else
                                <x-badge status="expired" />
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">Belum ada keanggotaan.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>

        <div class="grid-2">
            <x-card title="Pembayaran terakhir">
                <x-table :headers="['Kode', 'Tanggal', ['label' => 'Total', 'numeric' => true]]">
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td data-label="Kode">{{ $transaction->code }}</td>
                            <td data-label="Tanggal">{{ tanggal_indonesia($transaction->paid_at) }}</td>
                            <td data-label="Total" class="is-numeric">{{ rupiah($transaction->total) }}</td>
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

            <x-card title="Kunjungan terakhir">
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
                                <div class="empty-state">Belum ada kunjungan.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
@endsection
