<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(Role::class), $this->roleRule()],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function roleRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            /** @var User $actor */
            $actor = $this->user();

            if ($actor->isOwner() && ! in_array($value, ['cashier', 'trainer', 'member'], true)) {
                $fail('Owner hanya boleh membuat akun kasir, PT, atau member.');
            }

            if (! $actor->isSuperAdmin() && $value === 'super_admin') {
                $fail('Hanya super admin yang boleh membuat akun super admin.');
            }
        };
    }
}
