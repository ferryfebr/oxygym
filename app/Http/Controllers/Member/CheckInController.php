<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\CheckInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function __construct(private readonly CheckInService $checkIns) {}

    public function store(Request $request): RedirectResponse
    {
        $member = Member::where('user_id', $request->user()->id)->first();

        if (! $member) {
            return back()->withErrors(['member_id' => 'Akun ini belum terhubung ke data member. Hubungi admin gym.']);
        }

        try {
            $result = $this->checkIns->checkIn($member, $request->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['member_id' => $exception->getMessage()]);
        }

        $message = 'Check-in berhasil pukul '.now()->format('H:i').'.';
        $message .= $result['quota_used'] ? ' Kuota berkurang 1.' : ' Tanpa potong kuota.';

        return redirect()->route('member.dashboard')->with('status', $message);
    }
}
