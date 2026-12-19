<?php

namespace App\Http\Controllers\Manage;

use App\Enums\PackageType;
use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Trainer;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrainerPtPackageController extends Controller
{
    public function store(Request $request, Trainer $trainer): RedirectResponse
    {
        $this->authorize('create', Package::class);

        $data = $this->validated($request);
        $package = Package::create([
            'name' => $data['name'],
            'type' => PackageType::PT_SESSION,
            'trainer_id' => $trainer->id,
            'visit_quota' => $data['visit_quota'],
            'valid_days' => $data['valid_days'],
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'pt_package.created', $package, null, $package->only([
            'name', 'trainer_id', 'visit_quota', 'valid_days', 'price', 'is_active',
        ]));

        return back()->with('status', 'Paket PT berhasil ditambahkan.');
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $this->authorize('update', $package);
        abort_unless($package->type === PackageType::PT_SESSION && $package->trainer_id, 404);

        $data = $this->validated($request);
        $old = $package->only(['name', 'visit_quota', 'valid_days', 'price', 'is_active']);
        $package->update([
            'name' => $data['name'],
            'visit_quota' => $data['visit_quota'],
            'valid_days' => $data['valid_days'],
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'pt_package.updated', $package, $old, $package->only([
            'name', 'visit_quota', 'valid_days', 'price', 'is_active',
        ]));

        return back()->with('status', 'Paket PT berhasil diperbarui.');
    }

    public function destroy(Request $request, Package $package): RedirectResponse
    {
        $this->authorize('delete', $package);
        abort_unless($package->type === PackageType::PT_SESSION && $package->trainer_id, 404);

        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        $old = $package->only(['name', 'visit_quota', 'price']);
        $package->delete();

        (new ActivityLogger)->log('activity', 'pt_package.deleted', $package, $old, ['reason' => $reason]);

        return back()->with('status', 'Paket PT dinonaktifkan.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'visit_quota' => ['required', 'integer', 'min:1', 'max:65535'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'price' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
