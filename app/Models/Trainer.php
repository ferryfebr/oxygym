<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trainer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'bio',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(MemberTrainer::class);
    }

    public function activeMembers()
    {
        return $this->members()->whereNull('ended_at')->with('member');
    }

    public function manages(Member $member): bool
    {
        return $this->members()->whereNull('ended_at')->where('member_id', $member->id)->exists();
    }

    public function ptSessions(): HasMany
    {
        return $this->hasMany(PtSession::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(WorkoutProgram::class);
    }

    public function ptPackages(): HasMany
    {
        return $this->hasMany(Package::class);
    }
}
