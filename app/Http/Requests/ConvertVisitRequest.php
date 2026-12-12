<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertVisitRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'member_id' => ['nullable', 'integer', Rule::exists('members', 'id')],
            'name' => ['required_without:member_id', 'nullable', 'string', 'max:100'],
            'phone' => ['required_without:member_id', 'nullable', 'string', 'max:20'],
        ];
    }
}
