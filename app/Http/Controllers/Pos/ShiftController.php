<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\CloseShiftRequest;
use App\Http\Requests\OpenShiftRequest;
use App\Models\CashierShift;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(private readonly ShiftService $shifts) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', CashierShift::class);

        $user = $request->user();
        $showCashier = $user->isManagement();
        $fromInput = $this->normalizeDate($request->string('from')->toString());
        $toInput = $this->normalizeDate($request->string('to')->toString());
        $start = $fromInput ? Carbon::parse($fromInput)->startOfDay() : today()->startOfMonth();
        $end = $toInput ? Carbon::parse($toInput)->endOfDay() : today()->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $baseQuery = CashierShift::query()
            ->when(! $showCashier, fn ($query) => $query->where('cashier_id', $user->id))
            ->whereBetween('opened_at', [$start, $end]);

        $closedQuery = (clone $baseQuery)->whereNotNull('closed_at');
        $totalClosing = (int) (clone $closedQuery)->sum('closing_cash');
        $totalExpected = (int) (clone $closedQuery)->sum('expected_cash');

        $shifts = (clone $baseQuery)
            ->with('cashier')
            ->latest('opened_at')
            ->paginate(20)
            ->withQueryString();

        return view('pos.shifts.index', [
            'shifts' => $shifts,
            'showCashier' => $showCashier,
            'activeShift' => $this->shifts->activeShift(),
            'from' => $start,
            'to' => $end,
            'hasFilter' => $fromInput !== null || $toInput !== null,
            'summary' => [
                'difference' => $totalClosing - $totalExpected,
                'shift_count' => (clone $baseQuery)->count(),
                'closed_count' => (clone $closedQuery)->count(),
                'expected_total' => $totalExpected,
                'closing_total' => $totalClosing,
            ],
        ]);
    }

    public function open(OpenShiftRequest $request): RedirectResponse
    {
        try {
            $this->shifts->open(
                $request->user(),
                (int) $request->validated('opening_cash'),
                $request->validated('note'),
            );
        } catch (\DomainException $exception) {
            return back()->withErrors(['opening_cash' => $exception->getMessage()]);
        }

        return redirect()->route('pos.index')->with('status', 'Shift dibuka.');
    }

    public function close(CloseShiftRequest $request): RedirectResponse
    {
        $user = $request->user();
        $targetShiftId = $request->validated('shift_id');

        if ($targetShiftId) {
            $targetShift = CashierShift::findOrFail($targetShiftId);

            if ($targetShift->cashier_id !== $user->id && ! $user->isManagement()) {
                abort(403, 'Anda tidak dapat menutup shift milik kasir lain.');
            }
        }

        try {
            $shift = $this->shifts->close(
                $user,
                (int) $request->validated('closing_cash'),
                $request->validated('note'),
                $targetShiftId ? (int) $targetShiftId : null,
            );
        } catch (\DomainException $exception) {
            return back()->withErrors(['closing_cash' => $exception->getMessage()]);
        }

        $difference = $shift->closing_cash - $shift->expected_cash;
        $redirect = $targetShiftId
            ? redirect()->route('pos.shifts.index')
            : redirect()->route('pos.index');

        return $redirect->with('status',
            'Shift ditutup. Kas diharapkan '.rupiah($shift->expected_cash).', selisih '.rupiah($difference).'.');
    }

    public function update(Request $request, CashierShift $shift): RedirectResponse
    {
        $this->authorize('update', $shift);

        $data = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0'],
            'closing_cash' => $shift->closed_at ? ['required', 'integer', 'min:0'] : ['nullable'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->shifts->update($shift, $data, $request->user());

        return back()->with('status', 'Data shift berhasil diperbarui.');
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
