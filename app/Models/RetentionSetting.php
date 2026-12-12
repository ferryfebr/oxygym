<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetentionSetting extends Model
{
    protected $fillable = [
        'category',
        'mode',
        'limit_value',
        'is_active',
        'last_run_at',
        'last_result',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
        ];
    }
}
