@extends('layouts.app')

@section('title', $member->name)
@section('page-title', $member->name)

@section('page-actions')
    @can('update', $member)
        <x-button variant="secondary" :href="route('manage.members.edit', $member)">Ubah member</x-button>
    @endcan
@endsection

@section('content')
    <div class="stack">
        <div class="grid-2">
            <x-card title="Profil">
                <div class="cluster" style="align-items: flex-start;">
                    @if ($member->photo_path)
                        <img src="{{ Storage::url($member->photo_path) }}" alt="Foto {{ $member->name }}"
                            style="width: 96px; height: 96px; object-fit: cover; border-radius: var(--radius-md); border: 1px solid var(--border-default);">
                    @endif

                    <div class="stack" style="gap: var(--space-2);">
                        <p class="label text-muted">{{ $member->member_code }}</p>
                        <x-badge :status="$membershipStatus" />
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
                        <p class="caption text-secondary">Bergabung {{ tanggal_indonesia($member->joined_at) }}</p>
                        @if ($member->birth_date)
                            <p class="caption text-secondary">Lahir {{ tanggal_indonesia($member->birth_date) }}</p>
                        @endif
                    </div>
                </div>

                @if ($member->note)
                    <p class="body-lg text-secondary" style="margin-top: var(--space-4);">{{ $member->note }}</p>
                @endif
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

                    @if ($activeMembership->package->type === App\Enums\PackageType::DURATION)
                        <div class="cluster" style="margin-top: var(--space-4);">
                            <form method="POST" action="{{ route('manage.memberships.freeze', $activeMembership) }}">
                                @csrf
                                <x-button variant="secondary" type="submit">Freeze</x-button>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="empty-state">Tidak ada keanggotaan aktif.</div>
                @endif
            </x-card>
        </div>

        <div class="grid-2">
            <x-card title="Personal Trainer">
                @if ($assignment)
                    <p class="h2">{{ $assignment->name }}</p>
                    <p class="caption text-muted">
                        Sejak {{ tanggal_indonesia($assignment->pivot->started_at) }}
                    </p>
                    <form method="POST" action="{{ route('manage.members.trainers.end', [$member, $assignment->pivot->id]) }}"
                        style="margin-top: var(--space-4);">
                        @csrf
                        @method('DELETE')
                        <x-button variant="secondary" type="submit">Akhiri penugasan</x-button>
                    </form>
                @else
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
                    <p class="caption text-muted">Belum ada PT aktif untuk member ini.</p>
                @endif
            </x-card>

            <x-card title="Data tubuh terbaru">
                <form method="POST" action="{{ route('manage.members.measurements.store', $member) }}"
                    class="stack" style="gap: var(--space-3);">
                    @csrf
                    <div class="grid-2">
                        <x-input name="measured_at" label="Tanggal ukur" type="date" :value="today()->toDateString()" required />
                        <x-input name="weight_kg" label="Berat (kg)" type="number" step="0.01" min="1" />
                        <x-input name="body_fat_pct" label="Lemak tubuh (%)" type="number" step="0.1" min="0" />
                        <x-input name="waist_cm" label="Lingkar pinggang (cm)" type="number" step="0.1" min="1" />
                    </div>
                    <x-button variant="secondary" type="submit">Simpan ukuran</x-button>
                </form>

                <x-table :headers="['Tanggal', ['label' => 'Berat', 'numeric' => true], ['label' => 'Lemak', 'numeric' => true], ['label' => 'Pinggang', 'numeric' => true]]">
                    @forelse ($measurements as $measurement)
                        <tr>
                            <td data-label="Tanggal">{{ tanggal_indonesia($measurement->measured_at) }}</td>
                            <td data-label="Berat" class="is-numeric">{{ $measurement->weight_kg ?? '—' }}</td>
                            <td data-label="Lemak" class="is-numeric">{{ $measurement->body_fat_pct ?? '—' }}</td>
                            <td data-label="Pinggang" class="is-numeric">{{ $measurement->waist_cm ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">Belum ada data tubuh.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>

        <x-card title="Program latihan">
            @forelse ($programs as $program)
                <div style="padding: var(--space-3) 0; border-bottom: 1px solid var(--border-subtle);">
                    <p class="h2">{{ $program->title }}</p>
                    <p class="caption text-muted">
                        {{ $program->trainer->name ?? '—' }} · {{ $program->valid_from ? tanggal_indonesia($program->valid_from) : 'tanpa batas' }}
                    </p>
                    <p class="body-lg text-secondary" style="margin-top: var(--space-2);">{{ $program->content }}</p>
                </div>
            @empty
                <div class="empty-state">Belum ada program latihan.</div>
            @endforelse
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
                            @if ($membership->status === App\Enums\MembershipStatus::FROZEN)
                                <x-badge status="frozen" />
                            @elseif ($membership->status === App\Enums\MembershipStatus::VOID)
                                <x-badge status="void" />
                            @elseif ($membership->end_date->gte(today()))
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

        @if ($membershipStatus === 'frozen')
            @php($frozen = $member->frozenMembership())
            @if ($frozen)
                <x-card title="Keanggotaan freeze">
                    <p class="caption text-secondary">
                        Freeze sejak {{ tanggal_indonesia($frozen->frozen_at) }}. Saat dilepas, tanggal berakhir
                        bergeser sebanyak hari freeze.
                    </p>
                    <form method="POST" action="{{ route('manage.memberships.unfreeze', $frozen) }}"
                        style="margin-top: var(--space-4);">
                        @csrf
                        <x-button variant="primary" type="submit">Lepas freeze</x-button>
                    </form>
                </x-card>
            @endif
        @endif
    </div>
@endsection
