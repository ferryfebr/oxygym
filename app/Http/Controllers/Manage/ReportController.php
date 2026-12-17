<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-reports');

        [$start, $end] = $this->reports->bounds($request->string('from')->toString() ?: null, $request->string('to')->toString() ?: null);

        return view('manage.reports.index', [
            'from' => $start,
            'to' => $end,
            'summary' => $this->reports->summary($start, $end),
            'transactions' => $this->reports->completedTransactions($start, $end, 25),
            'newMembers' => $this->reports->newMembers($start, $end),
            'expiringMembers' => Member::expiring()->with('memberships.package')->limit(20)->get(),
        ]);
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
}
