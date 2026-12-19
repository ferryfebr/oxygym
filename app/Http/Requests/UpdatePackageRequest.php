<?php

namespace App\Http\Requests;

use App\Enums\PackageType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    public function rules(): array
    {
        $type = $this->string('type')->toString();

        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(PackageType::class)],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:65535', Rule::requiredIf($type === 'duration')],
            'visit_quota' => ['nullable', 'integer', 'min:1', 'max:65535', Rule::requiredIf(in_array($type, ['visit_pack', 'pt_session'], true))],
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:65535', Rule::requiredIf(in_array($type, ['visit_pack', 'pt_session'], true))],
            'price' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'auto_register_member' => ['nullable', 'boolean'],
        ];
    }
}
