@extends('layouts.app')

@section('title', 'Laporan')
@section('page-title', 'Laporan')

@section('content')
    <div class="stack">
        <div class="page-toolbar">
            <form method="GET" action="{{ route('manage.reports.index') }}" class="cluster">
                <div class="field">
                    <label class="field__label" for="from">Dari</label>
                    <input id="from" name="from" type="date" class="input" value="{{ $from->toDateString() }}">
                </div>
                <div class="field">
                    <label class="field__label" for="to">Sampai</label>
                    <input id="to" name="to" type="date" class="input" value="{{ $to->toDateString() }}">
                </div>
                <x-button variant="secondary" type="submit">Tampilkan</x-button>
            </form>
        </div>

        <div class="cluster">
            @foreach (['sales' => 'Omzet harian', 'transactions' => 'Transaksi', 'members' => 'Member baru', 'attendance' => 'Kehadiran'] as $type => $label)
                <x-button variant="ghost"
                    :href="route('manage.reports.export', ['type' => $type, 'from' => $from->toDateString(), 'to' => $to->toDateString()])">
                    Ekspor {{ $label }}
                </x-button>
            @endforeach
        </div>

        <div class="grid-2">
            <x-card>
                <p class="stat-label">Omzet periode</p>
                <p class="stat-value">{{ rupiah($summary['revenue']) }}</p>
                <p class="caption text-muted">{{ $summary['transaction_count'] }} transaksi selesai · {{ $summary['void_count'] }} dibatalkan</p>
            </x-card>

            <x-card>
                <p class="stat-label">Kunjungan periode</p>
                <p class="stat-value">{{ number_format($summary['visit_count'], 0, ',', '.') }}</p>
                <p class="caption text-muted">{{ $summary['new_members'] }} member baru · {{ $summary['expiring_members'] }} hampir habis</p>
            </x-card>
        </div>

        <x-card title="Penjualan harian">
            <x-table :headers="['Tanggal', ['label' => 'Omzet', 'numeric' => true], ['label' => 'Selesai', 'numeric' => true], ['label' => 'Dibatalkan', 'numeric' => true], ['label' => 'Kunjungan', 'numeric' => true]]">
                @forelse ($summary['sales'] as $row)
                    <tr>
                        <td data-label="Tanggal">{{ tanggal_indonesia($row->date) }}</td>
                        <td data-label="Omzet" class="is-numeric">{{ rupiah($row->revenue) }}</td>
                        <td data-label="Selesai" class="is-numeric">{{ $row->transaction_count }}</td>
                        <td data-label="Dibatalkan" class="is-numeric">{{ $row->void_count }}</td>
                        <td data-label="Kunjungan" class="is-numeric">{{ $row->visit_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">Tidak ada data penjualan pada periode ini.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>

        <x-card title="Transaksi selesai terbaru">
            <x-table :headers="['Kode', 'Waktu', 'Customer', 'Kasir', ['label' => 'Total', 'numeric' => true]]">
                @forelse ($transactions as $transaction)
                    <tr>
                        <td data-label="Kode">{{ $transaction->code }}</td>
                        <td data-label="Waktu">{{ tanggal_indonesia($transaction->paid_at, 'j M Y H:i') }}</td>
                        <td data-label="Customer">{{ $transaction->member?->name ?? $transaction->guest_name ?? '—' }}</td>
                        <td data-label="Kasir">{{ $transaction->cashier->name }}</td>
                        <td data-label="Total" class="is-numeric">{{ rupiah($transaction->total) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">Belum ada transaksi.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>

        <div class="grid-2">
            <x-card title="Member baru">
                <x-table :headers="['Kode', 'Nama', 'Bergabung']">
                    @forelse ($newMembers as $member)
                        <tr>
                            <td data-label="Kode">{{ $member->member_code }}</td>
                            <td data-label="Nama">{{ $member->name }}</td>
                            <td data-label="Bergabung">{{ tanggal_indonesia($member->joined_at) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <div class="empty-state">Tidak ada member baru.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>

            <x-card title="Member hampir habis (H-7)">
                <x-table :headers="['Nama', 'Paket', 'Berakhir']">
                    @forelse ($expiringMembers as $member)
                        @php($membership = $member->activeMembership())
                        <tr>
                            <td data-label="Nama">{{ $member->name }}</td>
                            <td data-label="Paket">{{ $membership?->package?->name }}</td>
                            <td data-label="Berakhir">{{ $membership ? tanggal_indonesia($membership->end_date) : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <div class="empty-state">Tidak ada member hampir habis.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
@endsection
