<x-table :headers="['Kode', 'Waktu', 'Customer', 'Kasir', ['label' => 'Total', 'numeric' => true], 'Bayar', 'Status', ['label' => 'Aksi', 'numeric' => true]]">
    @forelse ($transactions as $transaction)
        <tr>
            <td data-label="Kode" class="is-nowrap">{{ $transaction->code }}</td>
            <td data-label="Waktu" class="is-nowrap">{{ tanggal_indonesia($transaction->paid_at, 'j M Y H:i') }}</td>
            <td data-label="Customer">{{ $transaction->member?->name ?? $transaction->guest_name ?? '—' }}</td>
            <td data-label="Kasir">{{ $transaction->cashier->name }}</td>
            <td data-label="Total" class="is-numeric is-nowrap">{{ rupiah($transaction->total) }}</td>
            <td data-label="Bayar">{{ $transaction->payment_method->label() }}</td>
            <td data-label="Status">
                @if ($transaction->status === App\Enums\TransactionStatus::PAID)
                    <x-badge status="active" label="LUNAS" />
                @else
                    <x-badge status="void" label="DIBATALKAN" />
                @endif
            </td>
            <td data-label="Aksi" class="is-numeric">
                <div class="table-actions">
                    <x-button variant="secondary"
                        :href="auth()->user()->isManagement() ? route('manage.transactions.show', $transaction) : route('pos.transactions.show', $transaction)">
                        Detail
                    </x-button>

                    @can('void', $transaction)
                        @if ($transaction->status === App\Enums\TransactionStatus::PAID)
                            <x-button variant="danger"
                                @click="$store.modals.open('void-{{ $transaction->id }}')">Batalkan</x-button>
                        @endif
                    @endcan
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="8">
                <div class="empty-state">Belum ada transaksi.</div>
            </td>
        </tr>
    @endforelse
</x-table>

@foreach ($transactions as $transaction)
    @can('void', $transaction)
        @if ($transaction->status === App\Enums\TransactionStatus::PAID)
            <x-confirm-delete name="void-{{ $transaction->id }}" title="Batalkan transaksi {{ $transaction->code }}?"
                :action="route('pos.transactions.void', $transaction)" method="POST" label="Batalkan transaksi">
                <p class="caption text-secondary">
                    Keanggotaan dari transaksi ini akan dibatalkan dan stok produk dikembalikan. Tindakan ini tercatat di log.
                </p>
            </x-confirm-delete>
        @endif
    @endcan
@endforeach
