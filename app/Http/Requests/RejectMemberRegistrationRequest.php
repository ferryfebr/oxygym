<?php

namespace App\Http\Requests;

use App\Models\MemberRegistration;
use Illuminate\Foundation\Http\FormRequest;

class RejectMemberRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration instanceof MemberRegistration
            && $this->user()?->can('review', $registration) === true;
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ];
    }
}
