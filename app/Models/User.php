<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'is_hidden',
        'must_change_password',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_hidden' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->isSuperAdmin()) {
            $query->where('role', Role::OWNER);
        } elseif ($actor->role === Role::OWNER) {
            $query->where('is_hidden', false);
        }

        return $query;
    }

    public static function normalizeUsername(?string $value): ?string
    {
        return $value === null ? null : Str::lower(trim($value));
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SUPER_ADMIN;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::OWNER;
    }

    public function isTrainer(): bool
    {
        return $this->role === Role::TRAINER;
    }

    public function isMember(): bool
    {
        return $this->role === Role::MEMBER;
    }

    public function isManagement(): bool
    {
        return $this->role->isManagement();
    }

    public function canListAllUsers(): bool
    {
        return in_array($this->role, [Role::SUPER_ADMIN, Role::OWNER], true);
    }
}
