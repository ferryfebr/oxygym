<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StorageMonitor;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StorageController extends Controller
{
    public function __invoke(StorageMonitor $monitor): View
    {
        Gate::authorize('view-admin');

        return view('admin.storage.index', [
            'report' => $monitor->report(),
            'monitor' => $monitor,
        ]);
    }
}
