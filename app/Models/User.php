<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasUid;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'resident_id',
    'name',
    'email',
    'phone',
    'username',
    'password',
    'scope_type',
    'scope_id',
    'avatar_path',
    'is_active',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUid, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function masyarakat(): BelongsTo
    {
        return $this->belongsTo(Masyarakat::class, 'resident_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasPermission(string $permissionCode): bool
    {
        $activeRoleCode = $this->activeRoleCode();

        if (! $activeRoleCode) {
            return false;
        }

        return $this->roles()
            ->where('roles.code', $activeRoleCode)
            ->whereHas('permissions', fn ($query) => $query->where('code', $permissionCode))
            ->exists();
    }

    public function activeRoleCode(): ?string
    {
        $sessionRoleCode = app()->bound('session')
            ? session()->get('smart_village_role_code')
            : null;

        if (is_string($sessionRoleCode) && $sessionRoleCode !== '' && $this->hasRole($sessionRoleCode)) {
            return $sessionRoleCode;
        }

        $roleCodes = $this->roles()->limit(2)->pluck('code');

        return $roleCodes->count() === 1 ? $roleCodes->first() : null;
    }

    public function hasActiveRole(string $roleCode): bool
    {
        return $this->activeRoleCode() === $roleCode;
    }

    public function hasRole(string $roleCode): bool
    {
        return $this->roles()->where('code', $roleCode)->exists();
    }

    public function isCitizen(): bool
    {
        return $this->hasActiveRole('masyarakat');
    }

    public function loginAudits(): HasMany
    {
        return $this->hasMany(LoginAudit::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(UserActivityLog::class, 'actor_id');
    }
}
