@extends('layouts.app')

@section('title', 'Dasbor')
@section('page-title', 'Dasbor')

@section('content')
    @php
        $presets = [
            ['label' => 'Hari ini', 'from' => today()->toDateString(), 'to' => today()->toDateString()],
            ['label' => '7 hari terakhir', 'from' => today()->subDays(6)->toDateString(), 'to' => today()->toDateString()],
            ['label' => '30 hari terakhir', 'from' => today()->subDays(29)->toDateString(), 'to' => today()->toDateString()],
            ['label' => 'Bulan ini', 'from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()],
        ];
    @endphp

    <div class="stack">
        <x-card>
            <form method="GET" action="{{ route('manage.dashboard') }}" class="page-toolbar"
                style="margin-bottom: var(--space-3);">
                <div class="cluster" style="align-items: flex-end;">
                    <div class="field">
                        <label class="field__label" for="from">Dari tanggal</label>
                        <input id="from" name="from" type="date" class="input" value="{{ $from->toDateString() }}">
                    </div>
                    <div class="field">
                        <label class="field__label" for="to">Sampai tanggal</label>
                        <input id="to" name="to" type="date" class="input" value="{{ $to->toDateString() }}">
                    </div>
                    <x-button variant="secondary" type="submit">Terapkan Filter</x-button>
                    @if ($hasFilter)
                        <x-button variant="ghost" :href="route('manage.dashboard')">Reset</x-button>
                    @endif
                </div>

                <p class="caption text-muted">
                    Periode aktif<br>
                    <span class="text-secondary">{{ tanggal_indonesia($from) }} – {{ tanggal_indonesia($to) }}</span>
                </p>
            </form>

            <div class="cluster" style="gap: var(--space-2);">
                <span class="caption text-muted">Pintasan:</span>
                @foreach ($presets as $preset)
                    @php
                        $isActive = $from->toDateString() === $preset['from'] && $to->toDateString() === $preset['to'];
                    @endphp
                    <x-button :variant="$isActive ? 'secondary' : 'ghost'"
                        :href="route('manage.dashboard', ['from' => $preset['from'], 'to' => $preset['to']])">
                        {{ $preset['label'] }}
                    </x-button>
                @endforeach
            </div>
        </x-card>

        <div class="grid-2">
            <x-card>
                <p class="stat-label">Omzet periode</p>
                <p class="stat-value num">{{ rupiah($revenue) }}</p>
                <p class="caption text-muted">{{ tanggal_indonesia($from) }} – {{ tanggal_indonesia($to) }}</p>
            </x-card>

            <x-card>
                <p class="stat-label">Transaksi selesai</p>
                <p class="stat-value num">{{ number_format($transactionCount, 0, ',', '.') }}</p>
                <p class="caption text-muted">Rata-rata {{ rupiah($averageRevenue) }} per transaksi</p>
            </x-card>

            <x-card>
                <p class="stat-label">Member baru di periode</p>
                <p class="stat-value num">{{ number_format($newMembersInPeriod, 0, ',', '.') }}</p>
                <p class="caption text-muted">dari {{ number_format($memberCount, 0, ',', '.') }} member terdaftar</p>
            </x-card>

            <x-card>
                <p class="stat-label">Member hampir habis (H-5)</p>
                <p class="stat-value num">{{ number_format($expiringCount, 0, ',', '.') }}</p>
                <p class="caption text-muted">Perlu ditindaklanjuti</p>
            </x-card>
        </div>

        <x-card title="Omzet per metode pembayaran">
            <p class="caption text-muted">
                Transaksi selesai pada {{ tanggal_indonesia($from) }} – {{ tanggal_indonesia($to) }}.
            </p>

            <div class="grid-3" style="margin-top: var(--space-4);">
                @foreach ($paymentBreakdown as $row)
                    <div class="payment-method-card">
                        <div class="cluster" style="justify-content: space-between; gap: var(--space-2);">
                            <span class="stat-label">{{ $row['label'] }}</span>
                            <span class="caption text-muted num">{{ $row['transactions'] }} trx</span>
                        </div>
                        <p class="payment-method-card__value num">{{ rupiah($row['revenue']) }}</p>
                        <div class="payment-method-card__bar" aria-hidden="true">
                            <span style="width: {{ $row['share'] }}%;"></span>
                        </div>
                        <p class="caption text-muted num">{{ number_format($row['share'], 1, ',', '.') }}% dari omzet periode</p>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="Akses cepat">
            <div class="cluster">
                @can('viewAny', App\Models\Member::class)
                    <x-button variant="secondary" :href="route('manage.members.index')">Kelola member</x-button>
                @endcan

                @can('viewAny', App\Models\Package::class)
                    <x-button variant="secondary" :href="route('manage.packages.index')">Kelola paket</x-button>
                @endcan

                @can('view-reports')
                    <x-button variant="secondary" :href="route('manage.reports.index')">Buka laporan</x-button>
                @endcan

                @can('create', App\Models\Transaction::class)
                    <x-button variant="primary" :href="route('pos.index')">Buka POS</x-button>
                @endcan
            </div>
        </x-card>
    </div>
@endsection
