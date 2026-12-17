<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Member;
use App\Models\Package;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class PosService
{
    public function __construct(
        private readonly MembershipService $memberships,
        private readonly ShiftService $shifts,
        private readonly ActivityLogger $logger,
    ) {}

    public function checkout(array $data, User $cashier): Transaction
    {
        return DB::transaction(function () use ($data, $cashier) {
            $shift = $this->shifts->requireOpen($cashier);
            $member = ($data['member_id'] ?? null)
                ? Member::whereKey($data['member_id'])->lockForUpdate()->firstOrFail()
                : null;

            if ($member) {
                $member->memberships()->lockForUpdate()->pluck('id');
            }

            $items = collect($data['items']);
            $packageIds = $items->where('item_type', 'package')->pluck('item_id')->unique();
            $productIds = $items->where('item_type', 'product')->pluck('item_id')->unique();

            $packages = Package::whereIn('id', $packageIds)->where('is_active', true)->get()->keyBy('id');
            $products = Product::whereIn('id', $productIds)->where('is_active', true)->lockForUpdate()->get()->keyBy('id');
            $productQuantities = $items->where('item_type', 'product')
                ->groupBy(fn ($item) => (int) $item['item_id'])
                ->map(fn ($lines) => $lines->sum(fn ($line) => (int) $line['qty']));

            $lines = [];
            $subtotal = 0;
            $needsGuest = false;

            foreach ($items as $item) {
                $qty = (int) $item['qty'];

                if ($item['item_type'] === 'package') {
                    $package = $packages->get($item['item_id'])
                        ?? throw new \DomainException('Paket tidak ditemukan atau sudah nonaktif.');

                    if ($package->type->requiresMember() && ! $member) {
                        throw new \DomainException('Pilih member untuk paket '.$package->name.'.');
                    }

                    $needsGuest = $needsGuest || $package->type === PackageType::SINGLE_VISIT;
                    $lines[] = ['package' => $package, 'qty' => $qty, 'price' => $package->price];
                    $subtotal += $package->price * $qty;
                } else {
                    $product = $products->get($item['item_id'])
                        ?? throw new \DomainException('Produk tidak ditemukan atau sudah nonaktif.');

                    if ($product->stock < (int) $productQuantities->get($product->id, 0)) {
                        throw new \DomainException('Stok '.$product->name.' tidak cukup.');
                    }

                    $lines[] = ['product' => $product, 'qty' => $qty, 'price' => $product->price];
                    $subtotal += $product->price * $qty;
                }
            }

            if (! $member && $needsGuest) {
                $guestName = trim((string) ($data['guest_name'] ?? ''));
                $guestPhone = trim((string) ($data['guest_phone'] ?? ''));

                if ($guestName === '' || $guestPhone === '') {
                    throw new \DomainException('Nama dan nomor HP tamu wajib diisi untuk drop-in.');
                }
            }

            $discount = min((int) ($data['discount'] ?? 0), $subtotal);
            $total = $subtotal - $discount;

            $transaction = Transaction::create([
                'code' => $this->nextCode(),
                'member_id' => $member?->id,
                'guest_name' => $member ? null : ($data['guest_name'] ?? null),
                'guest_phone' => $member ? null : ($data['guest_phone'] ?? null),
                'cashier_id' => $cashier->id,
                'shift_id' => $shift->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => PaymentMethod::from($data['payment_method']),
                'status' => TransactionStatus::PAID,
                'paid_at' => now(),
                'note' => $data['note'] ?? null,
            ]);

            foreach ($lines as $line) {
                $entity = $line['package'] ?? $line['product'];
                $type = isset($line['package']) ? 'package' : 'product';

                $transaction->items()->create([
                    'item_type' => $type,
                    'item_id' => $entity->id,
                    'name_snapshot' => $entity->name,
                    'price_snapshot' => $line['price'],
                    'qty' => $line['qty'],
                    'line_total' => $line['price'] * $line['qty'],
                ]);

                if ($type === 'product') {
                    $entity->decrement('stock', $line['qty']);

                    continue;
                }

                for ($i = 0; $i < $line['qty']; $i++) {
                    if ($entity->type === PackageType::SINGLE_VISIT) {
                        Visit::create([
                            'member_id' => $member?->id,
                            'guest_name' => $member ? null : ($data['guest_name'] ?? null),
                            'guest_phone' => $member ? null : ($data['guest_phone'] ?? null),
                            'transaction_id' => $transaction->id,
                            'cashier_id' => $cashier->id,
                            'checked_in_at' => now(),
                        ]);
                    } else {
                        $this->memberships->purchase($member, $entity, $transaction);
                    }
                }
            }

            $this->logger->log('activity', 'transaction.created', $transaction, null, [
                'code' => $transaction->code,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => $transaction->payment_method->value,
            ]);

            return $transaction;
        });
    }

    public function void(Transaction $transaction, User $actor, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $actor, $reason) {
            $transaction = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($transaction->status === TransactionStatus::VOID) {
                throw new \DomainException('Transaksi sudah void.');
            }

            $transaction->items->each(function ($item) {
                if ($item->item_type === 'product') {
                    Product::withTrashed()->whereKey($item->item_id)->increment('stock', $item->qty);
                }
            });

            $membershipIds = $transaction->memberships()->lockForUpdate()->pluck('id');
            if ($membershipIds->isNotEmpty()) {
                $transaction->memberships()->whereIn('id', $membershipIds)->update(['status' => MembershipStatus::VOID]);
            }

            $old = $transaction->only(['status']);
            $transaction->update([
                'status' => TransactionStatus::VOID,
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            $this->logger->log('activity', 'transaction.voided', $transaction, $old, [
                'reason' => $reason,
                'total' => $transaction->total,
            ]);

            return $transaction;
        });
    }

    private function nextCode(): string
    {
        $prefix = 'OXY-'.now()->format('Ymd').'-';
        $last = Transaction::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
