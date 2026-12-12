@extends('layouts.app')

@section('title', 'Struk ' . $transaction->code)
@section('page-title', 'Struk ' . $transaction->code)

@section('page-actions')
    <div class="cluster no-print">
        <x-button variant="secondary" :href="route('pos.index')">Kembali ke POS</x-button>
        <x-button variant="primary" onclick="window.print()">Cetak struk</x-button>
    </div>
@endsection

@section('content')
    <div class="receipt">
        <div class="receipt__brand">
            <p class="receipt__wordmark">{{ config('app.name', 'OXYGYM') }}</p>
            <p class="receipt__tagline">Breathe. Train. Evolve.</p>
        </div>

        <div class="receipt__meta">
            <span>Kode: {{ $transaction->code }}</span>
            <span>Waktu: {{ tanggal_indonesia($transaction->paid_at, 'j M Y H:i') }}</span>
            <span>Kasir: {{ $transaction->cashier->name }}</span>
            <span>Pihak: {{ $transaction->member?->name ?? $transaction->guest_name ?? '—' }}</span>
            @if ($transaction->guest_phone)
                <span>HP: {{ $transaction->guest_phone }}</span>
            @endif
            <span>Status: {{ $transaction->status === App\Enums\TransactionStatus::PAID ? 'LUNAS' : 'VOID' }}</span>
        </div>

        <table class="receipt__items">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaction->items as $item)
                    <tr>
                        <td>{{ $item->name_snapshot }}</td>
                        <td>{{ $item->qty }}</td>
                        <td>{{ rupiah($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="receipt__totals">
            <div class="receipt__total-row">
                <span>Subtotal</span>
                <span>{{ rupiah($transaction->subtotal) }}</span>
            </div>
            @if ($transaction->discount > 0)
                <div class="receipt__total-row">
                    <span>Diskon</span>
                    <span>−{{ rupiah($transaction->discount) }}</span>
                </div>
            @endif
            <div class="receipt__total-row receipt__grand">
                <span>TOTAL</span>
                <span>{{ rupiah($transaction->total) }}</span>
            </div>
            <div class="receipt__total-row">
                <span>Bayar</span>
                <span>{{ $transaction->payment_method->label() }}</span>
            </div>
        </div>

        @if ($transaction->status === App\Enums\TransactionStatus::VOID)
            <div class="receipt__note">
                VOID oleh {{ $transaction->voidedBy?->name ?? '—' }} pada
                {{ tanggal_indonesia($transaction->voided_at, 'j M Y H:i') }}.
                Alasan: {{ $transaction->void_reason }}
            </div>
        @endif

        @if ($transaction->note)
            <div class="receipt__note">{{ $transaction->note }}</div>
        @endif

        <div class="receipt__note">Terima kasih sudah berlatih di OXYGYM.</div>
    </div>
@endsection
