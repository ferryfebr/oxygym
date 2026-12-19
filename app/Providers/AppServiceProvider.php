<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->requestIsHttps()) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }

        Gate::define('view-reports', fn (User $user) => $user->isManagement());
        Gate::define('view-admin', fn (User $user) => $user->isSuperAdmin());
    }

    private function requestIsHttps(): bool
    {
        if (! $this->app->bound('request')) {
            return false;
        }

        $request = $this->app['request'];

        if ($request->isSecure()) {
            return true;
        }

        $forwardedProto = (string) $request->headers->get('X-Forwarded-Proto', '');
        $forwardedProto = strtolower(trim(explode(',', $forwardedProto)[0]));

        return $forwardedProto === 'https';
    }
}
