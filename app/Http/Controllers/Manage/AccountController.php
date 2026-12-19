<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOwnerAccountRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('manage.account.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateOwnerAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (strcasecmp(trim((string) $data['current_email']), trim((string) $user->email)) !== 0) {
            throw ValidationException::withMessages([
                'current_email' => 'Email sebelumnya tidak sesuai.',
            ]);
        }

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password sebelumnya tidak sesuai.',
            ]);
        }

        $oldEmail = $user->email;
        $newEmail = trim((string) $data['email']);
        $passwordChanged = ! empty($data['password']);

        $user->email = $newEmail;

        if ($passwordChanged) {
            $user->password = $data['password'];
            $user->must_change_password = false;
        }

        $user->save();

        (new ActivityLogger)->log('activity', 'user.account_updated', $user, [
            'email' => $oldEmail,
        ], [
            'email' => $user->email,
            'password_changed' => $passwordChanged,
        ]);

        return redirect()->route('manage.account.edit')->with('status', 'Email dan password berhasil diperbarui.');
    }
}
