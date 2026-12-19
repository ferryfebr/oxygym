<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOwnerRequest;
use App\Http\Requests\UpdateOwnerRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $owners = User::query()
            ->where('role', Role::OWNER)
            ->orderBy('name')
            ->paginate(15);

        return view('admin.owners.index', compact('owners'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.owners.form', [
            'user' => new User,
        ]);
    }

    public function store(StoreOwnerRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => Role::OWNER,
            'is_active' => $request->boolean('is_active', true),
            'is_hidden' => false,
            'must_change_password' => true,
        ]);

        (new ActivityLogger)->log('activity', 'user.created', $user, null, $user->only([
            'name', 'email', 'role', 'is_active',
        ]));

        return redirect()->route('admin.owners.index')->with('status', 'Akun owner berhasil dibuat.');
    }

    public function edit(int $user): View
    {
        $subject = $this->findOwner($user);
        $this->authorize('update', $subject);

        return view('admin.owners.form', [
            'user' => $subject,
        ]);
    }

    public function update(UpdateOwnerRequest $request, int $user): RedirectResponse
    {
        $subject = $this->findOwner($user);
        $this->authorize('update', $subject);

        $data = $request->validated();
        $old = $subject->only(['name', 'email', 'role', 'is_active']);

        $subject->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => Role::OWNER,
            'is_active' => $request->boolean('is_active'),
            'is_hidden' => false,
        ]);

        if (! empty($data['password'])) {
            $subject->password = $data['password'];
            $subject->must_change_password = true;
        }

        $subject->save();

        (new ActivityLogger)->log('activity', 'user.updated', $subject, $old, $subject->only([
            'name', 'email', 'role', 'is_active',
        ]));

        return redirect()->route('admin.owners.index')->with('status', 'Akun owner berhasil diperbarui.');
    }

    public function toggleActive(int $user): RedirectResponse
    {
        $subject = $this->findOwner($user);
        $this->authorize('update', $subject);

        $subject->update(['is_active' => ! $subject->is_active]);

        (new ActivityLogger)->log('activity', 'user.status_changed', $subject, null, [
            'is_active' => $subject->is_active,
        ]);

        return back()->with('status', 'Status akun owner diperbarui.');
    }

    public function destroy(Request $request, int $user): RedirectResponse
    {
        $subject = $this->findOwner($user);
        $this->authorize('delete', $subject);

        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ])['reason'];

        $subject->delete();

        (new ActivityLogger)->log('activity', 'user.deleted', $subject, $subject->only([
            'name', 'email', 'role',
        ]), ['reason' => $reason]);

        return redirect()->route('admin.owners.index')->with('status', 'Akun owner dihapus.');
    }

    private function findOwner(int $id): User
    {
        return User::query()
            ->where('role', Role::OWNER)
            ->findOrFail($id);
    }
}
