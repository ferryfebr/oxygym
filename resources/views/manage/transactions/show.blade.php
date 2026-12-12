@extends('layouts.app')

@section('title', 'Transaksi ' . $transaction->code)
@section('page-title', 'Transaksi ' . $transaction->code)

@section('page-actions')
    <div class="cluster">
        <x-button variant="secondary" :href="route('pos.receipt', $transaction)">Lihat struk</x-button>
        <x-button variant="ghost" :href="route('manage.transactions.index')">Kembali</x-button>
    </div>
@endsection

@section('content')
    <div class="stack">
        <x-card title="Ringkasan">
            <div class="grid-2">
                <div class="stack" style="gap: var(--space-1);">
                    <p class="caption text-muted">Waktu bayar</p>
                    <p class="body-lg">{{ tanggal_indonesia($transaction->paid_at, 'j M Y H:i') }}</p>
                    <p class="caption text-muted">Kasir</p>
                    <p class="body-lg">{{ $transaction->cashier->name }}</p>
                </div>
                <div class="stack" style="gap: var(--space-1);">
                    <p class="caption text-muted">Pihak</p>
                    <p class="body-lg">{{ $transaction->member?->name ?? $transaction->guest_name ?? '—' }}</p>
                    <p class="caption text-muted">Metode bayar</p>
                    <p class="body-lg">{{ $transaction->payment_method->label() }}</p>
                </div>
            </div>

            <div class="cluster" style="margin-top: var(--space-4);">
                @if ($transaction->status === App\Enums\TransactionStatus::PAID)
                    <x-badge status="active" label="LUNAS" />
                @else
                    <x-badge status="void" />
                    <span class="caption text-secondary">
                        {{ $transaction->void_reason }} — {{ $transaction->voidedBy?->name }}
                    </span>
                @endif
            </div>
        </x-card>

        <x-card title="Item">
            <x-table :headers="['Item', ['label' => 'Harga', 'numeric' => true], ['label' => 'Qty', 'numeric' => true], ['label' => 'Total', 'numeric' => true]]">
                @foreach ($transaction->items as $item)
                    <tr>
                        <td data-label="Item">{{ $item->name_snapshot }}</td>
                        <td data-label="Harga" class="is-numeric">{{ rupiah($item->price_snapshot) }}</td>
                        <td data-label="Qty" class="is-numeric">{{ $item->qty }}</td>
                        <td data-label="Total" class="is-numeric">{{ rupiah($item->line_total) }}</td>
                    </tr>
                @endforeach
            </x-table>

            <div class="receipt__totals">
                <div class="receipt__total-row">
                    <span class="text-secondary">Subtotal</span>
                    <span class="num">{{ rupiah($transaction->subtotal) }}</span>
                </div>
                <div class="receipt__total-row">
                    <span class="text-secondary">Diskon</span>
                    <span class="num">−{{ rupiah($transaction->discount) }}</span>
                </div>
                <div class="receipt__total-row receipt__grand">
                    <span>TOTAL</span>
                    <span class="num">{{ rupiah($transaction->total) }}</span>
                </div>
            </div>
        </x-card>

        @can('void', $transaction)
            @if ($transaction->status === App\Enums\TransactionStatus::PAID)
                <x-card title="Koreksi">
                    <p class="caption text-secondary">
                        Transaksi tidak bisa diedit. Jika salah, void dengan alasan wajib; data sebelum dan sesudah dicatat.
                    </p>
                    <x-button variant="danger" style="margin-top: var(--space-4);"
                        @click="$store.modals.open('void-detail-{{ $transaction->id }}')">Void transaksi</x-button>
                </x-card>

                <x-confirm-delete name="void-detail-{{ $transaction->id }}"
                    title="Void transaksi {{ $transaction->code }}?"
                    :action="route('pos.transactions.void', $transaction)" method="POST" label="Void transaksi">
                    <p class="caption text-secondary">
                        Keanggotaan dari transaksi ini menjadi void dan stok produk dikembalikan.
                    </p>
                </x-confirm-delete>
            @endif
        @endcan
    </div>
@endsection
