<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'package_id',
        'transaction_id',
        'start_date',
        'end_date',
        'visits_remaining',
        'frozen_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'frozen_at' => 'date',
            'visits_remaining' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function ptSessions(): HasMany
    {
        return $this->hasMany(PtSession::class);
    }

    public function isValid(): bool
    {
        return $this->status === MembershipStatus::ACTIVE
            && $this->start_date->lte(today())
            && $this->end_date->gte(today())
            && ($this->visits_remaining === null || $this->visits_remaining > 0);
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query
            ->where('status', MembershipStatus::ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->where(fn (Builder $query) => $query
                ->whereNull('visits_remaining')
                ->orWhere('visits_remaining', '>', 0));
    }

    public function isDuration(): bool
    {
        return $this->package?->type === PackageType::DURATION;
    }
}
