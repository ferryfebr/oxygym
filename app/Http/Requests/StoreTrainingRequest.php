<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrainingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'member_id' => [
                'required',
                'integer',
                Rule::exists('members', 'id')->whereNull('deleted_at'),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_time.date_format' => 'Jam mulai harus menggunakan format 24 jam HH:MM (00:00–23:59).',
            'end_time.date_format' => 'Jam selesai harus menggunakan format 24 jam HH:MM (00:00–23:59).',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }
}
