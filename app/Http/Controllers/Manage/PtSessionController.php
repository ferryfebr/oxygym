<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\PtSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PtSessionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PtSession::class);

        $month = $this->month($request);
        [$start, $end] = $this->monthBounds($month);

        $sessions = PtSession::with(['trainer', 'member'])
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->get();

        return view('manage.pt-sessions.index', [
            'sessions' => $sessions,
            'month' => $month,
            'routePrefix' => 'manage.pt-sessions',
            'showTrainer' => true,
        ]);
    }

    private function month(Request $request): string
    {
        $month = $request->string('month')->toString();

        return preg_match('/^\d{4}-\d{2}$/', $month) ? $month : now()->format('Y-m');
    }

    private function monthBounds(string $month): array
    {
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return [$start, $end];
    }
}
