<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\CloseShiftRequest;
use App\Http\Requests\OpenShiftRequest;
use App\Models\CashierShift;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(private readonly ShiftService $shifts) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', CashierShift::class);

        $user = $request->user();
        $showCashier = $user->isManagement();

        $shifts = CashierShift::query()
            ->with('cashier')
            ->when(! $showCashier, fn ($query) => $query->where('cashier_id', $user->id))
            ->latest('opened_at')
            ->paginate(20)
            ->withQueryString();

        return view('pos.shifts.index', [
            'shifts' => $shifts,
            'showCashier' => $showCashier,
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
        try {
            $shift = $this->shifts->close(
                $request->user(),
                (int) $request->validated('closing_cash'),
                $request->validated('note'),
            );
        } catch (\DomainException $exception) {
            return back()->withErrors(['closing_cash' => $exception->getMessage()]);
        }

        $difference = $shift->closing_cash - $shift->expected_cash;

        return redirect()->route('pos.index')->with('status',
            'Shift ditutup. Kas diharapkan '.rupiah($shift->expected_cash).', selisih '.rupiah($difference).'.');
    }
}
