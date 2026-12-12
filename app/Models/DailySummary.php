<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailySummary extends Model
{
    protected $fillable = [
        'date',
        'total_revenue',
        'transaction_count',
        'void_count',
        'visit_count',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_revenue' => 'integer',
        ];
    }
}
