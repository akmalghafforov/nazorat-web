<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'name', 'position', 'phone', 'email', 'password', 'institution_id', 'locale', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_active' => true, 'locale' => 'tg'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'institution_id', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** The user's institution if it still exists and is active; staff of other institutions may only read. */
    public function activeInstitution(): ?Institution
    {
        $institution = $this->institution;

        return $institution?->is_active ? $institution : null;
    }

    /** Institution staff who may write data for their (active) institution. */
    public function canWriteForInstitution(?int $institutionId = null): bool
    {
        $institution = $this->activeInstitution();

        return $institution !== null
            && ($institutionId === null || $institution->id === $institutionId)
            && (bool) $this->primaryRole()?->isInstitutionRole();
    }

    public function primaryRole(): ?Role
    {
        $name = $this->getRoleNames()->first();

        return $name ? Role::tryFrom($name) : null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin->value);
    }

    /** Supervision staff: super admins and inspectors see every institution. */
    public function isSupervisor(): bool
    {
        return $this->hasAnyRole([Role::SuperAdmin->value, Role::Inspector->value]);
    }
}
