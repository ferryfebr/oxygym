@extends('layouts.app')

@section('title', 'Dasbor')
@section('page-title', 'Dasbor')

@section('content')
    <div class="stack">
        <div class="grid-2">
            <x-card>
                <p class="stat-label">Omzet hari ini</p>
                <p class="stat-value num">{{ rupiah($todayRevenue) }}</p>
                <p class="caption text-muted">{{ $todayTransactions }} transaksi selesai</p>
            </x-card>

            <x-card>
                <p class="stat-label">Omzet minggu ini</p>
                <p class="stat-value num">{{ rupiah($weekRevenue) }}</p>
                <p class="caption text-muted">Senin sampai hari ini</p>
            </x-card>

            <x-card>
                <p class="stat-label">Omzet bulan ini</p>
                <p class="stat-value num">{{ rupiah($monthRevenue) }}</p>
                <p class="caption text-muted">Bulan berjalan</p>
            </x-card>

            <x-card>
                <p class="stat-label">Member terdaftar</p>
                <p class="stat-value num">{{ number_format($memberCount, 0, ',', '.') }}</p>
                <p class="caption text-muted">{{ $newMembersThisMonth }} baru bulan ini · {{ $expiringCount }} hampir habis</p>
            </x-card>
        </div>

        @php
            $chartPoints = collect($sales)->values();
            $chartMax = max(1, (int) $chartPoints->max('revenue'));
            $chartWidth = 640;
            $chartHeight = 200;
            $chartPadX = 32;
            $chartTop = 20;
            $chartBottom = 168;
            $chartStep = max($chartPoints->count() - 1, 1);
            $chartLine = $chartPoints->map(function ($row, $index) use ($chartWidth, $chartPadX, $chartTop, $chartBottom, $chartStep, $chartMax) {
                $x = $chartPadX + ($index / $chartStep) * ($chartWidth - $chartPadX * 2);
                $y = $chartBottom - (((int) $row->revenue) / $chartMax) * ($chartBottom - $chartTop);

                return round($x, 1).','.round($y, 1);
            })->implode(' ');
            $chartArea = $chartPoints->isNotEmpty()
                ? $chartPadX.','.$chartBottom.' '.$chartLine.' '.($chartWidth - $chartPadX).','.$chartBottom
                : '';
        @endphp

        <x-card title="Grafik omzet 14 hari">
            @if ($chartPoints->isEmpty())
                <div class="empty-state">Belum ada data omzet.</div>
            @else
                <svg class="chart" viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" role="img"
                    aria-label="Grafik omzet 14 hari terakhir">
                    @for ($i = 0; $i <= 4; $i++)
                        <line class="chart__grid" x1="{{ $chartPadX }}" x2="{{ $chartWidth - $chartPadX }}"
                            y1="{{ $chartTop + ($i * ($chartBottom - $chartTop) / 4) }}"
                            y2="{{ $chartTop + ($i * ($chartBottom - $chartTop) / 4) }}" />
                    @endfor

                    <polygon class="chart__area" points="{{ $chartArea }}" />
                    <polyline class="chart__line-weight" points="{{ $chartLine }}" />

                    <text class="chart__axis" x="{{ $chartPadX }}" y="{{ $chartHeight - 8 }}">
                        {{ tanggal_indonesia($chartPoints->first()->date, 'j M') }}
                    </text>
                    <text class="chart__axis" x="{{ $chartWidth - $chartPadX }}" y="{{ $chartHeight - 8 }}"
                        text-anchor="end">
                        {{ tanggal_indonesia($chartPoints->last()->date, 'j M Y') }}
                    </text>
                </svg>

                <div class="cluster" style="margin-top: var(--space-3);">
                    <span class="caption text-secondary">Puncak omzet harian {{ rupiah($chartMax) }}</span>
                    <span class="caption text-muted">Total 14 hari
                        {{ rupiah($chartPoints->sum('revenue')) }}</span>
                </div>
            @endif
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
