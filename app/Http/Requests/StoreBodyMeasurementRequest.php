<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBodyMeasurementRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'measured_at' => ['required', 'date', 'before_or_equal:today'],
            'weight_kg' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'body_fat_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'waist_cm' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
