@extends('layouts.app')

@section('title', 'Laporan')
@section('page-title', 'Laporan')

@section('content')
    <div class="stack">
        <div class="page-toolbar" style="margin-bottom: 0;">
            <form method="GET" action="{{ route('manage.reports.index') }}" class="cluster">
                <input type="hidden" name="tab" value="{{ $tab }}">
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

            <p class="caption text-muted">
                Periode aktif<br>
                <span class="text-secondary">{{ tanggal_indonesia($from) }} – {{ tanggal_indonesia($to) }}</span>
            </p>
        </div>

        <nav class="report-tabs" aria-label="Sub halaman laporan">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('manage.reports.index', ['tab' => $key, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                    class="report-tab @if ($tab === $key) is-active @endif"
                    @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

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

        <x-card>
            <div class="report-section__head">
                <div>
                    <h2 class="h2">{{ $tabs[$tab] }}</h2>
                    <p class="caption text-muted">
                        Periode {{ tanggal_indonesia($from) }} – {{ tanggal_indonesia($to) }} · ditampilkan maksimal 50 baris per halaman.
                    </p>
                </div>

                @if (in_array($tab, ['sales', 'transactions', 'members', 'attendance'], true))
                    <x-button variant="secondary"
                        :href="route('manage.reports.export', ['type' => $tab, 'from' => $from->toDateString(), 'to' => $to->toDateString()])">
                        Ekspor CSV
                    </x-button>
                @endif
            </div>

            @if ($tab === 'sales')
                <x-table :headers="['Tanggal', ['label' => 'Omzet', 'numeric' => true], ['label' => 'Selesai', 'numeric' => true], ['label' => 'Dibatalkan', 'numeric' => true], ['label' => 'Kunjungan', 'numeric' => true]]">
                    @forelse ($sales as $row)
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
                @include('layouts.partials.pagination', ['paginator' => $sales])
            @elseif ($tab === 'transactions')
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
                                <div class="empty-state">Belum ada transaksi pada periode ini.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
                @include('layouts.partials.pagination', ['paginator' => $transactions])
            @elseif ($tab === 'members')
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
                                <div class="empty-state">Tidak ada member baru pada periode ini.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
                @include('layouts.partials.pagination', ['paginator' => $newMembers])
            @elseif ($tab === 'attendance')
                <x-table :headers="['Tanggal', ['label' => 'Jumlah Kunjungan', 'numeric' => true]]">
                    @forelse ($attendance as $row)
                        <tr>
                            <td data-label="Tanggal">{{ tanggal_indonesia($row->date) }}</td>
                            <td data-label="Jumlah Kunjungan" class="is-numeric">{{ $row->visit_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2">
                                <div class="empty-state">Tidak ada data kehadiran pada periode ini.</div>
                            </td>
                        </tr>
                    @endforelse
                </x-table>
                @include('layouts.partials.pagination', ['paginator' => $attendance])
            @elseif ($tab === 'expiring')
                <x-table :headers="['Nama', 'Paket', 'Berakhir']">
                    @forelse ($expiringMembers as $member)
                        @php
                            $membership = $member->activeMembership();
                        @endphp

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
                @include('layouts.partials.pagination', ['paginator' => $expiringMembers])
            @endif
        </x-card>
    </div>
@endsection
