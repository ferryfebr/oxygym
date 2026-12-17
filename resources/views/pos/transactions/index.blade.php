@extends('layouts.app')

@section('title', $isCashier ? 'Transaksi Hari Ini' : 'Transaksi')
@section('page-title', $isCashier ? 'Transaksi Hari Ini' : 'Transaksi')

@section('content')
    <div class="stack">
        @if ($isCashier)
            <div class="grid-2">
                <x-card>
                    <p class="stat-label">Pemasukan hari ini</p>
                    <p class="stat-value num">{{ rupiah($todayRevenue) }}</p>
                    <p class="caption text-muted">
                        {{ tanggal_indonesia(today()) }} · hanya transaksi selesai milik Anda hari ini
                    </p>
                </x-card>
            </div>
        @endif

        <div class="page-toolbar">
            @if (! $isCashier)
                <form method="GET" action="{{ route('pos.transactions.index') }}" class="cluster">
                    <div class="field">
                        <label class="field__label" for="status">Status</label>
                        <select id="status" name="status" class="input">
                            <option value="">Semua</option>
                            <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
                            <option value="void" @selected(request('status') === 'void')>Dibatalkan</option>
                        </select>
                    </div>
                    <x-button variant="secondary" type="submit">Terapkan Filter</x-button>
                </form>
            @else
                <span></span>
            @endif

            <x-button variant="primary" :href="route('pos.index')">Kembali ke POS</x-button>
        </div>

        @include('partials.transactions-table')
        @include('layouts.partials.pagination', ['paginator' => $transactions])
    </div>
@endsection
