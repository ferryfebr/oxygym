<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'member_code',
        'name',
        'phone',
        'birth_date',
        'photo_path',
        'note',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'joined_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function ptSessions(): HasMany
    {
        return $this->hasMany(PtSession::class);
    }

    public function workoutPrograms(): HasMany
    {
        return $this->hasMany(WorkoutProgram::class);
    }

    public function bodyMeasurements(): HasMany
    {
        return $this->hasMany(BodyMeasurement::class)->orderBy('measured_at');
    }

    public function trainers(): BelongsToMany
    {
        return $this->belongsToMany(Trainer::class, 'member_trainer')
            ->withPivot(['id', 'started_at', 'ended_at']);
    }

    public function activeTrainers(): BelongsToMany
    {
        return $this->trainers()->whereNull('member_trainer.ended_at');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', $term.'%')
                ->orWhere('phone', 'like', $term.'%')
                ->orWhere('member_code', 'like', $term.'%');
        });
    }

    public static function nextMemberCode(): string
    {
        $lastId = static::withTrashed()->max('id') ?? 0;

        return 'OXY-'.str_pad((string) ($lastId + 1), 5, '0', STR_PAD_LEFT);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('memberships', fn (Builder $query) => self::applyValidMembership($query));
    }

    public function scopeExpiring(Builder $query): Builder
    {
        return $query->whereHas('memberships', function (Builder $query) {
            self::applyValidMembership($query)
                ->where('end_date', '<=', today()->addDays(7)->toDateString())
                ->whereHas('package', fn (Builder $query) => $query->where('type', PackageType::DURATION));
        });
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query
            ->whereDoesntHave('memberships', fn (Builder $query) => self::applyValidMembership($query))
            ->whereHas('memberships');
    }

    public function scopeFrozen(Builder $query): Builder
    {
        return $query->whereHas('memberships', fn (Builder $query) => $query
            ->where('status', MembershipStatus::FROZEN)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today()));
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->whereDoesntHave('memberships');
    }

    public function activeMembership(): ?Membership
    {
        return $this->memberships()
            ->where('status', MembershipStatus::ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->where(fn (Builder $query) => $query
                ->whereNull('visits_remaining')
                ->orWhere('visits_remaining', '>', 0))
            ->orderByRaw('visits_remaining IS NULL DESC')
            ->orderBy('end_date')
            ->first();
    }

    public function frozenMembership(): ?Membership
    {
        return $this->memberships()
            ->where('status', MembershipStatus::FROZEN)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->latest('frozen_at')
            ->first();
    }

    public function getMembershipStatusAttribute(): string
    {
        $membership = $this->activeMembership();

        if ($membership) {
            if ($membership->package?->type === PackageType::DURATION
                && $membership->end_date->lte(today()->addDays(7))) {
                return 'expiring';
            }

            return 'active';
        }

        if ($this->frozenMembership()) {
            return 'frozen';
        }

        return $this->memberships()->exists() ? 'expired' : 'inactive';
    }

    private static function applyValidMembership(Builder $query): Builder
    {
        return $query
            ->where('status', MembershipStatus::ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->where(fn (Builder $query) => $query
                ->whereNull('visits_remaining')
                ->orWhere('visits_remaining', '>', 0));
    }
}
