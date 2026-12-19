<?php

namespace App\Http\Controllers\Manage;

use App\Enums\PackageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePackageRequest;
use App\Http\Requests\UpdatePackageRequest;
use App\Models\Package;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Package::class);

        return view('manage.packages.index', [
            'packages' => Package::where('type', '!=', PackageType::PT_SESSION)
                ->orderBy('type')
                ->orderBy('price')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Package::class);

        return view('manage.packages.form', [
            'package' => new Package(['is_active' => true, 'auto_register_member' => false]),
        ]);
    }

    public function store(StorePackageRequest $request): RedirectResponse
    {
        $package = Package::create($this->payload($request));

        (new ActivityLogger)->log('activity', 'package.created', $package, null, $package->only([
            'name', 'type', 'price', 'is_active', 'auto_register_member',
        ]));

        return redirect()->route('manage.packages.index')->with('status', 'Paket berhasil dibuat.');
    }

    public function edit(Package $package): View
    {
        $this->authorize('update', $package);
        abort_if($package->type === PackageType::PT_SESSION, 404);

        return view('manage.packages.form', ['package' => $package]);
    }

    public function update(UpdatePackageRequest $request, Package $package): RedirectResponse
    {
        $this->authorize('update', $package);
        abort_if($package->type === PackageType::PT_SESSION, 404);

        $old = $package->only(['name', 'type', 'duration_days', 'visit_quota', 'valid_days', 'price', 'is_active', 'auto_register_member']);
        $package->update($this->payload($request));

        (new ActivityLogger)->log('activity', 'package.updated', $package, $old, $package->only([
            'name', 'type', 'duration_days', 'visit_quota', 'valid_days', 'price', 'is_active', 'auto_register_member',
        ]));

        return redirect()->route('manage.packages.index')->with('status', 'Paket diperbarui.');
    }

    public function destroy(Request $request, Package $package): RedirectResponse
    {
        $this->authorize('delete', $package);
        abort_if($package->type === PackageType::PT_SESSION, 404);

        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        $package->delete();

        (new ActivityLogger)->log('activity', 'package.deleted', $package, $package->only([
            'name', 'type', 'price',
        ]), ['reason' => $reason]);

        return redirect()->route('manage.packages.index')->with('status', 'Paket dinonaktifkan.');
    }

    private function payload(Request $request): array
    {
        $data = $request->validated();
        $type = PackageType::from($data['type']);

        return [
            'name' => $data['name'],
            'type' => $type,
            'duration_days' => $type === PackageType::DURATION ? $data['duration_days'] : null,
            'visit_quota' => match ($type) {
                PackageType::VISIT_PACK, PackageType::PT_SESSION => $data['visit_quota'],
                PackageType::SINGLE_VISIT => 1,
                default => null,
            },
            'valid_days' => in_array($type, [PackageType::VISIT_PACK, PackageType::PT_SESSION], true)
                ? $data['valid_days']
                : null,
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
            'auto_register_member' => $request->boolean('auto_register_member'),
        ];
    }
}
