<x-table :headers="array_merge(
    ['Waktu'],
    $showTrainer ? ['PT'] : [],
    ['Member', 'Status', ['label' => 'Aksi', 'numeric' => true]],
)">
    @forelse ($sessions as $session)
        <tr>
            <td data-label="Waktu" class="is-nowrap">
                {{ tanggal_indonesia($session->starts_at, 'j M Y H:i') }}–{{ $session->ends_at->format('H:i') }}
            </td>
            @if ($showTrainer)
                <td data-label="PT">{{ $session->trainer->name }}</td>
            @endif
            <td data-label="Member">{{ $session->member->name }}</td>
            <td data-label="Status">
                @if ($session->status === App\Enums\PtSessionStatus::DONE)
                    <x-badge status="active" label="SELESAI" />
                @elseif ($session->status === App\Enums\PtSessionStatus::CANCELLED)
                    <x-badge status="void" label="BATAL" />
                @elseif ($session->status === App\Enums\PtSessionStatus::NO_SHOW)
                    <x-badge status="expiring" label="NO SHOW" />
                @else
                    <x-badge status="frozen" label="TERJADWAL" />
                @endif
            </td>
            <td data-label="Aksi" class="is-numeric">
                @if ($session->status === App\Enums\PtSessionStatus::SCHEDULED)
                    <div class="table-actions">
                        <x-button variant="ghost" @click="$store.modals.open('edit-session-{{ $session->id }}')">
                            Ubah
                        </x-button>

                        <form method="POST" action="{{ route($routePrefix . '.done', $session) }}">
                            @csrf
                            <x-button variant="secondary" type="submit">Selesai</x-button>
                        </form>

                        <form method="POST" action="{{ route($routePrefix . '.cancel', $session) }}">
                            @csrf
                            <x-button variant="danger" type="submit">Batalkan</x-button>
                        </form>
                    </div>
                @else
                    <span class="caption text-muted">—</span>
                @endif
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="{{ $showTrainer ? 5 : 4 }}">
                <div class="empty-state">Belum ada sesi PT pada bulan ini.</div>
            </td>
        </tr>
    @endforelse
</x-table>

@foreach ($sessions as $session)
    @if ($session->status === App\Enums\PtSessionStatus::SCHEDULED)
        <x-modal name="edit-session-{{ $session->id }}" title="Ubah sesi PT">
            <form id="edit-session-form-{{ $session->id }}" method="POST"
                action="{{ route($routePrefix . '.update', $session) }}" class="stack" style="gap: var(--space-4);">
                @csrf
                @method('PUT')

                <div class="grid-2">
                    <x-input name="starts_at" label="Mulai" type="datetime-local"
                        :value="$session->starts_at->format('Y-m-d\TH:i')" required />
                    <x-input name="ends_at" label="Selesai" type="datetime-local"
                        :value="$session->ends_at->format('Y-m-d\TH:i')" required />
                </div>

                <x-input name="member_id" type="hidden" :value="$session->member_id" />
                <x-input name="trainer_id" type="hidden" :value="$session->trainer_id" />

                <div class="field">
                    <label class="field__label" for="edit-notes-{{ $session->id }}">Catatan</label>
                    <textarea id="edit-notes-{{ $session->id }}" name="notes" class="input" rows="3">{{ $session->notes }}</textarea>
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$store.modals.close('edit-session-{{ $session->id }}')">Batal</x-button>
                <x-button variant="primary" type="submit" form="edit-session-form-{{ $session->id }}">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
@endforeach
