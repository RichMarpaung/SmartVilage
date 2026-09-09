<?php

namespace App\Support;

use App\Models\CommunityUnit;
use App\Models\District;
use App\Models\NeighborhoodUnit;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAgenda;
use Illuminate\Database\Eloquent\Builder;

class AgendaScope
{
    /** @return Builder<VillageAgenda> */
    public function visible(User $user): Builder
    {
        $query = VillageAgenda::query();
        if ($user->activeRoleCode() === 'super_admin') {
            return $query;
        }

        if ($user->scope_type === 'regency' && $user->scope_id) {
            $districtIds = District::query()->where('regency_id', $user->scope_id)->select('id');
            $villageIds = Village::query()->whereIn('district_id', clone $districtIds)->select('id');

            return $query->where(fn (Builder $agenda) => $agenda
                ->where('regency_id', $user->scope_id)
                ->orWhereIn('district_id', $districtIds)
                ->orWhereIn('village_id', $villageIds));
        }

        if ($user->scope_type === 'district' && $user->scope_id) {
            $regencyId = District::query()->whereKey($user->scope_id)->value('regency_id');
            $villageIds = Village::query()->where('district_id', $user->scope_id)->select('id');

            return $query->where(fn (Builder $agenda) => $agenda
                ->where('district_id', $user->scope_id)
                ->orWhereIn('village_id', $villageIds)
                ->orWhere(fn (Builder $parent) => $parent->where('regency_id', $regencyId)->where('status', '!=', 'DRAFT')));
        }

        $village = $this->villageFor($user);
        if ($village) {
            return $query->where(fn (Builder $agenda) => $agenda
                ->where('village_id', $village->id)
                ->orWhere(fn (Builder $parent) => $parent->where('district_id', $village->district_id)->where('status', '!=', 'DRAFT'))
                ->orWhere(fn (Builder $parent) => $parent->where('regency_id', $village->district->regency_id)->where('status', '!=', 'DRAFT')));
        }

        return $query->whereRaw('1 = 0');
    }

    public function canManage(User $user, VillageAgenda $agenda): bool
    {
        if ($user->activeRoleCode() === 'super_admin') {
            return true;
        }

        return match ($agenda->ownerLevel()) {
            'DISTRICT' => $user->hasPermission('agenda_desa.manage_district') && $user->scope_type === 'district' && (int) $user->scope_id === (int) $agenda->district_id,
            'REGENCY' => $user->hasPermission('agenda_desa.manage_regency') && $user->scope_type === 'regency' && (int) $user->scope_id === (int) $agenda->regency_id,
            default => $user->hasPermission('agenda_desa.manage') && app(AdministrationScope::class)->allowsVillage($user, (int) $agenda->village_id),
        };
    }

    public function assertCanCreate(User $user, array $payload): void
    {
        $type = $payload['agenda_type'] ?? 'OTHER';
        if ($user->activeRoleCode() === 'super_admin') {
            return;
        }
        if ($type === 'DISTRICT_AGENDA') {
            abort_unless($user->hasPermission('agenda_desa.manage_district') && $user->scope_type === 'district' && (int) $user->scope_id === (int) ($payload['district_id'] ?? 0), 403);

            return;
        }
        if ($type === 'REGENCY_AGENDA') {
            abort_unless($user->hasPermission('agenda_desa.manage_regency') && $user->scope_type === 'regency' && (int) $user->scope_id === (int) ($payload['regency_id'] ?? 0), 403);

            return;
        }
        abort_unless($user->hasPermission('agenda_desa.manage') && app(AdministrationScope::class)->allowsVillage($user, (int) ($payload['village_id'] ?? 0)), 403);
    }

    public function villageFor(User $user): ?Village
    {
        $villageId = match ($user->scope_type) {
            'village' => $user->scope_id,
            'community_unit' => CommunityUnit::query()->find($user->scope_id)?->hamlet?->village_id,
            'neighborhood_unit' => NeighborhoodUnit::query()->find($user->scope_id)?->hamlet?->village_id,
            default => null,
        };

        return $villageId ? Village::query()->with('district')->find($villageId) : null;
    }
}
