<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\ActivityLog;
use App\Models\DailySummary;
use App\Models\Member;
use App\Models\Membership;
use App\Models\RetentionSetting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Models\Visit;
use App\Services\BackupService;
use App\Services\ReportService;
use App\Services\RetentionService;
use App\Services\StorageMonitor;
use App\Services\TransactionArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_rows_pruning_keeps_latest_activity_logs(): void
    {
        RetentionSetting::create([
            'category' => 'activity_logs',
            'mode' => 'rows',
            'limit_value' => 3,
            'is_active' => true,
        ]);

        $logs = collect(range(1, 5))->map(fn ($index) => ActivityLog::create([
            'actor_role' => 'cashier',
            'category' => 'activity',
            'action' => 'demo.log',
            'created_at' => now()->subMinutes(10 - $index),
        ]));

        app(RetentionService::class)->prune('activity_logs');

        $this->assertSame(3, ActivityLog::where('action', 'demo.log')->count());
        $this->assertDatabaseMissing('activity_logs', ['id' => $logs[0]->id]);
        $this->assertDatabaseMissing('activity_logs', ['id' => $logs[1]->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $logs[4]->id]);
    }

    public function test_visits_pruning_does_not_change_membership_quota(): void
    {
        RetentionSetting::create([
            'category' => 'visits',
            'mode' => 'days',
            'limit_value' => 30,
            'is_active' => true,
        ]);

        $member = Member::factory()->create();
        $membership = Membership::factory()->state(['member_id' => $member->id])->quota(5)->create();
        $cashier = User::factory()->cashier()->create();

        $old = Visit::factory()->create([
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'cashier_id' => $cashier->id,
            'checked_in_at' => now()->subDays(60),
        ]);
        $recent = Visit::factory()->create([
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'cashier_id' => $cashier->id,
            'checked_in_at' => now()->subDays(2),
        ]);

        app(RetentionService::class)->prune('visits');

        $this->assertDatabaseMissing('visits', ['id' => $old->id]);
        $this->assertDatabaseHas('visits', ['id' => $recent->id]);
        $this->assertSame(5, $membership->fresh()->visits_remaining);
    }

    public function test_old_transactions_are_archived_after_summaries_and_report_still_uses_summaries(): void
    {
        RetentionSetting::create([
            'category' => 'transactions',
            'mode' => 'months',
            'limit_value' => 24,
            'is_active' => true,
        ]);

        $cashier = User::factory()->cashier()->create();
        $oldDate = today()->subMonths(25)->setTime(12, 0);
        $old = Transaction::create([
            'code' => 'OXY-OLD-0001',
            'cashier_id' => $cashier->id,
            'subtotal' => 350000,
            'discount' => 0,
            'total' => 350000,
            'payment_method' => PaymentMethod::CASH,
            'status' => TransactionStatus::PAID,
            'paid_at' => $oldDate,
        ]);
        TransactionItem::create([
            'transaction_id' => $old->id,
            'item_type' => 'package',
            'item_id' => 1,
            'name_snapshot' => 'Bulanan',
            'price_snapshot' => 350000,
            'qty' => 1,
            'line_total' => 350000,
        ]);

        app(RetentionService::class)->prune('transactions');

        $this->assertDatabaseMissing('transactions', ['id' => $old->id]);
        $this->assertTrue(DailySummary::whereDate('date', $oldDate->toDateString())->exists());
        Storage::disk('local')->assertExists('archives/transactions-'.$oldDate->format('Y-m').'.csv');

        [$start, $end] = app(ReportService::class)->bounds($oldDate->toDateString(), $oldDate->toDateString());
        $sales = app(ReportService::class)->dailySales($start, $end);

        $this->assertSame(350000, $sales->first()->revenue);
    }

    public function test_archive_failure_rolls_back_all_deletions(): void
    {
        RetentionSetting::create([
            'category' => 'transactions',
            'mode' => 'months',
            'limit_value' => 24,
            'is_active' => true,
        ]);

        $cashier = User::factory()->cashier()->create();
        $old = Transaction::create([
            'code' => 'OXY-OLD-0002',
            'cashier_id' => $cashier->id,
            'subtotal' => 30000,
            'discount' => 0,
            'total' => 30000,
            'payment_method' => PaymentMethod::CASH,
            'status' => TransactionStatus::PAID,
            'paid_at' => today()->subMonths(25),
        ]);
        TransactionItem::create([
            'transaction_id' => $old->id,
            'item_type' => 'package',
            'item_id' => 1,
            'name_snapshot' => 'Harian',
            'price_snapshot' => 30000,
            'qty' => 1,
            'line_total' => 30000,
        ]);

        $this->mock(TransactionArchiveService::class, function ($mock) {
            $mock->shouldReceive('archiveMonth')->andThrow(new \RuntimeException('Disk penuh'));
        });

        try {
            app(RetentionService::class)->prune('transactions');
            $this->fail('Seharusnya melempar exception.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Disk penuh', $exception->getMessage());
        }

        $this->assertDatabaseHas('transactions', ['id' => $old->id]);
        $this->assertDatabaseCount('daily_summaries', 0);
    }

    public function test_summaries_daily_command_fills_daily_summary(): void
    {
        $cashier = User::factory()->cashier()->create();
        $member = Member::factory()->create();

        Transaction::create([
            'code' => 'OXY-20261212-0001',
            'cashier_id' => $cashier->id,
            'member_id' => $member->id,
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'payment_method' => PaymentMethod::CASH,
            'status' => TransactionStatus::PAID,
            'paid_at' => today()->setTime(10, 0),
        ]);
        Transaction::create([
            'code' => 'OXY-20261212-0002',
            'cashier_id' => $cashier->id,
            'subtotal' => 50000,
            'discount' => 0,
            'total' => 50000,
            'payment_method' => PaymentMethod::CASH,
            'status' => TransactionStatus::VOID,
            'paid_at' => today()->setTime(11, 0),
        ]);
        Visit::factory()->create(['member_id' => $member->id, 'cashier_id' => $cashier->id, 'checked_in_at' => today()->setTime(9, 0)]);

        Artisan::call('summaries:daily', ['--date' => today()->toDateString()]);

        $summary = DailySummary::whereDate('date', today()->toDateString())->firstOrFail();
        $this->assertSame(100000, $summary->total_revenue);
        $this->assertSame(1, $summary->transaction_count);
        $this->assertSame(1, $summary->void_count);
        $this->assertSame(1, $summary->visit_count);
    }

    public function test_scheduler_contains_all_commands_in_order(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString('summaries:daily', $output);
        $this->assertStringContainsString('retention:prune', $output);
        $this->assertStringContainsString('backup:database', $output);
    }

    public function test_backup_rotation_keeps_only_four_latest_files(): void
    {
        Storage::disk('local')->deleteDirectory('backups');

        foreach (range(1, 6) as $index) {
            Storage::disk('local')->put(
                'backups/oxygym-2026010'.$index.'-000000.sql',
                '-- dump '.$index,
            );
        }

        $service = app(BackupService::class);
        $service->pruneOldBackups(4);

        $this->assertCount(4, $service->backups());
        $this->assertFalse(Storage::disk('local')->exists('backups/oxygym-20260101-000000.sql'));
        $this->assertTrue(Storage::disk('local')->exists('backups/oxygym-20260106-000000.sql'));
    }

    public function test_storage_monitor_reports_folders(): void
    {
        $report = app(StorageMonitor::class)->report();

        $this->assertArrayHasKey('tables', $report);
        $this->assertArrayHasKey('app', $report['folders']);
        $this->assertArrayHasKey('logs', $report['folders']);
    }
}
