<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $identifier = trim($request->string('email')->toString());
        $normalizedUsername = User::normalizeUsername($identifier);
        $throttleKey = Str::lower($identifier).'|'.$request->ip();
        $ipThrottleKey = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk dari jaringan ini. Coba lagi dalam '.RateLimiter::availableIn($ipThrottleKey).' detik.',
            ]);
        }

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ]);
        }

        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($ipThrottleKey, 60);

        $user = User::query()
            ->where(function ($query) use ($identifier, $normalizedUsername) {
                $query->where('email', $identifier);

                if ($normalizedUsername !== null && $normalizedUsername !== '') {
                    $query->orWhere('username', $normalizedUsername);
                }
            })
            ->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password) || ! $user->is_active) {
            (new ActivityLogger)->log('auth', 'auth.login_failed', $user, null, [
                'email' => $identifier,
            ]);

            throw ValidationException::withMessages([
                'email' => 'Username atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($ipThrottleKey);

        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        (new ActivityLogger)->log('auth', 'auth.login', $user, null, [
            'email' => $identifier,
        ], $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        (new ActivityLogger)->log('auth', 'auth.logout');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
