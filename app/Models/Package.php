<?php

namespace App\Models;

use App\Enums\PackageType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use HasFactory, SoftDeletes;

    public const MIN_MEMBER_DURATION_DAYS = 30;

    protected $fillable = [
        'name',
        'type',
        'trainer_id',
        'duration_days',
        'visit_quota',
        'valid_days',
        'price',
        'is_active',
        'auto_register_member',
    ];

    protected function casts(): array
    {
        return [
            'type' => PackageType::class,
            'price' => 'integer',
            'is_active' => 'boolean',
            'auto_register_member' => 'boolean',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class)->withTrashed();
    }

    public function autoRegistersMember(): bool
    {
        return (bool) $this->auto_register_member;
    }

    public function qualifiesForMembership(): bool
    {
        return $this->type === PackageType::DURATION
            && (int) $this->duration_days >= self::MIN_MEMBER_DURATION_DAYS;
    }

    public function scopeQualifyingGym(Builder $query): Builder
    {
        return $query
            ->where('type', PackageType::DURATION)
            ->where('duration_days', '>=', self::MIN_MEMBER_DURATION_DAYS);
    }
}
