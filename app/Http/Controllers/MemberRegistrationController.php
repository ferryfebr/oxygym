<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRegistrationRequest;
use App\Services\MemberRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MemberRegistrationController extends Controller
{
    public function __construct(private readonly MemberRegistrationService $registrations) {}

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(StoreMemberRegistrationRequest $request): RedirectResponse
    {
        $this->registrations->register($request->validated());

        return redirect()
            ->route('register')
            ->with('status', 'Pendaftaran berhasil dikirim. Tunggu persetujuan owner atau kasir sebelum masuk.');
    }
}
