<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'name',
        'value',
    ];

    public static function getValue(string $name, ?string $default = null): ?string
    {
        $value = static::query()->where('name', $name)->value('value');

        return $value !== null && $value !== '' ? (string) $value : $default;
    }

    public static function setValue(string $name, ?string $value): void
    {
        static::query()->updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
