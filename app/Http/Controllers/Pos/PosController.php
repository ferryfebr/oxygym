<?php

namespace App\Http\Controllers\Pos;

use App\Enums\PackageType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Package;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(private readonly ShiftService $shifts) {}

    public function index(Request $request): View|RedirectResponse
    {
        $shift = $this->shifts->activeShift();

        if (! $shift) {
            return redirect()
                ->route('pos.shifts.index')
                ->with('status', 'Buka shift terlebih dahulu untuk mengakses halaman POS.');
        }

        if ($shift->cashier_id !== $request->user()->id) {
            return redirect()
                ->route('pos.shifts.index')
                ->withErrors([
                    'shift' => 'POS tidak dapat diakses karena shift sedang dibuka oleh '
                        .($shift->cashier?->name ?? 'kasir lain').'.',
                ]);
        }

        return view('pos.index', [
            'shift' => $shift,
            'gymPackages' => Package::where('is_active', true)
                ->where('type', '!=', PackageType::PT_SESSION)
                ->orderBy('price')
                ->get(),
            'ptPackages' => Package::where('is_active', true)
                ->where('type', PackageType::PT_SESSION)
                ->whereNotNull('trainer_id')
                ->whereHas('trainer', fn ($query) => $query->where('is_active', true))
                ->with('trainer')
                ->orderBy('price')
                ->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'todayTotal' => Transaction::where('shift_id', $shift->id)
                ->where('status', TransactionStatus::PAID)
                ->where('payment_method', PaymentMethod::CASH)
                ->sum('total'),
            'backdateEnabled' => config('features.backdate_enabled') && $request->user()->isManagement(),
            'todayDate' => now()->toDateString(),
        ]);
    }

    public function searchMembers(Request $request): JsonResponse
    {
        $key = 'pos-search|'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($key, 60)) {
            return response()->json(['message' => 'Terlalu banyak pencarian. Coba lagi sebentar.'], 429);
        }

        RateLimiter::hit($key, 60);

        $members = Member::query()
            ->search($request->string('q')->toString())
            ->limit(6)
            ->get()
            ->map(function (Member $member) {
                $membership = $member->activeMembership();

                return [
                    'id' => $member->id,
                    'member_code' => $member->member_code,
                    'name' => $member->name,
                    'phone' => $member->phone,
                    'status' => $member->membership_status,
                    'photo_url' => $member->photo_path ? Storage::url($member->photo_path) : null,
                    'package_name' => $membership?->package?->name,
                    'end_date' => $membership ? tanggal_indonesia($membership->end_date) : null,
                    'visits_remaining' => $membership?->visits_remaining,
                    'has_active_membership' => $membership !== null,
                    'has_qualifying_membership' => $member->hasActiveQualifyingMembership(),
                ];
            });

        return response()->json(['data' => $members]);
    }
}
