<?php

namespace App\Livewire;

use App\Actions\AttachVillageLandSurveyMedia;
use App\Actions\ManageVillageLandParcel;
use App\Actions\ManageVillageLandRegistry;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\Hamlet;
use App\Models\Institution;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageLandDispute;
use App\Models\VillageLandLegality;
use App\Models\VillageLandParcel;
use App\Models\VillageLandParcelSurvey;
use App\Support\AdministrationScope;
use App\Support\SensitiveData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class VillageLands extends Component
{
    use InteractsWithAdministrationVillage;
    use WithFileUploads;

    public string $search = '';

    public string $ownerFilter = 'ALL';

    public int $page = 1;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    #[Locked]
    public ?int $registerVillageId = null;

    public string $residentSearch = '';

    public string $selectedResidentLabel = '';

    public bool $formOpen = false;

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    #[Locked]
    public ?int $editingVersion = null;

    public array $form = [];

    public array $rightAllocations = [];

    public array $useAllocations = [];

    public bool $registryFormOpen = false;

    #[Locked]
    public ?string $registryMode = null;

    public array $registryForm = [];

    public string $geometryGeoJson = '';

    public bool $mediaFormOpen = false;

    #[Locked]
    public ?string $mediaSurveyUid = null;

    public mixed $mediaFile = null;

    public string $mediaKind = 'SURVEY_PHOTO';

    public array $ownershipProof = [];

    public mixed $ownershipProofFile = null;

    public mixed $legalityFile = null;

    public bool $assignmentFormOpen = false;

    public array $assignmentForm = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.view'), 403);
        if ($this->user()->scope_type === 'village') {
            $village = Village::find($this->user()->scope_id);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        }
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedRegisterVillageSearch(): void
    {
        if ($this->registerVillageSearch !== $this->selectedRegisterVillageLabel) {
            $this->registerVillageId = null;
            $this->selectedRegisterVillageLabel = '';
            $this->detailUid = null;
            $this->page = 1;
        }
    }

    public function updatedResidentSearch(): void
    {
        if ($this->residentSearch !== $this->selectedResidentLabel) {
            $this->form['selected_resident_id'] = '';
            $this->selectedResidentLabel = '';
        }
    }

    public function updatedFormOwnerType(): void
    {
        $this->form['selected_resident_id'] = '';
        $this->form['selected_institution_id'] = '';
        $this->form['owner_name'] = '';
        $this->form['external_owner_reason'] = '';
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->resetValidation();
    }

    public function selectRegisterVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->registerVillageId = $village->id;
        $this->registerVillageSearch = $village->name;
        $this->selectedRegisterVillageLabel = $village->name;
        $this->detailUid = null;
        $this->page = 1;
    }

    public function selectResident(int $id, AdministrationScope $scope): void
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        abort_unless($scope->allowsVillage($this->user(), $villageId), 403);
        $resident = Resident::query()->whereKey($id)->where('village_id', $villageId)->where('life_status', 'ALIVE')->firstOrFail();
        $this->form['selected_resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
        $this->selectedResidentLabel = $resident->full_name;
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->landQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function addRightAllocation(): void
    {
        $this->rightAllocations[] = ['right_type' => '', 'area_sqm' => ''];
    }

    public function removeRightAllocation(int $index): void
    {
        if (count($this->rightAllocations) > 1) {
            array_splice($this->rightAllocations, $index, 1);
        }
    }

    public function addUseAllocation(): void
    {
        $this->useAllocations[] = ['use_type' => '', 'area_sqm' => ''];
    }

    public function removeUseAllocation(int $index): void
    {
        if (count($this->useAllocations) > 1) {
            array_splice($this->useAllocations, $index, 1);
        }
    }

    public function fillRightRemainder(int $index): void
    {
        $this->rightAllocations[$index]['area_sqm'] = max(0, $this->remaining($this->rightAllocations, $index));
    }

    public function fillUseRemainder(int $index): void
    {
        $this->useAllocations[$index]['area_sqm'] = max(0, $this->remaining($this->useAllocations, $index));
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.manage'), 403);
        $this->form = $this->emptyForm();
        $this->initializeAdministrationVillage();
        $this->rightAllocations = [['right_type' => 'HM', 'area_sqm' => '']];
        $this->useAllocations = [['use_type' => 'HOUSING', 'area_sqm' => '']];
        $this->ownershipProof = ['document_type' => 'SHM', 'document_number' => '', 'notes' => ''];
        $this->ownershipProofFile = null;
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->editingUid = null;
        $this->editingVersion = null;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.manage'), 403);
        $land = $this->scopedLands()->with(['resident', 'rights', 'uses', 'cashLand'])->where('uid', $uid)->firstOrFail();
        abort_if($land->cashLand, 422, 'Tanah Kas Desa dikelola melalui menu Tanah Kas Desa.');
        $this->editingUid = $uid;
        $this->editingVersion = (int) $land->version;
        $this->form = ['village_id' => $land->village_id, 'parcel_number' => $land->parcel_number, 'field_number' => $land->field_number ?: '', 'hamlet_id' => $land->hamlet_id ?: '', 'location_text' => $land->location_text ?: '', 'certification_status' => $land->certification_status, 'owner_type' => $land->owner_type, 'selected_resident_id' => $land->resident_id ?: '', 'selected_institution_id' => $land->institution_id ?: '', 'owner_name' => $land->owner_type === 'EXTERNAL' ? $land->owner_name : '', 'external_owner_reason' => $land->external_owner_reason ?: '', 'total_area_sqm' => $land->total_area_sqm, 'mutation_notes' => $land->mutation_notes ?: '', 'notes' => $land->notes ?: ''];
        $this->rightAllocations = $land->rights->map->only(['right_type', 'area_sqm'])->all();
        $this->useAllocations = $land->uses->map->only(['use_type', 'area_sqm'])->all();
        $this->ownershipProof = ['document_type' => 'SHM', 'document_number' => '', 'notes' => ''];
        $this->ownershipProofFile = null;
        $this->initializeAdministrationVillage((int) $land->village_id);
        $this->residentSearch = $land->resident?->full_name ?? '';
        $this->selectedResidentLabel = $this->residentSearch;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageLandParcel $manager, ManageVillageLandRegistry $registry): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.manage'), 403);
        $this->enforceAdministrationVillageScope();
        [$payload, $rights, $uses] = $this->validatedData();
        if ($this->editingUid) {
            $payload['expected_version'] = $this->editingVersion;
        }
        $land = $this->editingUid ? $manager->update($this->user(), $this->scopedLands()->where('uid', $this->editingUid)->firstOrFail(), $payload, $rights, $uses) : $manager->create($this->user(), $payload, $rights, $uses);

        $hasProofInput = filled(data_get($this->ownershipProof, 'document_number')) || $this->ownershipProofFile !== null;
        if ($hasProofInput && $this->user()->hasPermission('tanah_di_desa.manage_legality')) {
            $firstRight = $rights[0]['right_type'] ?? 'HM';
            $docNumber = trim((string) data_get($this->ownershipProof, 'document_number'));
            $registry->addLegality($this->user(), $land, [
                'right_type' => $firstRight,
                'document_type' => (string) (data_get($this->ownershipProof, 'document_type') ?: 'SHM'),
                'document_number' => $docNumber !== '' ? $docNumber : 'LAMPIRAN-'.now()->format('YmdHis'),
                'notes' => data_get($this->ownershipProof, 'notes') ?: null,
            ], $this->ownershipProofFile instanceof \Illuminate\Http\UploadedFile ? $this->ownershipProofFile : null);
        }

        $edited = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->editingVersion = null;
        $this->ownershipProof = [];
        $this->ownershipProofFile = null;
        $this->detailUid = $land->uid;
        $this->registerVillageId = (int) $land->village_id;
        $this->notice = $edited ? 'Data bidang tanah berhasil diperbarui.' : 'Data bidang tanah berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedLands()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function submitParcel(string $uid, ManageVillageLandRegistry $manager): void
    {
        $parcel = $this->scopedLands()->where('uid', $uid)->firstOrFail();
        $manager->submit($this->user(), $parcel);
        $this->notice = 'Persil berhasil diajukan untuk verifikasi.';
    }

    public function verifyParcel(string $uid, ManageVillageLandRegistry $manager): void
    {
        $parcel = $this->scopedLands()->where('uid', $uid)->firstOrFail();
        $manager->review($this->user(), $parcel, 'VERIFY');
        $this->notice = 'Persil berhasil diverifikasi secara internal.';
    }

    public function openRegistryForm(string $mode, ?string $targetUid = null): void
    {
        $parcel = $this->detailParcel();
        $permissions = [
            'GEOMETRY' => 'tanah_di_desa.survey',
            'SURVEY' => 'tanah_di_desa.survey',
            'LEGALITY' => 'tanah_di_desa.manage_legality',
            'DISPUTE' => 'tanah_di_desa.manage_dispute',
            'CLOSE_DISPUTE' => 'tanah_di_desa.manage_dispute',
            'ASSET' => 'tanah_di_desa.link_asset',
            'PARCEL_REVIEW' => 'tanah_di_desa.verify',
        ];
        abort_unless(isset($permissions[$mode]) && $this->user()->hasPermission($permissions[$mode]), 403);
        abort_unless((int) $parcel->village_id > 0, 404);

        $this->registryMode = $mode;
        $this->registryForm = match ($mode) {
            'GEOMETRY' => ['method' => 'GPS', 'accuracy_meters' => '', 'exception_reason' => ''],
            'SURVEY' => ['surveyed_at' => now()->format('Y-m-d\TH:i'), 'latitude' => '', 'longitude' => '', 'measured_area_sqm' => '', 'method' => 'GPS', 'accuracy_meters' => '', 'notes' => ''],
            'LEGALITY' => ['right_type' => 'HM', 'document_type' => 'LETTER_C', 'document_number' => '', 'issued_on' => '', 'expires_on' => '', 'issuer' => '', 'notes' => ''],
            'DISPUTE' => ['type' => 'BOUNDARY', 'summary' => '', 'started_on' => today()->toDateString()],
            'CLOSE_DISPUTE' => ['target_uid' => $targetUid, 'result' => ''],
            'ASSET' => ['village_asset_id' => ''],
            'PARCEL_REVIEW' => ['decision' => 'REVISION', 'notes' => ''],
        };
        $this->geometryGeoJson = '';
        $this->legalityFile = null;
        $this->registryFormOpen = true;
        $this->resetValidation();
    }

    public function saveRegistry(ManageVillageLandRegistry $manager): void
    {
        $parcel = $this->detailParcel();
        match ($this->registryMode) {
            'GEOMETRY' => $manager->recordGeometry($this->user(), $parcel, $this->geometryGeoJson, (string) data_get($this->registryForm, 'method'), $this->nullableFloat(data_get($this->registryForm, 'accuracy_meters')), data_get($this->registryForm, 'exception_reason') ?: null),
            'SURVEY' => $manager->createSurvey($this->user(), $parcel, $this->registryForm),
            'LEGALITY' => $manager->addLegality($this->user(), $parcel, $this->registryForm, $this->legalityFile instanceof \Illuminate\Http\UploadedFile ? $this->legalityFile : null),
            'DISPUTE' => $manager->openDispute($this->user(), $parcel, $this->registryForm),
            'CLOSE_DISPUTE' => $manager->closeDispute($this->user(), $this->scopedDispute((string) data_get($this->registryForm, 'target_uid')), (string) data_get($this->registryForm, 'result')),
            'ASSET' => $manager->linkAsset($this->user(), $parcel, $this->availableAssetsQuery($parcel)->findOrFail((int) data_get($this->registryForm, 'village_asset_id'))),
            'PARCEL_REVIEW' => $manager->review($this->user(), $parcel, (string) data_get($this->registryForm, 'decision'), data_get($this->registryForm, 'notes') ?: null),
            default => abort(422, 'Aksi Persil tidak valid.'),
        };
        $this->registryFormOpen = false;
        $this->registryMode = null;
        $this->registryForm = [];
        $this->geometryGeoJson = '';
        $this->legalityFile = null;
        $this->notice = 'Data operasional Persil berhasil dicatat.';
    }

    public function submitSurvey(string $uid, ManageVillageLandRegistry $manager): void
    {
        $survey = VillageLandParcelSurvey::query()->where('uid', $uid)->whereHas('parcel', fn (Builder $query) => $this->applyLandScope($query))->firstOrFail();
        $manager->submitSurvey($this->user(), $survey);
        $this->notice = 'Survei diajukan untuk review.';
    }

    public function reviewSurvey(string $uid, ManageVillageLandRegistry $manager): void
    {
        $survey = VillageLandParcelSurvey::query()->where('uid', $uid)->whereHas('parcel', fn (Builder $query) => $this->applyLandScope($query))->firstOrFail();
        $manager->reviewSurvey($this->user(), $survey, 'VERIFY');
        $this->notice = 'Survei diverifikasi secara internal.';
    }

    public function reviewLegality(string $uid, ManageVillageLandRegistry $manager): void
    {
        $legality = VillageLandLegality::query()->where('uid', $uid)->whereHas('parcel', fn (Builder $query) => $this->applyLandScope($query))->firstOrFail();
        $manager->reviewLegality($this->user(), $legality, 'VERIFY');
        $this->notice = 'Legalitas diverifikasi secara internal.';
    }

    public function openMediaForm(string $surveyUid): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.survey'), 403);
        VillageLandParcelSurvey::query()->where('uid', $surveyUid)->whereHas('parcel', fn (Builder $query) => $this->applyLandScope($query))->firstOrFail();
        $this->mediaSurveyUid = $surveyUid;
        $this->mediaFile = null;
        $this->mediaKind = 'SURVEY_PHOTO';
        $this->mediaFormOpen = true;
    }

    public function uploadSurveyMedia(AttachVillageLandSurveyMedia $action): void
    {
        $this->validate(['mediaFile' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'], 'mediaKind' => ['required', Rule::in(['SURVEY_PHOTO', 'SKETCH', 'SUPPORTING_DOCUMENT'])]]);
        $survey = VillageLandParcelSurvey::query()->where('uid', $this->mediaSurveyUid)->whereHas('parcel', fn (Builder $query) => $this->applyLandScope($query))->firstOrFail();
        $action->handle($this->user(), $survey, $this->mediaFile, $this->mediaKind);
        $this->mediaFormOpen = false;
        $this->mediaSurveyUid = null;
        $this->mediaFile = null;
        $this->notice = 'Media survei berhasil disimpan secara privat.';
    }

    public function openAssignmentForm(): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.assign_survey') && $this->registerVillageId, 403);
        $this->assignmentForm = ['user_id' => '', 'hamlet_id' => '', 'starts_on' => today()->toDateString(), 'ends_on' => ''];
        $this->assignmentFormOpen = true;
    }

    public function saveAssignment(ManageVillageLandRegistry $manager): void
    {
        abort_unless($this->registerVillageId, 422);
        $manager->assignSurveyor($this->user(), $this->registerVillageId, $this->assignmentForm);
        $this->assignmentFormOpen = false;
        $this->notice = 'Penugasan petugas survei berhasil dibuat.';
    }

    public function render(AdministrationScope $scope): View
    {
        return view('livewire.village-lands', [
            'table' => $this->tableData($this->landQuery()),
            'stats' => $this->operationalStats(),
            'detail' => $this->detailUid ? $this->scopedLands()->with(['rights', 'uses', 'cashLand', 'creator', 'updater', 'ownerships', 'occupancies', 'geometries', 'surveys.media', 'legalities', 'disputes', 'assetLinks', 'events'])->where('uid', $this->detailUid)->firstOrFail() : null,
            'ownerTypes' => VillageLandParcel::OWNER_TYPES, 'rightTypes' => VillageLandParcel::RIGHT_TYPES, 'useTypes' => VillageLandParcel::USE_TYPES,
            'institutions' => Institution::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'residentOptions' => $this->residentOptions(), 'canManage' => $this->user()->hasPermission('tanah_di_desa.manage'),
            'villageOptions' => $this->administrationVillageOptions($scope), 'registerVillageOptions' => $this->registerVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(), 'printVillageId' => $this->registerVillageId,
            'rightRemaining' => $this->remaining($this->rightAllocations), 'useRemaining' => $this->remaining($this->useAllocations),
            'hamlets' => (($this->form['village_id'] ?? null) ?: $this->registerVillageId) ? Hamlet::query()->where('village_id', (($this->form['village_id'] ?? null) ?: $this->registerVillageId))->orderBy('name')->get() : collect(),
            'canSubmit' => $this->user()->hasPermission('tanah_di_desa.submit'), 'canVerify' => $this->user()->hasPermission('tanah_di_desa.verify'),
            'canSurvey' => $this->user()->hasPermission('tanah_di_desa.survey'), 'canManageLegality' => $this->user()->hasPermission('tanah_di_desa.manage_legality'),
            'canManageDispute' => $this->user()->hasPermission('tanah_di_desa.manage_dispute'), 'canLinkAsset' => $this->user()->hasPermission('tanah_di_desa.link_asset') && $this->user()->hasPermission('aset_desa.view'),
            'canExport' => $this->user()->hasPermission('tanah_di_desa.export'),
            'canDownload' => $this->user()->hasPermission('tanah_di_desa.download'),
            'canAssignSurvey' => $this->user()->hasPermission('tanah_di_desa.assign_survey'),
            'surveyors' => $this->registerVillageId ? User::query()->where('scope_type', 'village')->where('scope_id', $this->registerVillageId)->whereHas('roles', fn (Builder $query) => $query->where('code', 'petugas_survei_persil'))->orderBy('name')->get(['id', 'name']) : collect(),
            'availableAssets' => $this->detailUid ? $this->availableAssetsQuery($this->detailParcel())->orderBy('inventory_number')->limit(100)->get(['id', 'inventory_number', 'name']) : collect(),
        ]);
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->form['selected_resident_id'] = '';
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
    }

    private function validatedData(): array
    {
        $rules = [
            'form.village_id' => ['required', 'integer', 'exists:villages,id'], 'form.owner_type' => ['required', Rule::in(array_keys(VillageLandParcel::OWNER_TYPES))],
            'form.parcel_number' => ['nullable', 'string', 'max:80'], 'form.field_number' => ['nullable', 'string', 'max:80'], 'form.hamlet_id' => ['nullable', 'integer'], 'form.location_text' => ['nullable', 'string', 'max:1000'], 'form.certification_status' => ['required', Rule::in(['CERTIFIED', 'UNREGISTERED', 'UNKNOWN'])],
            'form.selected_resident_id' => ['nullable', 'required_if:form.owner_type,INDIVIDUAL', 'integer'], 'form.selected_institution_id' => ['nullable', 'required_if:form.owner_type,LEGAL_ENTITY', 'integer'],
            'form.owner_name' => ['nullable', 'required_if:form.owner_type,EXTERNAL', 'string', 'max:255'], 'form.external_owner_reason' => ['nullable', 'required_if:form.owner_type,EXTERNAL', 'string', 'max:255'],
            'form.total_area_sqm' => ['required', 'numeric', 'gt:0'], 'form.mutation_notes' => ['nullable', 'string', 'max:5000'], 'form.notes' => ['nullable', 'string', 'max:5000'],
            'rightAllocations' => ['required', 'array', 'min:1'], 'rightAllocations.*.right_type' => ['required', Rule::in(array_keys(VillageLandParcel::RIGHT_TYPES)), 'distinct'], 'rightAllocations.*.area_sqm' => ['required', 'numeric', 'gt:0'],
            'useAllocations' => ['required', 'array', 'min:1'], 'useAllocations.*.use_type' => ['required', Rule::in(array_keys(VillageLandParcel::USE_TYPES)), 'distinct'], 'useAllocations.*.area_sqm' => ['required', 'numeric', 'gt:0'],
        ];
        $validated = $this->validate($rules, ['*.required' => ':attribute wajib diisi.', '*.distinct' => 'Jenis yang sama tidak boleh dipilih dua kali.']);
        $total = (float) $validated['form']['total_area_sqm'];
        $errors = [];
        if (abs(collect($validated['rightAllocations'])->sum(fn ($row) => (float) $row['area_sqm']) - $total) > .009) {
            $errors['rightAllocations'] = 'Total status hak harus sama dengan luas tanah.';
        }
        if (abs(collect($validated['useAllocations'])->sum(fn ($row) => (float) $row['area_sqm']) - $total) > .009) {
            $errors['useAllocations'] = 'Total penggunaan tanah harus sama dengan luas tanah.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        foreach (['parcel_number', 'field_number', 'hamlet_id', 'location_text', 'selected_resident_id', 'selected_institution_id', 'owner_name', 'external_owner_reason', 'mutation_notes', 'notes'] as $field) {
            $validated['form'][$field] = blank($validated['form'][$field] ?? null) ? null : $validated['form'][$field];
        }

        return [$validated['form'], $validated['rightAllocations'], $validated['useAllocations']];
    }

    private function remaining(array $rows, ?int $except = null): float
    {
        return round((float) ($this->form['total_area_sqm'] ?? 0) - collect($rows)->except($except === null ? [] : [$except])->sum(fn ($row) => (float) ($row['area_sqm'] ?? 0)), 2);
    }

    private function residentOptions(): array
    {
        $term = trim($this->residentSearch);
        $villageId = (int) ($this->form['village_id'] ?? 0);
        if (! $this->formOpen || ! $villageId || mb_strlen($term) < 2) {
            return [];
        }

        $canViewIdentity = $this->user()->hasPermission('tanah_di_desa.view_identity');

        return Resident::query()->where('village_id', $villageId)->where('life_status', 'ALIVE')
            ->where(fn (Builder $query) => $query->where('full_name', 'like', "%{$term}%")
                ->when($canViewIdentity, fn (Builder $identity) => $identity->orWhere('nik', 'like', "%{$term}%")))
            ->orderBy('full_name')->limit(20)->get()
            ->map(fn ($resident) => ['value' => $resident->id, 'label' => $resident->full_name, 'description' => 'NIK '.($canViewIdentity ? $resident->nik : SensitiveData::maskIdentifier($resident->nik))])->all();
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')->where('name', 'like', "%{$term}%")->orderBy('name')->limit(20)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => 'Kode wilayah '.$v->code])->all();
    }

    public function updatedOwnerFilter(): void
    {
        $this->page = 1;
    }

    private function landQuery(): Builder
    {
        return $this->scopedLands()
            ->with(['rights', 'uses', 'cashLand', 'village'])
            ->when($this->registerVillageId, fn ($q) => $q->where('village_id', $this->registerVillageId))
            ->when($this->ownerFilter === 'GOVERNMENT', fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->whereIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])
                ->orWhereHas('cashLand')))
            ->when($this->ownerFilter === 'CITIZEN', fn (Builder $q) => $q->whereNotIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])->whereDoesntHave('cashLand'))
            ->when($this->search, fn ($q) => $q->where(fn ($n) => $n->where('parcel_number', 'like', '%'.trim($this->search).'%')->orWhere('field_number', 'like', '%'.trim($this->search).'%')->orWhere('owner_name', 'like', '%'.trim($this->search).'%')->orWhere('mutation_notes', 'like', '%'.trim($this->search).'%')))
            ->orderBy('parcel_number')
            ->orderBy('id');
    }

    private function operationalStats(): array
    {
        $query = $this->scopedLands()->when($this->registerVillageId, fn (Builder $builder) => $builder->where('village_id', $this->registerVillageId));

        return [
            'total' => (clone $query)->count(),
            'pending' => (clone $query)->whereIn('status', ['SUBMITTED', 'REVISION_REQUIRED'])->count(),
            'unmapped' => (clone $query)->whereDoesntHave('geometries', fn (Builder $builder) => $builder->where('is_current', true))->count(),
            'issues' => (clone $query)->whereIn('issue_status', ['NEEDS_REVIEW', 'DISPUTED'])->count(),
        ];
    }

    private function scopedLands(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), VillageLandParcel::query(), 'village_land_parcels.village_id');
    }

    private function detailParcel(): VillageLandParcel
    {
        abort_unless($this->detailUid, 404);

        return $this->scopedLands()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function applyLandScope(Builder $query): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), $query, 'village_land_parcels.village_id');
    }

    private function availableAssetsQuery(VillageLandParcel $parcel): Builder
    {
        return VillageAsset::query()->where('village_id', $parcel->village_id)->whereHas('category', fn (Builder $query) => $query->where('code', 'KIB-A'))
            ->whereDoesntHave('landParcelLinks', fn (Builder $query) => $query->where('current_key', 'CURRENT')->where('village_land_parcel_id', '!=', $parcel->id));
    }

    private function scopedDispute(string $uid): VillageLandDispute
    {
        return VillageLandDispute::query()->where('uid', $uid)->whereHas('parcel', fn (Builder $query) => $this->applyLandScope($query))->firstOrFail();
    }

    private function nullableFloat(mixed $value): ?float
    {
        return blank($value) ? null : (float) $value;
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $last);
        $rows = $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return ['total' => $total, 'page' => $this->page, 'lastPage' => $last, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total), 'rows' => $rows];
    }

    private function emptyForm(): array
    {
        return ['village_id' => '', 'parcel_number' => '', 'field_number' => '', 'hamlet_id' => '', 'location_text' => '', 'certification_status' => 'UNKNOWN', 'owner_type' => 'INDIVIDUAL', 'selected_resident_id' => '', 'selected_institution_id' => '', 'owner_name' => '', 'external_owner_reason' => '', 'total_area_sqm' => '', 'mutation_notes' => '', 'notes' => ''];
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
