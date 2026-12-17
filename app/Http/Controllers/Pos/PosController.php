<?php

namespace App\Http\Controllers\Pos;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConvertVisitRequest;
use App\Models\Member;
use App\Models\Package;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\Visit;
use App\Services\ActivityLogger;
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

    public function index(Request $request): View
    {
        $shift = $this->shifts->openShift($request->user());

        return view('pos.index', [
            'shift' => $shift,
            'packages' => Package::where('is_active', true)->orderBy('price')->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'todayTotal' => $shift
                ? Transaction::where('shift_id', $shift->id)
                    ->where('status', TransactionStatus::PAID)
                    ->where('payment_method', PaymentMethod::CASH)
                    ->sum('total')
                : 0,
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
                ];
            });

        return response()->json(['data' => $members]);
    }

    public function convertVisit(ConvertVisitRequest $request, Visit $visit): RedirectResponse
    {
        if ($visit->member_id) {
            return back()->withErrors(['member_id' => 'Kunjungan ini sudah terhubung ke member.']);
        }

        $member = $request->validated('member_id')
            ? Member::findOrFail($request->validated('member_id'))
            : Member::create([
                'member_code' => Member::nextMemberCode(),
                'name' => $request->validated('name'),
                'phone' => $request->validated('phone'),
                'joined_at' => today(),
            ]);

        $old = $visit->only(['member_id', 'guest_name', 'guest_phone']);

        $visit->update([
            'member_id' => $member->id,
            'guest_name' => null,
            'guest_phone' => null,
        ]);

        if (! $request->validated('member_id')) {
            (new ActivityLogger)->log('activity', 'member.created_from_visit', $member, null, [
                'member_code' => $member->member_code,
                'name' => $member->name,
                'phone' => $member->phone,
                'visit_id' => $visit->id,
            ]);
        }

        (new ActivityLogger)->log('activity', 'visit.converted', $visit, $old, [
            'member_id' => $member->id,
        ]);

        return back()->with('status', 'Kunjungan tamu terhubung ke member '.$member->name.'.');
    }
}
