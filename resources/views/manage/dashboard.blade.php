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
