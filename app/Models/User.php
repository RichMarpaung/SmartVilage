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
    'institution_id',
    'institution_division_id',
    'name',
    'email',
    'email_verified_at',
    'phone',
    'username',
    'password',
    'must_change_password',
    'password_changed_at',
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

    private ?string $activeRoleOverride = null;

    private ?array $cachedRoleCodes = null;

    private array $cachedRolePermissions = [];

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
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(InstitutionDivision::class, 'institution_division_id');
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
        if (! $this->is_active) {
            return false;
        }

        $activeRoleCode = $this->activeRoleCode();

        if (! $activeRoleCode) {
            return false;
        }

        if ($activeRoleCode === 'super_admin') {
            return true;
        }

        if (! isset($this->cachedRolePermissions[$activeRoleCode])) {
            $this->cachedRolePermissions[$activeRoleCode] = \Illuminate\Support\Facades\DB::table('permissions')
                ->join('permission_role', 'permissions.id', '=', 'permission_role.permission_id')
                ->join('roles', 'permission_role.role_id', '=', 'roles.id')
                ->join('role_user', 'roles.id', '=', 'role_user.role_id')
                ->where('role_user.user_id', $this->id)
                ->where('roles.code', $activeRoleCode)
                ->pluck('permissions.code')
                ->flip()
                ->all();
        }

        return isset($this->cachedRolePermissions[$activeRoleCode][$permissionCode]);
    }

    public function activeRoleCode(): ?string
    {
        if ($this->activeRoleOverride !== null && $this->hasRole($this->activeRoleOverride)) {
            return $this->activeRoleOverride;
        }

        $sessionRoleCode = app()->bound('session')
            ? session()->get('smart_village_role_code')
            : null;

        if (is_string($sessionRoleCode) && $sessionRoleCode !== '' && $this->hasRole($sessionRoleCode)) {
            return $sessionRoleCode;
        }

        if ($this->cachedRoleCodes === null) {
            $this->cachedRoleCodes = $this->roles()->pluck('code')->all();
        }

        return count($this->cachedRoleCodes) === 1 ? $this->cachedRoleCodes[0] : null;
    }

    public function activeRoleName(): string
    {
        $code = $this->activeRoleCode();
        if ($code && ($role = $this->roles->firstWhere('code', $code))) {
            return $role->name;
        }

        return $this->roles->first()?->name ?? 'Pengguna';
    }

    public function useActiveRole(string $roleCode): static
    {
        $this->activeRoleOverride = $roleCode;
        $this->cachedRoleCodes = null;

        return $this;
    }

    public function hasActiveRole(string $roleCode): bool
    {
        return $this->activeRoleCode() === $roleCode;
    }

    public function hasRole(string $roleCode): bool
    {
        if ($this->cachedRoleCodes === null) {
            $this->cachedRoleCodes = $this->roles()->pluck('code')->all();
        }

        return in_array($roleCode, $this->cachedRoleCodes, true);
    }

    public function flushPermissionCache(): static
    {
        $this->cachedRoleCodes = null;
        $this->cachedRolePermissions = [];

        return $this;
    }

    public function isCitizen(): bool
    {
        return $this->hasActiveRole('masyarakat');
    }

    public function displayName(): string
    {
        if ($this->resident_id) {
            if ($this->relationLoaded('resident')) {
                if (! empty($this->resident?->full_name)) {
                    return $this->resident->full_name;
                }
            } elseif ($resident = $this->resident) {
                if (! empty($resident->full_name)) {
                    return $resident->full_name;
                }
            }
        }

        return $this->name ?: ($this->username ?: 'Pengguna');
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
