<?php

namespace App\Support;

use App\Models\User;
use App\Models\VillageOfficialAssignment;
use Illuminate\Database\Eloquent\Builder;

final class VillageOfficerIdentity
{
    public function __construct(public readonly string $official_name) {}

    private static function accounts(int $villageId, string $roleCode)
    {
        return User::query()
            ->where('scope_type', 'village')
            ->where('scope_id', $villageId)
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->where('code', $roleCode))
            ->limit(2)
            ->get();
    }

    public static function forRole(int $villageId, string $roleCode): ?self
    {
        $accounts = self::accounts($villageId, $roleCode);
        if ($accounts->count() > 1) {
            return null;
        }
        if ($accounts->count() === 1) {
            return new self($accounts->first()->name);
        }

        $official = VillageOfficialAssignment::query()
            ->where('village_id', $villageId)
            ->where('status', 'ACTIVE')
            ->whereHas('position', fn (Builder $query) => $query->where('code', $roleCode))
            ->first();

        return $official ? new self($official->official_name) : null;
    }
}
