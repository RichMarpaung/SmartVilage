<?php

namespace App\Livewire;

use App\Actions\ImportFamilyData;
use App\Actions\ManageFamilyDecileRecord;
use App\Actions\ManagePopulationChange;
use App\Actions\RecordFamilyCardLocation;
use App\Models\FamilyCard;
use App\Models\FamilyCardDocument;
use App\Models\FamilyDecileRecord;
use App\Models\FamilyPlanningRecord;
use App\Models\FamilyResilienceRecord;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\PopulationData;
use App\Support\PopulationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class FamilyCards extends Component
{
    use WithFileUploads;

    #[Url(as: 'family-search', except: '')]
    public string $search = '';

    public string $statusFilter = '';

    public int $page = 1;

    #[Locked]
    public ?string $revealedIdentifierUid = null;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    #[Url(as: 'family', history: true, except: null)]
    public ?string $detailUid = null;

    #[Url(as: 'family-tab', except: 'summary')]
    public string $detailTab = 'summary';

    public array $familyCardForm = [];

    public string $familyCardVillageSearch = '';

    public string $selectedVillageLabel = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public bool $memberModalOpen = false;

    public string $memberMode = 'choice';

    public string $memberSearch = '';

    public string $selectedResidentId = '';

    public ?string $managingMemberUid = null;

    public array $memberForm = [];

    public bool $documentModalOpen = false;

    public array $documentForm = [];

    public $documentFile = null;

    public bool $splitModalOpen = false;

    public array $splitForm = [];

    public bool $socioeconomicModalOpen = false;

    public array $socioeconomicForm = [];

    public bool $decileModalOpen = false;

    public array $decileForm = [];

    public $decileEvidence = null;

    public ?string $decileDetailUid = null;

    public ?string $decileReviewUid = null;

    public string $decileReviewNote = '';

    public bool $locationFormOpen = false;

    public array $locationForm = ['latitude' => '', 'longitude' => '', 'notes' => ''];

    public bool $importModalOpen = false;

    public $importFile = null;

    public array $importResult = [];

    public bool $kbModalOpen = false;

    public array $kbForm = [];

    public bool $resilienceModalOpen = false;

    public array $resilienceForm = [];

    public ?string $viewingMemberUid = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('population.view'), 403);
        if (! $this->detailUid || ! in_array($this->detailTab, ['summary', 'identity', 'members', 'housing', 'kb', 'resilience', 'socioeconomic', 'documents', 'history'], true)) {
            $this->detailTab = 'summary';
        }
        $this->familyCardForm = $this->defaultForm();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
        $this->revealedIdentifierUid = null;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
        $this->revealedIdentifierUid = null;
    }

    public function updatedFamilyCardFormVillageId(): void
    {
        $this->familyCardForm['hamlet_id'] = '';
        $this->familyCardForm['neighborhood_unit_id'] = '';
    }

    public function updatedFamilyCardFormHamletId(): void
    {
        $this->familyCardForm['neighborhood_unit_id'] = '';
    }

    public function updatedFamilyCardVillageSearch(): void
    {
        if ($this->familyCardVillageSearch === $this->selectedVillageLabel) {
            return;
        }

        $this->familyCardForm['village_id'] = '';
        $this->familyCardForm['hamlet_id'] = '';
        $this->familyCardForm['neighborhood_unit_id'] = '';
        $this->selectedVillageLabel = '';
    }

    public function selectFamilyCardVillage(int $id): void
    {
        $village = $this->scopedVillages()->with('district.regency')->findOrFail($id);
        $this->familyCardForm['village_id'] = $village->id;
        $this->familyCardForm['hamlet_id'] = '';
        $this->familyCardForm['neighborhood_unit_id'] = '';
        $this->selectedVillageLabel = $village->name;
        $this->familyCardVillageSearch = $village->name;
        $this->resetValidation('familyCardForm.village_id');
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('population.create'), 403);
        $this->editingUid = null;
        $this->familyCardForm = $this->defaultForm();
        $this->syncVillageSearch();
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('population.update'), 403);
        $card = $this->findCard($uid);
        $this->editingUid = $uid;
        $this->familyCardForm = [
            'number' => $card->number,
            'head_resident_id' => $card->head_resident_id ?: '',
            'address' => $card->address,
            'postal_code' => $card->postal_code ?? '',
            'village_id' => $card->village_id,
            'hamlet_id' => $card->hamlet_id ?: '',
            'neighborhood_unit_id' => $card->neighborhood_unit_id ?: '',
            'issued_date' => $card->issued_date?->format('Y-m-d') ?? '',
            'status' => $card->status,
        ];
        $this->syncVillageSearch($card->village);
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->familyCardVillageSearch = '';
        $this->selectedVillageLabel = '';
        $this->resetValidation();
    }

    public function openAddMemberFromEdit(): void
    {
        abort_unless($this->editingUid, 404);
        $card = $this->findCard($this->editingUid);
        $this->formOpen = false;
        $this->editingUid = null;
        $this->detailUid = $card->uid;
        $this->openAddMember();
    }

    public function openDetail(string $uid): void
    {
        $this->findCard($uid);
        $this->revealedIdentifierUid = null;
        $this->detailUid = $uid;
        $this->detailTab = 'summary';
    }

    public function selectDetailTab(string $tab): void
    {
        abort_unless($this->detailUid && in_array($tab, ['summary', 'identity', 'members', 'housing', 'kb', 'resilience', 'socioeconomic', 'documents', 'history'], true), 404);
        $this->detailTab = $tab;
    }

    public function toggleIdentifiers(string $uid): void
    {
        $this->findCard($uid);
        $this->revealedIdentifierUid = $this->revealedIdentifierUid === $uid ? null : $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->detailTab = 'summary';
        $this->closeMemberModal();
        $this->closeDocumentModal();
        $this->closeSplitModal();
        $this->closeSocioeconomicProfile();
        $this->closeDecileModal();
        $this->closeKbModal();
        $this->closeResilienceModal();
        $this->closeMemberDetail();
        $this->closeImportModal();
        $this->decileDetailUid = null;
        $this->decileReviewUid = null;
        $this->closeLocationForm();
    }

    public function openLocationForm(): void
    {
        abort_unless($this->detailUid && $this->user()->hasPermission('gis_penduduk.manage'), 403);
        $card = $this->findCard($this->detailUid);
        $current = $card->locations()->where('is_current', true)->first();
        $this->locationForm = [
            'latitude' => $current?->latitude ?? '',
            'longitude' => $current?->longitude ?? '',
            'notes' => '',
        ];
        $this->locationFormOpen = true;
        $this->detailTab = 'identity';
        $this->resetValidation();
    }

    public function closeLocationForm(): void
    {
        $this->locationFormOpen = false;
        $this->locationForm = ['latitude' => '', 'longitude' => '', 'notes' => ''];
        $this->resetValidation();
    }

    public function saveLocation(RecordFamilyCardLocation $recorder): void
    {
        abort_unless($this->detailUid, 404);
        $validated = $this->validate([
            'locationForm.latitude' => ['required', 'numeric', 'between:-90,90'],
            'locationForm.longitude' => ['required', 'numeric', 'between:-180,180'],
            'locationForm.notes' => ['nullable', 'string', 'max:2000'],
        ])['locationForm'];

        $recorder->handle($this->user(), $this->findCard($this->detailUid), $validated);
        $this->closeLocationForm();
        $this->detailTab = 'identity';
        $this->notice = 'Koordinat rumah berhasil disimpan dan riwayat sebelumnya tetap dipertahankan.';
        $this->error = null;
        $this->flash++;
    }

    public function openSocioeconomicProfile(): void
    {
        abort_unless($this->detailUid && ($this->user()->hasPermission('population.create') || $this->user()->hasPermission('population.update')), 403);
        $card = $this->findCard($this->detailUid);
        $latest = $card->socioeconomicProfiles()->latest('assessed_at')->latest('version')->first();
        $this->socioeconomicForm = $this->defaultSocioeconomicForm($latest);
        $aggregatedIncome = (int) $card->members->sum('monthly_income');
        if (empty($this->socioeconomicForm['monthly_income']) && $aggregatedIncome > 0) {
            $this->socioeconomicForm['monthly_income'] = (string) $aggregatedIncome;
        }
        $this->socioeconomicModalOpen = true;
        $this->resetValidation();
    }

    public function closeSocioeconomicProfile(): void
    {
        $this->socioeconomicModalOpen = false;
        $this->socioeconomicForm = [];
        $this->resetValidation();
    }

    public function saveSocioeconomicProfile(): void
    {
        abort_unless($this->detailUid && ($this->user()->hasPermission('population.create') || $this->user()->hasPermission('population.update')), 403);
        $card = $this->findCard($this->detailUid);
        $validated = $this->validate($this->socioeconomicRules())['socioeconomicForm'];

        DB::transaction(function () use ($card, $validated): void {
            $card = FamilyCard::query()->lockForUpdate()->findOrFail($card->id);
            $version = (int) $card->socioeconomicProfiles()->max('version') + 1;
            $nullable = [
                'valid_until', 'enumerator_name', 'monthly_income', 'monthly_expense',
                'floor_material', 'wall_material', 'roof_material', 'cooking_fuel',
                'house_type', 'building_area_sqm', 'land_area_sqm', 'room_count', 'occupant_count',
                'latrine_type', 'electricity_power_va', 'waste_disposal_type', 'drainage_condition',
                'flood_risk', 'landslide_risk', 'welfare_category',
                'asset_notes', 'social_assistance_notes', 'health_notes', 'notes',
            ];

            foreach ($nullable as $field) {
                $validated[$field] = ($validated[$field] ?? '') === '' ? null : $validated[$field];
            }

            $booleans = [
                'has_internet', 'has_house_asset', 'has_land_asset',
                'has_vehicle_asset', 'has_business_asset', 'has_bank_account', 'has_npwp',
            ];
            foreach ($booleans as $bField) {
                $validated[$bField] = (bool) ($validated[$bField] ?? false);
            }
            $validated['business_count'] = (int) ($validated['business_count'] ?? 0);

            $card->socioeconomicProfiles()->create([
                ...$validated,
                'version' => $version,
                'family_size' => $card->members()->where('verification_status', 'VERIFIED')->count(),
                'created_by' => $this->user()->id,
            ]);
        });

        $this->notice = 'Data Dasar Keluarga berhasil disimpan sebagai hasil pendataan terbaru.';
        $this->error = null;
        $this->flash++;
        $this->closeSocioeconomicProfile();
        $this->detailTab = 'socioeconomic';
    }

    public function openKbModal(): void
    {
        abort_unless($this->detailUid && ($this->user()->hasPermission('population.create') || $this->user()->hasPermission('population.update')), 403);
        $card = $this->findCard($this->detailUid);
        $latest = $card->planningRecords()->first();
        $this->kbForm = [
            'is_pus' => $latest ? (bool) $latest->is_pus : true,
            'is_acceptor' => $latest ? (bool) $latest->is_acceptor : false,
            'contraceptive_type' => $latest?->contraceptive_type ?? 'SUNTIK',
            'service_date' => $latest?->service_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'service_place' => $latest?->service_place ?? 'Puskesmas',
            'living_children_count' => $latest?->living_children_count ?? $card->members()->where('family_relationship', 'CHILD')->count(),
            'deceased_children_count' => $latest?->deceased_children_count ?? 0,
            'first_marriage_age' => $latest?->first_marriage_age ?? '',
            'notes' => $latest?->notes ?? '',
            'assessed_at' => now()->format('Y-m-d'),
        ];
        $this->kbModalOpen = true;
        $this->resetValidation();
    }

    public function closeKbModal(): void
    {
        $this->kbModalOpen = false;
        $this->kbForm = [];
        $this->resetValidation();
    }

    public function saveKb(): void
    {
        abort_unless($this->detailUid && ($this->user()->hasPermission('population.create') || $this->user()->hasPermission('population.update')), 403);
        $card = $this->findCard($this->detailUid);
        $validated = $this->validate([
            'kbForm.is_pus' => ['required', 'boolean'],
            'kbForm.is_acceptor' => ['required', 'boolean'],
            'kbForm.contraceptive_type' => ['nullable', 'string', 'max:50'],
            'kbForm.service_date' => ['nullable', 'date', 'before_or_equal:today'],
            'kbForm.service_place' => ['nullable', 'string', 'max:100'],
            'kbForm.living_children_count' => ['required', 'integer', 'min:0', 'max:30'],
            'kbForm.deceased_children_count' => ['required', 'integer', 'min:0', 'max:30'],
            'kbForm.first_marriage_age' => ['nullable', 'integer', 'min:10', 'max:70'],
            'kbForm.notes' => ['nullable', 'string', 'max:2000'],
            'kbForm.assessed_at' => ['required', 'date', 'before_or_equal:today'],
        ])['kbForm'];

        $validated['first_marriage_age'] = ($validated['first_marriage_age'] ?? '') === '' ? null : (int) $validated['first_marriage_age'];
        $validated['contraceptive_type'] = $validated['is_acceptor'] ? ($validated['contraceptive_type'] ?: 'SUNTIK') : null;

        $card->planningRecords()->create([
            ...$validated,
            'created_by' => $this->user()->id,
        ]);

        $this->notice = 'Data Keluarga Berencana (KB) berhasil disimpan.';
        $this->error = null;
        $this->flash++;
        $this->closeKbModal();
        $this->detailTab = 'kb';
    }

    public function openResilienceModal(): void
    {
        abort_unless($this->detailUid && ($this->user()->hasPermission('population.create') || $this->user()->hasPermission('population.update')), 403);
        $card = $this->findCard($this->detailUid);
        $latest = $card->resilienceRecords()->first();
        $this->resilienceForm = [
            'welfare_category' => $latest?->welfare_category ?? 'SEJAHTERA_I',
            'joins_bkb' => $latest ? (bool) $latest->joins_bkb : false,
            'joins_bkr' => $latest ? (bool) $latest->joins_bkr : false,
            'joins_bkl' => $latest ? (bool) $latest->joins_bkl : false,
            'joins_uppka' => $latest ? (bool) $latest->joins_uppka : false,
            'joins_pik_r' => $latest ? (bool) $latest->joins_pik_r : false,
            'economic_resilience_status' => $latest?->economic_resilience_status ?? 'BAIK',
            'social_resilience_status' => $latest?->social_resilience_status ?? 'BAIK',
            'psychological_resilience_status' => $latest?->psychological_resilience_status ?? 'BAIK',
            'environmental_resilience_status' => $latest?->environmental_resilience_status ?? 'BAIK',
            'resilience_notes' => $latest?->resilience_notes ?? '',
            'assessed_at' => now()->format('Y-m-d'),
        ];
        $this->resilienceModalOpen = true;
        $this->resetValidation();
    }

    public function closeResilienceModal(): void
    {
        $this->resilienceModalOpen = false;
        $this->resilienceForm = [];
        $this->resetValidation();
    }

    public function saveResilience(): void
    {
        abort_unless($this->detailUid && ($this->user()->hasPermission('population.create') || $this->user()->hasPermission('population.update')), 403);
        $card = $this->findCard($this->detailUid);
        $validated = $this->validate([
            'resilienceForm.welfare_category' => ['required', 'string', 'max:50'],
            'resilienceForm.joins_bkb' => ['required', 'boolean'],
            'resilienceForm.joins_bkr' => ['required', 'boolean'],
            'resilienceForm.joins_bkl' => ['required', 'boolean'],
            'resilienceForm.joins_uppka' => ['required', 'boolean'],
            'resilienceForm.joins_pik_r' => ['required', 'boolean'],
            'resilienceForm.economic_resilience_status' => ['required', 'string', 'max:50'],
            'resilienceForm.social_resilience_status' => ['required', 'string', 'max:50'],
            'resilienceForm.psychological_resilience_status' => ['required', 'string', 'max:50'],
            'resilienceForm.environmental_resilience_status' => ['required', 'string', 'max:50'],
            'resilienceForm.resilience_notes' => ['nullable', 'string', 'max:2000'],
            'resilienceForm.assessed_at' => ['required', 'date', 'before_or_equal:today'],
        ])['resilienceForm'];

        $card->resilienceRecords()->create([
            ...$validated,
            'created_by' => $this->user()->id,
        ]);

        $this->notice = 'Data Ketahanan Keluarga berhasil disimpan.';
        $this->error = null;
        $this->flash++;
        $this->closeResilienceModal();
        $this->detailTab = 'resilience';
    }

    public function openMemberDetail(string $uid): mixed
    {
        return redirect()->to(PortalPages::url('population_residents', ['resident' => $uid]));
    }

    public function closeMemberDetail(): void
    {
        $this->viewingMemberUid = null;
    }

    public function openImportModal(): void
    {
        abort_unless($this->user()->hasPermission('population.create'), 403);
        $this->importModalOpen = true;
        $this->importFile = null;
        $this->importResult = [];
        $this->resetValidation();
    }

    public function closeImportModal(): void
    {
        $this->importModalOpen = false;
        $this->importFile = null;
        $this->importResult = [];
        $this->resetValidation();
    }

    public function executeImport(ImportFamilyData $importer): void
    {
        abort_unless($this->user()->hasPermission('population.create'), 403);
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [
            'importFile.required' => 'Pilih berkas Excel yang akan diimpor.',
            'importFile.file' => 'Berkas harus berupa file yang valid.',
            'importFile.mimes' => 'Format berkas harus .xlsx atau .xls.',
            'importFile.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $this->importResult = $importer->handle($this->user(), $this->importFile);
        $this->notice = "Impor data berhasil: {$this->importResult['imported_families']} KK baru, {$this->importResult['updated_families']} KK diperbarui, {$this->importResult['imported_residents']} penduduk baru, {$this->importResult['updated_residents']} penduduk diperbarui.";
        $this->error = null;
        $this->flash++;
        $this->page = 1;
        $this->importModalOpen = false;
    }

    public function openDecileModal(): void
    {
        abort_unless($this->detailUid && $this->user()->hasPermission('population.update'), 403);
        $this->findCard($this->detailUid);
        $this->decileForm = [
            'value_type' => 'DECILE', 'decile' => '', 'source_type' => 'DTSEN',
            'source_name' => '', 'source_period' => '', 'reference_number' => '',
            'source_date' => today()->toDateString(), 'notes' => '',
        ];
        $this->decileModalOpen = true;
        $this->decileEvidence = null;
        $this->resetValidation();
    }

    public function closeDecileModal(): void
    {
        $this->decileModalOpen = false;
        $this->decileForm = [];
        $this->decileEvidence = null;
        $this->resetValidation();
    }

    public function updatedDecileFormValueType(): void
    {
        $this->decileForm['decile'] = '';
    }

    public function updatedDecileEvidence(): void
    {
        $this->validateOnly('decileEvidence', [
            'decileEvidence' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'decileEvidence.required' => 'Unggah bukti sumber dalam format PDF sebelum menyimpan catatan.',
            'decileEvidence.file' => 'Bukti sumber harus berupa berkas yang berhasil diunggah.',
            'decileEvidence.mimes' => 'Bukti sumber harus berformat PDF.',
            'decileEvidence.max' => 'Ukuran bukti sumber maksimal 5 MB.',
        ]);
    }

    public function saveDecile(ManageFamilyDecileRecord $manager): void
    {
        abort_unless($this->detailUid, 404);
        $manager->create($this->user(), $this->findCard($this->detailUid), $this->decileForm, $this->decileEvidence);
        $this->closeDecileModal();
        $this->detailTab = 'socioeconomic';
        $this->notice = 'Catatan desil disimpan dan menunggu verifikasi.';
        $this->error = null;
        $this->flash++;
    }

    public function openDecileDetail(string $uid): void
    {
        $this->findDecileRecord($uid);
        $this->decileDetailUid = $uid;
    }

    public function closeDecileDetail(): void
    {
        $this->decileDetailUid = null;
    }

    public function openDecileReview(string $uid): void
    {
        abort_unless($this->user()->hasPermission('population.verify'), 403);
        $this->findDecileRecord($uid);
        $this->decileReviewUid = $uid;
        $this->decileReviewNote = '';
        $this->resetValidation();
    }

    public function closeDecileReview(): void
    {
        $this->decileReviewUid = null;
        $this->decileReviewNote = '';
        $this->resetValidation();
    }

    public function reviewDecile(ManageFamilyDecileRecord $manager, string $action): void
    {
        abort_unless($this->decileReviewUid, 404);
        $manager->review($this->user(), $this->findDecileRecord($this->decileReviewUid), $action, trim($this->decileReviewNote) ?: null);
        $this->closeDecileReview();
        $this->notice = 'Status catatan desil berhasil diperbarui.';
        $this->error = null;
        $this->flash++;
    }

    public function openSplit(): void
    {
        abort_unless($this->detailUid && $this->user()->hasPermission('population.update'), 403);
        $card = $this->findCard($this->detailUid);

        if ($card->members()->where('verification_status', 'VERIFIED')->count() < 2) {
            throw ValidationException::withMessages(['splitForm' => 'Pecah KK membutuhkan sedikitnya dua anggota terverifikasi pada KK asal.']);
        }

        $this->splitForm = [
            'number' => '',
            'member_ids' => [],
            'head_resident_id' => '',
            'issued_date' => now()->format('Y-m-d'),
            'postal_code' => $card->postal_code ?? '',
            'address' => $card->address,
        ];
        $this->splitModalOpen = true;
        $this->resetValidation();
    }

    public function closeSplitModal(): void
    {
        $this->splitModalOpen = false;
        $this->splitForm = [];
        $this->resetValidation();
    }

    public function saveSplit(): void
    {
        abort_unless($this->detailUid && $this->user()->hasPermission('population.update'), 403);
        $sourceCard = $this->findCard($this->detailUid);
        $validated = $this->validate([
            'splitForm.number' => ['required', 'digits:16', Rule::unique('family_cards', 'number')],
            'splitForm.member_ids' => ['required', 'array', 'min:1'],
            'splitForm.member_ids.*' => ['required', 'integer', Rule::exists('residents', 'id')],
            'splitForm.head_resident_id' => ['required', 'integer', Rule::exists('residents', 'id')],
            'splitForm.issued_date' => ['nullable', 'date', 'before_or_equal:today'],
            'splitForm.postal_code' => ['nullable', 'digits_between:5,10'],
            'splitForm.address' => ['required', 'string', 'max:2000'],
        ])['splitForm'];

        $memberIds = collect($validated['member_ids'])->map(fn ($id) => (int) $id)->unique()->values();
        $headId = (int) $validated['head_resident_id'];

        if (! $memberIds->contains($headId)) {
            throw ValidationException::withMessages(['splitForm.head_resident_id' => 'Calon kepala KK harus termasuk anggota yang dipindahkan.']);
        }

        $newCard = DB::transaction(function () use ($sourceCard, $validated, $memberIds, $headId): FamilyCard {
            $sourceCard = FamilyCard::query()->lockForUpdate()->findOrFail($sourceCard->id);
            $members = Resident::query()
                ->lockForUpdate()
                ->whereIn('id', $memberIds)
                ->where('family_card_number', $sourceCard->number)
                ->where('verification_status', 'VERIFIED')
                ->get();

            if ($members->count() !== $memberIds->count()) {
                throw ValidationException::withMessages(['splitForm.member_ids' => 'Sebagian anggota tidak lagi tersedia pada KK asal.']);
            }

            if ($sourceCard->head_resident_id && $memberIds->contains((int) $sourceCard->head_resident_id)) {
                throw ValidationException::withMessages(['splitForm.member_ids' => 'Kepala KK asal tidak dapat dipindahkan melalui pecah KK. Ganti kepala KK asal terlebih dahulu.']);
            }

            if ($sourceCard->members()->count() <= $memberIds->count()) {
                throw ValidationException::withMessages(['splitForm.member_ids' => 'Sedikitnya satu anggota harus tetap berada pada KK asal.']);
            }

            if (PopulationChangeRequest::query()->whereIn('resident_id', $memberIds)->where('status', 'PENDING')->exists()) {
                throw ValidationException::withMessages(['splitForm.member_ids' => 'Salah satu anggota masih memiliki perubahan yang menunggu verifikasi.']);
            }

            if (Resident::query()->where('family_card_number', $validated['number'])->exists()) {
                throw ValidationException::withMessages(['splitForm.number' => 'Nomor KK sudah digunakan oleh data penduduk.']);
            }

            $newCard = FamilyCard::query()->create([
                'number' => $validated['number'],
                'head_resident_id' => $headId,
                'address' => $validated['address'],
                'postal_code' => $validated['postal_code'] ?: null,
                'village_id' => $sourceCard->village_id,
                'hamlet_id' => $sourceCard->hamlet_id,
                'neighborhood_unit_id' => $sourceCard->neighborhood_unit_id,
                'issued_date' => $validated['issued_date'] ?: null,
                'status' => 'ACTIVE',
            ]);

            foreach ($members as $member) {
                $member->update([
                    'family_card_number' => $newCard->number,
                    'family_card_id' => $newCard->id,
                    'family_relationship' => $member->id === $headId ? 'HEAD' : ($member->family_relationship === 'HEAD' ? 'OTHER' : $member->family_relationship),
                    'current_address' => $newCard->address,
                    'village_id' => $newCard->village_id,
                    'hamlet_id' => $newCard->hamlet_id,
                    'neighborhood_unit_id' => $newCard->neighborhood_unit_id,
                ]);
            }

            FamilyCard::reconcileHead($sourceCard->number);
            FamilyCard::reconcileHead($newCard->number);

            return $newCard->fresh();
        });

        $this->notice = 'Pecah KK berhasil. KK baru '.$newCard->number.' telah dibuat dengan '.$memberIds->count().' anggota.';
        $this->error = null;
        $this->flash++;
        $this->closeSplitModal();
        $this->detailUid = $newCard->uid;
    }

    public function openDocumentUpload(): void
    {
        abort_unless($this->detailUid && $this->user()->hasPermission('population.update'), 403);
        $card = $this->findCard($this->detailUid);
        $this->documentForm = [
            'issued_date' => $card->issued_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'reference_number' => '',
            'issuer_name' => '',
            'issuer_nip' => '',
        ];
        $this->documentFile = null;
        $this->documentModalOpen = true;
        $this->resetValidation();
    }

    public function closeDocumentModal(): void
    {
        $this->documentModalOpen = false;
        $this->documentForm = [];
        $this->documentFile = null;
        $this->resetValidation();
    }

    public function saveDocument(): void
    {
        abort_unless($this->detailUid && $this->user()->hasPermission('population.update'), 403);
        $card = $this->findCard($this->detailUid);
        $validated = $this->validate([
            'documentForm.issued_date' => ['required', 'date', 'before_or_equal:today'],
            'documentForm.reference_number' => ['nullable', 'string', 'max:255'],
            'documentForm.issuer_name' => ['required', 'string', 'max:255'],
            'documentForm.issuer_nip' => ['nullable', 'string', 'max:32'],
            'documentFile' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $sha256 = hash_file('sha256', $this->documentFile->getRealPath());
        $path = $this->documentFile->store('family-card-documents', 'local');

        try {
            FamilyCardDocument::query()->create([
                ...$validated['documentForm'],
                'family_card_id' => $card->id,
                'pdf_path' => $path,
                'sha256' => $sha256,
                'source_type' => 'MANUAL_UPLOAD',
                'verification_status' => 'PENDING',
                'uploaded_by' => $this->user()->id,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        $this->notice = 'PDF Dukcapil tersimpan secara privat dan menunggu verifikasi.';
        $this->error = null;
        $this->flash++;
        $this->closeDocumentModal();
        $this->detailTab = 'documents';
    }

    public function verifyDocument(string $uid): void
    {
        abort_unless($this->user()->hasPermission('population.verify'), 403);
        $document = FamilyCardDocument::query()
            ->whereHas('familyCard', fn (Builder $query) => app(PopulationScope::class)->applyFamilyCards($this->user(), $query))
            ->where('uid', $uid)
            ->where('verification_status', 'PENDING')
            ->firstOrFail();
        $document->update([
            'verification_status' => 'VERIFIED',
            'verified_by' => $this->user()->id,
            'verified_at' => now(),
        ]);
        $this->notice = 'Dokumen resmi telah diverifikasi dan tersedia untuk dilihat.';
        $this->error = null;
        $this->flash++;
        $this->detailTab = 'documents';
    }

    public function openAddMember(): void
    {
        abort_unless($this->detailUid && ($this->user()->hasPermission('population.create') || $this->user()->hasPermission('population.update')), 403);
        $this->findCard($this->detailUid);
        $this->memberMode = 'choice';
        $this->memberForm = $this->defaultMemberForm();
        $this->memberSearch = '';
        $this->selectedResidentId = '';
        $this->managingMemberUid = null;
        $this->memberModalOpen = true;
        $this->resetValidation();
    }

    public function chooseMemberMode(string $mode): void
    {
        abort_unless(in_array($mode, ['new', 'existing'], true), 404);
        abort_unless($this->user()->hasPermission($mode === 'new' ? 'population.create' : 'population.update'), 403);
        $this->memberMode = $mode;
        $this->memberForm = $this->defaultMemberForm();
        $this->memberSearch = '';
        $this->selectedResidentId = '';
        $this->resetValidation();
    }

    public function openManageMember(string $uid): void
    {
        abort_unless($this->detailUid && $this->user()->hasPermission('population.update'), 403);
        $card = $this->findCard($this->detailUid);
        $resident = $this->scopedResidents()->where('uid', $uid)->where('family_card_number', $card->number)->firstOrFail();
        $this->memberMode = 'manage';
        $this->managingMemberUid = $uid;
        $this->memberForm = [
            ...$this->defaultMemberForm(),
            'family_relationship' => $resident->family_relationship,
            'target_card_uid' => $card->uid,
        ];
        $this->memberModalOpen = true;
        $this->resetValidation();
    }

    public function closeMemberModal(): void
    {
        $this->memberModalOpen = false;
        $this->memberMode = 'choice';
        $this->memberSearch = '';
        $this->selectedResidentId = '';
        $this->managingMemberUid = null;
        $this->memberForm = [];
        $this->resetValidation();
    }

    public function saveMember(ManagePopulationChange $changes): void
    {
        abort_unless($this->detailUid, 404);
        $card = $this->findCard($this->detailUid);

        if ($this->memberMode === 'new') {
            abort_unless($this->user()->hasPermission('population.create'), 403);
            $validated = $this->validate($this->newMemberRules())['memberForm'];
            $payload = [
                ...array_fill_keys(PopulationData::FIELDS, null),
                ...$validated,
                'family_card_number' => $card->number,
                'family_card_id' => $card->id,
                'current_address' => $card->address,
                'village_id' => $card->village_id,
                'hamlet_id' => $card->hamlet_id,
                'neighborhood_unit_id' => $card->neighborhood_unit_id,
                'citizenship' => 'INDONESIAN_CITIZEN',
                'resident_status' => 'PERMANENT',
                'life_status' => 'ALIVE',
                'has_birth_certificate' => false,
                'has_marriage_certificate' => false,
                'has_divorce_certificate' => false,
            ];
            $changes->create($this->user(), $payload);
            $message = 'Anggota baru ditambahkan dan menunggu verifikasi.';
        } elseif ($this->memberMode === 'existing') {
            abort_unless($this->user()->hasPermission('population.update'), 403);
            $validated = $this->validate([
                'selectedResidentId' => ['required', 'integer', Rule::exists('residents', 'id')],
                'memberForm.family_relationship' => ['required', Rule::in(array_keys($this->relationshipOptions()))],
            ]);
            $resident = $this->scopedResidents()
                ->whereKey($validated['selectedResidentId'])
                ->where('verification_status', 'VERIFIED')
                ->where('family_card_number', '!=', $card->number)
                ->firstOrFail();
            $payload = PopulationData::fromModel($resident);
            $payload['family_card_number'] = $card->number;
            $payload['family_card_id'] = $card->id;
            $payload['family_relationship'] = $validated['memberForm']['family_relationship'];
            $payload['current_address'] = $card->address;
            $payload['village_id'] = $card->village_id;
            $payload['hamlet_id'] = $card->hamlet_id;
            $payload['neighborhood_unit_id'] = $card->neighborhood_unit_id;
            $this->submitMemberUpdate($changes, $resident, $payload);
            $message = 'Pemindahan anggota diajukan untuk verifikasi.';
        } elseif ($this->memberMode === 'manage') {
            abort_unless($this->user()->hasPermission('population.update'), 403);
            $validated = $this->validate([
                'memberForm.family_relationship' => ['required', Rule::in(array_keys($this->relationshipOptions()))],
                'memberForm.target_card_uid' => ['required', 'string', Rule::exists('family_cards', 'uid')],
            ])['memberForm'];
            $resident = $this->scopedResidents()->where('uid', $this->managingMemberUid)->where('family_card_number', $card->number)->firstOrFail();
            $targetCard = $this->findCard($validated['target_card_uid']);
            $payload = PopulationData::fromModel($resident);
            $payload['family_card_number'] = $targetCard->number;
            $payload['family_card_id'] = $targetCard->id;
            $payload['family_relationship'] = $validated['family_relationship'];
            $payload['current_address'] = $targetCard->address;
            $payload['village_id'] = $targetCard->village_id;
            $payload['hamlet_id'] = $targetCard->hamlet_id;
            $payload['neighborhood_unit_id'] = $targetCard->neighborhood_unit_id;
            $this->submitMemberUpdate($changes, $resident, $payload);
            $message = $targetCard->is($card) ? 'Perubahan hubungan keluarga diajukan untuk verifikasi.' : 'Pemindahan anggota diajukan untuk verifikasi.';
        } else {
            abort(422);
        }

        $this->notice = $message;
        $this->error = null;
        $this->flash++;
        $this->closeMemberModal();
        $this->detailTab = 'members';
    }

    public function save(ManagePopulationChange $changes): void
    {
        abort_unless($this->user()->hasPermission($this->editingUid ? 'population.update' : 'population.create'), 403);
        $card = $this->editingUid ? $this->findCard($this->editingUid) : null;
        $validated = $this->validate($this->rules($card?->id))['familyCardForm'];
        $this->validateRelations($validated, $card);

        $selectedHead = $validated['head_resident_id']
            ? $this->scopedResidents()->whereKey($validated['head_resident_id'])->firstOrFail()
            : null;
        $headNeedsVerification = $card
            && $selectedHead
            && $card->head_resident_id !== $selectedHead->id
            && $selectedHead->family_relationship !== 'HEAD';

        if ($headNeedsVerification) {
            $residentPayload = PopulationData::fromModel($selectedHead);
            $residentPayload['family_relationship'] = 'HEAD';

            try {
                $changes->update($this->user(), $selectedHead, $residentPayload);
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages([
                    'familyCardForm.head_resident_id' => $exception->validator->errors()->first('populationForm') ?: 'Pergantian kepala keluarga tidak dapat diajukan.',
                ]);
            }
        }

        $payload = [
            ...$validated,
            'head_resident_id' => $headNeedsVerification ? $card->head_resident_id : ($validated['head_resident_id'] ?: null),
            'hamlet_id' => $validated['hamlet_id'] ?: null,
            'neighborhood_unit_id' => $validated['neighborhood_unit_id'] ?: null,
            'issued_date' => $validated['issued_date'] ?: null,
        ];

        $card ? $card->update($payload) : FamilyCard::query()->create($payload);

        $this->notice = $headNeedsVerification
            ? 'Data KK diperbarui. Pergantian kepala keluarga menunggu verifikasi.'
            : ($card ? 'Kartu Keluarga berhasil diperbarui.' : 'Kartu Keluarga berhasil ditambahkan.');
        $this->error = null;
        $this->flash++;
        $this->closeForm();
    }

    public function delete(string $uid): void
    {
        abort_unless($this->user()->hasPermission('population.delete'), 403);
        $card = $this->findCard($uid);

        if ($card->members()->exists() || $card->decileRecords()->exists()) {
            $this->error = 'Kartu Keluarga masih memiliki anggota atau riwayat desil dan tidak dapat dihapus.';
            $this->notice = null;
            $this->flash++;

            return;
        }

        $card->delete();
        $this->notice = 'Kartu Keluarga berhasil dihapus.';
        $this->error = null;
        $this->flash++;
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData()['lastPage']) {
            $this->page++;
            $this->revealedIdentifierUid = null;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
        $this->revealedIdentifierUid = null;
    }

    public function render(): View
    {
        $detailCard = $this->detailCard();

        return view('livewire.family-cards', [
            'table' => $detailCard ? null : $this->tableData(),
            'stats' => $detailCard ? null : $this->stats(),
            'detailCard' => $detailCard,
            'options' => $this->formOptions(),
            'memberCandidates' => $this->memberCandidates(),
            'relationshipOptions' => $this->relationshipOptions(),
            'targetCardOptions' => $this->targetCardOptions(),
            'religionOptions' => $this->religionOptions(),
            'maritalStatusOptions' => $this->maritalStatusOptions(),
            'educationOptions' => $this->educationOptions(),
            'socioeconomicOptions' => $this->socioeconomicOptions(),
            'canCreate' => $this->user()->hasPermission('population.create'),
            'canUpdate' => $this->user()->hasPermission('population.update'),
            'canDelete' => $this->user()->hasPermission('population.delete'),
            'canVerify' => $this->user()->hasPermission('population.verify'),
            'canManageLocation' => $this->user()->hasPermission('gis_penduduk.manage'),
            'decileDetail' => $this->decileDetailUid ? $this->findDecileRecord($this->decileDetailUid) : null,
            'decileReview' => $this->decileReviewUid ? $this->findDecileRecord($this->decileReviewUid) : null,
            'viewingMember' => $this->viewingMemberUid ? Resident::query()->where('uid', $this->viewingMemberUid)->first() : null,
        ]);
    }

    private function rules(?int $ignoreId): array
    {
        return [
            'familyCardForm.number' => ['required', 'digits:16', Rule::unique('family_cards', 'number')->ignore($ignoreId)],
            'familyCardForm.head_resident_id' => ['nullable', 'integer', Rule::exists('residents', 'id')],
            'familyCardForm.address' => ['required', 'string', 'max:2000'],
            'familyCardForm.postal_code' => ['nullable', 'digits_between:5,10'],
            'familyCardForm.village_id' => ['required', 'integer', Rule::exists('villages', 'id')],
            'familyCardForm.hamlet_id' => ['nullable', 'integer', Rule::exists('hamlets', 'id')],
            'familyCardForm.neighborhood_unit_id' => ['nullable', 'integer', Rule::exists('neighborhood_units', 'id')],
            'familyCardForm.issued_date' => ['nullable', 'date', 'before_or_equal:today'],
            'familyCardForm.status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])],
        ];
    }

    private function socioeconomicRules(): array
    {
        $options = $this->socioeconomicOptions();

        return [
            'socioeconomicForm.assessed_at' => ['required', 'date', 'before_or_equal:today'],
            'socioeconomicForm.valid_until' => ['nullable', 'date', 'after_or_equal:socioeconomicForm.assessed_at'],
            'socioeconomicForm.source' => ['required', 'string', 'max:100'],
            'socioeconomicForm.enumerator_name' => ['nullable', 'string', 'max:255'],
            'socioeconomicForm.monthly_income' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'socioeconomicForm.monthly_expense' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'socioeconomicForm.dwelling_status' => ['required', 'string', 'max:50'],
            'socioeconomicForm.house_type' => ['nullable', 'string', 'max:50'],
            'socioeconomicForm.building_area_sqm' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'socioeconomicForm.land_area_sqm' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'socioeconomicForm.room_count' => ['nullable', 'integer', 'min:0', 'max:99'],
            'socioeconomicForm.occupant_count' => ['nullable', 'integer', 'min:0', 'max:99'],
            'socioeconomicForm.floor_material' => ['nullable', 'string', 'max:64'],
            'socioeconomicForm.wall_material' => ['nullable', 'string', 'max:64'],
            'socioeconomicForm.roof_material' => ['nullable', 'string', 'max:64'],
            'socioeconomicForm.drinking_water_source' => ['required', 'string', 'max:64'],
            'socioeconomicForm.sanitation' => ['required', 'string', 'max:64'],
            'socioeconomicForm.latrine_type' => ['nullable', 'string', 'max:50'],
            'socioeconomicForm.electricity_source' => ['required', 'string', 'max:64'],
            'socioeconomicForm.electricity_power_va' => ['nullable', 'string', 'max:30'],
            'socioeconomicForm.has_internet' => ['nullable', 'boolean'],
            'socioeconomicForm.cooking_fuel' => ['nullable', 'string', 'max:64'],
            'socioeconomicForm.waste_disposal_type' => ['nullable', 'string', 'max:50'],
            'socioeconomicForm.drainage_condition' => ['nullable', 'string', 'max:50'],
            'socioeconomicForm.flood_risk' => ['nullable', 'string', 'max:50'],
            'socioeconomicForm.landslide_risk' => ['nullable', 'string', 'max:50'],
            'socioeconomicForm.has_house_asset' => ['nullable', 'boolean'],
            'socioeconomicForm.has_land_asset' => ['nullable', 'boolean'],
            'socioeconomicForm.has_vehicle_asset' => ['nullable', 'boolean'],
            'socioeconomicForm.has_business_asset' => ['nullable', 'boolean'],
            'socioeconomicForm.business_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'socioeconomicForm.has_bank_account' => ['nullable', 'boolean'],
            'socioeconomicForm.has_npwp' => ['nullable', 'boolean'],
            'socioeconomicForm.welfare_category' => ['nullable', 'string', 'max:50'],
            'socioeconomicForm.asset_notes' => ['nullable', 'string', 'max:2000'],
            'socioeconomicForm.social_assistance_notes' => ['nullable', 'string', 'max:2000'],
            'socioeconomicForm.health_notes' => ['nullable', 'string', 'max:2000'],
            'socioeconomicForm.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function newMemberRules(): array
    {
        return [
            'memberForm.nik' => ['required', 'digits:16', Rule::unique('residents', 'nik')],
            'memberForm.full_name' => ['required', 'string', 'max:255'],
            'memberForm.gender' => ['required', Rule::in(['MALE', 'FEMALE'])],
            'memberForm.birth_place' => ['required', 'string', 'max:255'],
            'memberForm.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'memberForm.religion' => ['required', Rule::in(array_keys($this->religionOptions()))],
            'memberForm.marital_status' => ['required', Rule::in(array_keys($this->maritalStatusOptions()))],
            'memberForm.marriage_registration_status' => ['required', Rule::in(['UNKNOWN', 'NOT_APPLICABLE', 'REGISTERED', 'UNREGISTERED'])],
            'memberForm.family_relationship' => ['required', Rule::in(array_keys($this->relationshipOptions()))],
            'memberForm.occupation' => ['required', 'string', 'max:255'],
            'memberForm.education' => ['required', Rule::in(array_keys($this->educationOptions()))],
        ];
    }

    private function submitMemberUpdate(ManagePopulationChange $changes, Resident $resident, array $payload): void
    {
        try {
            $changes->update($this->user(), $resident, $payload);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'memberForm' => $exception->validator->errors()->first('populationForm') ?: 'Perubahan anggota tidak dapat diajukan.',
            ]);
        }
    }

    private function validateRelations(array $payload, ?FamilyCard $card): void
    {
        if (! $this->scopedVillages()->whereKey($payload['village_id'])->exists()) {
            abort(403);
        }

        if ($payload['hamlet_id'] && ! Hamlet::query()->whereKey($payload['hamlet_id'])->where('village_id', $payload['village_id'])->exists()) {
            $this->addError('familyCardForm.hamlet_id', 'Dusun tidak termasuk dalam desa yang dipilih.');
        }

        if ($payload['neighborhood_unit_id'] && ! NeighborhoodUnit::query()->whereKey($payload['neighborhood_unit_id'])->where('hamlet_id', $payload['hamlet_id'])->exists()) {
            $this->addError('familyCardForm.neighborhood_unit_id', 'RT/RW tidak termasuk dalam dusun yang dipilih.');
        }

        if ($card && $card->number !== $payload['number'] && $card->members()->exists()) {
            $this->addError('familyCardForm.number', 'Nomor KK tidak dapat diubah selama masih memiliki anggota.');
        }

        if ($payload['head_resident_id']) {
            $validHead = $this->scopedResidents()->whereKey($payload['head_resident_id'])->where('family_card_number', $payload['number'])->where('verification_status', 'VERIFIED')->exists();
            if (! $validHead) {
                $this->addError('familyCardForm.head_resident_id', 'Kepala keluarga harus merupakan penduduk terverifikasi pada nomor KK ini.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            throw ValidationException::withMessages($this->getErrorBag()->toArray());
        }
    }

    private function tableData(): array
    {
        $query = $this->scopedCards()->with(['head', 'village', 'hamlet', 'neighborhoodUnit'])->withCount('members');
        $query->when($this->search, function (Builder $query): void {
            $term = '%'.$this->search.'%';
            $query->where(fn (Builder $query) => $query->where('number', 'like', $term)->orWhere('address', 'like', $term)->orWhereHas('head', fn (Builder $query) => $query->where('full_name', 'like', $term)));
        });
        $query->when($this->statusFilter, fn (Builder $query) => $query->where('status', $this->statusFilter));

        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return [
            'rows' => $query->orderBy('number')->offset(($this->page - 1) * $perPage)->limit($perPage)->get(),
            'total' => $total, 'page' => $this->page, 'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
        ];
    }

    private function stats(): array
    {
        $cards = $this->scopedCards();

        return [
            'total' => (clone $cards)->count(),
            'active' => (clone $cards)->where('status', 'ACTIVE')->count(),
            'members' => $this->scopedResidents()->where('verification_status', 'VERIFIED')->whereIn('family_card_number', (clone $cards)->select('number'))->count(),
            'withoutHead' => (clone $cards)->whereNull('head_resident_id')->count(),
        ];
    }

    private function detailCard(): ?FamilyCard
    {
        return $this->detailUid
            ? $this->scopedCards()->with([
                'head',
                'members' => fn ($query) => $query->with(['changeRequests' => fn ($query) => $query->where('status', 'PENDING')])->orderByRaw("case when family_relationship = 'HEAD' then 0 else 1 end")->orderBy('full_name'),
                'village.district.regency.province',
                'hamlet',
                'neighborhoodUnit',
                'documents' => fn ($query) => $query->with(['uploader', 'verifier'])->latest('issued_date')->latest('id'),
                'socioeconomicProfiles' => fn ($query) => $query->with('creator')->latest('assessed_at')->latest('version'),
                'decileRecords' => fn ($query) => $query->with(['recorder', 'reviewer', 'voider'])->orderByDesc('source_date')->orderByDesc('id'),
                'locations' => fn ($query) => $query->with('recorder')->latest('recorded_at')->latest('id'),
                'planningRecords' => fn ($query) => $query->with('creator')->orderByDesc('assessed_at')->orderByDesc('id'),
                'resilienceRecords' => fn ($query) => $query->with('creator')->orderByDesc('assessed_at')->orderByDesc('id'),
            ])->where('uid', $this->detailUid)->firstOrFail()
            : null;
    }

    private function formOptions(): array
    {
        $villageId = $this->familyCardForm['village_id'] ?? null;
        $hamletId = $this->familyCardForm['hamlet_id'] ?? null;
        $number = $this->familyCardForm['number'] ?? null;

        return [
            'villages' => $this->lazyVillageOptions(),
            'hamlets' => $villageId ? Hamlet::query()->where('village_id', $villageId)->orderBy('name')->pluck('name', 'id')->all() : [],
            'neighborhoods' => $hamletId ? NeighborhoodUnit::query()->where('hamlet_id', $hamletId)->orderBy('rw')->orderBy('rt')->get()->mapWithKeys(fn (NeighborhoodUnit $unit) => [$unit->id => "RT {$unit->rt} / RW {$unit->rw}"])->all() : [],
            'heads' => $number ? $this->scopedResidents()->where('family_card_number', $number)->where('verification_status', 'VERIFIED')->orderByRaw("case when family_relationship = 'HEAD' then 0 else 1 end")->orderBy('full_name')->get()->mapWithKeys(fn (Resident $resident) => [$resident->id => $resident->full_name.' · '.$resident->nik.' · '.($this->relationshipOptions()[$resident->family_relationship] ?? str($resident->family_relationship)->headline())])->all() : [],
        ];
    }

    private function memberCandidates(): array
    {
        if (! $this->detailUid || $this->memberMode !== 'existing' || mb_strlen(trim($this->memberSearch)) < 2) {
            return [];
        }

        $card = $this->findCard($this->detailUid);
        $term = '%'.trim($this->memberSearch).'%';

        return $this->scopedResidents()
            ->with('familyCard')
            ->where('verification_status', 'VERIFIED')
            ->where('family_card_number', '!=', $card->number)
            ->whereDoesntHave('changeRequests', fn (Builder $query) => $query->where('status', 'PENDING'))
            ->where(fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term))
            ->orderBy('full_name')
            ->limit(12)
            ->get()
            ->map(fn (Resident $resident) => [
                'id' => $resident->id,
                'name' => $resident->full_name,
                'nik' => $resident->nik,
                'family_card_number' => $resident->family_card_number,
            ])
            ->all();
    }

    private function targetCardOptions(): array
    {
        if (! $this->detailUid || $this->memberMode !== 'manage') {
            return [];
        }

        return $this->scopedCards()
            ->where('status', 'ACTIVE')
            ->with('head')
            ->orderBy('number')
            ->get()
            ->mapWithKeys(fn (FamilyCard $card) => [$card->uid => $card->number.' · '.($card->head?->full_name ?? 'Belum ada kepala keluarga')])
            ->all();
    }

    private function relationshipOptions(): array
    {
        return [
            'HEAD' => 'Kepala Keluarga', 'HUSBAND' => 'Suami', 'WIFE' => 'Istri',
            'CHILD' => 'Anak Kandung', 'ADOPTED_CHILD' => 'Anak Angkat', 'DOMESTIC_HELPER' => 'Pembantu', 'CHILD_IN_LAW' => 'Menantu', 'GRANDCHILD' => 'Cucu',
            'PARENT' => 'Orang Tua', 'PARENT_IN_LAW' => 'Mertua', 'RELATIVE' => 'Famili Lain',
            'OTHER' => 'Lainnya',
        ];
    }

    private function religionOptions(): array
    {
        return [
            'ISLAM' => 'Islam', 'PROTESTANT' => 'Kristen', 'CATHOLIC' => 'Katolik',
            'HINDU' => 'Hindu', 'BUDDHIST' => 'Buddha', 'CONFUCIAN' => 'Khonghucu',
            'BELIEF' => 'Kepercayaan',
        ];
    }

    private function maritalStatusOptions(): array
    {
        return ['SINGLE' => 'Belum Kawin', 'MARRIED' => 'Kawin', 'DIVORCED' => 'Cerai Hidup', 'WIDOWED' => 'Cerai Mati'];
    }

    private function educationOptions(): array
    {
        return [
            'NONE' => 'Tidak/Belum Sekolah', 'ELEMENTARY' => 'SD/Sederajat',
            'JUNIOR_HIGH' => 'SMP/Sederajat', 'SENIOR_HIGH' => 'SMA/Sederajat',
            'DIPLOMA' => 'Diploma', 'BACHELOR' => 'Sarjana', 'POSTGRADUATE' => 'Pascasarjana',
        ];
    }

    private function socioeconomicOptions(): array
    {
        return [
            'dwelling' => ['OWNED' => 'Milik sendiri', 'RENTED' => 'Sewa/kontrak', 'FAMILY' => 'Milik keluarga', 'OFFICIAL' => 'Rumah dinas', 'OTHER' => 'Lainnya'],
            'house_type' => ['RUMAH_TAPAK' => 'Rumah Tapak', 'RUMAH_PANGGUNG' => 'Rumah Panggung', 'RUKO' => 'Ruko / Tempat Usaha', 'APARTEMEN' => 'Apartemen / Rusun', 'GUBUG' => 'Gubug / Darurat', 'OTHER' => 'Lainnya'],
            'water' => ['PIPED' => 'Air perpipaan/PDAM', 'PROTECTED_WELL' => 'Sumur terlindung', 'UNPROTECTED_WELL' => 'Sumur tidak terlindung', 'SPRING' => 'Mata air', 'RAIN' => 'Air hujan', 'SURFACE' => 'Sungai/danau', 'PACKAGED' => 'Air kemasan/isi ulang', 'OTHER' => 'Lainnya'],
            'sanitation' => ['PRIVATE' => 'Jamban sendiri dengan septic tank', 'SHARED' => 'Jamban bersama', 'PUBLIC' => 'Jamban umum', 'UNSAFE' => 'Tanpa sanitasi layak'],
            'latrine' => ['SENDIRI' => 'Jamban Sendiri', 'BERSAMA' => 'Jamban Bersama', 'UMUM' => 'MCK Umum', 'TIDAK_ADA' => 'Tidak Ada Jamban'],
            'electricity' => ['PLN_METER' => 'PLN meter sendiri', 'PLN_SHARED' => 'PLN menumpang', 'NON_PLN' => 'Listrik non-PLN', 'NONE' => 'Tanpa listrik'],
            'power' => ['450 VA' => '450 VA', '900 VA' => '900 VA', '1300 VA' => '1300 VA', '2200 VA' => '2200 VA', '3500 VA' => '3500 VA', '>3500 VA' => 'Diatas 3500 VA', 'TANPA_METERAN' => 'Tanpa Meteran'],
            'waste' => ['DIANGKUT' => 'Diangkut Petugas', 'DIBAKAR' => 'Dibakar', 'DITIMBUN' => 'Ditimbun/Kompos', 'SUNGAI' => 'Dibuang ke Sungai/Laut', 'LAINNYA' => 'Lainnya'],
            'drainage' => ['BAIK' => 'Baik / Berfungsi Lancar', 'CUKUP' => 'Cukup', 'BURUK' => 'Buruk / Tersumbat', 'TIDAK_ADA' => 'Tidak Ada Selokan/Drainase'],
            'risk' => ['TIDAK_RAWAN' => 'Tidak Rawan', 'JARANG' => 'Jarang / Rendah', 'RAWAN' => 'Rawan Sedang', 'SANGAT_RAWAN' => 'Sangat Rawan / Tinggi'],
            'welfare' => ['PRA_SEJAHTERA' => 'Keluarga Pra Sejahtera', 'SEJAHTERA_I' => 'Keluarga Sejahtera I', 'SEJAHTERA_II' => 'Keluarga Sejahtera II', 'SEJAHTERA_III' => 'Keluarga Sejahtera III', 'SEJAHTERA_III_PLUS' => 'Keluarga Sejahtera III Plus'],
        ];
    }

    private function defaultSocioeconomicForm(?FamilySocioeconomicProfile $latest = null): array
    {
        $fields = [
            'source', 'enumerator_name', 'monthly_income', 'monthly_expense', 'dwelling_status',
            'house_type', 'building_area_sqm', 'land_area_sqm', 'room_count', 'occupant_count',
            'floor_material', 'wall_material', 'roof_material', 'drinking_water_source',
            'sanitation', 'latrine_type', 'electricity_source', 'electricity_power_va', 'has_internet',
            'cooking_fuel', 'waste_disposal_type', 'drainage_condition', 'flood_risk', 'landslide_risk',
            'has_house_asset', 'has_land_asset', 'has_vehicle_asset', 'has_business_asset', 'business_count',
            'has_bank_account', 'has_npwp', 'welfare_category',
            'asset_notes', 'social_assistance_notes', 'health_notes', 'notes',
        ];
        $previous = $latest ? $latest->only($fields) : [];

        return [
            'assessed_at' => now()->format('Y-m-d'),
            'valid_until' => now()->addYear()->format('Y-m-d'),
            'source' => 'Pendataan Desa',
            'enumerator_name' => $this->user()->name,
            'monthly_income' => '',
            'monthly_expense' => '',
            'dwelling_status' => 'OWNED',
            'house_type' => 'RUMAH_TAPAK',
            'building_area_sqm' => '',
            'land_area_sqm' => '',
            'room_count' => '',
            'occupant_count' => '',
            'floor_material' => '',
            'wall_material' => '',
            'roof_material' => '',
            'drinking_water_source' => 'PROTECTED_WELL',
            'sanitation' => 'PRIVATE',
            'latrine_type' => 'SENDIRI',
            'electricity_source' => 'PLN_METER',
            'electricity_power_va' => '900 VA',
            'has_internet' => false,
            'cooking_fuel' => '',
            'waste_disposal_type' => 'DIANGKUT',
            'drainage_condition' => 'BAIK',
            'flood_risk' => 'TIDAK_RAWAN',
            'landslide_risk' => 'TIDAK_RAWAN',
            'has_house_asset' => true,
            'has_land_asset' => false,
            'has_vehicle_asset' => false,
            'has_business_asset' => false,
            'business_count' => 0,
            'has_bank_account' => false,
            'has_npwp' => false,
            'welfare_category' => 'SEJAHTERA_I',
            'asset_notes' => '',
            'social_assistance_notes' => '',
            'health_notes' => '',
            'notes' => '',
            ...$previous,
        ];
    }

    private function defaultMemberForm(): array
    {
        return [
            'nik' => '', 'full_name' => '', 'gender' => '', 'birth_place' => '',
            'birth_date' => '', 'religion' => 'ISLAM', 'marital_status' => 'SINGLE',
            'marriage_registration_status' => 'NOT_APPLICABLE',
            'family_relationship' => 'OTHER', 'occupation' => '', 'education' => '',
            'target_card_uid' => $this->detailUid ?? '',
        ];
    }

    private function defaultForm(): array
    {
        return ['number' => '', 'head_resident_id' => '', 'address' => '', 'postal_code' => '', 'village_id' => $this->user()->scope_type === 'village' ? $this->user()->scope_id : '', 'hamlet_id' => '', 'neighborhood_unit_id' => '', 'issued_date' => '', 'status' => 'ACTIVE'];
    }

    private function lazyVillageOptions(): array
    {
        $search = trim($this->familyCardVillageSearch);

        if (! $this->formOpen || mb_strlen($search) < 2) {
            return [];
        }

        if ($search === $this->selectedVillageLabel && ! empty($this->familyCardForm['village_id'])) {
            return [[
                'value' => $this->familyCardForm['village_id'],
                'label' => $this->selectedVillageLabel,
                'description' => 'Desa/kelurahan terpilih',
            ]];
        }

        return $this->scopedVillages()
            ->with('district.regency.province')
            ->where('name', 'like', '%'.$search.'%')
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn (Village $village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => collect([
                    $village->district?->name,
                    $village->district?->regency?->name,
                    $village->district?->regency?->province?->name,
                ])->filter()->implode(' · '),
            ])
            ->all();
    }

    private function syncVillageSearch(?Village $village = null): void
    {
        $village ??= ! empty($this->familyCardForm['village_id'])
            ? $this->scopedVillages()->find($this->familyCardForm['village_id'])
            : null;
        $this->selectedVillageLabel = $village?->name ?? '';
        $this->familyCardVillageSearch = $this->selectedVillageLabel;
    }

    private function findCard(string $uid): FamilyCard
    {
        return $this->scopedCards()->where('uid', $uid)->firstOrFail();
    }

    private function findDecileRecord(string $uid): FamilyDecileRecord
    {
        abort_unless($this->detailUid, 404);

        return $this->findCard($this->detailUid)->decileRecords()->with(['recorder', 'reviewer', 'voider'])->where('uid', $uid)->firstOrFail();
    }

    private function scopedCards(): Builder
    {
        return app(PopulationScope::class)->applyFamilyCards($this->user(), FamilyCard::query());
    }

    private function scopedResidents(): Builder
    {
        return app(PopulationScope::class)->applyResidents($this->user(), Resident::query());
    }

    private function scopedVillages(): Builder
    {
        $user = $this->user();
        $query = Village::query();
        if ($user->activeRoleCode() === 'super_admin') {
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
