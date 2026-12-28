<?php

namespace App\Livewire;

use App\Actions\ManagePopulationChange;
use App\Actions\RecordPopulationExternalVerification;
use App\Actions\RecordResidentHealthMeasurement;
use App\Models\District;
use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\PopulationChangeRequest;
use App\Models\Province;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LocalTime;
use App\Support\PopulationData;
use App\Support\PopulationScope;
use App\Support\SensitiveData;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class PopulationResidents extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $mode = 'active';

    public string $genderFilter = '';

    public string $hamletSearch = '';

    public array $regionSearch = ['province' => '', 'regency' => '', 'district' => '', 'village' => ''];

    public string $residentStatusFilter = '';

    public bool $archiveModalOpen = false;

    public ?string $archiveUid = null;

    public string $archiveTargetName = '';

    public string $archiveReason = '';

    public string $archiveNote = '';

    public int $page = 1;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $populationForm = [];

    public string $addressProvinceId = '';

    public string $addressRegencyId = '';

    public string $addressDistrictId = '';

    public string $fatherSearch = '';

    public string $motherSearch = '';

    public ?int $fatherResidentId = null;

    public ?int $motherResidentId = null;

    public bool $fatherIsManual = false;

    public bool $motherIsManual = false;

    public $photo = null;

    #[Url(as: 'resident', history: true, except: null)]
    public ?string $detailUid = null;

    #[Url(as: 'resident-tab', except: 'summary')]
    public string $detailTab = 'summary';

    public bool $healthFormOpen = false;

    public array $healthForm = [];

    #[Locked]
    public string $healthSubmissionToken = '';

    #[Locked]
    public ?string $healthCorrectionUid = null;

    public bool $externalVerificationOpen = false;

    public string $externalVerificationStatus = 'MATCHED';

    public string $externalVerificationReference = '';

    public string $externalVerificationNotes = '';

    public $externalVerificationEvidence = null;

    public ?string $reviewUid = null;

    public string $reviewNote = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(): void
    {
        $this->authorizePermission('population.view');

        if (! $this->detailUid || ! in_array($this->detailTab, ['summary', 'identity', 'family', 'address', 'health', 'documents', 'history'], true)) {
            $this->detailTab = 'summary';
        }

        $this->populationForm = $this->defaultForm();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedMode(): void
    {
        abort_unless(in_array($this->mode, ['active', 'pending', 'moved', 'deceased', 'archived'], true), 404);
        $this->page = 1;
    }

    public function updatedGenderFilter(): void
    {
        $this->page = 1;
    }

    public function updatedHamletSearch(): void
    {
        $this->page = 1;
    }

    public function updatedRegionSearch(string $value, string $level): void
    {
        abort_unless(in_array($level, $this->visibleRegionFilterLevels(), true), 404);
        $this->page = 1;
    }

    public function resetRegionFilters(): void
    {
        $this->regionSearch = array_fill_keys(array_keys($this->regionSearch), '');
        $this->hamletSearch = '';
        $this->page = 1;
    }

    public function updatedResidentStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedPopulationFormVillageId(): void
    {
        $this->populationForm['hamlet_id'] = '';
        $this->populationForm['neighborhood_unit_id'] = '';
    }

    public function updatedAddressProvinceId(): void
    {
        $this->addressRegencyId = '';
        $this->addressDistrictId = '';
        $this->clearVillageSelection();
    }

    public function updatedAddressRegencyId(): void
    {
        $this->addressDistrictId = '';
        $this->clearVillageSelection();
    }

    public function updatedAddressDistrictId(): void
    {
        $this->clearVillageSelection();
    }

    public function updatedPopulationFormHamletId(): void
    {
        $this->populationForm['neighborhood_unit_id'] = '';
    }

    public function updatedPopulationFormMaritalStatus(string $status): void
    {
        $this->populationForm['marriage_registration_status'] = $status === 'MARRIED' ? '' : 'NOT_APPLICABLE';
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData()['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function openCreate(): void
    {
        $this->authorizePermission('population.create');
        $this->editingUid = null;
        $this->populationForm = $this->defaultForm();
        $this->resetParentSelectionState();
        $this->syncAddressHierarchy();
        $this->photo = null;
        $this->formOpen = true;
        $this->clearFeedback();
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        $this->authorizePermission('population.update');
        $resident = $this->findScopedResident($uid);
        abort_if($resident->trashed(), 404);
        abort_if($resident->changeRequests()->where('status', 'PENDING')->exists(), 422);

        $this->editingUid = $uid;
        $this->populationForm = [
            ...$this->defaultForm(),
            ...PopulationData::fromModel($resident),
        ];
        $this->hydrateParentSelectionState($resident);
        $this->syncAddressHierarchy();
        $this->photo = null;
        $this->formOpen = true;
        $this->clearFeedback();
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->populationForm = $this->defaultForm();
        $this->resetParentSelectionState();
        $this->photo = null;
        $this->resetValidation();
    }

    public function selectFatherResident(int $id): void
    {
        $parent = $this->parentResidentQuery()->findOrFail($id);
        $this->fatherResidentId = $parent->id;
        $this->fatherIsManual = false;
        $this->fatherSearch = $parent->full_name.' (NIK: '.SensitiveData::maskIdentifier($parent->nik).')';
        $this->populationForm['father_name'] = $parent->full_name;
        $this->populationForm['father_nik'] = $parent->nik;
    }

    public function clearFatherResident(): void
    {
        $this->fatherResidentId = null;
        $this->fatherSearch = '';
        $this->populationForm['father_name'] = '';
        $this->populationForm['father_nik'] = '';
    }

    public function updatedFatherIsManual(bool $value): void
    {
        if ($value) {
            $this->fatherResidentId = null;
            $this->fatherSearch = '';
        }
    }

    public function selectMotherResident(int $id): void
    {
        $parent = $this->parentResidentQuery()->findOrFail($id);
        $this->motherResidentId = $parent->id;
        $this->motherIsManual = false;
        $this->motherSearch = $parent->full_name.' (NIK: '.SensitiveData::maskIdentifier($parent->nik).')';
        $this->populationForm['mother_name'] = $parent->full_name;
        $this->populationForm['mother_nik'] = $parent->nik;
    }

    public function clearMotherResident(): void
    {
        $this->motherResidentId = null;
        $this->motherSearch = '';
        $this->populationForm['mother_name'] = '';
        $this->populationForm['mother_nik'] = '';
    }

    public function updatedMotherIsManual(bool $value): void
    {
        if ($value) {
            $this->motherResidentId = null;
            $this->motherSearch = '';
        }
    }

    public function save(ManagePopulationChange $workflow): void
    {
        $permission = $this->editingUid ? 'population.update' : 'population.create';
        $this->authorizePermission($permission);

        $resident = $this->editingUid ? $this->findScopedResident($this->editingUid) : null;
        $validated = $this->validate($this->rules($resident?->id));
        $payload = $this->normalizePayload($validated['populationForm']);
        $this->validateGeography($payload);
        $this->validatePendingNik($payload['nik'], $resident?->id);

        if ($this->photo) {
            $payload['photo_path'] = \App\Support\WebpConverter::storeAsWebp(
                $this->photo,
                'population/'.now()->format('Y/m'),
                'local'
            );
        } else {
            $payload['photo_path'] = $resident?->photo_path;
        }

        try {
            if ($resident) {
                $workflow->update($this->user(), $resident, $payload);
                $message = $resident->verification_status === 'REJECTED'
                    ? 'Perbaikan data diajukan kembali untuk verifikasi.'
                    : 'Perubahan data diajukan untuk verifikasi Kasi Pemerintahan.';
            } else {
                $workflow->create($this->user(), $payload);
                $message = 'Data penduduk diajukan untuk verifikasi Kasi Pemerintahan.';
            }
        } catch (\Throwable $exception) {
            if ($this->photo && isset($payload['photo_path'])) {
                Storage::disk('local')->delete($payload['photo_path']);
            }

            throw $exception;
        }

        $this->closeForm();
        $this->notice = $message;
        $this->error = null;
        $this->flash++;
        $this->mode = 'pending';
        $this->page = 1;
    }

    public function openDetail(string $uid): void
    {
        $this->authorizePermission('population.view');
        $this->findScopedResident($uid);
        $this->detailUid = $uid;
        $this->detailTab = 'summary';
    }

    public function selectDetailTab(string $tab): void
    {
        if ($tab === 'health') {
            $this->authorizePermission('kesehatan_penduduk.view');
        }
        abort_unless($this->detailUid && in_array($tab, ['summary', 'identity', 'family', 'address', 'health', 'documents', 'history'], true), 404);
        $this->detailTab = $tab;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->detailTab = 'summary';
        $this->closeHealthForm();
        $this->closeExternalVerification();
    }

    public function openExternalVerification(): void
    {
        $this->authorizePermission('population.verify');
        $this->findScopedResident((string) $this->detailUid);
        $this->externalVerificationStatus = 'MATCHED';
        $this->externalVerificationReference = '';
        $this->externalVerificationNotes = '';
        $this->externalVerificationEvidence = null;
        $this->externalVerificationOpen = true;
        $this->resetValidation();
    }

    public function closeExternalVerification(): void
    {
        $this->externalVerificationOpen = false;
        $this->externalVerificationEvidence = null;
        $this->resetValidation();
    }

    public function saveExternalVerification(RecordPopulationExternalVerification $workflow): void
    {
        $this->authorizePermission('population.verify');
        $resident = $this->findScopedResident((string) $this->detailUid);
        $validated = $this->validate([
            'externalVerificationStatus' => ['required', Rule::in(['MATCHED', 'NOT_MATCHED', 'PENDING'])],
            'externalVerificationReference' => ['nullable', 'string', 'max:255'],
            'externalVerificationNotes' => ['nullable', 'string', 'max:2000'],
            'externalVerificationEvidence' => ['nullable', 'file', 'mimes:pdf,jpeg,jpg,png,webp', 'max:5120'],
        ]);
        $evidencePath = $this->externalVerificationEvidence?->store('population/external-verifications/'.now()->format('Y/m'), 'local');

        try {
            $workflow->handle($this->user(), $resident, [
                'status' => $validated['externalVerificationStatus'],
                'external_reference' => $validated['externalVerificationReference'],
                'notes' => $validated['externalVerificationNotes'],
                'evidence_path' => $evidencePath,
            ]);
        } catch (\Throwable $exception) {
            if ($evidencePath) {
                Storage::disk('local')->delete($evidencePath);
            }

            throw $exception;
        }

        $this->closeExternalVerification();
        $this->notice = 'Hasil verifikasi eksternal berhasil dicatat tanpa mengubah status verifikasi desa.';
        $this->flash++;
    }

    public function openHealthForm(): void
    {
        $this->authorizePermission('kesehatan_penduduk.view');
        $this->authorizePermission('kesehatan_penduduk.manage');
        $resident = $this->findScopedResident((string) $this->detailUid);
        abort_if($resident->trashed() || $resident->life_status !== 'ALIVE', 422);
        $this->healthForm = [
            'measured_at' => LocalTime::now()->toDateString(),
            'height_cm' => '',
            'weight_kg' => '',
            'notes' => '',
            'correction_reason' => '',
        ];
        $this->healthSubmissionToken = (string) Str::uuid();
        $this->healthCorrectionUid = null;
        $this->healthFormOpen = true;
        $this->resetValidation();
    }

    public function closeHealthForm(): void
    {
        $this->healthFormOpen = false;
        $this->healthForm = [];
        $this->healthCorrectionUid = null;
        $this->resetValidation();
    }

    public function openHealthCorrection(string $uid): void
    {
        $this->openHealthForm();
        $resident = $this->findScopedResident((string) $this->detailUid);
        $measurement = $resident->healthMeasurements()->where('uid', $uid)
            ->where('access_village_id', $resident->village_id)->whereDoesntHave('replacement')->firstOrFail();
        $this->healthCorrectionUid = $measurement->uid;
        $this->healthForm = [
            'measured_at' => $measurement->measured_at->format('Y-m-d'),
            'height_cm' => $measurement->height_cm,
            'weight_kg' => $measurement->weight_kg,
            'notes' => $measurement->notes ?? '',
            'correction_reason' => '',
        ];
    }

    public function saveHealthMeasurement(RecordResidentHealthMeasurement $recorder): void
    {
        $resident = $this->findScopedResident((string) $this->detailUid);
        $correcting = $this->healthCorrectionUid !== null;
        $recorder->handle($this->user(), $resident, $this->healthForm, $this->healthSubmissionToken, $this->healthCorrectionUid);

        $this->closeHealthForm();
        $this->detailTab = 'health';
        $this->notice = $correcting ? 'Koreksi pengukuran tersimpan. Versi sebelumnya tetap ada dalam riwayat.' : 'Pengukuran tinggi dan berat badan berhasil disimpan.';
        $this->error = null;
        $this->flash++;
    }

    public function openArchiveModal(string $uid): void
    {
        $this->authorizePermission('population.delete');
        $resident = $this->findScopedResident($uid);
        abort_if($resident->trashed() || $resident->verification_status !== 'VERIFIED', 422);

        $this->archiveUid = $resident->uid;
        $this->archiveTargetName = $resident->full_name;
        $this->archiveReason = '';
        $this->archiveNote = '';
        $this->resetValidation(['archiveReason', 'archiveNote']);
        $this->archiveModalOpen = true;
    }

    public function closeArchiveModal(): void
    {
        $this->archiveModalOpen = false;
        $this->archiveUid = null;
        $this->archiveTargetName = '';
        $this->archiveReason = '';
        $this->archiveNote = '';
        $this->resetValidation(['archiveReason', 'archiveNote']);
    }

    public function submitArchive(ManagePopulationChange $workflow): void
    {
        $this->authorizePermission('population.delete');
        $validated = $this->validate([
            'archiveReason' => ['required', Rule::in(array_keys(PopulationData::ARCHIVE_REASONS))],
            'archiveNote' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'archiveReason.required' => 'Pilih alasan/status pengarsipan.',
            'archiveNote.required' => 'Isi keterangan pengarsipan.',
            'archiveNote.min' => 'Keterangan pengarsipan minimal 5 karakter.',
        ]);

        $resident = $this->findScopedResident((string) $this->archiveUid);
        abort_if($resident->trashed() || $resident->verification_status !== 'VERIFIED', 422);

        $workflow->archive($this->user(), $resident, $validated['archiveReason'], $validated['archiveNote']);
        $this->closeArchiveModal();
        $this->notice = 'Pengarsipan diajukan untuk verifikasi Kasi Pemerintahan.';
        $this->error = null;
        $this->flash++;
        $this->mode = 'pending';
        $this->page = 1;
    }

    public function requestArchive(string $uid, ManagePopulationChange $workflow): void
    {
        $this->authorizePermission('population.delete');
        $resident = $this->findScopedResident($uid);
        abort_if($resident->trashed() || $resident->verification_status !== 'VERIFIED', 422);

        $workflow->archive($this->user(), $resident);
        $this->notice = 'Pengarsipan diajukan untuk verifikasi Kasi Pemerintahan.';
        $this->error = null;
        $this->flash++;
        $this->mode = 'pending';
        $this->page = 1;
    }

    public function openReview(string $uid): void
    {
        $this->authorizePermission('population.verify');
        $this->findScopedRequest($uid);
        $this->reviewUid = $uid;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function closeReview(): void
    {
        $this->reviewUid = null;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function approveReview(ManagePopulationChange $workflow): void
    {
        $this->authorizePermission('population.verify');
        $request = $this->findScopedRequest((string) $this->reviewUid);
        $workflow->approve($this->user(), $request);
        $this->closeReview();
        $this->notice = 'Permohonan disetujui dan data resmi telah diperbarui.';
        $this->error = null;
        $this->flash++;
    }

    public function rejectReview(ManagePopulationChange $workflow): void
    {
        $this->authorizePermission('population.verify');
        $this->validate([
            'reviewNote' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'reviewNote.required' => 'Alasan penolakan wajib diisi.',
            'reviewNote.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $request = $this->findScopedRequest((string) $this->reviewUid);
        $workflow->reject($this->user(), $request, $this->reviewNote);
        $this->closeReview();
        $this->notice = 'Permohonan ditolak dan data resmi tidak diubah.';
        $this->error = null;
        $this->flash++;
    }

    public function render(): View
    {
        $this->authorizePermission('population.view');
        if ($this->detailTab === 'health' && ! $this->user()->hasPermission('kesehatan_penduduk.view')) {
            $this->detailTab = 'summary';
        }
        $reviewRequest = $this->reviewRequest();
        $hamletFilterVillageId = $this->hamletFilterVillageId();

        $detailResident = $this->detailResident();
        [$profileCompletion, $missingProfileFields] = PopulationData::profileCompleteness($detailResident);
        $familyMembers = $detailResident?->family_card_number
            ? Resident::query()
                ->where('family_card_number', $detailResident->family_card_number)
                ->where('verification_status', 'VERIFIED')
                ->orderByRaw("CASE family_relationship WHEN 'HEAD' THEN 0 WHEN 'HUSBAND' THEN 1 WHEN 'WIFE' THEN 2 WHEN 'CHILD' THEN 3 WHEN 'ADOPTED_CHILD' THEN 4 ELSE 5 END")
                ->orderBy('birth_date')
                ->get()
            : collect();

        return view('livewire.population-residents', [
            'table' => $this->tableData(),
            'stats' => $this->stats(),
            'regionFilterControls' => $this->regionFilterControls(),
            'showHamletFilter' => $this->user()->activeRoleCode() !== 'kepala_dusun',
            'formOptions' => $this->formOpen ? $this->formOptions() : [],
            'fatherOptions' => $this->formOpen && ! $this->fatherIsManual && ! $this->fatherResidentId ? $this->parentResidentOptions($this->fatherSearch) : [],
            'motherOptions' => $this->formOpen && ! $this->motherIsManual && ! $this->motherResidentId ? $this->parentResidentOptions($this->motherSearch) : [],
            'detailResident' => $detailResident,
            'profileCompletion' => $profileCompletion,
            'missingProfileFields' => $missingProfileFields,
            'familyMembers' => $familyMembers,
            'reviewRequest' => $reviewRequest,
            'reviewFields' => $reviewRequest
                ? ($reviewRequest->type === 'CREATE'
                    ? PopulationData::proposedFields($reviewRequest->proposed_payload ?? [])
                    : PopulationData::changedFields($reviewRequest->before_payload ?? [], $reviewRequest->proposed_payload ?? []))
                : [],
            'canCreate' => $this->user()->hasPermission('population.create'),
            'canUpdate' => $this->user()->hasPermission('population.update'),
            'canViewHealth' => $this->user()->hasPermission('kesehatan_penduduk.view'),
            'canManageHealth' => $this->user()->hasPermission('kesehatan_penduduk.view') && $this->user()->hasPermission('kesehatan_penduduk.manage'),
            'canDelete' => $this->user()->hasPermission('population.delete'),
            'canVerify' => $this->user()->hasPermission('population.verify'),
            'printBookUrl' => $this->resolvePrintBookUrl($hamletFilterVillageId),
            'labels' => PopulationData::LABELS,
        ]);
    }

    private function resolvePrintBookUrl(?int $hamletFilterVillageId): ?string
    {
        $user = $this->user();
        if (! \App\Support\PopulationAdministrationBookData::supportsVillageWideAccess($user) || ! $user->hasPermission('administrasi_penduduk.export')) {
            return null;
        }

        $villageId = $hamletFilterVillageId
            ?? ($user->scope_type === 'village' ? (int) $user->scope_id : null)
            ?? $this->scopedVillageQuery()->value('villages.id');

        if (! $villageId) {
            return null;
        }

        return route('population-administration-books.print', array_filter([
            'book' => 'induk',
            'village_id' => $villageId,
            'year' => now()->year,
            'month' => now()->month,
            'search' => trim($this->search) !== '' ? trim($this->search) : null,
        ], fn ($value) => $value !== null));
    }

    public function displayValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (in_array($field, PopulationData::BOOLEAN_FIELDS, true)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (in_array($field, PopulationData::DATE_FIELDS, true)) {
            return $value instanceof DateTimeInterface
                ? $value->format('d/m/Y')
                : date('d/m/Y', strtotime((string) $value));
        }

        if ($field === 'village_id') {
            $village = Village::query()->with('district.regency.province')->find($value);

            return $village
                ? collect([$village->name, $village->district?->name, $village->district?->regency?->name, $village->district?->regency?->province?->name])->filter()->implode(' · ')
                : '-';
        }

        if ($field === 'hamlet_id') {
            return Hamlet::query()->find($value)?->name ?? '-';
        }

        if ($field === 'neighborhood_unit_id') {
            $unit = NeighborhoodUnit::query()->find($value);

            return $unit ? "RT {$unit->rt} / RW {$unit->rw}" : '-';
        }

        if ($field === 'monthly_income') {
            return 'Rp '.number_format((int) $value, 0, ',', '.').' / bulan';
        }

        $options = $this->staticOptions()[$field] ?? [];

        return $options[$value] ?? (string) $value;
    }

    private function rules(?int $ignoreId): array
    {
        $requiredString = ['required', 'string', 'max:255'];
        $nullableString = ['nullable', 'string', 'max:255'];
        $form = 'populationForm.';

        return [
            $form.'nik' => ['required', 'digits:16', Rule::unique('residents', 'nik')->ignore($ignoreId)],
            $form.'family_card_number' => ['required', 'digits:16'],
            $form.'family_card_id' => ['nullable', 'integer', Rule::exists('family_cards', 'id')],
            $form.'full_name' => $requiredString,
            $form.'nickname' => $nullableString,
            $form.'gender' => ['required', Rule::in(['MALE', 'FEMALE'])],
            $form.'blood_type' => ['nullable', Rule::in(array_keys($this->staticOptions()['blood_type']))],
            $form.'birth_place' => $requiredString,
            $form.'birth_date' => ['required', 'date', 'before_or_equal:today'],
            $form.'religion' => ['required', Rule::in(array_keys($this->staticOptions()['religion']))],
            $form.'citizenship' => ['required', Rule::in(['INDONESIAN_CITIZEN', 'FOREIGN_CITIZEN'])],
            $form.'marital_status' => ['required', Rule::in(array_keys($this->staticOptions()['marital_status']))],
            $form.'marriage_registration_status' => ['required', Rule::in(array_keys($this->staticOptions()['marriage_registration_status']))],
            $form.'family_relationship' => ['required', Rule::in(array_keys($this->staticOptions()['family_relationship']))],
            $form.'occupation' => $requiredString,
            $form.'employment_status' => ['nullable', Rule::in(array_keys($this->staticOptions()['employment_status']))],
            $form.'monthly_income' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            $form.'education' => ['required', Rule::in(array_keys($this->staticOptions()['education']))],
            $form.'literacy_code' => ['nullable', Rule::in(array_keys($this->staticOptions()['literacy_code']))],
            $form.'current_address' => ['required', 'string', 'max:2000'],
            $form.'previous_address' => ['nullable', 'string', 'max:2000'],
            $form.'village_id' => ['required', 'integer', Rule::exists('villages', 'id')],
            $form.'hamlet_id' => ['nullable', 'integer', Rule::exists('hamlets', 'id')],
            $form.'neighborhood_unit_id' => ['nullable', 'integer', Rule::exists('neighborhood_units', 'id')],
            $form.'resident_status' => ['required', Rule::in(['PERMANENT', 'TEMPORARY', 'MOVED'])],
            $form.'stay_status' => ['nullable', Rule::in(array_keys($this->staticOptions()['stay_status']))],
            $form.'residing_since' => ['nullable', 'date', 'before_or_equal:today'],
            $form.'contact_phone' => ['nullable', 'string', 'regex:/^[0-9+().\-\s]{8,32}$/'],
            $form.'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            $form.'life_status' => ['required', Rule::in(['ALIVE', 'DECEASED'])],
            $form.'notes' => ['nullable', 'string', 'max:2000'],
            $form.'bpjs_number' => ['nullable', 'string', 'max:30'],
            $form.'bpjs_status' => ['nullable', 'string', 'max:20'],
            $form.'chronic_disease' => ['nullable', 'string', 'max:255'],
            $form.'healthcare_facility' => ['nullable', 'string', 'max:150'],
            $form.'npwp_number' => ['nullable', 'string', 'max:30'],
            $form.'father_name' => $nullableString,
            $form.'father_nik' => ['nullable', 'digits:16'],
            $form.'mother_name' => $nullableString,
            $form.'mother_nik' => ['nullable', 'digits:16'],
            $form.'has_birth_certificate' => ['boolean'],
            $form.'birth_certificate_number' => [Rule::requiredIf(fn () => (bool) ($this->populationForm['has_birth_certificate'] ?? false)), ...$nullableString],
            $form.'has_marriage_certificate' => ['boolean'],
            $form.'marriage_certificate_number' => [Rule::requiredIf(fn () => (bool) ($this->populationForm['has_marriage_certificate'] ?? false)), ...$nullableString],
            $form.'marriage_date' => [Rule::requiredIf(fn () => (bool) ($this->populationForm['has_marriage_certificate'] ?? false)), 'nullable', 'date', 'before_or_equal:today'],
            $form.'has_divorce_certificate' => ['boolean'],
            $form.'divorce_certificate_number' => [Rule::requiredIf(fn () => (bool) ($this->populationForm['has_divorce_certificate'] ?? false)), ...$nullableString],
            $form.'divorce_date' => [Rule::requiredIf(fn () => (bool) ($this->populationForm['has_divorce_certificate'] ?? false)), 'nullable', 'date', 'before_or_equal:today'],
            $form.'passport_number' => [Rule::requiredIf(fn () => ($this->populationForm['citizenship'] ?? 'INDONESIAN_CITIZEN') === 'FOREIGN_CITIZEN'), ...$nullableString],
            $form.'passport_expiry_date' => ['nullable', 'date'],
            $form.'residence_permit_type' => [Rule::requiredIf(fn () => ($this->populationForm['citizenship'] ?? 'INDONESIAN_CITIZEN') === 'FOREIGN_CITIZEN'), 'nullable', Rule::in(['KITAS', 'KITAP'])],
            $form.'residence_permit_number' => [Rule::requiredIf(fn () => ($this->populationForm['citizenship'] ?? 'INDONESIAN_CITIZEN') === 'FOREIGN_CITIZEN'), ...$nullableString],
            $form.'residence_permit_expiry_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ];
    }

    private function normalizePayload(array $payload): array
    {
        foreach (PopulationData::BOOLEAN_FIELDS as $field) {
            $payload[$field] = (bool) ($payload[$field] ?? false);
        }

        if (! $payload['has_birth_certificate']) {
            $payload['birth_certificate_number'] = null;
        }

        if (! $payload['has_marriage_certificate']) {
            $payload['marriage_certificate_number'] = null;
            $payload['marriage_date'] = null;
        }

        if (! $payload['has_divorce_certificate']) {
            $payload['divorce_certificate_number'] = null;
            $payload['divorce_date'] = null;
        }

        if ($payload['citizenship'] === 'INDONESIAN_CITIZEN') {
            $payload['passport_number'] = null;
            $payload['passport_expiry_date'] = null;
            $payload['residence_permit_type'] = null;
            $payload['residence_permit_number'] = null;
            $payload['residence_permit_expiry_date'] = null;
        }

        $card = FamilyCard::query()->where('number', $payload['family_card_number'])->where('village_id', $payload['village_id'])->first();
        $payload['family_card_id'] = $card?->id;

        return PopulationData::normalize($payload);
    }

    private function validateGeography(array $payload): void
    {
        $villageId = (int) $payload['village_id'];
        $this->ensureVillageInScope($villageId);

        if ($payload['hamlet_id'] && ! Hamlet::query()->whereKey($payload['hamlet_id'])->where('village_id', $villageId)->exists()) {
            $this->addError('populationForm.hamlet_id', 'Dusun tidak termasuk dalam desa yang dipilih.');
        }

        if ($payload['neighborhood_unit_id'] && ! NeighborhoodUnit::query()->whereKey($payload['neighborhood_unit_id'])->where('hamlet_id', $payload['hamlet_id'])->exists()) {
            $this->addError('populationForm.neighborhood_unit_id', 'RT/RW tidak termasuk dalam dusun yang dipilih.');
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            throw ValidationException::withMessages($this->getErrorBag()->toArray());
        }
    }

    private function validatePendingNik(string $nik, ?int $residentId): void
    {
        $duplicate = PopulationChangeRequest::query()
            ->where('status', 'PENDING')
            ->where('proposed_payload->nik', $nik)
            ->when($residentId, fn (Builder $query) => $query->where('resident_id', '!=', $residentId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'populationForm.nik' => 'NIK sedang digunakan pada permohonan lain yang menunggu verifikasi.',
            ]);
        }
    }

    private function tableData(): array
    {
        $query = $this->scopedResidents($this->mode === 'archived')
            ->with(['village.district.regency.province', 'hamlet', 'neighborhoodUnit'])
            ->with(['changeRequests' => fn ($query) => $query->where('status', 'PENDING')->latest()]);

        if ($this->mode === 'active') {
            $query->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->where('resident_status', '!=', 'MOVED');
        } elseif ($this->mode === 'moved') {
            $query->where('life_status', 'ALIVE')->where('resident_status', 'MOVED');
        } elseif ($this->mode === 'deceased') {
            $query->where('life_status', 'DECEASED');
        } elseif ($this->mode === 'pending') {
            $query->where(function (Builder $query): void {
                $query->whereIn('verification_status', ['PENDING', 'REJECTED'])
                    ->orWhereHas('changeRequests', fn (Builder $query) => $query->where('status', 'PENDING'));
            });
        } else {
            $query->onlyTrashed();
        }

        if ($this->search !== '') {
            $query->where(function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where('full_name', 'like', $term)
                    ->orWhere('nik', 'like', $term)
                    ->orWhere('family_card_number', 'like', $term)
                    ->orWhere('bpjs_number', 'like', $term)
                    ->orWhere('chronic_disease', 'like', $term);
            });
        }

        $query->when($this->genderFilter, fn (Builder $query) => $query->where('gender', $this->genderFilter));
        $this->applyLocationFilters($query);
        $query->when($this->residentStatusFilter, fn (Builder $query) => $query->where('resident_status', $this->residentStatusFilter));

        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);
        $records = $query->orderBy('full_name')->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return [
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
            'rows' => $records,
        ];
    }

    private function stats(): array
    {
        $base = $this->applyLocationFilters($this->scopedResidents());
        $pending = $this->scopedRequests()->where('status', 'PENDING');
        if ($this->hasLocationFilters()) {
            $pending->whereHas('resident', fn (Builder $query) => $this->applyLocationFilters($query));
        }

        $aggregates = (clone $base)
            ->selectRaw("
                COUNT(CASE WHEN verification_status = 'VERIFIED' AND life_status = 'ALIVE' AND resident_status != 'MOVED' THEN 1 END) as verified,
                COUNT(CASE WHEN verification_status = 'VERIFIED' AND life_status = 'ALIVE' AND resident_status != 'MOVED' AND gender = 'MALE' THEN 1 END) as male,
                COUNT(CASE WHEN verification_status = 'VERIFIED' AND life_status = 'ALIVE' AND resident_status != 'MOVED' AND gender = 'FEMALE' THEN 1 END) as female
            ")
            ->first();

        return [
            'verified' => (int) ($aggregates->verified ?? 0),
            'pending' => $pending->count(),
            'male' => (int) ($aggregates->male ?? 0),
            'female' => (int) ($aggregates->female ?? 0),
        ];
    }

    private function detailResident(): ?Resident
    {
        if (! $this->detailUid) {
            return null;
        }

        return $this->scopedResidents(true)
            ->withTrashed()
            ->with(['village.district.regency.province', 'hamlet', 'neighborhoodUnit', 'verifier', 'familyCard.decileRecords' => fn ($query) => $query->orderByDesc('source_date')->orderByDesc('id'), 'documents.currentVersion', 'documents.issuedRegency', 'changeRequests.submitter', 'changeRequests.reviewer', 'externalVerifications' => fn ($query) => $query->with('verifier')->latest('verified_at'), 'healthMeasurements' => function ($query): void {
                $query->with(['creator', 'replacement'])->latest('measured_at')->latest('id');
                if (! $this->user()->hasPermission('kesehatan_penduduk.view')) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereColumn('access_village_id', '=', DB::raw('(SELECT village_id FROM residents WHERE residents.id = resident_health_measurements.resident_id)'));
                }
            }, 'specialPopulationRecords' => fn ($query) => $query->activeDisability()->orderBy('classification')])
            ->where('uid', $this->detailUid)
            ->firstOrFail();
    }

    private function reviewRequest(): ?PopulationChangeRequest
    {
        if (! $this->reviewUid) {
            return null;
        }

        return $this->findScopedRequest($this->reviewUid)->load(['resident', 'submitter']);
    }

    private function findScopedResident(string $uid): Resident
    {
        return $this->scopedResidents(true)->withTrashed()->where('uid', $uid)->firstOrFail();
    }

    private function findScopedRequest(string $uid): PopulationChangeRequest
    {
        return $this->scopedRequests()
            ->where('uid', $uid)
            ->where('status', 'PENDING')
            ->firstOrFail();
    }

    private function scopedResidents(bool $includeArchived = false): Builder
    {
        $query = $includeArchived ? Resident::withTrashed() : Resident::query();

        return $this->applyScope($query);
    }

    private function scopedRequests(): Builder
    {
        $user = $this->user();
        $query = PopulationChangeRequest::query();

        if ($user->activeRoleCode() === 'super_admin') {
            return $query;
        }

        return $query->whereHas('resident', function (Builder $query) use ($user): void {
            $this->applyUserScope($query, $user);
        });
    }

    private function applyScope(Builder $query): Builder
    {
        return app(PopulationScope::class)->applyResidents($this->user(), $query);
    }

    private function applyUserScope(Builder $query, User $user): void
    {
        app(PopulationScope::class)->applyResidents($user, $query);
    }

    private function ensureVillageInScope(int $villageId): void
    {
        if (! $this->scopedVillageQuery()->whereKey($villageId)->exists()) {
            abort(403);
        }
    }

    private function scopedVillageQuery(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id');
    }

    private function visibleRegionFilterLevels(): array
    {
        return $this->user()->activeRoleCode() === 'super_admin'
            ? ['province', 'regency', 'district', 'village']
            : match ($this->user()->scope_type) {
                'province' => ['regency', 'district', 'village'],
                'regency' => ['district', 'village'],
                'district' => ['village'],
                default => [],
            };
    }

    private function filteredVillageQuery(): Builder
    {
        $query = $this->scopedVillageQuery();
        foreach ($this->visibleRegionFilterLevels() as $level) {
            $term = trim((string) ($this->regionSearch[$level] ?? ''));
            if ($term === '') {
                continue;
            }
            $like = '%'.$term.'%';
            match ($level) {
                'province' => $query->whereHas('district.regency.province', fn (Builder $parent) => $parent->where('name', 'like', $like)),
                'regency' => $query->whereHas('district.regency', fn (Builder $parent) => $parent->where('name', 'like', $like)),
                'district' => $query->whereHas('district', fn (Builder $parent) => $parent->where('name', 'like', $like)),
                'village' => $query->where('villages.name', 'like', $like),
            };
        }

        return $query;
    }

    private function regionFilterControls(): array
    {
        $labels = ['province' => 'Provinsi', 'regency' => 'Kabupaten/Kota', 'district' => 'Kecamatan', 'village' => 'Desa/Kelurahan'];
        $controls = [];
        foreach ($this->visibleRegionFilterLevels() as $level) {
            $controls[$level] = [
                'label' => $labels[$level],
                'placeholder' => 'Ketik '.$labels[$level].'...',
            ];
        }

        return $controls;
    }

    private function hasRegionSearch(): bool
    {
        foreach ($this->visibleRegionFilterLevels() as $level) {
            if (trim((string) ($this->regionSearch[$level] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    private function hasLocationFilters(): bool
    {
        return $this->hasRegionSearch() || trim($this->hamletSearch) !== '';
    }

    private function applyLocationFilters(Builder $query): Builder
    {
        if ($this->hasRegionSearch()) {
            $query->whereIn('village_id', $this->filteredVillageQuery()->select('villages.id'));
        }

        $hamletTerm = trim($this->hamletSearch);
        if ($hamletTerm !== '') {
            $query->whereHas('hamlet', fn (Builder $hamlet) => $hamlet->where('name', 'like', '%'.$hamletTerm.'%'));
        }

        return $query;
    }

    private function hamletFilterVillageId(): ?int
    {
        if ($this->user()->activeRoleCode() === 'super_admin' || in_array($this->user()->scope_type, ['province', 'regency', 'district'], true)) {
            $villageTerm = trim((string) ($this->regionSearch['village'] ?? ''));

            return $villageTerm !== '' ? $this->filteredVillageQuery()->value('villages.id') : null;
        }

        if ($this->user()->scope_type === 'village' && $this->user()->scope_id) {
            return (int) $this->user()->scope_id;
        }

        return $this->scopedVillageQuery()->value('villages.id');
    }

    private function formOptions(): array
    {
        $villageId = $this->populationForm['village_id'] ?: null;
        $hamletId = $this->populationForm['hamlet_id'] ?: null;
        $scopedVillageIds = $this->scopedVillageQuery()->select('villages.id');

        return [
            ...$this->staticOptions(),
            'provinces' => Province::query()->whereHas('regencies.districts.villages', fn (Builder $query) => $query->whereIn('villages.id', clone $scopedVillageIds))->orderBy('name')->pluck('name', 'id')->all(),
            'regencies' => $this->addressProvinceId ? Regency::query()->where('province_id', $this->addressProvinceId)->whereHas('districts.villages', fn (Builder $query) => $query->whereIn('villages.id', clone $scopedVillageIds))->orderBy('name')->pluck('name', 'id')->all() : [],
            'districts' => $this->addressRegencyId ? District::query()->where('regency_id', $this->addressRegencyId)->whereHas('villages', fn (Builder $query) => $query->whereIn('villages.id', clone $scopedVillageIds))->orderBy('name')->pluck('name', 'id')->all() : [],
            'villages' => $this->addressDistrictId ? $this->scopedVillageQuery()->where('district_id', $this->addressDistrictId)->orderBy('name')->pluck('name', 'id')->all() : [],
            'hamlets' => $villageId ? Hamlet::query()->where('village_id', $villageId)->orderBy('name')->pluck('name', 'id')->all() : [],
            'neighborhoods' => $hamletId ? NeighborhoodUnit::query()->where('hamlet_id', $hamletId)->orderBy('rw')->orderBy('rt')->get()->mapWithKeys(fn (NeighborhoodUnit $unit) => [$unit->id => "RT {$unit->rt} / RW {$unit->rw}"])->all() : [],
        ];
    }

    private function staticOptions(): array
    {
        return [
            'gender' => ['MALE' => 'Laki-laki', 'FEMALE' => 'Perempuan'],
            'blood_type' => ['A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O', 'UNKNOWN' => 'Tidak tahu'],
            'religion' => ['ISLAM' => 'Islam', 'PROTESTANT' => 'Kristen', 'CATHOLIC' => 'Katolik', 'HINDU' => 'Hindu', 'BUDDHIST' => 'Buddha', 'CONFUCIAN' => 'Khonghucu', 'BELIEF' => 'Kepercayaan'],
            'citizenship' => ['INDONESIAN_CITIZEN' => 'WNI', 'FOREIGN_CITIZEN' => 'WNA'],
            'marital_status' => ['SINGLE' => 'Belum Kawin', 'MARRIED' => 'Kawin', 'DIVORCED' => 'Cerai Hidup', 'WIDOWED' => 'Cerai Mati'],
            'marriage_registration_status' => ['UNKNOWN' => 'Belum Diperbarui', 'NOT_APPLICABLE' => 'Tidak Berlaku', 'REGISTERED' => 'Kawin Tercatat', 'UNREGISTERED' => 'Kawin Belum Tercatat'],
            'family_relationship' => ['HEAD' => 'Kepala Keluarga', 'HUSBAND' => 'Suami', 'WIFE' => 'Istri', 'CHILD' => 'Anak Kandung', 'ADOPTED_CHILD' => 'Anak Angkat', 'DOMESTIC_HELPER' => 'Pembantu', 'CHILD_IN_LAW' => 'Menantu', 'GRANDCHILD' => 'Cucu', 'PARENT' => 'Orang Tua', 'PARENT_IN_LAW' => 'Mertua', 'RELATIVE' => 'Famili Lain', 'OTHER' => 'Lainnya'],
            'education' => ['NONE' => 'Tidak/Belum Sekolah', 'ELEMENTARY' => 'SD/Sederajat', 'JUNIOR_HIGH' => 'SMP/Sederajat', 'SENIOR_HIGH' => 'SMA/Sederajat', 'DIPLOMA' => 'Diploma', 'BACHELOR' => 'Sarjana', 'POSTGRADUATE' => 'Pascasarjana'],
            'employment_status' => [
                'EMPLOYED' => 'Bekerja / Berpenghasilan',
                'UNEMPLOYED' => 'Tidak / Belum Bekerja',
                'STUDENT' => 'Pelajar / Mahasiswa',
                'HOMEMAKER' => 'Mengurus Rumah Tangga',
                'RETIRED' => 'Pensiunan',
            ],
            'literacy_code' => ['LATIN' => 'L — Latin', 'REGIONAL' => 'D — Daerah', 'ARABIC' => 'A — Arab', 'ARABIC_LATIN' => 'AL — Arab dan Latin', 'ARABIC_REGIONAL' => 'AD — Arab dan Daerah', 'ARABIC_LATIN_REGIONAL' => 'ALD — Arab, Latin, dan Daerah'],
            'resident_status' => PopulationData::RESIDENT_STATUSES,
            'archive_reasons' => PopulationData::ARCHIVE_REASONS,
            'stay_status' => ['OWN_HOUSE' => 'Rumah Milik Sendiri', 'RENT' => 'Sewa/Kontrak', 'WITH_FAMILY' => 'Menumpang Keluarga', 'OFFICIAL_RESIDENCE' => 'Rumah Dinas', 'OTHER' => 'Lainnya'],
            'life_status' => ['ALIVE' => 'Hidup', 'DECEASED' => 'Meninggal'],
            'bpjs_status' => [
                'PBI' => 'PBI (Penerima Bantuan Iuran / Subsidi APBN-APBD)',
                'NON_PBI' => 'Non-PBI / Mandiri / Pekerja Penerima Upah',
                'TIDAK_ADA' => 'Tidak Ada / Belum Terdaftar',
            ],
            'residence_permit_type' => ['KITAS' => 'KITAS', 'KITAP' => 'KITAP'],
        ];
    }

    private function defaultForm(): array
    {
        $form = array_fill_keys(PopulationData::FIELDS, '');

        foreach (PopulationData::BOOLEAN_FIELDS as $field) {
            $form[$field] = false;
        }

        $form['citizenship'] = 'INDONESIAN_CITIZEN';
        $form['resident_status'] = 'PERMANENT';
        $form['life_status'] = 'ALIVE';
        $form['family_relationship'] = 'OTHER';
        $form['marriage_registration_status'] = 'NOT_APPLICABLE';
        $form['employment_status'] = '';
        $form['monthly_income'] = '';
        $form['village_id'] = $this->user()->scope_type === 'village' ? $this->user()->scope_id : '';

        return $form;
    }

    private function clearVillageSelection(): void
    {
        $this->populationForm['village_id'] = '';
        $this->populationForm['hamlet_id'] = '';
        $this->populationForm['neighborhood_unit_id'] = '';
    }

    private function syncAddressHierarchy(): void
    {
        $this->addressProvinceId = '';
        $this->addressRegencyId = '';
        $this->addressDistrictId = '';

        if (empty($this->populationForm['village_id'])) {
            return;
        }

        $village = Village::query()->with('district.regency')->find($this->populationForm['village_id']);
        $this->addressDistrictId = (string) ($village?->district_id ?? '');
        $this->addressRegencyId = (string) ($village?->district?->regency_id ?? '');
        $this->addressProvinceId = (string) ($village?->district?->regency?->province_id ?? '');
    }

    private function clearFeedback(): void
    {
        $this->notice = null;
        $this->error = null;
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission), 403);
    }

    private function resetParentSelectionState(): void
    {
        $this->fatherSearch = '';
        $this->motherSearch = '';
        $this->fatherResidentId = null;
        $this->motherResidentId = null;
        $this->fatherIsManual = false;
        $this->motherIsManual = false;
    }

    private function hydrateParentSelectionState(Resident $resident): void
    {
        $this->resetParentSelectionState();

        if ($resident->father_nik) {
            $father = $this->parentResidentQuery()->where('nik', $resident->father_nik)->first();
            if ($father) {
                $this->fatherResidentId = $father->id;
                $this->fatherSearch = $father->full_name.' (NIK: '.SensitiveData::maskIdentifier($father->nik).')';
            } else {
                $this->fatherIsManual = true;
            }
        } elseif ($resident->father_name) {
            $this->fatherIsManual = true;
        }

        if ($resident->mother_nik) {
            $mother = $this->parentResidentQuery()->where('nik', $resident->mother_nik)->first();
            if ($mother) {
                $this->motherResidentId = $mother->id;
                $this->motherSearch = $mother->full_name.' (NIK: '.SensitiveData::maskIdentifier($mother->nik).')';
            } else {
                $this->motherIsManual = true;
            }
        } elseif ($resident->mother_name) {
            $this->motherIsManual = true;
        }
    }

    private function parentResidentQuery(): Builder
    {
        $regencyId = $this->addressRegencyId !== '' ? (int) $this->addressRegencyId : null;

        return Resident::query()
            ->with('village.district.regency')
            ->whereNull('deleted_at')
            ->when($this->editingUid, fn (Builder $q) => $q->where('uid', '!=', $this->editingUid))
            ->where(function (Builder $q) use ($regencyId): void {
                $q->whereHas('village.district.regency', fn (Builder $r) => $r->where('name', 'like', '%MAMUJU TENGAH%'));
                if ($regencyId) {
                    $q->orWhereHas('village.district', fn (Builder $d) => $d->where('regency_id', $regencyId));
                }
            });
    }

    /**
     * @return array<int, array{value: int, label: string, meta: string}>
     */
    private function parentResidentOptions(string $search): array
    {
        $term = trim($search);
        if (mb_strlen($term) < 2) {
            return [];
        }

        $like = '%'.$term.'%';

        return $this->parentResidentQuery()
            ->where(function (Builder $q) use ($like): void {
                $q->where('full_name', 'like', $like)->orWhere('nik', 'like', $like);
            })
            ->orderBy('full_name')
            ->limit(10)
            ->get()
            ->map(fn (Resident $r): array => [
                'value' => $r->id,
                'label' => $r->full_name.' (NIK: '.SensitiveData::maskIdentifier($r->nik).')',
                'meta' => trim(($r->village?->name ?? 'Desa').' · '.($r->village?->district?->name ?? 'Kecamatan')),
            ])
            ->all();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active, 403);

        return $user;
    }
}
