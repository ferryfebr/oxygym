<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePtScheduleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'trainer_id' => [
                'nullable',
                'integer',
                Rule::exists('trainers', 'id')->whereNull('deleted_at')->where('is_active', true),
            ],
            'member_id' => [
                'required',
                'integer',
                Rule::exists('members', 'id')->whereNull('deleted_at'),
            ],
            'starts_at' => ['required', 'date', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'interval_days' => ['required', 'integer', 'min:1', 'max:30'],
            'count' => ['required', 'integer', 'min:1', 'max:52'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
