@extends('layouts.app')

@section('title', 'Transaksi')
@section('page-title', 'Transaksi')

@section('page-actions')
    <x-button variant="primary" :href="route('pos.index')">Kembali ke POS</x-button>
@endsection

@section('content')
    <div class="page-toolbar" style="align-items: flex-end; flex-wrap: wrap;">
        <form method="GET" action="{{ route('pos.transactions.index') }}" class="cluster">
            <div class="field">
                <label class="field__label" for="from">Dari</label>
                <input id="from" name="from" type="date" class="input" value="{{ $from?->toDateString() }}">
            </div>
            <div class="field">
                <label class="field__label" for="to">Sampai</label>
                <input id="to" name="to" type="date" class="input" value="{{ $to?->toDateString() }}">
            </div>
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
    </div>

    <div class="cluster" style="margin-bottom: var(--space-4);">
        <x-button variant="ghost"
            :href="route('pos.transactions.index', ['from' => $today->toDateString(), 'to' => $today->toDateString()])">
            Hari ini
        </x-button>
        <x-button variant="ghost"
            :href="route('pos.transactions.index', ['from' => $weekStart->toDateString(), 'to' => $today->toDateString()])">
            Minggu ini
        </x-button>
        <x-button variant="ghost"
            :href="route('pos.transactions.index', ['from' => $monthStart->toDateString(), 'to' => $today->toDateString()])">
            Bulan ini
        </x-button>
        <x-button variant="ghost" :href="route('pos.transactions.index')">Semua</x-button>
    </div>

    <div class="stack">
        @include('partials.transactions-table')
        @include('layouts.partials.pagination', ['paginator' => $transactions])
    </div>
@endsection
