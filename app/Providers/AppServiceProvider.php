<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('view-reports', fn (User $user) => $user->isManagement());
        Gate::define('view-admin', fn (User $user) => $user->isSuperAdmin());
    }
}
