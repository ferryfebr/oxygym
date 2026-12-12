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
                <p class="caption text-secondary">{{ $member->phone }}</p>
                <div class="cluster" style="margin-top: var(--space-3);">
                    <x-badge :status="$member->membership_status" />
                    @php($active = $member->activeMembership())
                    @if ($active)
                        <span class="caption text-secondary">{{ $active->package->name }}</span>
                    @endif
                </div>
            </x-card>

            <x-card title="Sesi terakhir">
                <x-table :headers="['Waktu', 'Status']">
                    @forelse ($sessions as $session)
                        <tr>
                            <td data-label="Waktu">{{ tanggal_indonesia($session->starts_at, 'j M Y H:i') }}</td>
                            <td data-label="Status">{{ strtoupper($session->status->value) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2">
                                <div class="empty-state">Belum ada sesi.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>

        @include('partials.progress-chart')

        <div class="grid-2">
            <x-card title="Program latihan">
                <form method="POST" action="{{ route('trainer.programs.store', $member) }}" class="stack"
                    style="gap: var(--space-3); margin-bottom: var(--space-4);">
                    @csrf
                    <x-input name="title" label="Judul program" required />
                    <div class="field">
                        <label class="field__label" for="content">Isi program</label>
                        <textarea id="content" name="content" class="input" rows="4" required></textarea>
                    </div>
                    <x-input name="valid_from" label="Berlaku dari (opsional)" type="date" />
                    <x-button variant="secondary" type="submit">Simpan program</x-button>
                </form>

                @forelse ($programs as $program)
                    <div style="padding: var(--space-3) 0; border-bottom: 1px solid var(--border-subtle);">
                        <p class="h2">{{ $program->title }}</p>
                        <p class="caption text-muted">
                            {{ $program->valid_from ? tanggal_indonesia($program->valid_from) : 'tanpa batas' }}
                        </p>
                        <p class="body-lg text-secondary" style="margin-top: var(--space-2);">{{ $program->content }}</p>
                        <div class="table-actions" style="margin-top: var(--space-2);">
                            <x-button variant="ghost" @click="$store.modals.open('edit-program-{{ $program->id }}')">
                                Ubah
                            </x-button>
                            <form method="POST" action="{{ route('trainer.programs.destroy', $program) }}">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" type="submit">Hapus</x-button>
                            </form>
                        </div>
                    </div>

                    <x-modal name="edit-program-{{ $program->id }}" title="Ubah program">
                        <form id="edit-program-form-{{ $program->id }}" method="POST"
                            action="{{ route('trainer.programs.update', $program) }}" class="stack"
                            style="gap: var(--space-4);">
                            @csrf
                            @method('PUT')
                            <x-input name="title" label="Judul" :value="$program->title" required />
                            <div class="field">
                                <label class="field__label" for="edit-content-{{ $program->id }}">Isi program</label>
                                <textarea id="edit-content-{{ $program->id }}" name="content" class="input" rows="4" required>{{ $program->content }}</textarea>
                            </div>
                            <x-input name="valid_from" label="Berlaku dari" type="date"
                                :value="$program->valid_from?->toDateString()" />
                        </form>
                        <x-slot:footer>
                            <x-button variant="secondary"
                                @click="$store.modals.close('edit-program-{{ $program->id }}')">Batal</x-button>
                            <x-button variant="primary" type="submit"
                                form="edit-program-form-{{ $program->id }}">Simpan</x-button>
                        </x-slot:footer>
                    </x-modal>
                @empty
                    <div class="empty-state">Belum ada program latihan.</div>
                @endforelse
            </x-card>

            <x-card title="Data tubuh">
                <form method="POST" action="{{ route('trainer.measurements.store', $member) }}" class="stack"
                    style="gap: var(--space-3); margin-bottom: var(--space-4);">
                    @csrf
                    <x-input name="measured_at" label="Tanggal ukur" type="date" :value="today()->toDateString()"
                        required />
                    <div class="grid-2">
                        <x-input name="weight_kg" label="Berat (kg)" type="number" step="0.01" min="1" />
                        <x-input name="body_fat_pct" label="Lemak (%)" type="number" step="0.1" min="0" />
                        <x-input name="waist_cm" label="Pinggang (cm)" type="number" step="0.1" min="1" />
                    </div>
                    <x-button variant="secondary" type="submit">Simpan ukuran</x-button>
                </form>

                <x-table :headers="['Tanggal', ['label' => 'Berat', 'numeric' => true], ['label' => 'Lemak', 'numeric' => true]]">
                    @forelse ($measurements as $measurement)
                        <tr>
                            <td data-label="Tanggal">{{ tanggal_indonesia($measurement->measured_at) }}</td>
                            <td data-label="Berat" class="is-numeric">{{ $measurement->weight_kg ?? '—' }}</td>
                            <td data-label="Lemak" class="is-numeric">{{ $measurement->body_fat_pct ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <div class="empty-state">Belum ada data tubuh.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
@endsection
