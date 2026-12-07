<?php

namespace App\Livewire;

use App\Actions\ManageFisheryAssistance;
use App\Actions\ManageFisheryProduction;
use App\Actions\RecordUserActivity;
use App\Models\FisheryActor;
use App\Models\FisheryAssistanceApplication;
use App\Models\FisheryAssistanceProgram;
use App\Models\FisheryCaptureRecord;
use App\Models\FisheryCaptureTrip;
use App\Models\FisheryCultureCycle;
use App\Models\FisheryCultureHarvest;
use App\Models\FisheryFacility;
use App\Models\FisheryFacilityAssignment;
use App\Models\FisheryGearType;
use App\Models\FisheryGroup;
use App\Models\FisheryUnit;
use App\Models\FisheryVessel;
use App\Models\FisheryVesselAssignment;
use App\Models\FisheryVesselGear;
use App\Models\FishSpecies;
use App\Models\Hamlet;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageLandParcel;
use App\Models\VillageOrganization;
use App\Support\FisheryScope;
use App\Support\MapConfiguration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FisheryWorkspace extends Component
{
    #[Locked]
    public string $section = 'fishery_dashboard';

    #[Locked]
    public ?int $villageId = null;

    public string $search = '';

    public int $page = 1;

    public int $reportYear = 2026;

    public bool $formOpen = false;

    #[Locked]
    public string $formType = '';

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    public array $form = [];

    public array $productionLines = [];

    public string $residentSearch = '';

    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public string $decisionNotes = '';

    public float $distributionQuantity = 0;

    public string $distributionDate = '';

    public float $approvedQuantity = 0;

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(string $section = 'fishery_dashboard'): void
    {
        abort_unless($this->user()->hasPermission('perikanan.view'), 403);
        abort_unless(in_array($section, $this->sections(), true), 404);
        $this->section = $section;
        $this->reportYear = (int) now()->year;
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, FisheryScope $scope): void
    {
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->selectedVillageLabel = $village->name;
        $this->resetList();
    }

    public function updatedVillageSearch(): void
    {
        if ($this->villageSearch === $this->selectedVillageLabel) {
            return;
        }

        $this->villageId = null;
        $this->selectedVillageLabel = '';
        $this->resetList();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page = min($this->page + 1, $this->table()['lastPage']);
    }

    public function selectResident(int $id): void
    {
        $resident = Resident::where('village_id', $this->villageId)->findOrFail($id);
        $this->form['resident_id'] = $id;
        $this->residentSearch = $resident->full_name;
    }

    public function addProductionLine(): void
    {
        $this->productionLines[] = ['fish_species_id' => null, 'fishery_unit_id' => FisheryUnit::where('code', 'KG')->value('id'), 'quantity' => '', 'farmgate_price' => ''];
    }

    public function removeProductionLine(int $index): void
    {
        unset($this->productionLines[$index]);
        $this->productionLines = array_values($this->productionLines);
    }

    public function openCreate(?string $type = null): void
    {
        $type ??= $this->typeForSection();
        $this->authorizeFormType($type);
        $this->formType = $type;
        $this->editingUid = null;
        $this->detailUid = null;
        $this->productionLines = [];
        $this->form = match ($type) {
            'actor' => ['resident_id' => null, 'activity_types' => ['CAPTURE_FISHER'], 'experience_years' => 0, 'is_active' => true, 'notes' => ''],
            'group' => ['code' => '', 'group_type' => 'FISHER_GROUP', 'name' => '', 'legal_basis_number' => '', 'established_at' => '', 'chair_actor_id' => null, 'member_ids' => [], 'is_active' => true, 'notes' => ''],
            'vessel' => ['code' => '', 'registration_number' => '', 'name' => '', 'type' => 'BOAT', 'gross_tonnage' => '', 'material' => '', 'status' => 'ACTIVE', 'owner_type' => 'ACTOR', 'owner_id' => null, 'operator_type' => 'ACTOR', 'operator_id' => null, 'gear_ids' => [], 'notes' => ''],
            'facility' => ['code' => '', 'name' => '', 'type' => 'POND', 'hamlet_id' => null, 'village_land_parcel_id' => null, 'area_sqm' => '', 'capacity' => '', 'latitude' => '', 'longitude' => '', 'status' => 'ACTIVE', 'owner_type' => 'ACTOR', 'owner_id' => null, 'operator_type' => 'ACTOR', 'operator_id' => null, 'notes' => ''],
            'trip' => ['recipient_type' => 'ACTOR', 'fishery_actor_id' => null, 'fishery_group_id' => null, 'fishery_vessel_id' => null, 'landing_hamlet_id' => null, 'departed_at' => now()->startOfDay()->format('Y-m-d\TH:i'), 'arrived_at' => now()->format('Y-m-d\TH:i'), 'notes' => ''],
            'cycle' => ['recipient_type' => 'ACTOR', 'fishery_actor_id' => null, 'fishery_group_id' => null, 'fishery_facility_id' => null, 'fish_species_id' => null, 'started_at' => now()->toDateString(), 'stocked_quantity' => '', 'notes' => ''],
            'program' => ['name' => '', 'type' => 'GEAR', 'distribution_unit' => 'unit', 'period' => (string) now()->year, 'quota' => '', 'opens_at' => now()->toDateString(), 'closes_at' => now()->addMonth()->toDateString(), 'eligibility_notes' => '', 'status' => 'OPEN'],
            'application' => ['fishery_assistance_program_id' => null, 'recipient_type' => 'ACTOR', 'fishery_actor_id' => null, 'fishery_group_id' => null, 'requested_quantity' => '', 'proposal_notes' => ''],
            default => abort(404),
        };
        if ($type === 'trip') {
            $this->addProductionLine();
        }
        $this->residentSearch = '';
        $this->formOpen = true;
    }

    public function openHarvest(string $uid): void
    {
        $this->authorizeAction('perikanan.submit');
        $cycle = $this->cycles()->where('uid', $uid)->firstOrFail();
        $this->formType = 'harvest';
        $this->editingUid = $uid;
        $this->form = ['fishery_unit_id' => FisheryUnit::where('code', 'KG')->value('id'), 'harvested_at' => now()->toDateString(), 'quantity' => '', 'farmgate_price' => '', 'notes' => ''];
        $this->formOpen = true;
    }

    public function openEdit(string $uid): void
    {
        $this->formType = $this->typeForSection();
        $this->authorizeFormType($this->formType);
        $this->editingUid = $uid;
        $this->detailUid = null;
        $this->productionLines = [];

        if ($this->formType === 'actor') {
            $record = $this->actors()->with(['resident', 'activities'])->where('uid', $uid)->firstOrFail();
            $this->form = ['resident_id' => $record->resident_id, 'activity_types' => $record->activities->where('is_active', true)->pluck('type')->all(), 'experience_years' => $record->experience_years, 'is_active' => $record->is_active, 'notes' => $record->notes ?? ''];
            $this->residentSearch = $record->resident->full_name;
        } elseif ($this->formType === 'group') {
            $record = $this->groups()->with(['organization', 'memberships'])->where('uid', $uid)->firstOrFail();
            $chair = $record->memberships->first(fn ($membership) => $membership->role === 'CHAIR' && $membership->is_active);
            $this->form = ['code' => $record->code, 'group_type' => $record->organization->type, 'name' => $record->organization->name, 'legal_basis_number' => $record->organization->legal_basis_number ?? '', 'established_at' => $record->organization->established_at?->format('Y-m-d') ?? '', 'chair_actor_id' => $chair?->fishery_actor_id, 'member_ids' => $record->memberships->where('is_active', true)->pluck('fishery_actor_id')->all(), 'is_active' => $record->organization->is_active, 'notes' => $record->organization->notes ?? ''];
        } elseif ($this->formType === 'vessel') {
            $record = $this->vessels()->with(['assignments', 'gears'])->where('uid', $uid)->firstOrFail();
            $owner = $record->assignments->first(fn ($assignment) => $assignment->role === 'OWNER' && $assignment->is_active);
            $operator = $record->assignments->first(fn ($assignment) => $assignment->role === 'OPERATOR' && $assignment->is_active);
            $this->form = $record->only(['code', 'registration_number', 'name', 'type', 'gross_tonnage', 'material', 'status', 'notes']) + $this->assignmentForm($owner, 'owner') + $this->assignmentForm($operator, 'operator') + ['gear_ids' => $record->gears->pluck('fishery_gear_type_id')->all()];
        } elseif ($this->formType === 'facility') {
            $record = $this->facilities()->with('assignments')->where('uid', $uid)->firstOrFail();
            $owner = $record->assignments->first(fn ($assignment) => $assignment->role === 'OWNER' && $assignment->is_active);
            $operator = $record->assignments->first(fn ($assignment) => $assignment->role === 'OPERATOR' && $assignment->is_active);
            $this->form = $record->only(['code', 'name', 'type', 'hamlet_id', 'village_land_parcel_id', 'area_sqm', 'capacity', 'latitude', 'longitude', 'status', 'notes']) + $this->assignmentForm($owner, 'owner') + $this->assignmentForm($operator, 'operator');
        } else {
            abort(404);
        }
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->form = [];
        $this->productionLines = [];
        $this->residentSearch = '';
        $this->resetValidation();
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->decisionNotes = '';
        $this->distributionQuantity = 0;
        $this->distributionDate = '';
        $this->approvedQuantity = 0;
    }

    public function save(RecordUserActivity $activity): void
    {
        $this->authorizeFormType($this->formType);
        $record = match ($this->formType) {
            'actor' => $this->saveActor(), 'group' => $this->saveGroup(), 'vessel' => $this->saveVessel(), 'facility' => $this->saveFacility(),
            'trip' => $this->saveTrip(), 'cycle' => $this->saveCycle(), 'harvest' => $this->saveHarvest(), 'program' => $this->saveProgram(), 'application' => $this->saveApplication(), default => abort(404),
        };
        $activity->handle($this->user(), 'FISHERY_'.str($this->formType)->upper().'_SAVED', 'Data perikanan berhasil disimpan.', $record, null, $record->toArray(), $this->villageId);
        $this->closeForm();
        $this->notice = 'Data berhasil disimpan.';
        $this->flash++;
    }

    private function saveActor(): FisheryActor
    {
        $d = $this->validate(['form.resident_id' => ['required', 'integer'], 'form.activity_types' => ['required', 'array', 'min:1'], 'form.activity_types.*' => [Rule::in(['CAPTURE_FISHER', 'AQUACULTURE_OPERATOR'])], 'form.experience_years' => ['required', 'integer', 'between:0,100'], 'form.is_active' => ['boolean'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        Resident::where('village_id', $this->villageId)->where('life_status', 'ALIVE')->findOrFail($d['resident_id']);
        $types = $d['activity_types'];
        unset($d['activity_types']);
        if (FisheryActor::where('village_id', $this->villageId)->where('resident_id', $d['resident_id'])->when($this->editingUid, fn ($q) => $q->where('uid', '!=', $this->editingUid))->exists()) {
            throw ValidationException::withMessages(['form.resident_id' => 'Penduduk ini sudah menjadi pelaku perikanan.']);
        }

        return DB::transaction(function () use ($d, $types) {
            $actor = $this->editingUid ? $this->actors()->where('uid', $this->editingUid)->firstOrFail() : new FisheryActor(['village_id' => $this->villageId]);
            $actor->fill($d + ['village_id' => $this->villageId])->save();
            $actor->activities()->where('is_active', true)->whereNotIn('type', $types)->update(['is_active' => false, 'valid_until' => now()->toDateString()]);
            foreach ($types as $type) {
                if (! $actor->activities()->where('type', $type)->where('is_active', true)->exists()) {
                    $actor->activities()->create(['type' => $type, 'valid_from' => now()->toDateString(), 'is_active' => true]);
                }
            }

            return $actor->fresh('activities');
        });
    }

    private function saveGroup(): FisheryGroup
    {
        $d = $this->validate(['form.code' => ['required', 'string', 'max:32'], 'form.group_type' => ['required', Rule::in(['FISHER_GROUP', 'AQUACULTURE_GROUP'])], 'form.name' => ['required', 'string', 'max:255'], 'form.legal_basis_number' => ['nullable', 'string', 'max:255'], 'form.established_at' => ['nullable', 'date'], 'form.chair_actor_id' => ['required', 'integer'], 'form.member_ids' => ['array'], 'form.member_ids.*' => ['integer'], 'form.is_active' => ['boolean'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $chair = $this->actors()->findOrFail($d['chair_actor_id']);
        $members = collect($d['member_ids'])->map(fn ($v) => (int) $v)->push($chair->id)->unique();
        $members->each(fn ($id) => $this->actors()->findOrFail($id));

        return DB::transaction(function () use ($d, $chair, $members) {
            $group = $this->editingUid ? $this->groups()->with('organization')->where('uid', $this->editingUid)->firstOrFail() : new FisheryGroup(['village_id' => $this->villageId]);
            $org = $group->organization ?: new VillageOrganization(['village_id' => $this->villageId]);
            $org->fill(['village_id' => $this->villageId, 'type' => $d['group_type'], 'name' => $d['name'], 'legal_basis_number' => $d['legal_basis_number'] ?: null, 'established_at' => $d['established_at'] ?: null, 'is_active' => $d['is_active'], 'notes' => $d['notes'] ?: null])->save();
            $group->fill(['village_id' => $this->villageId, 'village_organization_id' => $org->id, 'code' => $d['code']])->save();
            $group->memberships()->where('is_active', true)->update(['is_active' => false, 'valid_until' => now()->toDateString()]);
            foreach ($members as $id) {
                $group->memberships()->create(['fishery_actor_id' => $id, 'role' => $id === $chair->id ? 'CHAIR' : 'MEMBER', 'valid_from' => now()->toDateString(), 'is_active' => true]);
            }

            return $group->fresh('organization');
        });
    }

    private function saveVessel(): FisheryVessel
    {
        $d = $this->validate(['form.code' => ['required', 'string', 'max:32'], 'form.registration_number' => ['nullable', 'string', 'max:100'], 'form.name' => ['required', 'string', 'max:255'], 'form.type' => ['required', Rule::in(['BOAT', 'MOTOR_BOAT', 'SHIP'])], 'form.gross_tonnage' => ['nullable', 'numeric', 'min:0'], 'form.material' => ['nullable', 'string', 'max:32'], 'form.status' => ['required', Rule::in(['ACTIVE', 'INACTIVE', 'DAMAGED'])], 'form.owner_type' => ['required', Rule::in(['ACTOR', 'GROUP', 'VILLAGE_ASSET'])], 'form.owner_id' => ['required', 'integer'], 'form.operator_type' => ['required', Rule::in(['ACTOR', 'GROUP'])], 'form.operator_id' => ['required', 'integer'], 'form.gear_ids' => ['array'], 'form.gear_ids.*' => ['integer'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $owner = $this->target($d['owner_type'], (int) $d['owner_id']);
        $operator = $this->target($d['operator_type'], (int) $d['operator_id']);
        $gears = FisheryGearType::whereIn('id', $d['gear_ids'])->where('is_active', true)->pluck('id');
        if ($gears->count() !== collect($d['gear_ids'])->unique()->count()) {
            throw ValidationException::withMessages(['form.gear_ids' => 'Alat tangkap tidak valid.']);
        }

        return DB::transaction(function () use ($d, $owner, $operator, $gears) {
            $v = $this->editingUid ? $this->vessels()->where('uid', $this->editingUid)->firstOrFail() : new FisheryVessel(['village_id' => $this->villageId]);
            $v->fill(collect($d)->only(['code', 'registration_number', 'name', 'type', 'gross_tonnage', 'material', 'status', 'notes'])->all() + ['village_id' => $this->villageId])->save();
            $this->replaceAssignment($v, 'vessel', 'OWNER', $d['owner_type'], $owner->id);
            $this->replaceAssignment($v, 'vessel', 'OPERATOR', $d['operator_type'], $operator->id);
            $v->gears()->delete();
            foreach ($gears as $id) {
                FisheryVesselGear::create(['fishery_vessel_id' => $v->id, 'fishery_gear_type_id' => $id, 'quantity' => 1]);
            }

            return $v;
        });
    }

    private function saveFacility(): FisheryFacility
    {
        $d = $this->validate(['form.code' => ['required', 'string', 'max:32'], 'form.name' => ['required', 'string', 'max:255'], 'form.type' => ['required', Rule::in(['POND', 'TANK', 'CAGE'])], 'form.hamlet_id' => ['nullable', 'integer'], 'form.village_land_parcel_id' => ['nullable', 'integer'], 'form.area_sqm' => ['nullable', 'numeric', 'gt:0'], 'form.capacity' => ['nullable', 'numeric', 'gt:0'], 'form.latitude' => ['nullable', 'numeric', 'between:-90,90'], 'form.longitude' => ['nullable', 'numeric', 'between:-180,180'], 'form.status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])], 'form.owner_type' => ['required', Rule::in(['ACTOR', 'GROUP', 'VILLAGE_ASSET'])], 'form.owner_id' => ['required', 'integer'], 'form.operator_type' => ['required', Rule::in(['ACTOR', 'GROUP'])], 'form.operator_id' => ['required', 'integer'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        if ($d['hamlet_id']) {
            Hamlet::where('village_id', $this->villageId)->findOrFail($d['hamlet_id']);
        } if ($d['village_land_parcel_id']) {
            abort_unless($this->user()->hasPermission('tanah_di_desa.view'), 403);
            VillageLandParcel::where('village_id', $this->villageId)->findOrFail($d['village_land_parcel_id']);
        }
        $owner = $this->target($d['owner_type'], (int) $d['owner_id']);
        $operator = $this->target($d['operator_type'], (int) $d['operator_id']);

        return DB::transaction(function () use ($d, $owner, $operator) {
            $f = $this->editingUid ? $this->facilities()->where('uid', $this->editingUid)->firstOrFail() : new FisheryFacility(['village_id' => $this->villageId]);
            $f->fill(collect($d)->only(['code', 'name', 'type', 'hamlet_id', 'village_land_parcel_id', 'area_sqm', 'capacity', 'latitude', 'longitude', 'status', 'notes'])->map(fn ($v) => $v === '' ? null : $v)->all() + ['village_id' => $this->villageId])->save();
            $this->replaceAssignment($f, 'facility', 'OWNER', $d['owner_type'], $owner->id);
            $this->replaceAssignment($f, 'facility', 'OPERATOR', $d['operator_type'], $operator->id);

            return $f;
        });
    }

    private function saveTrip(): FisheryCaptureTrip
    {
        $d = $this->validate(['form.recipient_type' => ['required', Rule::in(['ACTOR', 'GROUP'])], 'form.fishery_actor_id' => ['nullable', 'required_if:form.recipient_type,ACTOR', 'integer'], 'form.fishery_group_id' => ['nullable', 'required_if:form.recipient_type,GROUP', 'integer'], 'form.fishery_vessel_id' => ['nullable', 'integer'], 'form.landing_hamlet_id' => ['nullable', 'integer'], 'form.departed_at' => ['required', 'date'], 'form.arrived_at' => ['required', 'date', 'after_or_equal:form.departed_at'], 'form.notes' => ['nullable', 'string', 'max:2000'], 'productionLines' => ['required', 'array', 'min:1'], 'productionLines.*.fish_species_id' => ['required', 'integer'], 'productionLines.*.fishery_unit_id' => ['required', 'integer'], 'productionLines.*.quantity' => ['required', 'numeric', 'gt:0'], 'productionLines.*.farmgate_price' => ['nullable', 'numeric', 'min:0']]);
        $form = $d['form'];
        $lines = $d['productionLines'];
        $this->normalizeRecipient($form);
        if ($form['fishery_vessel_id']) {
            $this->vessels()->findOrFail($form['fishery_vessel_id']);
        } if ($form['landing_hamlet_id']) {
            Hamlet::where('village_id', $this->villageId)->findOrFail($form['landing_hamlet_id']);
        }

        return DB::transaction(function () use ($form, $lines) {
            $trip = FisheryCaptureTrip::create(collect($form)->except('recipient_type')->all() + ['village_id' => $this->villageId, 'status' => 'DRAFT', 'created_by' => $this->user()->id]);
            foreach ($lines as $line) {
                $unit = FisheryUnit::where('is_active', true)->findOrFail($line['fishery_unit_id']);
                FishSpecies::where('is_active', true)->findOrFail($line['fish_species_id']);
                $trip->records()->create($line + ['quantity_kg' => round((float) $line['quantity'] * (float) $unit->factor_to_kg, 3)]);
            }

            return $trip;
        });
    }

    private function saveCycle(): FisheryCultureCycle
    {
        $d = $this->validate(['form.recipient_type' => ['required', Rule::in(['ACTOR', 'GROUP'])], 'form.fishery_actor_id' => ['nullable', 'required_if:form.recipient_type,ACTOR', 'integer'], 'form.fishery_group_id' => ['nullable', 'required_if:form.recipient_type,GROUP', 'integer'], 'form.fishery_facility_id' => ['required', 'integer'], 'form.fish_species_id' => ['required', 'integer'], 'form.started_at' => ['required', 'date'], 'form.stocked_quantity' => ['nullable', 'numeric', 'gt:0'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $this->normalizeRecipient($d);
        $facility = $this->facilities()->findOrFail($d['fishery_facility_id']);
        FishSpecies::where('is_active', true)->findOrFail($d['fish_species_id']);
        $cycle = (int) FisheryCultureCycle::where('fishery_facility_id', $facility->id)->where('fish_species_id', $d['fish_species_id'])->max('cycle_number') + 1;

        return FisheryCultureCycle::create(collect($d)->except('recipient_type')->all() + ['village_id' => $this->villageId, 'cycle_number' => $cycle, 'status' => 'ACTIVE', 'created_by' => $this->user()->id]);
    }

    private function saveHarvest(): FisheryCultureHarvest
    {
        $d = $this->validate(['form.fishery_unit_id' => ['required', 'integer'], 'form.harvested_at' => ['required', 'date'], 'form.quantity' => ['required', 'numeric', 'gt:0'], 'form.farmgate_price' => ['nullable', 'numeric', 'min:0'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $cycle = $this->cycles()->where('uid', $this->editingUid)->firstOrFail();
        if ($d['harvested_at'] < $cycle->started_at->toDateString()) {
            throw ValidationException::withMessages(['form.harvested_at' => 'Tanggal panen tidak boleh mendahului awal siklus.']);
        }$unit = FisheryUnit::where('is_active', true)->findOrFail($d['fishery_unit_id']);

        return $cycle->harvests()->create($d + ['quantity_kg' => round((float) $d['quantity'] * (float) $unit->factor_to_kg, 3), 'status' => 'DRAFT', 'recorded_by' => $this->user()->id]);
    }

    private function saveProgram(): FisheryAssistanceProgram
    {
        $d = $this->validate(['form.name' => ['required', 'string', 'max:255'], 'form.type' => ['required', Rule::in(['GEAR', 'VESSEL', 'SEED', 'FEED', 'CAPITAL', 'OTHER'])], 'form.distribution_unit' => ['required', 'string', 'max:24'], 'form.period' => ['required', 'string', 'max:64'], 'form.quota' => ['nullable', 'numeric', 'gt:0'], 'form.opens_at' => ['required', 'date'], 'form.closes_at' => ['required', 'date', 'after_or_equal:form.opens_at'], 'form.eligibility_notes' => ['nullable', 'string', 'max:3000'], 'form.status' => ['required', Rule::in(['DRAFT', 'OPEN', 'CLOSED'])]])['form'];

        return FisheryAssistanceProgram::create($d + ['village_id' => $this->villageId]);
    }

    private function saveApplication(): FisheryAssistanceApplication
    {
        $d = $this->validate(['form.fishery_assistance_program_id' => ['required', 'integer'], 'form.recipient_type' => ['required', Rule::in(['ACTOR', 'GROUP'])], 'form.fishery_actor_id' => ['nullable', 'required_if:form.recipient_type,ACTOR', 'integer'], 'form.fishery_group_id' => ['nullable', 'required_if:form.recipient_type,GROUP', 'integer'], 'form.requested_quantity' => ['required', 'numeric', 'gt:0'], 'form.proposal_notes' => ['nullable', 'string', 'max:3000']])['form'];
        $program = $this->programs()->where('status', 'OPEN')->findOrFail($d['fishery_assistance_program_id']);
        if (now()->lt($program->opens_at) || now()->gt($program->closes_at->endOfDay())) {
            throw ValidationException::withMessages(['form.fishery_assistance_program_id' => 'Program tidak berada dalam periode pengajuan.']);
        }$this->normalizeRecipient($d);
        $duplicate = FisheryAssistanceApplication::where('fishery_assistance_program_id', $program->id)->where('fishery_actor_id', $d['fishery_actor_id'])->where('fishery_group_id', $d['fishery_group_id'])->whereNotIn('status', ['REJECTED'])->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['form.recipient_type' => 'Penerima sudah memiliki pengajuan aktif.']);
        }

        return DB::transaction(function () use ($d) {
            $a = FisheryAssistanceApplication::create(collect($d)->except('recipient_type')->all() + ['status' => 'SUBMITTED', 'submitted_by' => $this->user()->id]);
            $a->events()->create(['actor_id' => $this->user()->id, 'to_status' => 'SUBMITTED', 'notes' => $a->proposal_notes, 'occurred_at' => now()]);

            return $a;
        });
    }

    public function transitionProduction(string $uid, string $target, ManageFisheryProduction $manager): void
    {
        $record = $this->section === 'fishery_capture' ? $this->trips()->where('uid', $uid)->firstOrFail() : $this->harvests()->where('uid', $uid)->firstOrFail();
        $manager->transition($this->user(), $record, $target, $this->decisionNotes ?: null);
        $this->notice = 'Status produksi berhasil diperbarui.';
        $this->flash++;
        $this->closeDetail();
    }

    public function transitionAssistance(string $uid, string $target, ManageFisheryAssistance $manager): void
    {
        $a = $this->applications()->where('uid', $uid)->firstOrFail();
        $manager->transition($this->user(), $a, $target, $this->decisionNotes ?: null, $this->distributionQuantity ?: null, $this->distributionDate ?: null, $this->approvedQuantity ?: null);
        $this->notice = 'Status bantuan berhasil diperbarui.';
        $this->flash++;
        $this->closeDetail();
    }

    private function normalizeRecipient(array &$d): void
    {
        if ($d['recipient_type'] === 'ACTOR') {
            $this->actors()->findOrFail($d['fishery_actor_id']);
            $d['fishery_group_id'] = null;
        } else {
            $this->groups()->findOrFail($d['fishery_group_id']);
            $d['fishery_actor_id'] = null;
        }
    }

    private function target(string $type, int $id): Model
    {
        return match ($type) {
            'ACTOR' => $this->actors()->findOrFail($id),'GROUP' => $this->groups()->findOrFail($id),'VILLAGE_ASSET' => $this->user()->hasPermission('aset_desa.view') ? VillageAsset::where('village_id', $this->villageId)->findOrFail($id) : abort(403),default => abort(422)
        };
    }

    private function createAssignment(Model $resource, string $kind, string $role, string $type, int $id): void
    {
        $data = ['role' => $role, 'valid_from' => now()->toDateString(), 'is_active' => true, 'fishery_actor_id' => $type === 'ACTOR' ? $id : null, 'fishery_group_id' => $type === 'GROUP' ? $id : null, 'village_asset_id' => $type === 'VILLAGE_ASSET' ? $id : null];
        if ($kind === 'vessel') {
            FisheryVesselAssignment::create($data + ['fishery_vessel_id' => $resource->id]);
        } else {
            FisheryFacilityAssignment::create($data + ['fishery_facility_id' => $resource->id]);
        }
    }

    private function replaceAssignment(Model $resource, string $kind, string $role, string $type, int $id): void
    {
        $relation = $resource->assignments();
        $current = $relation->where('role', $role)->where('is_active', true)->first();
        $column = match ($type) {
            'ACTOR' => 'fishery_actor_id', 'GROUP' => 'fishery_group_id', default => 'village_asset_id'
        };
        if ($current && (int) $current->{$column} === $id) {
            return;
        }
        if ($current) {
            $current->update(['is_active' => false, 'valid_until' => now()->toDateString()]);
        }
        $this->createAssignment($resource, $kind, $role, $type, $id);
    }

    private function assignmentForm(?Model $assignment, string $prefix): array
    {
        $type = $assignment?->fishery_actor_id ? 'ACTOR' : ($assignment?->fishery_group_id ? 'GROUP' : 'VILLAGE_ASSET');
        $id = $assignment?->fishery_actor_id ?: ($assignment?->fishery_group_id ?: $assignment?->village_asset_id);

        return [$prefix.'_type' => $type, $prefix.'_id' => $id];
    }

    public function render(): View
    {
        $isForm = $this->formOpen;
        $village = $this->villageId ? Village::query()->with('district.regency')->find($this->villageId) : null;

        return view('livewire.fishery-workspace', [
            'table' => $this->table(),
            'stats' => in_array($this->section, ['fishery_dashboard', 'fishery_reports'], true) ? $this->stats() : array_fill_keys(['fishers', 'farmers', 'groups', 'vessels', 'pond', 'tank', 'cage', 'capture', 'culture', 'assistance'], 0),
            'detail' => $this->detail(),
            'sectionTitle' => $this->sectionTitle(),
            'villageOptions' => $this->villageOptions(),
            'residentOptions' => $this->residentOptions(),
            'actors' => $isForm ? $this->actors()->with('resident')->get() : collect(),
            'groups' => $isForm ? $this->groups()->with('organization')->get() : collect(),
            'vessels' => $isForm ? $this->vessels()->get() : collect(),
            'facilities' => $isForm ? $this->facilities()->get() : collect(),
            'species' => $isForm ? FishSpecies::where('is_active', true)->orderBy('name')->get() : collect(),
            'units' => $isForm ? FisheryUnit::where('is_active', true)->get() : collect(),
            'gearTypes' => $isForm ? FisheryGearType::where('is_active', true)->get() : collect(),
            'hamlets' => $isForm && $this->villageId ? Hamlet::where('village_id', $this->villageId)->orderBy('name')->get() : collect(),
            'landParcels' => $isForm && $this->villageId && $this->user()->hasPermission('tanah_di_desa.view') ? VillageLandParcel::where('village_id', $this->villageId)->get() : collect(),
            'villageAssets' => $isForm && $this->villageId && $this->user()->hasPermission('aset_desa.view') ? VillageAsset::where('village_id', $this->villageId)->get() : collect(),
            'programs' => $isForm ? $this->programs()->get() : collect(),
            'mapPickerOptions' => ($isForm && $this->formType === 'facility' && $village)
                ? MapConfiguration::options($this->user(), $village, null, ['editable' => true, 'selectionZoom' => 16])
                : null,
            'canManage' => $this->user()->hasPermission('perikanan.manage'),
            'canManageGroup' => $this->user()->hasPermission('perikanan.manage_group'),
            'canSubmit' => $this->user()->hasPermission('perikanan.submit'),
            'canVerify' => $this->user()->hasPermission('perikanan.verify'),
            'canApprove' => $this->user()->hasPermission('perikanan.approve'),
            'canDistribute' => $this->user()->hasPermission('perikanan.distribute'),
        ]);
    }

    private function table(): array
    {
        if (! $this->villageId || in_array($this->section, ['fishery_dashboard', 'fishery_reports'], true)) {
            return ['rows' => collect(), 'total' => 0, 'from' => 0, 'to' => 0, 'page' => 1, 'lastPage' => 1];
        }
        $q = match ($this->section) {
            'fishery_actors' => $this->actors()->with(['resident.hamlet', 'activities']),'fishery_groups' => $this->groups()->with(['organization', 'memberships.actor.resident']),'fishery_vessels' => $this->vessels()->with('assignments'),'fishery_facilities' => $this->facilities()->with('hamlet'),'fishery_capture' => $this->trips()->with(['actor.resident', 'group.organization', 'records.species']),'fishery_culture' => $this->cycles()->with(['facility', 'species', 'harvests']),'fishery_assistance' => $this->applications()->with(['program', 'actor.resident', 'group.organization', 'distributions']),default => abort(404)
        };
        if ($this->search !== '') {
            $q->where(function (Builder $n) {
                $n->where('uid', 'like', '%'.$this->search.'%');
                foreach (['name', 'code', 'status'] as $col) {
                    if (in_array($col, $n->getModel()->getFillable(), true)) {
                        $n->orWhere($col, 'like', '%'.$this->search.'%');
                    }
                }
            });
        }
        $p = $q->latest('id')->paginate(10, ['*'], 'page', $this->page);

        return ['rows' => collect($p->items()), 'total' => $p->total(), 'from' => $p->firstItem() ?? 0, 'to' => $p->lastItem() ?? 0, 'page' => $p->currentPage(), 'lastPage' => $p->lastPage()];
    }

    private function stats(): array
    {
        if (! $this->villageId) {
            return array_fill_keys(['fishers', 'farmers', 'groups', 'vessels', 'pond', 'tank', 'cage', 'capture', 'culture', 'assistance'], 0);
        }

        $facilityAgg = $this->facilities()->where('status', 'ACTIVE')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'POND' THEN area_sqm ELSE 0 END), 0) as pond,
                COALESCE(SUM(CASE WHEN type = 'TANK' THEN area_sqm ELSE 0 END), 0) as tank,
                COUNT(CASE WHEN type = 'CAGE' THEN 1 END) as cage
            ")->first();

        return [
            'fishers' => $this->actors()->whereHas('activities', fn ($q) => $q->where('type', 'CAPTURE_FISHER')->where('is_active', true))->count(),
            'farmers' => $this->actors()->whereHas('activities', fn ($q) => $q->where('type', 'AQUACULTURE_OPERATOR')->where('is_active', true))->count(),
            'groups' => $this->groups()->whereHas('organization', fn ($q) => $q->where('is_active', true))->count(),
            'vessels' => $this->vessels()->where('status', 'ACTIVE')->count(),
            'pond' => (float) ($facilityAgg->pond ?? 0),
            'tank' => (float) ($facilityAgg->tank ?? 0),
            'cage' => (int) ($facilityAgg->cage ?? 0),
            'capture' => (float) $this->captureRecords()->whereHas('trip', fn ($q) => $q->where('status', 'VERIFIED'))->sum('quantity_kg'),
            'culture' => (float) $this->harvests()->where('status', 'VERIFIED')->sum('quantity_kg'),
            'assistance' => $this->applications()->whereIn('status', ['APPROVED', 'PARTIALLY_DISTRIBUTED', 'DISTRIBUTED'])->count(),
        ];
    }

    private function detail(): mixed
    {
        if (! $this->detailUid) {
            return null;
        }

        return match ($this->section) {
            'fishery_actors' => $this->actors()->with(['resident', 'activities'])->where('uid', $this->detailUid)->firstOrFail(),'fishery_groups' => $this->groups()->with(['organization', 'memberships.actor.resident'])->where('uid', $this->detailUid)->firstOrFail(),'fishery_vessels' => $this->vessels()->with(['assignments.actor.resident', 'assignments.group.organization', 'assignments.villageAsset', 'gears.gearType'])->where('uid', $this->detailUid)->firstOrFail(),'fishery_facilities' => $this->facilities()->with(['hamlet', 'landParcel', 'assignments'])->where('uid', $this->detailUid)->firstOrFail(),'fishery_capture' => $this->trips()->with(['actor.resident', 'group.organization', 'vessel', 'records.species', 'records.unit'])->where('uid', $this->detailUid)->firstOrFail(),'fishery_culture' => $this->cycles()->with(['facility', 'species', 'actor.resident', 'group.organization', 'harvests.unit'])->where('uid', $this->detailUid)->firstOrFail(),'fishery_assistance' => $this->applications()->with(['program', 'actor.resident', 'group.organization', 'distributions', 'events.actor'])->where('uid', $this->detailUid)->firstOrFail(),default => null
        };
    }

    private function scoped(Builder $q): Builder
    {
        return app(FisheryScope::class)->apply($this->user(), $q);
    }

    private function actors(): Builder
    {
        return $this->scoped(FisheryActor::query())->where('village_id', $this->villageId);
    }

    private function groups(): Builder
    {
        return $this->scoped(FisheryGroup::query())->where('village_id', $this->villageId);
    }

    private function vessels(): Builder
    {
        return $this->scoped(FisheryVessel::query())->where('village_id', $this->villageId);
    }

    private function facilities(): Builder
    {
        return $this->scoped(FisheryFacility::query())->where('village_id', $this->villageId);
    }

    private function trips(): Builder
    {
        return $this->scoped(FisheryCaptureTrip::query())->where('village_id', $this->villageId);
    }

    private function cycles(): Builder
    {
        return $this->scoped(FisheryCultureCycle::query())->where('village_id', $this->villageId);
    }

    private function harvests(): Builder
    {
        return $this->scoped(FisheryCultureHarvest::query())->whereHas('cycle', fn ($q) => $q->where('village_id', $this->villageId));
    }

    private function captureRecords(): Builder
    {
        return $this->scoped(FisheryCaptureRecord::query())->whereHas('trip', fn ($q) => $q->where('village_id', $this->villageId));
    }

    private function programs(): Builder
    {
        return FisheryAssistanceProgram::where('village_id', $this->villageId);
    }

    private function applications(): Builder
    {
        return $this->scoped(FisheryAssistanceApplication::query())->whereHas('program', fn ($q) => $q->where('village_id', $this->villageId));
    }

    private function residentOptions(): array
    {
        if (! $this->villageId || mb_strlen($this->residentSearch) < 2) {
            return [];
        }

        return Resident::where('village_id', $this->villageId)->where('life_status', 'ALIVE')->where(fn ($q) => $q->where('full_name', 'like', '%'.$this->residentSearch.'%')->orWhere('nik', 'like', '%'.$this->residentSearch.'%'))->limit(12)->get()->map(fn ($r) => ['value' => $r->id, 'label' => $r->full_name, 'description' => 'NIK '.substr($r->nik, -4)])->all();
    }

    private function villageOptions(): array
    {
        $term = trim($this->villageSearch);
        if (mb_strlen($term) < 2) {
            return [];
        }

        return app(FisheryScope::class)->villages($this->user())
            ->where(fn (Builder $query) => $query->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')->limit(15)->get(['id', 'name', 'code'])
            ->map(fn ($village) => ['value' => $village->id, 'label' => $village->name, 'description' => $village->code])->all();
    }

    private function authorizeAction(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission) && $this->villageId && app(FisheryScope::class)->allowsVillage($this->user(), $this->villageId), 403);
    }

    private function authorizeFormType(string $type): void
    {
        $permissions = match ($type) {
            'group' => $this->editingUid ? ['perikanan.manage', 'perikanan.manage_group'] : ['perikanan.manage'],
            'trip', 'cycle', 'harvest', 'application' => ['perikanan.submit'],
            default => ['perikanan.manage'],
        };
        abort_unless(collect($permissions)->contains(fn (string $permission) => $this->user()->hasPermission($permission)) && $this->villageId && app(FisheryScope::class)->allowsVillage($this->user(), $this->villageId), 403);
    }

    private function user(): User
    {
        return auth()->user() ?? User::findOrFail(session('smart_village_user_id'));
    }

    private function resetList(): void
    {
        $this->search = '';
        $this->page = 1;
        $this->closeForm();
        $this->closeDetail();
    }

    private function sections(): array
    {
        return ['fishery_dashboard', 'fishery_actors', 'fishery_groups', 'fishery_vessels', 'fishery_facilities', 'fishery_capture', 'fishery_culture', 'fishery_assistance', 'fishery_reports'];
    }

    private function typeForSection(): string
    {
        return ['fishery_actors' => 'actor', 'fishery_groups' => 'group', 'fishery_vessels' => 'vessel', 'fishery_facilities' => 'facility', 'fishery_capture' => 'trip', 'fishery_culture' => 'cycle', 'fishery_assistance' => 'application'][$this->section] ?? abort(404);
    }

    private function sectionTitle(): string
    {
        return ['fishery_actors' => 'Pelaku Perikanan', 'fishery_groups' => 'Kelompok Perikanan', 'fishery_vessels' => 'Armada & Alat Tangkap', 'fishery_facilities' => 'Unit Budidaya', 'fishery_capture' => 'Produksi Tangkap', 'fishery_culture' => 'Produksi Budidaya', 'fishery_assistance' => 'Bantuan Perikanan'][$this->section] ?? 'Perikanan';
    }
}
