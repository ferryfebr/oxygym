@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaction->code)
@section('page-title', 'Detail Transaksi')

@section('page-actions')
    <x-button variant="secondary" :href="route('pos.transactions.index')">Kembali ke Transaksi</x-button>
@endsection

@section('content')
    <div class="stack">
        <x-card title="Ringkasan Transaksi">
            <div class="grid-2">
                <div class="stack" style="gap: var(--space-1);">
                    <p class="caption text-muted">Kode transaksi</p>
                    <p class="body-lg">{{ $transaction->code }}</p>
                    <p class="caption text-muted">Waktu bayar</p>
                    <p class="body-lg">{{ tanggal_indonesia($transaction->paid_at, 'j M Y H:i') }}</p>
                    <p class="caption text-muted">Kasir</p>
                    <p class="body-lg">{{ $transaction->cashier->name }}</p>
                </div>
                <div class="stack" style="gap: var(--space-1);">
                    <p class="caption text-muted">Customer</p>
                    <p class="body-lg">{{ $transaction->member?->name ?? $transaction->guest_name ?? '—' }}</p>
                    <p class="caption text-muted">Metode bayar</p>
                    <p class="body-lg">{{ $transaction->payment_method->label() }}</p>
                    <p class="caption text-muted">Status</p>
                    <p>
                        @if ($transaction->status === App\Enums\TransactionStatus::PAID)
                            <x-badge status="active" label="LUNAS" />
                        @else
                            <x-badge status="void" />
                        @endif
                    </p>
                </div>
            </div>

            @if ($transaction->status === App\Enums\TransactionStatus::VOID)
                <p class="caption text-secondary" style="margin-top: var(--space-4);">
                    Alasan pembatalan: {{ $transaction->void_reason }} — oleh {{ $transaction->voidedBy?->name }}
                </p>
            @endif
        </x-card>

        <x-card title="Pesanan / Item yang Dibeli">
            <x-table :headers="['Item', ['label' => 'Harga', 'numeric' => true], ['label' => 'Qty', 'numeric' => true], ['label' => 'Total', 'numeric' => true]]">
                @forelse ($transaction->items as $item)
                    <tr>
                        <td data-label="Item">{{ $item->name_snapshot }}</td>
                        <td data-label="Harga" class="is-numeric">{{ rupiah($item->price_snapshot) }}</td>
                        <td data-label="Qty" class="is-numeric">{{ $item->qty }}</td>
                        <td data-label="Total" class="is-numeric">{{ rupiah($item->line_total) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">Tidak ada item pada transaksi ini.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>

            <div class="transaction-totals">
                <div class="transaction-total-row">
                    <span class="text-secondary">Subtotal</span>
                    <span class="num">{{ rupiah($transaction->subtotal) }}</span>
                </div>
                <div class="transaction-total-row">
                    <span class="text-secondary">Diskon</span>
                    <span class="num">−{{ rupiah($transaction->discount) }}</span>
                </div>
                <div class="transaction-total-row transaction-grand">
                    <span>TOTAL</span>
                    <span class="num">{{ rupiah($transaction->total) }}</span>
                </div>
            </div>

            @if ($transaction->note)
                <p class="caption text-muted" style="margin-top: var(--space-4);">
                    Catatan: {{ $transaction->note }}
                </p>
            @endif
        </x-card>

        @can('void', $transaction)
            @if ($transaction->status === App\Enums\TransactionStatus::PAID)
                <x-card title="Koreksi">
                    <p class="caption text-secondary">
                        Item dan total transaksi tidak bisa diedit. Jika salah, batalkan transaksi dengan alasan wajib; data sebelum dan sesudah dicatat.
                    </p>
                    <x-button variant="danger" style="margin-top: var(--space-4);"
                        @click="$store.modals.open('void-detail-{{ $transaction->id }}')">Batalkan transaksi</x-button>
                </x-card>

                <x-confirm-delete name="void-detail-{{ $transaction->id }}"
                    title="Batalkan transaksi {{ $transaction->code }}?"
                    :action="route('pos.transactions.void', $transaction)" method="POST" label="Batalkan transaksi">
                    <p class="caption text-secondary">
                        Keanggotaan dari transaksi ini akan dibatalkan dan stok produk dikembalikan.
                    </p>
                </x-confirm-delete>
            @endif
        @endcan
    </div>
@endsection
