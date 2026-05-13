<?php

namespace App\Models;

use App\Scopes\LatestFirstScope;
use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasUuid, OrderByLatest;

    /**
     * The primary key type.
     */
    protected $keyType = 'string';

    /**
     * Disable auto-incrementing.
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'deleted_at'        => 'datetime',
        ];
    }

    /**
     * Role constants.
     */
    const ROLE_ADMIN       = 'admin';
    const ROLE_ACCOUNTING  = 'accounting';
    const ROLE_MANAGER     = 'manager';
    const ROLE_USER        = 'user';

    const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_ACCOUNTING,
        self::ROLE_MANAGER,
        self::ROLE_USER,
    ];

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isAccounting(): bool
    {
        return $this->role === self::ROLE_ACCOUNTING;
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function hasAnyRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public static function withoutLatestOrder(): \Illuminate\Database\Eloquent\Builder
    {
        return static::withoutGlobalScope(LatestFirstScope::class);
    }
}