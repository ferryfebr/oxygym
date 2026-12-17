@extends('layouts.app')

@section('title', $showCashier ? 'Riwayat Shift Kasir' : 'Riwayat Shift Saya')
@section('page-title', $showCashier ? 'Riwayat Shift Kasir' : 'Riwayat Shift Saya')

@section('page-actions')
    <x-button variant="secondary" :href="route('pos.index')">Kembali ke POS</x-button>
@endsection

@section('content')
    <div class="stack">
        <x-card :title="$showCashier ? 'Semua riwayat buka tutup shift kasir' : 'Riwayat buka tutup shift saya'">
            <p class="caption text-muted" style="margin-bottom: var(--space-4);">
                {{ $showCashier
                    ? 'Menampilkan seluruh shift yang dibuka dan ditutup oleh semua kasir.'
                    : 'Hanya menampilkan shift milik akun Anda sendiri.' }}
            </p>

            @include('partials.shifts-table', ['shifts' => $shifts, 'showCashier' => $showCashier])
            @include('layouts.partials.pagination', ['paginator' => $shifts])
        </x-card>
    </div>
@endsection
