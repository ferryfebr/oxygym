@extends('layouts.app')

@section('title', 'Transaksi Hari Ini')
@section('page-title', 'Transaksi Hari Ini')

@section('content')
    <div class="page-toolbar">
        <form method="GET" action="{{ route('pos.transactions.index') }}" class="cluster">
            <div class="field">
                <label class="field__label" for="status">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua</option>
                    <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
                    <option value="void" @selected(request('status') === 'void')>Void</option>
                </select>
            </div>
            <x-button variant="secondary" type="submit">Terapkan</x-button>
        </form>

        <x-button variant="primary" :href="route('pos.index')">Kembali ke POS</x-button>
    </div>

    @include('partials.transactions-table')
    @include('layouts.partials.pagination', ['paginator' => $transactions])
@endsection
