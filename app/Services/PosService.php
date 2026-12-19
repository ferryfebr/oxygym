<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Member;
use App\Models\MemberTrainer;
use App\Models\Package;
use App\Models\Product;
use App\Models\Trainer;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Carbon;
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
            $createdMember = null;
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
            $hasAutoRegisterMember = false;
            $hasQualifyingGymPackage = false;
            $hasPtPackage = false;

            foreach ($items as $item) {
                $qty = (int) $item['qty'];

                if ($item['item_type'] === 'package') {
                    $package = $packages->get($item['item_id'])
                        ?? throw new \DomainException('Paket tidak ditemukan atau sudah nonaktif.');

                    if ($package->autoRegistersMember()) {
                        $hasAutoRegisterMember = true;
                    }

                    if ($package->qualifiesForMembership()) {
                        $hasQualifyingGymPackage = true;
                    }

                    if ($package->type === PackageType::PT_SESSION) {
                        $hasPtPackage = true;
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

            $effectiveDate = ! empty($data['transaction_date'])
                ? Carbon::parse((string) $data['transaction_date'])->startOfDay()
                : today()->startOfDay();

            if ($effectiveDate->gt(today())) {
                throw new \DomainException('Tanggal transaksi tidak boleh melewati hari ini.');
            }

            $transactionTime = $effectiveDate->copy()->setTimeFrom(now());

            $guestName = trim((string) ($data['guest_name'] ?? ''));
            $guestPhone = trim((string) ($data['guest_phone'] ?? ''));

            if (! $member && $hasAutoRegisterMember) {
                if ($guestName === '') {
                    throw new \DomainException('Isi nama calon member untuk paket gym minimal 1 bulan.');
                }

                $member = Member::create([
                    'member_code' => Member::nextMemberCode(),
                    'name' => $guestName,
                    'phone' => $guestPhone !== '' ? $guestPhone : null,
                    'joined_at' => $effectiveDate->toDateString(),
                ]);
                $createdMember = $member;

                $this->logger->log('activity', 'member.created', $member, null, [
                    'member_code' => $member->member_code,
                    'name' => $member->name,
                    'joined_at' => $effectiveDate->toDateString(),
                    'source' => 'pos_checkout',
                ]);
            }

            foreach ($lines as $line) {
                $package = $line['package'] ?? null;

                if ($package && $package->type->requiresMember() && ! $member) {
                    throw new \DomainException('Pilih member untuk paket '.$package->name.'.');
                }
            }

            $trainer = null;

            if ($hasPtPackage) {
                if (! $member || (! $hasQualifyingGymPackage && ! $member->hasActiveQualifyingMembership())) {
                    throw new \DomainException('Paket sesi PT memerlukan paket gym minimal 1 bulan. Tambahkan paket gym minimal 1 bulan ke keranjang atau pilih member dengan paket gym aktif.');
                }

                $packageTrainerIds = collect($lines)
                    ->pluck('package')
                    ->filter(fn (?Package $package) => $package && $package->type === PackageType::PT_SESSION)
                    ->pluck('trainer_id')
                    ->filter()
                    ->unique()
                    ->values();

                if ($packageTrainerIds->count() > 1) {
                    throw new \DomainException('Satu transaksi hanya dapat berisi paket PT dari satu personal trainer.');
                }

                $explicitTrainerId = $data['trainer_id'] ?? null;

                if ($packageTrainerIds->isNotEmpty() && $explicitTrainerId && (int) $packageTrainerIds->first() !== (int) $explicitTrainerId) {
                    throw new \DomainException('Personal trainer pada paket PT tidak sesuai.');
                }

                $trainerId = $packageTrainerIds->first() ?? $explicitTrainerId;

                if (! $trainerId) {
                    throw new \DomainException('Paket PT belum terhubung ke personal trainer.');
                }

                $trainer = Trainer::whereKey($trainerId)->where('is_active', true)->first()
                    ?? throw new \DomainException('Personal trainer tidak tersedia.');
            }

            if (! $member && $needsGuest && $guestName === '') {
                throw new \DomainException('Nama tamu wajib diisi untuk drop-in.');
            }

            if ($trainer && $member) {
                $this->assignTrainer($member, $trainer);
            }

            $discount = min((int) ($data['discount'] ?? 0), $subtotal);
            $total = $subtotal - $discount;
            $guestPhoneValue = $guestPhone !== '' ? $guestPhone : null;

            $transaction = Transaction::create([
                'code' => $this->nextCode($effectiveDate),
                'member_id' => $member?->id,
                'guest_name' => $member ? null : ($guestName !== '' ? $guestName : null),
                'guest_phone' => $member ? null : $guestPhoneValue,
                'cashier_id' => $cashier->id,
                'shift_id' => $shift->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => PaymentMethod::from($data['payment_method']),
                'status' => TransactionStatus::PAID,
                'paid_at' => $transactionTime,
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
                            'guest_name' => $member ? null : ($guestName !== '' ? $guestName : null),
                            'guest_phone' => $member ? null : $guestPhoneValue,
                            'transaction_id' => $transaction->id,
                            'cashier_id' => $cashier->id,
                            'checked_in_at' => $transactionTime,
                        ]);
                    } else {
                        $this->memberships->purchase($member, $entity, $transaction, $effectiveDate);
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

            if ($createdMember) {
                $transaction->setRelation('createdMember', $createdMember);
            }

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

    private function assignTrainer(Member $member, Trainer $trainer): void
    {
        $active = MemberTrainer::where('member_id', $member->id)
            ->whereNull('ended_at')
            ->first();

        if ($active && $active->trainer_id === $trainer->id) {
            return;
        }

        if ($active) {
            $active->update(['ended_at' => today()]);
            $this->logger->log('activity', 'member_trainer.ended', $active, null, [
                'ended_at' => today()->toDateString(),
            ]);
        }

        $assignment = MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);

        $this->logger->log('activity', 'member_trainer.assigned', $assignment, null, [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
        ]);
    }

    private function nextCode(Carbon $date): string
    {
        $prefix = 'OXY-'.$date->format('Ymd').'-';
        $last = Transaction::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
