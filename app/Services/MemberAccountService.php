<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberAccountService
{
    public function createForMember(Member $member, string $username, string $password): User
    {
        return DB::transaction(function () use ($member, $username, $password) {
            $user = User::create([
                'name' => $member->name,
                'username' => User::normalizeUsername($username),
                'email' => $this->placeholderEmail($member),
                'password' => $password,
                'role' => Role::MEMBER,
                'is_active' => true,
                'is_hidden' => false,
                'must_change_password' => false,
            ]);

            $member->update(['user_id' => $user->id]);

            return $user;
        });
    }

    public function updateForMember(Member $member, User $user, ?string $username, ?string $password): bool
    {
        $changed = false;
        $normalizedUsername = User::normalizeUsername($username);

        if ($normalizedUsername !== null && $normalizedUsername !== $user->username) {
            $user->username = $normalizedUsername;
            $changed = true;
        }

        if ($password !== null && $password !== '') {
            $user->password = $password;
            $changed = true;
        }

        if ($user->name !== $member->name) {
            $user->name = $member->name;
        }

        $user->save();

        return $changed;
    }

    private function placeholderEmail(Member $member): string
    {
        return 'member-'.$member->id.'-'.Str::lower(Str::random(10)).'@members.oxygym.local';
    }
}
