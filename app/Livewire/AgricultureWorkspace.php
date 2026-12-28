<?php

namespace App\Livewire;

use App\Actions\ManageAgricultureAssistance;
use App\Actions\RecordUserActivity;
use App\Models\AgricultureAssistanceApplication;
use App\Models\AgricultureAssistanceProgram;
use App\Models\AgricultureCommodity;
use App\Models\AgricultureCultivation;
use App\Models\AgricultureFarmer;
use App\Models\AgricultureGroup;
use App\Models\AgricultureHarvest;
use App\Models\AgricultureLand;
use App\Models\AgricultureLandActor;
use App\Models\AgricultureSeason;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Models\VillageOrganization;
use App\Support\AgricultureScope;
use App\Support\MapConfiguration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class AgricultureWorkspace extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $section = 'agriculture_dashboard';

    #[Locked]
    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $groupMemberSearch = '';

    public string $search = '';

    public int $page = 1;

    public int $reportYear = 2026;

    public bool $formOpen = false;

    public $groupLogo = null;

    public $groupDeedDocument = null;

    public ?string $existingGroupLogoUrl = null;

    public ?string $existingGroupDeedName = null;

    public $proposalDocument = null;

    public $supportingDocument = null;

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    #[Locked]
    public string $formType = '';

    public array $form = [];

    public string $residentSearch = '';

    public string $decisionNotes = '';

    public string $distributionDate = '';

    public float $distributionQuantity = 0;

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(string $section = 'agriculture_dashboard'): void
    {
        abort_unless($this->user()->hasPermission('pertanian.view'), 403);
        abort_unless(in_array($section, $this->sections(), true), 404);
        $this->section = $section;
        $this->reportYear = (int) now()->year;
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, AgricultureScope $scope): void
    {
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->resetList();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedFormRecipientType(string $value): void
    {
        if ($this->formType !== 'application') {
            return;
        }

        if ($value === 'FARMER') {
            $this->form['agriculture_group_id'] = null;
        } else {
            $this->form['agriculture_farmer_id'] = null;
        }
        $this->resetValidation(['form.agriculture_farmer_id', 'form.agriculture_group_id']);
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page = min($this->page + 1, $this->table()['lastPage']);
    }

    public function openCreate(?string $type = null): void
    {
        $type ??= $this->typeForSection();
        $this->authorizeAction($type === 'application' ? 'pertanian.submit' : 'pertanian.manage');
        abort_unless($this->villageId, 422);
        $this->formType = $type;
        $this->editingUid = null;
        $this->detailUid = null;
        $this->form = match ($type) {
            'farmer' => ['resident_id' => null, 'livelihood_type' => 'FARMER', 'experience_years' => 0, 'is_active' => true, 'notes' => ''],
            'group' => ['code' => '', 'name' => '', 'chair_farmer_id' => null, 'member_ids' => [], 'legal_basis_number' => '', 'established_at' => '', 'is_active' => true, 'notes' => ''],
            'land' => ['village_land_parcel_id' => null, 'owner_farmer_id' => null, 'operator_farmer_id' => null, 'agriculture_group_id' => null, 'code' => '', 'name' => '', 'area_sqm' => '', 'soil_type' => '', 'irrigation_type' => '', 'latitude' => '', 'longitude' => '', 'notes' => ''],
            'season' => ['name' => 'Musim Tanam '.now()->year, 'year' => now()->year, 'starts_at' => '', 'ends_at' => '', 'status' => 'PLANNED', 'notes' => ''],
            'cultivation' => ['agriculture_land_id' => null, 'agriculture_commodity_id' => null, 'agriculture_season_id' => null, 'planting_date' => '', 'planted_area_sqm' => '', 'estimated_harvest_date' => '', 'status' => 'PLANTED', 'notes' => ''],
            'program' => ['name' => '', 'type' => 'SEED', 'distribution_unit' => 'kg', 'period' => (string) now()->year, 'opens_at' => '', 'closes_at' => '', 'eligibility_notes' => '', 'status' => 'OPEN'],
            'application' => ['agriculture_assistance_program_id' => null, 'recipient_type' => 'FARMER', 'agriculture_farmer_id' => null, 'agriculture_group_id' => null, 'requested_quantity' => '', 'proposal_notes' => '', 'requirements_checklist' => []],
            default => abort(404),
        };
        $this->residentSearch = '';
        $this->groupMemberSearch = '';
        $this->groupLogo = null;
        $this->groupDeedDocument = null;
        $this->existingGroupLogoUrl = null;
        $this->existingGroupDeedName = null;
        $this->proposalDocument = null;
        $this->supportingDocument = null;
        $this->formOpen = true;
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeAction('pertanian.manage');
        $type = $this->typeForSection();
        abort_if(in_array($type, ['application'], true), 404);
        $record = $this->record($type, $uid);
        $this->formType = $type;
        $this->editingUid = $uid;
        $this->form = collect($record->getAttributes())->except(['id', 'uid', 'village_id', 'created_at', 'updated_at', 'created_by'])->map(fn ($v) => $v ?? '')->all();
        foreach (['starts_at', 'ends_at', 'planting_date', 'estimated_harvest_date', 'opens_at', 'closes_at'] as $field) {
            if (($record->{$field} ?? null)) {
                $this->form[$field] = $record->{$field}->format('Y-m-d');
            }
        }
        if ($type === 'farmer') {
            $this->residentSearch = $record->resident?->full_name ?? '';
        }
        if ($type === 'group') {
            $record->loadMissing('organization');
            $this->form += $record->organization?->only(['name', 'legal_basis_number', 'is_active', 'notes']) ?? [];
            $this->form['established_at'] = $record->organization?->established_at?->format('Y-m-d') ?? '';
            $this->form['member_ids'] = $record->members()->pluck('agriculture_farmers.id')->map(fn ($id) => (string) $id)->all();
            $this->groupMemberSearch = '';
            $this->groupLogo = null;
            $this->groupDeedDocument = null;
            $this->existingGroupLogoUrl = $record->organization?->logo_path
                ? route('village-organizations.logo', $record->organization->uid)
                : null;
            $this->existingGroupDeedName = $record->organization?->deed_document_name
                ?: ($record->organization?->deed_document_path ? basename($record->organization->deed_document_path) : null);
        }
        if ($type === 'land') {
            $record->loadMissing(['ownerActor', 'operatorActor']);
            $this->form['owner_farmer_id'] = $record->ownerActor?->agriculture_farmer_id;
            $this->form['operator_farmer_id'] = $record->operatorActor?->agriculture_farmer_id;
        }
        $this->formOpen = true;
    }

    public function openHarvest(string $uid): void
    {
        $this->authorizeAction('pertanian.manage');
        $cultivation = $this->cultivations()->where('uid', $uid)->firstOrFail();
        $this->formType = 'harvest';
        $this->editingUid = $cultivation->uid;
        $this->form = ['harvested_at' => now()->toDateString(), 'quantity' => '', 'unit' => $cultivation->commodity->harvest_unit, 'quality_grade' => '', 'farmgate_price' => '', 'notes' => ''];
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->form = [];
        $this->residentSearch = '';
        $this->groupLogo = null;
        $this->groupDeedDocument = null;
        $this->existingGroupLogoUrl = null;
        $this->existingGroupDeedName = null;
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
        $this->distributionDate = '';
        $this->distributionQuantity = 0;
    }

    public function selectResident(int $id): void
    {
        $resident = Resident::query()->where('village_id', $this->villageId)->findOrFail($id);
        $this->form['resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
    }

    public function save(RecordUserActivity $activity): void
    {
        $this->authorizeAction($this->formType === 'application' ? 'pertanian.submit' : 'pertanian.manage');

        try {
            $record = match ($this->formType) {
                'farmer' => $this->saveFarmer(), 'group' => $this->saveGroup(), 'land' => $this->saveLand(),
                'season' => $this->saveSeason(), 'cultivation' => $this->saveCultivation(),
                'harvest' => $this->saveHarvest(), 'program' => $this->saveProgram(), 'application' => $this->saveApplication(),
                default => abort(404),
            };
            $verb = $this->editingUid ? 'diperbarui' : ($this->formType === 'application' ? 'diajukan' : 'ditambahkan');
            $activity->handle($this->user(), 'AGRICULTURE_'.str($this->formType)->upper().'_SAVED', 'Data '.str($this->formType)->headline().' pertanian '.$verb.'.', $record, villageId: $this->villageId);
            $this->closeForm();
            $this->notice = 'Data berhasil '.$verb.'.';
            $this->flash++;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if (app()->runningUnitTests()) {
                throw $e;
            }
            report($e);
            $this->error = 'Data tidak dapat disimpan. Periksa kembali isian Anda.';
            $this->flash++;
        }
    }

    public function transitionAssistance(string $uid, string $target, ManageAgricultureAssistance $manager): void
    {
        $application = $this->applicationQuery()->where('uid', $uid)->firstOrFail();
        $manager->transition($this->user(), $application, $target, $this->decisionNotes ?: null, $this->distributionQuantity ?: null, $this->distributionDate ?: null);
        $this->notice = 'Status bantuan berhasil diperbarui.';
        $this->flash++;
        $this->closeDetail();
    }

    private function saveFarmer(): AgricultureFarmer
    {
        $data = $this->validate(['form.resident_id' => ['required', 'integer'], 'form.livelihood_type' => ['required', Rule::in(['FARMER', 'FARM_LABORER'])], 'form.experience_years' => ['required', 'integer', 'min:0', 'max:100'], 'form.is_active' => ['boolean'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        Resident::query()->where('village_id', $this->villageId)->findOrFail($data['resident_id']);
        $duplicate = AgricultureFarmer::query()->where('village_id', $this->villageId)->where('resident_id', $data['resident_id'])->when($this->editingUid, fn ($q) => $q->where('uid', '!=', $this->editingUid))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['form.resident_id' => 'Penduduk ini sudah terdaftar sebagai petani.']);
        }

        return $this->persist(AgricultureFarmer::class, $data);
    }

    private function saveGroup(): AgricultureGroup
    {
        $validated = $this->validate([
            'form.code' => ['required', 'string', 'max:32'],
            'form.name' => ['required', 'string', 'max:255'],
            'form.chair_farmer_id' => ['nullable', 'integer'],
            'form.member_ids' => ['array'],
            'form.member_ids.*' => ['integer'],
            'form.legal_basis_number' => ['nullable', 'string', 'max:255'],
            'form.established_at' => ['nullable', 'date'],
            'form.is_active' => ['boolean'],
            'form.notes' => ['nullable', 'string', 'max:2000'],
            'groupLogo' => ['nullable', 'image', 'max:2048'],
            'groupDeedDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $data = $validated['form'];
        $memberIds = collect($data['member_ids'] ?? [])->map(fn ($id) => (int) $id)->unique();
        unset($data['member_ids']);
        if ($data['chair_farmer_id'] ?? null) {
            $this->farmers()->findOrFail($data['chair_farmer_id']);
            $memberIds->push((int) $data['chair_farmer_id']);
        }
        $memberIds->each(fn (int $id) => $this->farmers()->findOrFail($id));

        return DB::transaction(function () use ($data, $memberIds) {
            $organizationData = collect($data)->only(['name', 'legal_basis_number', 'established_at', 'is_active', 'notes'])->all();
            $groupData = collect($data)->only(['code', 'chair_farmer_id'])->all();
            $group = $this->editingUid ? $this->groups()->with('organization')->where('uid', $this->editingUid)->firstOrFail() : new AgricultureGroup;
            $organization = $group->organization ?: new VillageOrganization(['village_id' => $this->villageId, 'type' => 'FARMER_GROUP']);
            $organization->fill($organizationData + ['village_id' => $this->villageId, 'type' => 'FARMER_GROUP']);

            if ($this->groupLogo) {
                if ($organization->logo_path && Storage::disk('local')->exists($organization->logo_path)) {
                    Storage::disk('local')->delete($organization->logo_path);
                }
                $organization->logo_path = $this->groupLogo->store("village-organizations/logos/{$this->villageId}", 'local');
                $organization->logo_mime = $this->groupLogo->getMimeType();
            }

            if ($this->groupDeedDocument) {
                if ($organization->deed_document_path && Storage::disk('local')->exists($organization->deed_document_path)) {
                    Storage::disk('local')->delete($organization->deed_document_path);
                }
                $organization->deed_document_path = $this->groupDeedDocument->store("village-organizations/deeds/{$this->villageId}", 'local');
                $organization->deed_document_name = $this->groupDeedDocument->getClientOriginalName();
                $organization->deed_document_mime = $this->groupDeedDocument->getMimeType();
                $organization->deed_document_size = $this->groupDeedDocument->getSize();
            }

            $organization->save();
            $group->fill($groupData + ['village_id' => $this->villageId, 'village_organization_id' => $organization->id]);
            $group->save();
            $group->members()->sync($memberIds->unique()->mapWithKeys(fn (int $id) => [$id => ['role' => 'MEMBER', 'joined_at' => $organization->established_at, 'is_active' => true]])->all());
            $this->groupLogo = null;
            $this->groupDeedDocument = null;

            return $group->fresh('organization');
        });
    }

    private function saveLand(): AgricultureLand
    {
        $data = $this->validate(['form.village_land_parcel_id' => ['nullable', 'integer'], 'form.owner_farmer_id' => ['nullable', 'integer'], 'form.operator_farmer_id' => ['required', 'integer'], 'form.agriculture_group_id' => ['nullable', 'integer'], 'form.code' => ['required', 'string', 'max:32'], 'form.name' => ['required', 'string', 'max:255'], 'form.area_sqm' => ['required', 'numeric', 'gt:0'], 'form.soil_type' => ['nullable', 'string', 'max:255'], 'form.irrigation_type' => ['nullable', Rule::in(['IRRIGATED', 'RAINFED', 'PUMP', 'TIDAL', 'OTHER'])], 'form.latitude' => ['nullable', 'numeric', 'between:-90,90'], 'form.longitude' => ['nullable', 'numeric', 'between:-180,180'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $this->farmers()->findOrFail($data['operator_farmer_id']);
        if ($data['owner_farmer_id'] ?? null) {
            $this->farmers()->findOrFail($data['owner_farmer_id']);
        }
        if ($data['agriculture_group_id'] ?? null) {
            $this->groups()->findOrFail($data['agriculture_group_id']);
        }
        if ($data['village_land_parcel_id'] ?? null) {
            abort_unless($this->user()->hasPermission('tanah_di_desa.view'), 403);
            VillageLandParcel::query()->where('village_id', $this->villageId)->findOrFail($data['village_land_parcel_id']);
        }

        $ownerId = $data['owner_farmer_id'] ?: null;
        $operatorId = (int) $data['operator_farmer_id'];
        $data['village_land_parcel_id'] = $data['village_land_parcel_id'] ?: null;
        $data['agriculture_group_id'] = $data['agriculture_group_id'] ?: null;
        unset($data['owner_farmer_id'], $data['operator_farmer_id']);

        return DB::transaction(function () use ($data, $ownerId, $operatorId) {
            $land = $this->persist(AgricultureLand::class, $data);
            $this->replaceActiveLandActor($land, 'OWNER', $ownerId ? (int) $ownerId : null);
            $this->replaceActiveLandActor($land, 'OPERATOR', $operatorId);

            return $land->fresh(['owner', 'operator']);
        });
    }

    private function saveSeason(): AgricultureSeason
    {
        $data = $this->validate(['form.name' => ['required', 'string', 'max:255'], 'form.year' => ['required', 'integer', 'between:2000,2100'], 'form.starts_at' => ['required', 'date'], 'form.ends_at' => ['required', 'date', 'after_or_equal:form.starts_at'], 'form.status' => ['required', Rule::in(['PLANNED', 'ACTIVE', 'CLOSED'])], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];

        return $this->persist(AgricultureSeason::class, $data);
    }

    private function saveCultivation(): AgricultureCultivation
    {
        $data = $this->validate(['form.agriculture_land_id' => ['required', 'integer'], 'form.agriculture_commodity_id' => ['required', 'integer'], 'form.agriculture_season_id' => ['required', 'integer'], 'form.planting_date' => ['required', 'date'], 'form.planted_area_sqm' => ['required', 'numeric', 'gt:0'], 'form.estimated_harvest_date' => ['nullable', 'date', 'after_or_equal:form.planting_date'], 'form.status' => ['required', Rule::in(['PLANNED', 'PLANTED', 'FAILED'])], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $land = $this->lands()->findOrFail($data['agriculture_land_id']);
        $season = $this->seasons()->findOrFail($data['agriculture_season_id']);
        AgricultureCommodity::query()->where('is_active', true)->findOrFail($data['agriculture_commodity_id']);
        if ((float) $data['planted_area_sqm'] > (float) $land->area_sqm) {
            throw ValidationException::withMessages(['form.planted_area_sqm' => 'Luas tanam melebihi luas lahan.']);
        }
        if ($data['planting_date'] < $season->starts_at->toDateString() || $data['planting_date'] > $season->ends_at->toDateString()) {
            throw ValidationException::withMessages(['form.planting_date' => 'Tanggal tanam harus berada dalam periode musim.']);
        }
        if (! $this->editingUid) {
            $data['cycle_number'] = (int) AgricultureCultivation::query()
                ->where('agriculture_land_id', $data['agriculture_land_id'])
                ->where('agriculture_commodity_id', $data['agriculture_commodity_id'])
                ->where('agriculture_season_id', $data['agriculture_season_id'])
                ->max('cycle_number') + 1;
        }

        return $this->persist(AgricultureCultivation::class, $data + ['created_by' => $this->user()->id]);
    }

    private function saveHarvest(): AgricultureHarvest
    {
        $data = $this->validate(['form.harvested_at' => ['required', 'date'], 'form.quantity' => ['required', 'numeric', 'gt:0'], 'form.unit' => ['required', 'string', 'max:16'], 'form.quality_grade' => ['nullable', 'string', 'max:24'], 'form.farmgate_price' => ['nullable', 'numeric', 'min:0'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $cultivation = $this->cultivations()->where('uid', $this->editingUid)->firstOrFail();
        if ($data['harvested_at'] < $cultivation->planting_date->toDateString()) {
            throw ValidationException::withMessages(['form.harvested_at' => 'Tanggal panen tidak boleh mendahului tanggal tanam.']);
        }

        return DB::transaction(function () use ($cultivation, $data) {
            $harvest = $cultivation->harvests()->create($data + ['recorded_by' => $this->user()->id]);
            $cultivation->update(['status' => 'HARVESTED']);

            return $harvest;
        });
    }

    private function saveProgram(): AgricultureAssistanceProgram
    {
        $data = $this->validate(['form.name' => ['required', 'string', 'max:255'], 'form.type' => ['required', Rule::in(['SEED', 'FERTILIZER', 'MACHINERY', 'IRRIGATION', 'CAPITAL', 'OTHER'])], 'form.distribution_unit' => ['required', 'string', 'max:24'], 'form.period' => ['required', 'string', 'max:64'], 'form.opens_at' => ['required', 'date'], 'form.closes_at' => ['required', 'date', 'after_or_equal:form.opens_at'], 'form.eligibility_notes' => ['nullable', 'string', 'max:3000'], 'form.status' => ['required', Rule::in(['DRAFT', 'OPEN', 'CLOSED'])]])['form'];

        return $this->persist(AgricultureAssistanceProgram::class, $data);
    }

    private function saveApplication(): AgricultureAssistanceApplication
    {
        $validated = $this->validate([
            'form.agriculture_assistance_program_id' => ['required', 'integer'],
            'form.recipient_type' => ['required', Rule::in(['FARMER', 'GROUP'])],
            'form.agriculture_farmer_id' => ['exclude_unless:form.recipient_type,FARMER', 'required', 'integer'],
            'form.agriculture_group_id' => ['exclude_unless:form.recipient_type,GROUP', 'required', 'integer'],
            'form.requested_quantity' => ['required', 'numeric', 'gt:0'],
            'form.proposal_notes' => ['nullable', 'string', 'max:3000'],
            'form.requirements_checklist' => ['nullable', 'array'],
            'form.requirements_checklist.*' => ['string', Rule::in(array_keys(AgricultureAssistanceApplication::REQUIREMENT_OPTIONS))],
            'proposalDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'supportingDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $data = $validated['form'];
        $data['requirements_checklist'] = array_values($data['requirements_checklist'] ?? []);
        $program = $this->programs()->where('status', 'OPEN')->findOrFail($data['agriculture_assistance_program_id']);
        if (($program->opens_at && now()->toDateString() < $program->opens_at->toDateString()) || ($program->closes_at && now()->toDateString() > $program->closes_at->toDateString())) {
            throw ValidationException::withMessages(['form.agriculture_assistance_program_id' => 'Program tidak berada dalam periode pengajuan.']);
        }
        if ($data['recipient_type'] === 'FARMER') {
            $this->farmers()->findOrFail($data['agriculture_farmer_id']);
            $data['agriculture_group_id'] = null;
        } else {
            $this->groups()->findOrFail($data['agriculture_group_id']);
            $data['agriculture_farmer_id'] = null;
        }
        unset($data['recipient_type']);
        $duplicate = AgricultureAssistanceApplication::query()->where('agriculture_assistance_program_id', $program->id)->where('agriculture_farmer_id', $data['agriculture_farmer_id'])->where('agriculture_group_id', $data['agriculture_group_id'])->where('status', '!=', 'REJECTED')->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['form.recipient_type' => 'Penerima sudah memiliki pengajuan aktif pada program ini.']);
        }

        if ($this->proposalDocument) {
            $data['proposal_document_path'] = $this->proposalDocument->store("agriculture/assistance/{$this->villageId}", 'local');
            $data['proposal_document_name'] = $this->proposalDocument->getClientOriginalName();
        }
        if ($this->supportingDocument) {
            $data['supporting_document_path'] = $this->supportingDocument->store("agriculture/assistance/{$this->villageId}", 'local');
            $data['supporting_document_name'] = $this->supportingDocument->getClientOriginalName();
        }

        return DB::transaction(function () use ($data) {
            $application = AgricultureAssistanceApplication::query()->create($data + ['status' => 'SUBMITTED', 'submitted_by' => $this->user()->id]);
            $application->events()->create(['actor_id' => $this->user()->id, 'from_status' => null, 'to_status' => 'SUBMITTED', 'notes' => $application->proposal_notes, 'occurred_at' => now()]);
            $this->proposalDocument = null;
            $this->supportingDocument = null;

            return $application;
        });
    }

    private function persist(string $class, array $data)
    {
        $record = $this->editingUid ? $this->scoped($class::query())->where('uid', $this->editingUid)->firstOrFail() : new $class;
        $record->fill($data + ['village_id' => $this->villageId]);
        $record->save();

        return $record;
    }

    private function replaceActiveLandActor(AgricultureLand $land, string $role, ?int $farmerId): void
    {
        $current = $land->actors()->where('role', $role)->where('is_active', true)->first();
        if ($current && (int) $current->agriculture_farmer_id === $farmerId) {
            return;
        }
        if ($current) {
            $current->update(['is_active' => false, 'valid_until' => now()->toDateString()]);
        }
        if (! $farmerId) {
            return;
        }
        AgricultureLandActor::query()->create([
            'agriculture_land_id' => $land->id,
            'agriculture_farmer_id' => $farmerId,
            'role' => $role,
            'is_active' => true,
            'valid_from' => now()->toDateString(),
        ]);
    }

    public function render(): View
    {
        $isForm = $this->formOpen;
        $village = $this->villageId ? Village::query()->with('district.regency')->find($this->villageId) : null;

        return view('livewire.agriculture-workspace', [
            'table' => $this->table(),
            'stats' => in_array($this->section, ['agriculture_dashboard', 'agriculture_reports'], true) ? $this->stats() : ['farmers' => 0, 'groups' => 0, 'land' => 0, 'harvest' => 0, 'pending' => 0],
            'detail' => $this->detail(),
            'sectionTitle' => $this->sectionTitle(),
            'villageOptions' => $this->villageOptions(),
            'residentOptions' => $this->residentOptions(),
            'groupMemberOptions' => $this->formType === 'group' ? $this->groupMemberOptions() : [],
            'farmers' => $isForm ? $this->farmers()->with('resident')->orderBy('id')->get() : collect(),
            'groups' => $isForm ? $this->groups()->with('organization')->orderBy('code')->get() : collect(),
            'lands' => $isForm ? $this->lands()->orderBy('name')->get() : collect(),
            'seasons' => $isForm ? $this->seasons()->orderByDesc('year')->get() : collect(),
            'commodities' => $isForm ? AgricultureCommodity::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'programs' => $isForm ? $this->programs()->orderByDesc('opens_at')->get() : collect(),
            'landParcels' => $isForm && $this->villageId && $this->user()->hasPermission('tanah_di_desa.view') ? VillageLandParcel::query()->where('village_id', $this->villageId)->orderBy('id')->get() : collect(),
            'mapPickerOptions' => ($isForm && $this->formType === 'land' && $village)
                ? MapConfiguration::options($this->user(), $village, null, ['editable' => true, 'selectionZoom' => 16])
                : null,
            'canManage' => $this->user()->hasPermission('pertanian.manage'),
            'canSubmit' => $this->user()->hasPermission('pertanian.submit'),
            'canVerify' => $this->user()->hasPermission('pertanian.verify'),
            'canApprove' => $this->user()->hasPermission('pertanian.approve'),
            'canDistribute' => $this->user()->hasPermission('pertanian.distribute'),
            'canExport' => $this->user()->hasPermission('pertanian.export'),
        ]);
    }

    private function villageOptions(): array
    {
        if (mb_strlen(trim($this->villageSearch)) < 2) {
            return [];
        }

        return app(AgricultureScope::class)->villages($this->user())
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$this->villageSearch.'%')
                ->orWhere('code', 'like', '%'.$this->villageSearch.'%'))
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn ($village): array => ['value' => $village->id, 'label' => $village->name, 'description' => $village->code])
            ->all();
    }

    private function table(): array
    {
        if (! $this->villageId || in_array($this->section, ['agriculture_dashboard', 'agriculture_reports'], true)) {
            return ['rows' => collect(), 'total' => 0, 'from' => 0, 'to' => 0, 'page' => 1, 'lastPage' => 1];
        }
        $query = match ($this->section) {
            'agriculture_farmers' => $this->farmers()->with('resident.hamlet')->when($this->search, fn ($q) => $q->whereHas('resident', fn ($r) => $r->where('full_name', 'like', '%'.$this->search.'%')->orWhere('nik', 'like', '%'.$this->search.'%'))),
            'agriculture_groups' => $this->groups()->with(['organization', 'chair.resident', 'members'])->when($this->search, fn ($q) => $q->where(fn ($n) => $n->where('code', 'like', '%'.$this->search.'%')->orWhereHas('organization', fn ($o) => $o->where('name', 'like', '%'.$this->search.'%')))),
            'agriculture_lands' => $this->lands()->with(['operator.resident', 'owner.resident', 'group.organization'])->when($this->search, fn ($q) => $q->where(fn ($n) => $n->where('name', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%'))),
            'agriculture_cultivations' => $this->cultivations()->with(['land', 'commodity', 'season', 'harvests'])->when($this->search, fn ($q) => $q->where(fn ($nested) => $nested->whereHas('land', fn ($n) => $n->where('name', 'like', '%'.$this->search.'%'))->orWhereHas('commodity', fn ($n) => $n->where('name', 'like', '%'.$this->search.'%')))),
            'agriculture_assistance' => $this->applicationQuery()->with(['program', 'farmer.resident', 'group.organization', 'distributions'])->when($this->search, fn ($q) => $q->whereHas('program', fn ($n) => $n->where('name', 'like', '%'.$this->search.'%'))),
            default => $this->seasons()->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')),
        };
        $p = $query->latest('id')->paginate(10, ['*'], 'page', $this->page);

        return ['rows' => collect($p->items()), 'total' => $p->total(), 'from' => $p->firstItem() ?? 0, 'to' => $p->lastItem() ?? 0, 'page' => $p->currentPage(), 'lastPage' => $p->lastPage()];
    }

    private function stats(): array
    {
        if (! $this->villageId) {
            return ['farmers' => 0, 'groups' => 0, 'land' => 0, 'harvest' => 0, 'pending' => 0];
        }

        return Cache::remember("agri_stats_{$this->villageId}", 30, function () {
            return [
                'farmers' => $this->farmers()->where('is_active', true)->count(),
                'groups' => $this->groups()->whereHas('organization', fn ($q) => $q->where('is_active', true))->count(),
                'land' => (float) $this->lands()->sum('area_sqm'),
                'harvest' => (float) $this->harvests()->sum('quantity'),
                'pending' => $this->applicationQuery()->whereIn('status', ['SUBMITTED', 'VERIFIED', 'APPROVED'])->count(),
            ];
        });
    }

    private function detail(): mixed
    {
        if (! $this->detailUid || ! $this->villageId) {
            return null;
        }

        return match ($this->section) {
            'agriculture_farmers' => $this->farmers()->with('resident')->where('uid', $this->detailUid)->firstOrFail(),
            'agriculture_groups' => $this->groups()->with(['organization', 'chair.resident', 'members.resident'])->where('uid', $this->detailUid)->firstOrFail(),
            'agriculture_lands' => $this->lands()->with(['operator.resident', 'owner.resident', 'group.organization'])->where('uid', $this->detailUid)->firstOrFail(),
            'agriculture_cultivations' => $this->cultivations()->with(['land', 'commodity', 'season', 'harvests'])->where('uid', $this->detailUid)->firstOrFail(),
            'agriculture_assistance' => $this->applicationQuery()->with(['program', 'farmer.resident', 'group.organization', 'distributions', 'events.actor'])->where('uid', $this->detailUid)->firstOrFail(),
            default => $this->seasons()->where('uid', $this->detailUid)->firstOrFail(),
        };
    }

    private function record(string $type, string $uid): mixed
    {
        return $this->scoped(match ($type) {
            'farmer' => AgricultureFarmer::query(),'group' => AgricultureGroup::query(),'land' => AgricultureLand::query(),'season' => AgricultureSeason::query(),'cultivation' => AgricultureCultivation::query(),'program' => AgricultureAssistanceProgram::query(),default => abort(404)
        })->where('uid', $uid)->firstOrFail();
    }

    private function scoped(Builder $query): Builder
    {
        $query = app(AgricultureScope::class)->apply($this->user(), $query);

        return match ($query->getModel()::class) {
            AgricultureCultivation::class => $query->whereHas('land', fn ($q) => $q->where('village_id', $this->villageId)),
            AgricultureAssistanceApplication::class => $query->whereHas('program', fn ($q) => $q->where('village_id', $this->villageId)),
            default => $query->where('village_id', $this->villageId),
        };
    }

    private function farmers(): Builder
    {
        return $this->scoped(AgricultureFarmer::query());
    }

    private function groups(): Builder
    {
        return $this->scoped(AgricultureGroup::query());
    }

    private function lands(): Builder
    {
        return $this->scoped(AgricultureLand::query());
    }

    private function seasons(): Builder
    {
        return $this->scoped(AgricultureSeason::query());
    }

    private function cultivations(): Builder
    {
        return $this->scoped(AgricultureCultivation::query());
    }

    private function programs(): Builder
    {
        return $this->scoped(AgricultureAssistanceProgram::query());
    }

    private function applicationQuery(): Builder
    {
        return $this->scoped(AgricultureAssistanceApplication::query());
    }

    private function harvests(): Builder
    {
        return AgricultureHarvest::query()->whereHas('cultivation', fn ($q) => $q->whereIn('id', $this->cultivations()->select('agriculture_cultivations.id')));
    }

    public function addGroupMember(string $farmerId): void
    {
        abort_unless(ctype_digit($farmerId) && $this->villageId, 422);
        $this->farmers()->findOrFail((int) $farmerId);
        $ids = collect($this->form['member_ids'] ?? [])->map(fn ($id) => (string) $id);
        if (! $ids->contains((string) $farmerId)) {
            $ids->push((string) $farmerId);
        }
        $this->form['member_ids'] = $ids->values()->all();
        $this->groupMemberSearch = '';
    }

    public function removeGroupMember(string $farmerId): void
    {
        $this->form['member_ids'] = collect($this->form['member_ids'] ?? [])
            ->map(fn ($id) => (string) $id)
            ->reject(fn ($id) => $id === (string) $farmerId)
            ->values()
            ->all();
    }

    private function groupMemberOptions(): array
    {
        $term = trim($this->groupMemberSearch);
        if (! $this->villageId || mb_strlen($term) < 2) {
            return [];
        }

        $selectedIds = collect($this->form['member_ids'] ?? [])->map(fn ($id) => (int) $id)->all();

        return $this->farmers()
            ->with('resident')
            ->when($selectedIds !== [], fn ($q) => $q->whereNotIn('id', $selectedIds))
            ->whereHas('resident', fn ($q) => $q->where('full_name', 'like', '%'.$term.'%')->orWhere('nik', 'like', '%'.$term.'%'))
            ->limit(20)
            ->get()
            ->map(fn (AgricultureFarmer $farmer) => [
                'value' => (string) $farmer->id,
                'label' => $farmer->resident?->full_name ?? 'Petani #'.$farmer->id,
                'description' => $farmer->resident?->nik ? 'NIK '.\App\Support\SensitiveData::maskIdentifier($farmer->resident->nik) : '',
            ])
            ->all();
    }

    private function residentOptions(): array
    {
        return ! $this->villageId ? [] : Resident::query()->where('village_id', $this->villageId)->where('life_status', 'ALIVE')->when(mb_strlen(trim($this->residentSearch)) >= 2, fn ($q) => $q->where(fn ($n) => $n->where('full_name', 'like', '%'.trim($this->residentSearch).'%')->orWhere('nik', 'like', '%'.trim($this->residentSearch).'%')))->when(mb_strlen(trim($this->residentSearch)) < 2, fn ($q) => $q->whereRaw('1=0'))->limit(20)->get()->map(fn ($r) => ['value' => $r->id, 'label' => $r->full_name, 'description' => 'NIK '.$r->nik])->all();
    }

    private function authorizeAction(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission) && $this->villageId && app(AgricultureScope::class)->allowsVillage($this->user(), $this->villageId), 403);
    }

    private function user(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User, 401);

        return $u;
    }

    private function resetList(): void
    {
        $this->search = '';
        $this->page = 1;
        $this->detailUid = null;
        $this->closeForm();
    }

    private function sections(): array
    {
        return ['agriculture_dashboard', 'agriculture_farmers', 'agriculture_groups', 'agriculture_lands', 'agriculture_seasons', 'agriculture_cultivations', 'agriculture_assistance', 'agriculture_reports'];
    }

    private function typeForSection(): string
    {
        return ['agriculture_farmers' => 'farmer', 'agriculture_groups' => 'group', 'agriculture_lands' => 'land', 'agriculture_seasons' => 'season', 'agriculture_cultivations' => 'cultivation', 'agriculture_assistance' => 'application'][$this->section] ?? abort(404);
    }

    private function sectionTitle(): string
    {
        return ['agriculture_dashboard' => 'Dashboard Pertanian', 'agriculture_farmers' => 'Data Petani', 'agriculture_groups' => 'Kelompok Tani', 'agriculture_lands' => 'Lahan Pertanian', 'agriculture_seasons' => 'Musim Tanam', 'agriculture_cultivations' => 'Tanam & Panen', 'agriculture_assistance' => 'Bantuan Pertanian', 'agriculture_reports' => 'Laporan Pertanian'][$this->section];
    }
}
