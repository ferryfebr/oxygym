@extends('layouts.app')

@section('title', 'Transaksi')
@section('page-title', 'Transaksi')

@section('content')
    <div class="page-toolbar">
        <form method="GET" action="{{ route('manage.transactions.index') }}" class="cluster">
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
            :href="route('manage.transactions.index', ['from' => $today->toDateString(), 'to' => $today->toDateString()])">
            Hari ini
        </x-button>
        <x-button variant="ghost"
            :href="route('manage.transactions.index', ['from' => $weekStart->toDateString(), 'to' => $today->toDateString()])">
            Minggu ini
        </x-button>
        <x-button variant="ghost"
            :href="route('manage.transactions.index', ['from' => $monthStart->toDateString(), 'to' => $today->toDateString()])">
            Bulan ini
        </x-button>
        <x-button variant="ghost" :href="route('manage.transactions.index')">Semua</x-button>
    </div>

    @include('partials.transactions-table')
    @include('layouts.partials.pagination', ['paginator' => $transactions])
@endsection
