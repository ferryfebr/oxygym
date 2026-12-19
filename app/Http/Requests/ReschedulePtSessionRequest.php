<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReschedulePtSessionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }
}
