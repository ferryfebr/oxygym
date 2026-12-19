<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateOwnerAccountRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_email' => ['required', 'email', 'max:150'],
            'current_password' => ['required', 'string'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_email.required' => 'Email sebelumnya wajib diisi.',
            'current_email.email' => 'Format email sebelumnya tidak valid.',
            'current_password.required' => 'Password sebelumnya wajib diisi.',
        ];
    }
}
