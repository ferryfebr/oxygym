@php
    $headers = [];
    if ($showCashier) {
        $headers[] = 'Kasir';
    }
    $headers[] = 'Buka';
    $headers[] = 'Tutup';
    $headers[] = ['label' => 'Kas Awal', 'numeric' => true];
    $headers[] = ['label' => 'Kas Diharapkan', 'numeric' => true];
    $headers[] = ['label' => 'Kas Akhir', 'numeric' => true];
    $headers[] = ['label' => 'Selisih', 'numeric' => true];
    $headers[] = 'Catatan';
    $headers[] = 'Status';
    if ($showCashier) {
        $headers[] = ['label' => 'Aksi', 'numeric' => true];
    }
    $colspan = count($headers);
@endphp

<x-table :headers="$headers">
    @forelse ($shifts as $shift)
        <tr>
            @if ($showCashier)
                <td data-label="Kasir">{{ $shift->cashier?->name ?? '—' }}</td>
            @endif
            <td data-label="Buka" class="is-nowrap">{{ tanggal_indonesia($shift->opened_at, 'j M Y H:i') }}</td>
            <td data-label="Tutup" class="is-nowrap">
                {{ $shift->closed_at ? tanggal_indonesia($shift->closed_at, 'j M Y H:i') : '—' }}
            </td>
            <td data-label="Kas Awal" class="is-numeric is-nowrap">{{ rupiah($shift->opening_cash) }}</td>
            <td data-label="Kas Diharapkan" class="is-numeric is-nowrap">
                {{ $shift->expected_cash !== null ? rupiah($shift->expected_cash) : '—' }}
            </td>
            <td data-label="Kas Akhir" class="is-numeric is-nowrap">
                {{ $shift->closing_cash !== null ? rupiah($shift->closing_cash) : '—' }}
            </td>
            <td data-label="Selisih" class="is-numeric is-nowrap">
                @if ($shift->closed_at && $shift->expected_cash !== null && $shift->closing_cash !== null)
                    {{ rupiah($shift->closing_cash - $shift->expected_cash) }}
                @else
                    —
                @endif
            </td>
            <td data-label="Catatan">{{ $shift->note ?: '—' }}</td>
            <td data-label="Status">
                @if ($shift->closed_at === null)
                    <x-badge status="active" label="TERBUKA" />
                @else
                    <x-badge status="void" label="DITUTUP" />
                @endif
            </td>
            @if ($showCashier)
                <td data-label="Aksi" class="is-numeric">
                    <x-button variant="ghost" @click="$store.modals.open('edit-shift-{{ $shift->id }}')">Ubah</x-button>
                </td>
            @endif
        </tr>
    @empty
        <tr>
            <td colspan="{{ $colspan }}">
                <div class="empty-state">Belum ada riwayat shift.</div>
            </td>
        </tr>
    @endforelse
</x-table>

@if ($showCashier)
    @foreach ($shifts as $shift)
        <x-modal name="edit-shift-{{ $shift->id }}" title="Ubah shift {{ $shift->cashier?->name ?? '' }}"
            description="Perbaiki data kas atau catatan jika kasir salah input. Perubahan tercatat di log aktivitas.">
            <form id="edit-shift-form-{{ $shift->id }}" method="POST" action="{{ route('pos.shifts.update', $shift) }}"
                class="stack" style="gap: var(--space-4);">
                @csrf
                @method('PUT')
                <x-input-rupiah name="opening_cash" :id="'shift-opening-'.$shift->id" label="Kas awal (Rupiah)"
                    :value="$shift->opening_cash" required />
                @if ($shift->closed_at)
                    <x-input-rupiah name="closing_cash" :id="'shift-closing-'.$shift->id" label="Kas akhir (Rupiah)"
                        :value="$shift->closing_cash" required />
                    <p class="caption text-muted">
                        Kas diharapkan akan dihitung ulang otomatis dari kas awal + transaksi tunai shift ini.
                    </p>
                @else
                    <p class="caption text-muted">Shift masih terbuka. Kas akhir diisi saat kasir menutup shift.</p>
                @endif
                <x-input name="note" :id="'shift-note-'.$shift->id" label="Catatan (opsional)" :value="$shift->note" />
            </form>
            <x-slot:footer>
                <x-button variant="secondary" @click="$store.modals.close('edit-shift-{{ $shift->id }}')">Batal</x-button>
                <x-button variant="primary" type="submit" form="edit-shift-form-{{ $shift->id }}">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    @endforeach
@endif
