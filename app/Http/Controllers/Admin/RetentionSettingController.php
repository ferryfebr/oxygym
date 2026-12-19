<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateRetentionSettingRequest;
use App\Models\RetentionSetting;
use App\Services\ActivityLogger;
use App\Services\StorageMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RetentionSettingController extends Controller
{
    public function index(StorageMonitor $monitor): View
    {
        $this->authorize('viewAny', RetentionSetting::class);

        return view('admin.retention.index', [
            'settings' => RetentionSetting::orderBy('category')->get(),
            'hostingUsage' => $monitor->hostingUsage(),
            'monitor' => $monitor,
        ]);
    }

    public function update(UpdateRetentionSettingRequest $request, RetentionSetting $retentionSetting): RedirectResponse
    {
        $this->authorize('update', $retentionSetting);

        $old = $retentionSetting->only(['mode', 'limit_value', 'is_active']);

        $retentionSetting->update([
            'mode' => $request->validated('mode'),
            'limit_value' => $request->validated('limit_value'),
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'retention.updated', $retentionSetting, $old, $retentionSetting->only([
            'mode', 'limit_value', 'is_active',
        ]));

        return back()->with('status', 'Pengaturan retensi diperbarui.');
    }
}
