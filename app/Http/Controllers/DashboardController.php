<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->to(match ($request->user()->role) {
            Role::SUPER_ADMIN, Role::OWNER => route('manage.dashboard'),
            Role::CASHIER => route('pos.index'),
            Role::TRAINER => route('trainer.dashboard'),
            Role::MEMBER => route('member.dashboard'),
        });
    }
}
