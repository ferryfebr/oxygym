<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const TABS = [
        'sales' => 'Penjualan Harian',
        'transactions' => 'Transaksi Selesai',
        'members' => 'Member Baru',
        'attendance' => 'Kehadiran',
        'expiring' => 'Member Hampir Habis (H-5)',
    ];

    private const PER_PAGE = 50;

    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-reports');

        $fromInput = $this->normalizeDate($request->string('from')->toString());
        $toInput = $this->normalizeDate($request->string('to')->toString());
        [$start, $end] = $this->reports->bounds($fromInput, $toInput);

        $tab = $request->string('tab')->toString();

        if (! array_key_exists($tab, self::TABS)) {
            $tab = 'sales';
        }

        $summary = $this->reports->summary($start, $end);
        $data = [
            'from' => $start,
            'to' => $end,
            'tab' => $tab,
            'tabs' => self::TABS,
            'summary' => $summary,
        ];

        if ($tab === 'sales') {
            $data['sales'] = $this->paginateCollection($summary['sales']->values(), $request);
        } elseif ($tab === 'attendance') {
            $data['attendance'] = $this->paginateCollection($summary['sales']->values(), $request);
        } elseif ($tab === 'transactions') {
            $data['transactions'] = $this->reports->completedTransactionsQuery($start, $end)
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        } elseif ($tab === 'members') {
            $data['newMembers'] = $this->reports->newMembersQuery($start, $end)
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        } elseif ($tab === 'expiring') {
            $data['expiringMembers'] = Member::expiring()
                ->with('memberships.package')
                ->orderBy('name')
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        }

        return view('manage.reports.index', $data);
    }

    public function export(Request $request)
    {
        Gate::authorize('view-reports');

        $type = $request->string('type')->toString();

        abort_unless(in_array($type, ['sales', 'transactions', 'members', 'attendance'], true), 404);

        [$start, $end] = $this->reports->bounds(
            $request->string('from')->toString() ?: null,
            $request->string('to')->toString() ?: null,
        );

        return $this->reports->export($type, $start, $end);
    }

    private function paginateCollection(Collection $items, Request $request): LengthAwarePaginator
    {
        $page = max(1, (int) $request->integer('page', 1));

        return new LengthAwarePaginator(
            $items->forPage($page, self::PER_PAGE)->values(),
            $items->count(),
            self::PER_PAGE,
            $page,
            [
                'path' => $request->url(),
                'query' => collect($request->query())->except('page')->all(),
            ],
        );
    }

    private function normalizeDate(string $value): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->format('Y-m-d') === $value ? $date->toDateString() : null;
    }
}
