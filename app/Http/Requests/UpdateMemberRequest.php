<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [Role::OWNER, Role::CASHIER], true);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge(['username' => User::normalizeUsername($this->input('username'))]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
            'joined_at' => ['required', 'date'],
        ];

        if (! $this->user()?->isOwner()) {
            return $rules;
        }

        /** @var Member|null $member */
        $member = $this->route('member');
        $portalUser = $member?->user;

        $rules['username'] = [
            'required',
            'string',
            'max:50',
            'regex:/^[a-z0-9._-]+$/',
            Rule::unique('users', 'username')->ignore($portalUser?->id),
        ];
        $rules['password'] = $portalUser
            ? ['nullable', 'string', Password::min(8)->letters()->numbers()]
            : ['required', 'string', Password::min(8)->letters()->numbers()];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'password.required' => 'Password wajib diisi untuk membuat akun login member.',
            'age.integer' => 'Umur harus berupa angka.',
            'age.min' => 'Umur minimal 1 tahun.',
            'age.max' => 'Umur maksimal 120 tahun.',
        ];
    }
}
