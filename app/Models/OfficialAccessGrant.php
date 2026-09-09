<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['village_official_assignment_id', 'user_id', 'role_id', 'scope_type', 'scope_id', 'role_attached_by_grant', 'granted_at', 'granted_by', 'revoked_at', 'revoked_by'])]
class OfficialAccessGrant extends Model
{
    protected function casts(): array
    {
        return ['role_attached_by_grant' => 'boolean', 'granted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(VillageOfficialAssignment::class, 'village_official_assignment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
