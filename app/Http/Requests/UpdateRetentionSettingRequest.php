<?php

namespace App\Http\Requests;

use App\Models\RetentionSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRetentionSettingRequest extends FormRequest
{
    public function rules(): array
    {
        /** @var RetentionSetting|null $setting */
        $setting = $this->route('retentionSetting');
        $modes = $setting?->category === 'transactions' ? ['months'] : ['rows', 'days'];

        return [
            'mode' => ['required', Rule::in($modes)],
            'limit_value' => ['required', 'integer', 'min:1', 'max:100000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
