<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottlePosActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $key = 'pos-actions|'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 60)) {
            abort(429, 'Terlalu banyak aksi POS. Coba lagi sebentar.');
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
