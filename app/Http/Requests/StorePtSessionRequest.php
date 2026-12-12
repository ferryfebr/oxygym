<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePtSessionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'trainer_id' => ['nullable', 'integer', Rule::exists('trainers', 'id')],
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
