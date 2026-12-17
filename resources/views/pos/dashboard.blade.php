@extends('layouts.app')

@section('title', 'Dasbor Kasir')
@section('page-title', 'Dasbor Kasir')

@section('page-actions')
    <div class="cluster">
        <x-button variant="secondary" :href="route('pos.transactions.index')">Transaksi hari ini</x-button>
        <x-button variant="primary" :href="route('pos.index')">Buka POS</x-button>
    </div>
@endsection

@section('content')
    <div class="stack">
        <div class="grid-2">
            <x-card>
                <p class="stat-label">Pemasukan hari ini</p>
                <p class="stat-value num">{{ rupiah($todayRevenue) }}</p>
                <p class="caption text-muted">
                    {{ tanggal_indonesia(today()) }} · {{ $todayTransactions }} transaksi selesai milik Anda
                </p>
                <div class="cluster caption text-secondary" style="margin-top: var(--space-4);">
                    <span>Tunai {{ rupiah($cashTotal) }}</span>
                    <span>QRIS {{ rupiah($qrisTotal) }}</span>
                    <span>Transfer {{ rupiah($transferTotal) }}</span>
                </div>
                <p class="caption text-muted" style="margin-top: var(--space-2);">
                    Data pemasukan hanya menampilkan hari ini dan tidak dapat difilter.
                </p>
            </x-card>

            <x-card>
                <p class="stat-label">Shift saat ini</p>
                @if ($shift)
                    <p class="h2 num">{{ tanggal_indonesia($shift->opened_at, 'j M Y H:i') }}</p>
                    <p class="caption text-muted">Shift sedang terbuka · kas awal {{ rupiah($shift->opening_cash) }}</p>
                    <div class="cluster" style="margin-top: var(--space-4);">
                        <x-button variant="secondary" :href="route('pos.shifts.index')">Riwayat shift</x-button>
                    </div>
                @else
                    <p class="h2">Belum ada shift terbuka</p>
                    <p class="caption text-muted">Buka shift di halaman POS sebelum melayani transaksi.</p>
                    <div class="cluster" style="margin-top: var(--space-4);">
                        <x-button variant="secondary" :href="route('pos.shifts.index')">Riwayat shift</x-button>
                    </div>
                @endif
            </x-card>
        </div>

        <x-card title="Riwayat shift saya">
            <p class="caption text-muted" style="margin-bottom: var(--space-4);">
                Menampilkan 5 shift terbaru milik akun Anda.
            </p>
            @include('partials.shifts-table', ['shifts' => $recentShifts, 'showCashier' => false])
            <div style="margin-top: var(--space-4);">
                <x-button variant="ghost" :href="route('pos.shifts.index')">Lihat semua riwayat shift</x-button>
            </div>
        </x-card>
    </div>
@endsection
