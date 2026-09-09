<?php

namespace App\Support;

use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PopulationScope
{
    public function __construct(private readonly AdministrationScope $scope) {}

    public function allowsVillage(User $user, ?int $villageId): bool
    {
        return $villageId !== null && $this->scope->allowsVillage($user, $villageId);
    }

    public function applyResidents(User $user, Builder $query): Builder
    {
        if ($user->isCitizen()) {
            $resident = $user->resident;

            return $query->where(function (Builder $query) use ($resident): void {
                $query->when($resident?->family_card_id, fn (Builder $query) => $query->where('family_card_id', $resident->family_card_id))
                    ->when(! $resident?->family_card_id && $resident?->family_card_number, fn (Builder $query) => $query->where('family_card_number', $resident->family_card_number))
                    ->when(! $resident?->family_card_id && ! $resident?->family_card_number, fn (Builder $query) => $query->whereRaw('1 = 0'));
            });
        }

        $this->scope->apply($user, $query, $query->qualifyColumn('village_id'));

        return match ($user->activeRoleCode()) {
            'ketua_rt' => $query->where($query->qualifyColumn('neighborhood_unit_id'), $user->scope_id),
            'ketua_rw' => $query->whereHas('neighborhoodUnit', fn (Builder $unit) => $unit->where('community_unit_id', $user->scope_id)),
            'kepala_dusun' => $query->where($query->qualifyColumn('hamlet_id'), $user->scope_id),
            default => $query,
        };
    }

    public function applyFamilyCards(User $user, Builder $query): Builder
    {
        if ($user->isCitizen()) {
            $resident = $user->resident;

            return $query->when($resident?->family_card_id, fn (Builder $query) => $query->whereKey($resident->family_card_id))
                ->when(! $resident?->family_card_id && $resident?->family_card_number, fn (Builder $query) => $query->where('number', $resident->family_card_number))
                ->when(! $resident?->family_card_id && ! $resident?->family_card_number, fn (Builder $query) => $query->whereRaw('1 = 0'));
        }

        $this->scope->apply($user, $query, $query->qualifyColumn('village_id'));

        return match ($user->activeRoleCode()) {
            'ketua_rt' => $query->where($query->qualifyColumn('neighborhood_unit_id'), $user->scope_id),
            'ketua_rw' => $query->whereHas('neighborhoodUnit', fn (Builder $unit) => $unit->where('community_unit_id', $user->scope_id)),
            'kepala_dusun' => $query->where($query->qualifyColumn('hamlet_id'), $user->scope_id),
            default => $query,
        };
    }

    public function allowsResident(User $user, Resident $resident): bool
    {
        if ($user->isCitizen()) {
            $ownResident = $user->resident;

            return $ownResident !== null
                && (($ownResident->family_card_id && $ownResident->family_card_id === $resident->family_card_id)
                    || ($ownResident->family_card_number && $ownResident->family_card_number === $resident->family_card_number));
        }

        if (! $this->allowsVillage($user, $resident->village_id)) {
            return false;
        }

        return match ($user->activeRoleCode()) {
            'ketua_rt' => $user->scope_type === 'neighborhood_unit'
                && (int) $resident->neighborhood_unit_id === (int) $user->scope_id,
            'ketua_rw' => $user->scope_type === 'community_unit'
                && $resident->neighborhood_unit_id !== null
                && $resident->neighborhoodUnit()->where('community_unit_id', $user->scope_id)->exists(),
            'kepala_dusun' => $user->scope_type === 'hamlet'
                && (int) $resident->hamlet_id === (int) $user->scope_id,
            default => true,
        };
    }

    public function allowsFamilyCard(User $user, FamilyCard $card): bool
    {
        if ($user->isCitizen()) {
            $ownResident = $user->resident;

            return $ownResident !== null
                && (($ownResident->family_card_id && $ownResident->family_card_id === $card->id)
                    || ($ownResident->family_card_number && $ownResident->family_card_number === $card->number));
        }

        if (! $this->allowsVillage($user, $card->village_id)) {
            return false;
        }

        return match ($user->activeRoleCode()) {
            'ketua_rt' => $user->scope_type === 'neighborhood_unit'
                && (int) $card->neighborhood_unit_id === (int) $user->scope_id,
            'ketua_rw' => $user->scope_type === 'community_unit'
                && $card->neighborhood_unit_id !== null
                && $card->neighborhoodUnit()->where('community_unit_id', $user->scope_id)->exists(),
            'kepala_dusun' => $user->scope_type === 'hamlet'
                && (int) $card->hamlet_id === (int) $user->scope_id,
            default => true,
        };
    }
}
