@extends('layouts.app')

@section('title', 'Pendaftaran Member')
@section('page-title', 'Pendaftaran Member')

@section('content')
    <div class="stack">
        <div class="page-toolbar">
            <p class="caption text-muted" style="max-width: 68ch;">
                Setujui pendaftaran akun member baru agar bisa login ke portal member, atau tolak dengan alasan yang jelas.
            </p>
            <span class="badge badge--info">Menunggu: {{ $pending->total() }}</span>
        </div>

        <x-card title="Menunggu Persetujuan">
            <x-table :headers="['Nama', 'Username', 'HP', 'Umur', 'Tanggal Daftar', ['label' => 'Aksi', 'numeric' => true]]">
                @forelse ($pending as $registration)
                    <tr>
                        <td data-label="Nama">{{ $registration->name }}</td>
                        <td data-label="Username">{{ $registration->username }}</td>
                        <td data-label="HP">{{ $registration->phone ?: '—' }}</td>
                        <td data-label="Umur">{{ $registration->age ? $registration->age.' tahun' : '—' }}</td>
                        <td data-label="Tanggal Daftar">{{ tanggal_indonesia($registration->created_at, 'j M Y H:i') }}</td>
                        <td data-label="Aksi" class="is-numeric">
                            <div class="table-actions">
                                <form method="POST" action="{{ route('member-registrations.approve', $registration) }}">
                                    @csrf
                                    <x-button variant="primary" type="submit">Setujui</x-button>
                                </form>
                                <x-button variant="danger" @click="$store.modals.open('reject-registration-{{ $registration->id }}')">
                                    Tolak
                                </x-button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">Belum ada pendaftaran member yang menunggu persetujuan.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>

            @include('layouts.partials.pagination', ['paginator' => $pending])
        </x-card>

        <x-card title="Riwayat Pendaftaran Terbaru">
            <x-table :headers="['Nama', 'Username', 'Status', 'Diproses', 'Catatan']">
                @forelse ($recent as $registration)
                    <tr>
                        <td data-label="Nama">
                            @if ($registration->member)
                                <a href="{{ route('manage.members.show', $registration->member) }}">{{ $registration->name }}</a>
                            @else
                                {{ $registration->name }}
                            @endif
                        </td>
                        <td data-label="Username">{{ $registration->username }}</td>
                        <td data-label="Status">
                            @if ($registration->status === App\Enums\MemberRegistrationStatus::APPROVED)
                                <x-badge status="active" label="DISETUJUI" />
                            @else
                                <x-badge status="expired" label="DITOLAK" />
                            @endif
                        </td>
                        <td data-label="Diproses">
                            {{ $registration->reviewed_at ? tanggal_indonesia($registration->reviewed_at, 'j M Y H:i') : '—' }}
                            @if ($registration->reviewer)
                                <span class="caption text-muted">· {{ $registration->reviewer->name }}</span>
                            @endif
                        </td>
                        <td data-label="Catatan">{{ $registration->rejection_reason ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">Belum ada riwayat pendaftaran yang diproses.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    </div>

    @foreach ($pending as $registration)
        <x-modal name="reject-registration-{{ $registration->id }}"
            title="Tolak pendaftaran {{ $registration->name }}?">
            <form id="reject-registration-form-{{ $registration->id }}" method="POST"
                action="{{ route('member-registrations.reject', $registration) }}" class="stack" style="gap: var(--space-3);">
                @csrf
                <p class="caption text-secondary">
                    Pendaftaran dengan username <strong>{{ $registration->username }}</strong> akan ditolak dan tidak
                    dapat login. Member dapat mendaftar ulang dengan username lain.
                </p>
                <div class="field">
                    <label class="field__label" for="rejection-reason-{{ $registration->id }}">Alasan penolakan</label>
                    <textarea id="rejection-reason-{{ $registration->id }}" name="rejection_reason" class="input" rows="3"
                        required maxlength="255"></textarea>
                </div>
            </form>
            <x-slot:footer>
                <x-button variant="secondary" @click="$store.modals.close('reject-registration-{{ $registration->id }}')">
                    Batal
                </x-button>
                <x-button variant="danger" type="submit" form="reject-registration-form-{{ $registration->id }}">
                    Tolak Pendaftaran
                </x-button>
            </x-slot:footer>
        </x-modal>
    @endforeach
@endsection
