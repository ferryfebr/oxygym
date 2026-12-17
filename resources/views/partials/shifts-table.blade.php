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
        </tr>
    @empty
        <tr>
            <td colspan="{{ $colspan }}">
                <div class="empty-state">Belum ada riwayat shift.</div>
            </td>
        </tr>
    @endforelse
</x-table>
