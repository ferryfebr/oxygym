<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\RetentionSetting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RetentionService
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly SummaryService $summaries,
        private readonly TransactionArchiveService $archives,
    ) {}

    public function prune(?string $category = null): array
    {
        $settings = RetentionSetting::where('is_active', true)
            ->when($category, fn ($query) => $query->where('category', $category))
            ->get();

        $results = [];

        foreach ($settings as $setting) {
            $deleted = match ($setting->category) {
                'activity_logs' => $this->pruneActivityLogs($setting, 'activity'),
                'auth_logs' => $this->pruneActivityLogs($setting, 'auth'),
                'visits' => $this->pruneDays(Visit::class, 'checked_in_at', $setting->limit_value),
                'transactions' => $this->archiveTransactions($setting->limit_value),
                default => 0,
            };

            $result = "{$setting->category}: {$deleted} baris";
            $setting->update(['last_run_at' => now(), 'last_result' => $result]);
            $results[$setting->category] = $deleted;
        }

        $this->logger->log('activity', 'retention.pruned', null, null, $results);

        return $results;
    }

    private function pruneActivityLogs(RetentionSetting $setting, string $category): int
    {
        $query = ActivityLog::where('category', $category);

        if ($setting->mode === 'rows') {
            return $this->pruneRows($query, $setting->limit_value);
        }

        return $this->pruneDays(ActivityLog::class, 'created_at', $setting->limit_value, $category);
    }

    private function pruneRows($query, int $limit): int
    {
        $cutoffId = (clone $query)->orderByDesc('id')->skip($limit)->value('id');

        if (! $cutoffId) {
            return 0;
        }

        $deleted = 0;

        while (true) {
            $ids = (clone $query)->where('id', '<=', $cutoffId)->orderBy('id')->limit(1000)->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $deleted += ActivityLog::whereIn('id', $ids)->delete();
        }

        return $deleted;
    }

    private function pruneDays(string $model, string $column, int $days, ?string $category = null): int
    {
        $threshold = now()->subDays($days);
        $deleted = 0;

        while (true) {
            $query = $model::where($column, '<', $threshold);

            if ($category) {
                $query->where('category', $category);
            }

            $ids = $query->orderBy('id')->limit(1000)->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $deleted += $model::whereIn('id', $ids)->delete();
        }

        return $deleted;
    }

    private function archiveTransactions(int $months): int
    {
        $cutoff = today()->subMonths($months)->startOfMonth();
        $oldest = Transaction::where('paid_at', '<', $cutoff)->min('paid_at');

        if (! $oldest) {
            return 0;
        }

        $cursor = Carbon::parse($oldest)->startOfMonth();

        return DB::transaction(function () use ($oldest, $cutoff) {
            $archived = 0;
            $cursor = Carbon::parse($oldest)->startOfMonth();

            while ($cursor->lt($cutoff)) {
                $start = $cursor->copy()->startOfMonth();
                $end = $cursor->copy()->endOfMonth();

                if (! Transaction::whereBetween('paid_at', [$start, $end])->exists()) {
                    $cursor->addMonth();

                    continue;
                }

                $day = $start->copy();

                while ($day->lte($end)) {
                    $this->summaries->generate($day);
                    $day->addDay();
                }

                $this->archives->archiveMonth($cursor);
                $cursor->addMonth();
            }

            $cursor = Carbon::parse($oldest)->startOfMonth();

            while ($cursor->lt($cutoff)) {
                $start = $cursor->copy()->startOfMonth();
                $end = $cursor->copy()->endOfMonth();
                $ids = Transaction::whereBetween('paid_at', [$start, $end])->pluck('id');

                if ($ids->isNotEmpty()) {
                    TransactionItem::whereIn('transaction_id', $ids)->delete();
                    $archived += Transaction::whereIn('id', $ids)->delete();
                }

                $cursor->addMonth();
            }

            return $archived;
        });
    }
}
