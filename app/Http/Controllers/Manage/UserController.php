<?php

namespace App\Http\Controllers\Manage;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->visibleTo(request()->user())
            ->whereIn('role', [Role::OWNER, Role::CASHIER])
            ->orderBy('name')
            ->paginate(15);

        return view('manage.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('manage.users.form', [
            'user' => new User,
            'roles' => $this->assignableRoles(request()->user()),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = Role::from($data['role']);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $role,
            'is_active' => $request->boolean('is_active', true),
            'is_hidden' => false,
            'must_change_password' => true,
        ]);

        (new ActivityLogger)->log('activity', 'user.created', $user, null, $user->only([
            'name', 'email', 'role', 'is_active',
        ]));

        return redirect()->route('manage.users.index')->with('status', 'Akun berhasil dibuat.');
    }

    public function edit(int $user): View
    {
        $subject = $this->findVisible($user);
        $this->authorize('update', $subject);

        return view('manage.users.form', [
            'user' => $subject,
            'roles' => $this->assignableRoles(request()->user()),
        ]);
    }

    public function update(UpdateUserRequest $request, int $user): RedirectResponse
    {
        $subject = $this->findVisible($user);
        $this->authorize('update', $subject);

        $data = $request->validated();
        $old = $subject->only(['name', 'email', 'role', 'is_active']);

        $subject->fill([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => Role::from($data['role']),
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

        return redirect()->route('manage.users.index')->with('status', 'Akun berhasil diperbarui.');
    }

    public function toggleActive(int $user): RedirectResponse
    {
        $subject = $this->findVisible($user);
        $this->authorize('update', $subject);

        $subject->update(['is_active' => ! $subject->is_active]);

        (new ActivityLogger)->log('activity', 'user.status_changed', $subject, null, [
            'is_active' => $subject->is_active,
        ]);

        return back()->with('status', 'Status akun diperbarui.');
    }

    public function destroy(Request $request, int $user): RedirectResponse
    {
        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ])['reason'];

        $subject = $this->findVisible($user);
        $this->authorize('delete', $subject);

        $subject->delete();

        (new ActivityLogger)->log('activity', 'user.deleted', $subject, $subject->only([
            'name', 'email', 'role',
        ]), ['reason' => $reason]);

        return redirect()->route('manage.users.index')->with('status', 'Akun dihapus.');
    }

    private function findVisible(int $id): User
    {
        return User::query()
            ->visibleTo(request()->user())
            ->whereIn('role', [Role::OWNER, Role::CASHIER])
            ->findOrFail($id);
    }

    private function assignableRoles(User $actor): array
    {
        return [Role::CASHIER];
    }
}
