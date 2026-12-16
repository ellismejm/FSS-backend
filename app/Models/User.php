<?php

namespace App\Models;

use Database\Factories\UserFactory;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'division_id', 'is_active', 'deactivated_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_DIVISION_HEAD = 'division_head';

    public const ROLE_PERMANENT = 'permanent';

    public const ROLE_COS = 'cos';

    public const ROLE_JOB_ORDER = 'job_order';

    public const ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_DIVISION_HEAD,
        self::ROLE_PERMANENT,
        self::ROLE_COS,
        self::ROLE_JOB_ORDER,
    ];

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'deactivated_at' => 'immutable_datetime',
            'last_login_at' => 'immutable_datetime',
        ];
    }

    public function division(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function fieldSetups(): HasMany
    {
        return $this->hasMany(FieldSetup::class);
    }

    public function assignedFieldSetups(): HasMany
    {
        return $this->hasMany(FieldSetup::class, 'field_worker_id');
    }

    public function supervisedFieldSetups(): HasMany
    {
        return $this->hasMany(FieldSetup::class, 'field_supervisor_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function canViewSchedules(): bool
    {
        return in_array($this->role, self::ROLES, true);
    }

    public function canManageSchedules(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_PERMANENT, self::ROLE_COS], true);
    }

    public function canManageAllFields(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_PERMANENT, self::ROLE_COS], true);
    }

    public function canCreateFields(): bool
    {
        return $this->canManageAllFields();
    }

    public function canUpdateFieldActivities(): bool
    {
        return in_array($this->role, [
            self::ROLE_DIVISION_HEAD,
            self::ROLE_PERMANENT,
            self::ROLE_COS,
            self::ROLE_JOB_ORDER,
        ], true);
    }

    public function isFieldWorker(): bool
    {
        return $this->role === self::ROLE_JOB_ORDER;
    }

    public function canBeFieldSupervisor(): bool
    {
        return in_array($this->role, [self::ROLE_DIVISION_HEAD, self::ROLE_PERMANENT, self::ROLE_COS], true);
    }
}
