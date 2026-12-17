<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBodyMeasurementRequest;
use App\Models\BodyMeasurement;
use App\Models\Member;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class MeasurementController extends Controller
{
    public function store(StoreBodyMeasurementRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('create', BodyMeasurement::class);
        $this->authorize('update', $member);

        $measurement = $member->bodyMeasurements()->create([
            'measured_at' => $request->validated('measured_at'),
            'weight_kg' => $request->validated('weight_kg'),
            'body_fat_pct' => $request->validated('body_fat_pct'),
            'waist_cm' => $request->validated('waist_cm'),
            'notes' => $request->validated('notes'),
            'recorded_by' => $request->user()->id,
        ]);

        (new ActivityLogger)->log('activity', 'body_measurement.created', $measurement, null, [
            'member_id' => $member->id,
            'measured_at' => $measurement->measured_at->toDateString(),
        ]);

        return back()->with('status', 'Data tubuh disimpan.');
    }
}
