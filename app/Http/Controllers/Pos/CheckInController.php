<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInRequest;
use App\Models\Member;
use App\Services\CheckInService;
use Illuminate\Http\RedirectResponse;

class CheckInController extends Controller
{
    public function __construct(private readonly CheckInService $checkIns) {}

    public function store(CheckInRequest $request): RedirectResponse
    {
        $member = Member::findOrFail($request->validated('member_id'));

        try {
            $result = $this->checkIns->checkIn($member, $request->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['member_id' => $exception->getMessage()]);
        }

        $message = 'Check-in '.$member->name.' berhasil.';
        $message .= $result['quota_used'] ? ' Kuota berkurang 1.' : ' Tanpa potong kuota.';

        return redirect()->route('pos.index')->with('status', $message);
    }
}
