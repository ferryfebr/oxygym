<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReminderTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    public function rules(): array
    {
        return [
            'whatsapp_reminder_template' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'whatsapp_reminder_template.required' => 'Template pesan WhatsApp wajib diisi.',
            'whatsapp_reminder_template.max' => 'Template pesan WhatsApp maksimal 1000 karakter.',
        ];
    }
}
