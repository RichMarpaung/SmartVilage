<?php

namespace App\Support;

use App\Models\PopulationMonthlyRecap;
use App\Models\PopulationRegisterEvent;
use App\Models\Resident;
use App\Models\TemporaryResidentVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class PopulationAdministrationBookData
{
    public static function supportsVillageWideAccess(User $user): bool
    {
        return ! in_array($user->activeRoleCode(), ['ketua_rt', 'ketua_rw', 'masyarakat'], true);
    }

    public static function residents(User $user, ?int $villageId, string $search = ''): Builder
    {
        $term = '%'.trim($search).'%';

        return app(AdministrationScope::class)->apply($user, Resident::query(), 'residents.village_id')
            ->with(['familyCard', 'village', 'hamlet', 'neighborhoodUnit', 'activeKtpDocument.issuedRegency'])
            ->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')
            ->when($villageId, fn (Builder $query) => $query->where('village_id', $villageId))
            ->when($search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('full_name', 'like', $term)->orWhere('nickname', 'like', $term)
                ->orWhere('nik', 'like', $term)->orWhere('family_card_number', 'like', $term)))
            ->orderBy('family_card_number')->orderByRaw("case when family_relationship = 'HEAD' then 0 else 1 end")->orderBy('full_name');
    }

    public static function mutations(User $user, ?int $villageId, int $year, int $month, string $search = ''): Builder
    {
        $term = '%'.trim($search).'%';

        return app(AdministrationScope::class)->apply($user, PopulationRegisterEvent::query(), 'population_register_events.village_id')
            ->with(['source.reconciliation', 'village', 'hamlet'])
            ->whereIn('event_type', ['ARRIVAL', 'DEPARTURE', 'DEATH'])->where('year', $year)->where('month', $month)
            ->when($villageId, fn (Builder $query) => $query->where('village_id', $villageId))
            ->when($search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)))
            ->orderBy('mutation_sequence');
    }

    public static function visits(User $user, ?int $villageId, int $year, string $status = '', string $search = ''): Builder
    {
        $term = '%'.trim($search).'%';

        return app(AdministrationScope::class)->apply($user, TemporaryResidentVisit::query(), 'temporary_resident_visits.village_id')
            ->with(['village', 'resident', 'visitedResident', 'institution'])->where('year', $year)
            ->when($villageId, fn (Builder $query) => $query->where('village_id', $villageId))
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('full_name', 'like', $term)->orWhere('identity_number', 'like', $term)
                ->orWhere('visited_name', 'like', $term)))
            ->orderBy('sequence');
    }

    public static function recap(User $user, ?int $villageId, int $year, int $month): ?PopulationMonthlyRecap
    {
        return app(AdministrationScope::class)->apply($user, PopulationMonthlyRecap::query(), 'population_monthly_recaps.village_id')
            ->with(['rows.hamlet', 'village'])->when($villageId, fn (Builder $query) => $query->where('village_id', $villageId))
            ->where('year', $year)->where('month', $month)->first();
    }
}
