<?php

namespace App\Livewire;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\MovementRegistration;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Component;

class PopulationStatistics extends Component
{
    public string $referenceDate = '';

    public string $periodStart = '';

    public string $periodEnd = '';

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('population.view'), 403);
        $this->referenceDate = today()->format('Y-m-d');
        $this->periodStart = today()->startOfYear()->format('Y-m-d');
        $this->periodEnd = today()->format('Y-m-d');
    }

    public function updatedReferenceDate(): void
    {
        $this->validateOnly('referenceDate', $this->rules());
    }

    public function updatedPeriodStart(): void
    {
        $this->validateOnly('periodStart', $this->rules());
    }

    public function updatedPeriodEnd(): void
    {
        $this->validateOnly('periodEnd', $this->rules());
    }

    public function render(): View
    {
        $this->validate($this->rules());

        return view('livewire.population-statistics', [
            'summary' => $this->summary(),
            'ageGroups' => $this->ageGroups(),
            'events' => $this->eventSummary(),
            'special' => $this->specialSummary(),
            'hamletRows' => $this->hamletBreakdown(),
            'neighborhoodRows' => $this->neighborhoodBreakdown(),
        ]);
    }

    private function rules(): array
    {
        return [
            'referenceDate' => ['required', 'date', 'before_or_equal:today'],
            'periodStart' => ['required', 'date', 'before_or_equal:periodEnd'],
            'periodEnd' => ['required', 'date', 'after_or_equal:periodStart', 'before_or_equal:today'],
        ];
    }

    private function summary(): array
    {
        $residents = $this->activeResidents();
        $cards = $this->activeFamilyCards();

        return [
            'residents' => (clone $residents)->count(),
            'familyCards' => (clone $cards)->count(),
            'male' => (clone $residents)->where('gender', 'MALE')->count(),
            'female' => (clone $residents)->where('gender', 'FEMALE')->count(),
            'permanent' => (clone $residents)->where('resident_status', 'PERMANENT')->count(),
            'temporary' => (clone $residents)->where('resident_status', 'TEMPORARY')->count(),
        ];
    }

    private function ageGroups(): array
    {
        $date = Carbon::parse($this->referenceDate);
        $residents = $this->activeResidents();

        return [
            ['label' => '0–5 tahun', 'count' => (clone $residents)->whereDate('birth_date', '>', $date->copy()->subYears(6))->count()],
            ['label' => '6–17 tahun', 'count' => (clone $residents)->whereDate('birth_date', '<=', $date->copy()->subYears(6))->whereDate('birth_date', '>', $date->copy()->subYears(18))->count()],
            ['label' => '18–59 tahun', 'count' => (clone $residents)->whereDate('birth_date', '<=', $date->copy()->subYears(18))->whereDate('birth_date', '>', $date->copy()->subYears(config('population.elderly_minimum_age')))->count()],
            ['label' => config('population.elderly_minimum_age').'+ tahun', 'count' => (clone $residents)->whereDate('birth_date', '<=', $date->copy()->subYears(config('population.elderly_minimum_age')))->count()],
        ];
    }

    private function eventSummary(): array
    {
        $villageIds = $this->scopedVillages()->select('villages.id');
        $births = BirthRegistration::query()->where('status', 'APPROVED')->whereBetween('birth_date', [$this->periodStart, $this->periodEnd])->whereHas('familyCard', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds));
        $deaths = DeathRegistration::query()->where('status', 'APPROVED')->whereBetween('death_date', [$this->periodStart, $this->periodEnd])->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds));
        $movements = MovementRegistration::query()->where('status', 'APPROVED')->whereBetween('movement_date', [$this->periodStart, $this->periodEnd])->where(function (Builder $query) use ($villageIds): void {
            $query->where(fn (Builder $query) => $query->where('movement_type', 'ARRIVAL')->whereIn('destination_village_id', clone $villageIds))
                ->orWhere(fn (Builder $query) => $query->where('movement_type', 'DEPARTURE')->whereIn('origin_village_id', clone $villageIds));
        });

        return [
            'births' => $births->count(),
            'deaths' => $deaths->count(),
            'arrivals' => (clone $movements)->where('movement_type', 'ARRIVAL')->count(),
            'departures' => (clone $movements)->where('movement_type', 'DEPARTURE')->count(),
        ];
    }

    private function specialSummary(): array
    {
        $records = $this->activeSpecialRecords();
        $reference = Carbon::parse($this->referenceDate);

        return [
            'povertyFamilies' => (clone $records)->where('category', 'POVERTY')->distinct()->count('family_card_id'),
            'disabledResidents' => (clone $records)->where('category', 'DISABILITY')->distinct()->count('resident_id'),
            'elderlyResidents' => $this->activeResidents()->whereDate('birth_date', '<=', $reference->copy()->subYears(config('population.elderly_minimum_age')))->count(),
            'elderlyProfiles' => (clone $records)->where('category', 'ELDERLY')->distinct()->count('resident_id'),
        ];
    }

    private function hamletBreakdown(): array
    {
        $villageIds = $this->scopedVillages()->select('villages.id');

        return Hamlet::query()
            ->whereIn('village_id', clone $villageIds)
            ->with('village')
            ->withCount([
                'residents as residents_count' => fn (Builder $query) => $this->activeResidentConstraints($query),
                'residents as male_count' => fn (Builder $query) => $this->activeResidentConstraints($query)->where('gender', 'MALE'),
                'residents as female_count' => fn (Builder $query) => $this->activeResidentConstraints($query)->where('gender', 'FEMALE'),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (Hamlet $hamlet) => [
                'label' => $hamlet->name,
                'village' => $hamlet->village?->name,
                'residents' => $hamlet->residents_count,
                'male' => $hamlet->male_count,
                'female' => $hamlet->female_count,
                'family_cards' => FamilyCard::query()->where('status', 'ACTIVE')->where('hamlet_id', $hamlet->id)->count(),
            ])->all();
    }

    private function neighborhoodBreakdown(): array
    {
        $villageIds = $this->scopedVillages()->select('villages.id');

        return NeighborhoodUnit::query()
            ->whereHas('hamlet', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds))
            ->with('hamlet')
            ->withCount(['residents as residents_count' => fn (Builder $query) => $this->activeResidentConstraints($query)])
            ->orderBy('rw')->orderBy('rt')
            ->get()
            ->map(fn (NeighborhoodUnit $unit) => [
                'label' => "RT {$unit->rt} / RW {$unit->rw}",
                'hamlet' => $unit->hamlet?->name,
                'residents' => $unit->residents_count,
                'family_cards' => FamilyCard::query()->where('status', 'ACTIVE')->where('neighborhood_unit_id', $unit->id)->count(),
            ])->all();
    }

    private function activeResidents(): Builder
    {
        return $this->activeResidentConstraints(Resident::query())
            ->whereIn('village_id', $this->scopedVillages()->select('villages.id'));
    }

    private function activeResidentConstraints(Builder $query): Builder
    {
        return $query->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE');
    }

    private function activeFamilyCards(): Builder
    {
        return FamilyCard::query()->where('status', 'ACTIVE')->whereIn('village_id', $this->scopedVillages()->select('villages.id'));
    }

    private function activeSpecialRecords(): Builder
    {
        $villageIds = $this->scopedVillages()->select('villages.id');

        return SpecialPopulationRecord::query()
            ->where('status', 'APPROVED')
            ->whereDate('assessed_at', '<=', $this->referenceDate)
            ->where(fn (Builder $query) => $query->whereNull('valid_from')->orWhereDate('valid_from', '<=', $this->referenceDate))
            ->where(fn (Builder $query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', $this->referenceDate))
            ->where(function (Builder $query) use ($villageIds): void {
                $query->whereHas('resident', fn (Builder $query) => $query->where('life_status', 'ALIVE')->where('verification_status', 'VERIFIED')->whereIn('village_id', clone $villageIds))
                    ->orWhereHas('familyCard', fn (Builder $query) => $query->where('status', 'ACTIVE')->whereIn('village_id', clone $villageIds));
            });
    }

    private function scopedVillages(): Builder
    {
        $user = $this->user();
        $query = Village::query();
        if ($user->roles()->where('code', 'super_admin')->exists()) {
            return $query;
        }

        return match ($user->scope_type) {
            'village' => $query->whereKey($user->scope_id),
            'district' => $query->where('district_id', $user->scope_id),
            'regency' => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
