<?php

namespace Database\Seeders;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Enums\PaymentMethod;
use App\Enums\PtSessionStatus;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Models\Announcement;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MemberTrainer;
use App\Models\Package;
use App\Models\Product;
use App\Models\Promo;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new \RuntimeException('DemoSeeder hanya boleh berjalan di APP_ENV=local.');
        }

        $this->accounts();
        $packages = $this->packages();
        $products = $this->products();
        $members = $this->scenarioMembers($packages);
        $this->assignTrainer($members['Dengan PT']);

        foreach (range(1, 60) as $index) {
            $member = Member::factory()->create();
            $expired = $index % 3 === 0;

            Membership::factory()->state([
                'member_id' => $member->id,
                'package_id' => $packages['Bulanan']->id,
                'start_date' => $expired ? today()->subDays(45) : today()->subDays(10),
                'end_date' => $expired ? today()->subDays(15) : today()->addDays(20),
            ])->create();
        }

        $this->content();
        $this->guestDropIns($packages['Kunjungan Harian'], $members['Aktif Bulanan']);
        $this->volume($packages, $products);
    }

    private function accounts(): void
    {
        $accounts = [
            ['superadmin@oxygym.test', 'Super Admin', Role::SUPER_ADMIN, true],
            ['owner@oxygym.test', 'Owner OXYGYM', Role::OWNER, false],
            ['kasir1@oxygym.test', 'Kasir Satu', Role::CASHIER, false],
            ['kasir2@oxygym.test', 'Kasir Dua', Role::CASHIER, false],
            ['pt1@oxygym.test', 'PT Satu', Role::TRAINER, false],
            ['pt2@oxygym.test', 'PT Dua', Role::TRAINER, false],
        ];

        foreach ($accounts as [$email, $name, $role, $hidden]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'username' => explode('@', $email)[0],
                    'password' => 'password',
                    'role' => $role,
                    'is_active' => true,
                    'is_hidden' => $hidden,
                    'must_change_password' => false,
                ],
            );
        }

        $this->trainer('pt1@oxygym.test');
        $this->trainer('pt2@oxygym.test');
    }

    private function trainer(string $email): Trainer
    {
        $user = User::where('email', $email)->firstOrFail();

        return Trainer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name, 'phone' => '08120000000'.$user->id, 'is_active' => true],
        );
    }

    private function packages(): array
    {
        $data = [
            'Kunjungan Harian' => [PackageType::SINGLE_VISIT, null, 1, null, 30000],
            'Bulanan' => [PackageType::DURATION, 30, null, null, 350000],
            '3 Bulan' => [PackageType::DURATION, 90, null, null, 900000],
            'Tahunan' => [PackageType::DURATION, 365, null, null, 3000000],
            'Paket 10 Kunjungan' => [PackageType::VISIT_PACK, null, 10, 60, 250000],
        ];

        $packages = [];

        foreach ($data as $name => [$type, $days, $quota, $valid, $price]) {
            $packages[$name] = Package::create([
                'name' => $name,
                'type' => $type,
                'duration_days' => $days,
                'visit_quota' => $quota,
                'valid_days' => $valid,
                'price' => $price,
                'is_active' => true,
                'auto_register_member' => $type === PackageType::DURATION && (int) $days >= 30,
            ]);
        }

        $trainers = Trainer::orderBy('id')->get();

        foreach ($trainers as $index => $trainer) {
            $singlePrice = 150000 + ($index * 25000);
            $packPrice = 1200000 + ($index * 200000);

            $single = Package::create([
                'name' => 'Paket PT 1 Sesi',
                'type' => PackageType::PT_SESSION,
                'trainer_id' => $trainer->id,
                'visit_quota' => 1,
                'valid_days' => 30,
                'price' => $singlePrice,
                'is_active' => true,
                'auto_register_member' => false,
            ]);

            $pack = Package::create([
                'name' => 'Paket PT 10 Sesi',
                'type' => PackageType::PT_SESSION,
                'trainer_id' => $trainer->id,
                'visit_quota' => 10,
                'valid_days' => 60,
                'price' => $packPrice,
                'is_active' => true,
                'auto_register_member' => false,
            ]);

            if ($index === 0) {
                $packages['PT Single'] = $single;
                $packages['PT Pack'] = $pack;
            }
        }

        return $packages;
    }

    private function products(): array
    {
        $data = [
            'Air Mineral' => [5000, 100],
            'Minuman Isotonik' => [10000, 60],
            'Whey Protein (sachet)' => [25000, 40],
            'Handuk Gym' => [35000, 15],
        ];

        $products = [];

        foreach ($data as $name => [$price, $stock]) {
            $products[$name] = Product::create(['name' => $name, 'price' => $price, 'stock' => $stock]);
        }

        return $products;
    }

    private function scenarioMembers(array $packages): array
    {
        $members = [];

        $make = function (string $name, string $phone): Member {
            $member = Member::create([
                'member_code' => Member::nextMemberCode(),
                'name' => $name,
                'phone' => $phone,
                'joined_at' => today()->subMonths(3),
            ]);

            return $member;
        };

        $duration = fn (Member $member, string $package, Carbon $start, Carbon $end) => $member->memberships()->create([
            'package_id' => $packages[$package]->id,
            'start_date' => $start,
            'end_date' => $end,
            'visits_remaining' => null,
            'status' => MembershipStatus::ACTIVE,
        ]);

        $quota = fn (Member $member, string $package, int $remaining, Carbon $start, Carbon $end) => $member->memberships()->create([
            'package_id' => $packages[$package]->id,
            'start_date' => $start,
            'end_date' => $end,
            'visits_remaining' => $remaining,
            'status' => MembershipStatus::ACTIVE,
        ]);

        $members['Aktif Bulanan'] = $make('Aktif Bulanan', '081200000001');
        $duration($members['Aktif Bulanan'], 'Bulanan', today()->subDays(10), today()->addDays(20));

        $members['Hampir Habis'] = $make('Hampir Habis', '081200000002');
        $duration($members['Hampir Habis'], 'Bulanan', today()->subDays(27), today()->addDays(3));

        $members['Kedaluwarsa'] = $make('Kedaluwarsa', '081200000003');
        $duration($members['Kedaluwarsa'], 'Bulanan', today()->subDays(40), today()->subDays(10));

        $members['Kuota Banyak'] = $make('Kuota Banyak', '081200000005');
        $quota($members['Kuota Banyak'], 'Paket 10 Kunjungan', 7, today()->subDays(15), today()->addDays(45));

        $members['Kuota Tinggal Satu'] = $make('Kuota Tinggal Satu', '081200000006');
        $quota($members['Kuota Tinggal Satu'], 'Paket 10 Kunjungan', 1, today()->subDays(30), today()->addDays(30));

        $members['Kuota Habis'] = $make('Kuota Habis', '081200000007');
        $quota($members['Kuota Habis'], 'Paket 10 Kunjungan', 0, today()->subDays(30), today()->addDays(30));

        $members['Kuota Kedaluwarsa'] = $make('Kuota Kedaluwarsa', '081200000008');
        $quota($members['Kuota Kedaluwarsa'], 'Paket 10 Kunjungan', 5, today()->subDays(60), today()->subDay());

        $members['Ganda'] = $make('Ganda', '081200000009');
        $duration($members['Ganda'], 'Bulanan', today()->subDays(5), today()->addDays(25));
        $quota($members['Ganda'], 'Paket 10 Kunjungan', 8, today()->subDays(10), today()->addDays(50));

        $members['Perpanjang Awal'] = $make('Perpanjang Awal', '081200000010');
        $duration($members['Perpanjang Awal'], 'Bulanan', today()->subDays(25), today()->addDays(5));

        $members['Dengan PT'] = $make('Dengan PT', '081200000012');
        $duration($members['Dengan PT'], 'Bulanan', today()->subDays(10), today()->addDays(20));
        $quota($members['Dengan PT'], 'PT Pack', 6, today()->subDays(10), today()->addDays(50));

        $members['Tanpa PT'] = $make('Tanpa PT', '081200000013');
        $duration($members['Tanpa PT'], 'Bulanan', today()->subDays(10), today()->addDays(20));

        $members['Member Gold'] = $make('Member Gold', '081200000014');
        $duration($members['Member Gold'], '3 Bulan', today()->subDays(20), today()->addDays(70));

        $members['Member Platinum'] = $make('Member Platinum', '081200000015');
        $duration($members['Member Platinum'], 'Tahunan', today()->subDays(30), today()->addDays(335));

        foreach (['Aktif Bulanan', 'Dengan PT', 'Member Gold', 'Member Platinum', 'Kedaluwarsa'] as $index => $name) {
            $user = User::create([
                'name' => $members[$name]->name,
                'username' => 'member'.($index + 1),
                'email' => 'member'.($index + 1).'@oxygym.test',
                'password' => 'password',
                'role' => Role::MEMBER,
                'is_active' => true,
            ]);

            $members[$name]->update(['user_id' => $user->id]);
        }

        return $members;
    }

    private function assignTrainer(Member $member): void
    {
        $trainer = $this->trainer('pt1@oxygym.test');

        MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today()->subMonth(),
        ]);

        $membership = $member->memberships()
            ->whereHas('package', fn ($query) => $query->where('type', PackageType::PT_SESSION))
            ->where('visits_remaining', '>', 0)
            ->first();

        PtSession::create([
            'trainer_id' => $trainer->id,
            'member_id' => $member->id,
            'membership_id' => $membership?->id,
            'starts_at' => today()->setTime(8, 0),
            'ends_at' => today()->setTime(9, 0),
            'status' => PtSessionStatus::DONE,
            'notes' => null,
        ]);

        PtSession::create([
            'trainer_id' => $trainer->id,
            'member_id' => $member->id,
            'membership_id' => $membership?->id,
            'starts_at' => today()->subDays(7)->setTime(9, 0),
            'ends_at' => today()->subDays(7)->setTime(10, 0),
            'status' => PtSessionStatus::DONE,
            'notes' => null,
        ]);
    }

    private function content(): void
    {
        $owner = User::where('role', Role::OWNER)->firstOrFail();

        Promo::create([
            'title' => 'Promo Perpanjang 3 Bulan',
            'body' => 'Perpanjang paket 3 bulan bulan ini dan dapatkan diskon Rp 100.000 di kasir.',
            'start_date' => today()->subDays(3),
            'end_date' => today()->addDays(20),
            'is_active' => true,
        ]);

        Promo::create([
            'title' => 'Promo Referral Teman',
            'body' => 'Ajak satu teman bergabung dan dapatkan bonus 2 kunjungan.',
            'start_date' => today()->subDays(30),
            'end_date' => today()->subDay(),
            'is_active' => true,
        ]);

        Announcement::create([
            'title' => 'Gym Tutup Lebih Awal saat Malam Tahun Baru',
            'body' => 'Tanggal 31 Desember 2026 gym tutup pukul 18.00. Terima kasih.',
            'published_at' => now()->subDays(2),
            'expires_at' => now()->addDays(30),
            'is_active' => true,
            'created_by' => $owner->id,
        ]);
    }

    private function guestDropIns(Package $singleVisit, Member $member): void
    {
        $cashier = User::where('email', 'kasir1@oxygym.test')->firstOrFail();

        foreach ([['Tamu Satu', '081300000001'], ['Tamu Dua', '081300000002'], ['Tamu Tiga', '081300000003']] as $index => [$name, $phone]) {
            [$transaction] = $this->guestTransaction($name, $phone, $singleVisit, $cashier, $index);

            Visit::create([
                'transaction_id' => $transaction->id,
                'cashier_id' => $cashier->id,
                'checked_in_at' => today()->subDays(2)->setTime(9 + $index, 0),
                'checked_out_at' => today()->subDays(2)->setTime(23, 0),
            ]);
        }

        $this->memberTransaction($member, $singleVisit, $cashier);
    }

    private function guestTransaction(string $name, string $phone, Package $package, User $cashier, int $sequence): array
    {
        $code = 'OXY-'.today()->format('Ymd').'-'.str_pad((string) (900 + $sequence), 4, '0', STR_PAD_LEFT);

        $transaction = Transaction::create([
            'code' => $code,
            'guest_name' => $name,
            'guest_phone' => $phone,
            'cashier_id' => $cashier->id,
            'subtotal' => $package->price,
            'discount' => 0,
            'total' => $package->price,
            'payment_method' => PaymentMethod::CASH,
            'status' => TransactionStatus::PAID,
            'paid_at' => today()->subDays(2)->setTime(9 + $sequence, 0),
        ]);

        $transaction->items()->create([
            'item_type' => 'package',
            'item_id' => $package->id,
            'name_snapshot' => $package->name,
            'price_snapshot' => $package->price,
            'qty' => 1,
            'line_total' => $package->price,
        ]);

        return [$transaction];
    }

    private function memberTransaction(Member $member, Package $package, User $cashier): void
    {
        $transaction = Transaction::create([
            'code' => 'OXY-'.today()->format('Ymd').'-0904',
            'member_id' => $member->id,
            'cashier_id' => $cashier->id,
            'subtotal' => $package->price,
            'discount' => 0,
            'total' => $package->price,
            'payment_method' => PaymentMethod::QRIS,
            'status' => TransactionStatus::PAID,
            'paid_at' => today()->setTime(10, 0),
        ]);

        $transaction->items()->create([
            'item_type' => 'package',
            'item_id' => $package->id,
            'name_snapshot' => $package->name,
            'price_snapshot' => $package->price,
            'qty' => 1,
            'line_total' => $package->price,
        ]);
    }

    private function volume(array $packages, array $products): void
    {
        $cashierIds = User::where('role', Role::CASHIER)->pluck('id');
        $memberIds = Member::pluck('id');
        $product = $products['Air Mineral'];
        $package = $packages['Bulanan'];

        $shifts = [];
        for ($day = 0; $day < 900; $day++) {
            $date = today()->subDays($day);
            $cashierId = $cashierIds[array_rand($cashierIds->all())];
            $shifts[] = [
                'cashier_id' => $cashierId,
                'opened_at' => $date->copy()->setTime(8, 0),
                'closed_at' => $date->copy()->setTime(21, 0),
                'opening_cash' => 300000,
                'closing_cash' => 300000,
                'expected_cash' => 300000,
                'note' => null,
                'created_at' => $date,
                'updated_at' => $date,
            ];
        }

        foreach (array_chunk($shifts, 500) as $chunk) {
            DB::table('cashier_shifts')->insert($chunk);
        }

        $sequences = [];
        $transactions = [];

        for ($i = 0; $i < 1500; $i++) {
            $date = today()->subDays(random_int(0, 899));
            $dateKey = $date->format('Ymd');
            $sequences[$dateKey] = ($sequences[$dateKey] ?? 0) + 1;
            $isVoid = random_int(1, 100) <= 5;
            $payment = fake()->randomElement([PaymentMethod::CASH, PaymentMethod::QRIS, PaymentMethod::TRANSFER]);
            $cashierId = $cashierIds[array_rand($cashierIds->all())];

            $transactions[] = [
                'code' => 'OXY-'.$dateKey.'-'.str_pad((string) $sequences[$dateKey], 4, '0', STR_PAD_LEFT),
                'member_id' => $memberIds[array_rand($memberIds->all())],
                'cashier_id' => $cashierId,
                'subtotal' => $package->price,
                'discount' => 0,
                'total' => $package->price,
                'payment_method' => $payment->value,
                'status' => $isVoid ? TransactionStatus::VOID->value : TransactionStatus::PAID->value,
                'paid_at' => $date->copy()->setTime(random_int(9, 20), random_int(0, 59)),
                'voided_at' => $isVoid ? $date->copy()->setTime(21, 0) : null,
                'void_reason' => $isVoid ? 'Koreksi data demo.' : null,
                'created_at' => $date,
                'updated_at' => $date,
            ];
        }

        $itemRows = [];

        foreach (array_chunk($transactions, 500) as $chunk) {
            $firstId = Transaction::max('id') + 1;
            DB::table('transactions')->insert($chunk);

            foreach ($chunk as $index => $row) {
                $isProduct = $index % 3 === 0;
                $itemRows[] = [
                    'transaction_id' => $firstId + $index,
                    'item_type' => $isProduct ? 'product' : 'package',
                    'item_id' => $isProduct ? $product->id : $package->id,
                    'name_snapshot' => $isProduct ? $product->name : $package->name,
                    'price_snapshot' => $isProduct ? $product->price : $package->price,
                    'qty' => 1,
                    'line_total' => $isProduct ? $product->price : $package->price,
                    'created_at' => $row['paid_at'],
                    'updated_at' => $row['paid_at'],
                ];
            }
        }

        foreach (array_chunk($itemRows, 1000) as $chunk) {
            DB::table('transaction_items')->insert($chunk);
        }

        $visits = [];
        for ($i = 0; $i < 3000; $i++) {
            $date = today()->subDays(random_int(1, 547))->setTime(random_int(7, 21), random_int(0, 59));
            $visits[] = [
                'member_id' => $memberIds[array_rand($memberIds->all())],
                'membership_id' => null,
                'cashier_id' => $cashierIds[array_rand($cashierIds->all())],
                'checked_in_at' => $date,
                'checked_out_at' => $date->copy()->setTime(23, 0),
                'created_at' => $date,
                'updated_at' => $date,
            ];
        }

        foreach (array_chunk($visits, 1000) as $chunk) {
            DB::table('visits')->insert($chunk);
        }

        $logs = [];
        $roles = ['super_admin', 'owner', 'cashier', 'trainer', 'member'];
        $actions = ['member.created', 'transaction.created', 'package.updated', 'auth.login', 'auth.logout'];

        for ($i = 0; $i < 12000; $i++) {
            $date = today()->subDays(random_int(0, 119))->setTime(random_int(0, 23), random_int(0, 59));
            $category = $i % 4 === 0 ? 'auth' : 'activity';
            $logs[] = [
                'user_id' => $i % 10 === 0 ? null : $cashierIds[array_rand($cashierIds->all())],
                'actor_role' => $roles[array_rand($roles)],
                'category' => $category,
                'action' => $category === 'auth' ? ($i % 8 === 0 ? 'auth.login_failed' : 'auth.login') : $actions[array_rand($actions)],
                'old_values' => null,
                'new_values' => json_encode(['demo' => true]),
                'ip' => '127.0.0.1',
                'created_at' => $date,
            ];
        }

        foreach (array_chunk($logs, 1000) as $chunk) {
            DB::table('activity_logs')->insert($chunk);
        }

        $this->command?->info('Data volume demo: 1.500 transaksi, 3.000 kunjungan, 12.000 log.');
    }
}
