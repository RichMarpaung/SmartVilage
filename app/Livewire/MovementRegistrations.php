<?php

namespace App\Livewire;

use App\Actions\ManageMovementRegistration;
use App\Models\Hamlet;
use App\Models\LetterWorkflowRun;
use App\Models\MovementRegistration;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\LetterWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class MovementRegistrations extends Component
{
    public string $search = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $movementForm = [];

    public string $residentSearch = '';

    public string $selectedResidentLabel = '';

    public string $originVillageSearch = '';

    public string $selectedOriginLabel = '';

    public string $destinationVillageSearch = '';

    public string $selectedDestinationLabel = '';

    public string $reporterSearch = '';

    public string $selectedReporterLabel = '';

    public bool $reporterManual = false;

    public ?string $detailUid = null;

    public ?string $reviewUid = null;

    public string $reviewNote = '';

    public string $approvalReason = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public bool $openedFromCatalog = false;

    public function updatedMovementFormLocalHamletId(): void
    {
        $this->movementForm['local_neighborhood_unit_id'] = '';
    }

    public function mount(): void
    {
        $this->authorizeServiceView();
        $this->movementForm = $this->defaultForm('DEPARTURE');

        if (request()->boolean('create') && $this->canServiceWrite()) {
            $this->openedFromCatalog = $this->user()->isCitizen();
            $this->openCreate('DEPARTURE');
        } elseif (request()->filled('detail')) {
            $record = $this->scopedRegistrations()->where('uid', (string) request()->query('detail'))->first();
            if ($record) {
                $this->openedFromCatalog = $this->user()->isCitizen();
                $this->detailUid = $record->uid;
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedTypeFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedResidentSearch(string $value): void
    {
        if ($value !== $this->selectedResidentLabel) {
            $this->movementForm['resident_id'] = '';
            $this->selectedResidentLabel = '';
        }
    }

    public function updatedOriginVillageSearch(string $value): void
    {
        if ($value !== $this->selectedOriginLabel) {
            $this->movementForm['origin_village_id'] = '';
            $this->selectedOriginLabel = '';
        }
    }

    public function updatedDestinationVillageSearch(string $value): void
    {
        if ($value !== $this->selectedDestinationLabel) {
            $this->movementForm['destination_village_id'] = '';
            $this->selectedDestinationLabel = '';
        }
    }

    public function updatedReporterSearch(string $value): void
    {
        if ($value !== $this->selectedReporterLabel) {
            $this->movementForm['reporter_resident_id'] = '';
            $this->movementForm['reporter_name'] = '';
            $this->movementForm['reporter_nik'] = '';
            $this->selectedReporterLabel = '';
        }
    }

    public function updatedReporterManual(bool $value): void
    {
        $this->movementForm['reporter_source'] = $value ? 'MANUAL' : 'RESIDENT';
        if ($value) {
            $this->movementForm['reporter_resident_id'] = '';
            $this->selectedReporterLabel = '';
            $this->reporterSearch = '';
        } else {
            $this->movementForm['reporter_manual_reason'] = '';
        }
    }

    public function selectReporter(int $id): void
    {
        $resident = $this->scopedResidents()->where('life_status', 'ALIVE')->findOrFail($id);
        $this->movementForm['reporter_resident_id'] = (string) $resident->id;
        $this->movementForm['reporter_name'] = $resident->full_name;
        $this->movementForm['reporter_nik'] = $resident->nik;
        $this->movementForm['reporter_source'] = 'RESIDENT';
        $this->movementForm['reporter_manual_reason'] = '';
        $this->reporterManual = false;
        $this->syncReporterSearch($resident);
        $this->resetValidation([
            'movementForm.reporter_resident_id',
            'movementForm.reporter_name',
            'movementForm.reporter_nik',
        ]);
    }

    public function selectApplicantAsReporter(): void
    {
        if (! empty($this->movementForm['resident_id'])) {
            $this->selectReporter((int) $this->movementForm['resident_id']);
            $this->movementForm['reporter_relationship'] = 'SELF';
        }
    }

    public function openCreate(string $type = 'DEPARTURE'): void
    {
        $this->authorizeServiceWrite();
        abort_unless(in_array($type, ['ARRIVAL', 'DEPARTURE'], true), 404);
        abort_if($this->isCitizen() && $type !== 'DEPARTURE', 403);
        $this->editingUid = null;
        $this->movementForm = $this->defaultForm($type);
        $this->clearSearchSelections();
        $this->prefillLocalVillage($type);
        if ($this->isCitizen() && ($resident = $this->user()->resident)) {
            $this->syncReporterSearch($resident);
        }
        $this->formOpen = true;
        $this->notice = null;
        $this->error = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeServiceWrite();
        $registration = $this->findRegistration($uid);
        abort_unless($registration->status === 'REJECTED', 422);
        $this->editingUid = $registration->uid;
        $this->movementForm = [
            'movement_type' => $registration->movement_type,
            'resident_id' => (string) ($registration->resident_id ?? ''),
            'nik' => $registration->nik,
            'family_card_number' => $registration->family_card_number ?? '',
            'full_name' => $registration->full_name,
            'nickname' => $registration->nickname ?? '',
            'gender' => $registration->gender,
            'citizenship' => $registration->citizenship,
            'family_relationship' => $registration->family_relationship,
            'birth_place' => $registration->birth_place ?? '',
            'birth_date' => $registration->birth_date?->format('Y-m-d') ?? '',
            'origin_village_id' => (string) $registration->origin_village_id,
            'destination_village_id' => (string) $registration->destination_village_id,
            'local_hamlet_id' => (string) ($registration->local_hamlet_id ?? ''),
            'local_neighborhood_unit_id' => (string) ($registration->local_neighborhood_unit_id ?? ''),
            'origin_address' => $registration->origin_address,
            'destination_address' => $registration->destination_address,
            'movement_date' => $registration->movement_date->format('Y-m-d'),
            'movement_reason' => $registration->movement_reason,
            'movement_classification' => $registration->movement_classification,
            'family_members_count' => $registration->family_members_count,
            'reporter_resident_id' => (string) ($registration->reporter_resident_id ?? ''),
            'reporter_name' => $registration->reporter_name,
            'reporter_nik' => $registration->reporter_nik ?? '',
            'reporter_relationship' => $registration->reporter_relationship,
            'reporter_source' => $registration->reporter_source ?? 'RESIDENT',
            'reporter_manual_reason' => $registration->reporter_manual_reason ?? '',
        ];
        $this->clearSearchSelections();
        if ($registration->resident) {
            $this->syncResidentSearch($registration->resident);
        }
        $this->syncVillageSearch('origin', $registration->originVillage);
        $this->syncVillageSearch('destination', $registration->destinationVillage);
        $this->reporterManual = ($registration->reporter_source === 'MANUAL');
        if ($registration->reporterResident) {
            $this->syncReporterSearch($registration->reporterResident);
        } elseif ($registration->reporter_name) {
            $this->reporterSearch = $registration->reporter_name;
        } else {
            $this->reporterSearch = '';
            $this->selectedReporterLabel = '';
        }
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->movementForm = $this->defaultForm('DEPARTURE');
        $this->clearSearchSelections();
        $this->resetValidation();

        if ($this->openedFromCatalog) {
            $this->redirect(\App\Support\PortalPages::url('citizen_services'), navigate: true);
        }
    }

    public function selectResident(int $id): void
    {
        $resident = $this->eligibleResidents()->with('village.district.regency.province')->findOrFail($id);
        $this->movementForm = [
            ...$this->movementForm,
            'resident_id' => (string) $resident->id,
            'nik' => $resident->nik,
            'family_card_number' => $resident->family_card_number,
            'full_name' => $resident->full_name,
            'nickname' => $resident->nickname ?? '',
            'gender' => $resident->gender,
            'citizenship' => $resident->citizenship,
            'family_relationship' => $resident->family_relationship,
            'birth_place' => $resident->birth_place,
            'birth_date' => $resident->birth_date?->format('Y-m-d') ?? '',
            'origin_village_id' => (string) $resident->village_id,
            'origin_address' => $resident->current_address,
            'local_hamlet_id' => (string) ($resident->hamlet_id ?? ''),
            'local_neighborhood_unit_id' => (string) ($resident->neighborhood_unit_id ?? ''),
        ];
        $this->syncResidentSearch($resident);
        $this->syncVillageSearch('origin', $resident->village);

        if (empty($this->movementForm['reporter_resident_id']) && empty($this->movementForm['reporter_name'])) {
            $this->movementForm['reporter_resident_id'] = (string) $resident->id;
            $this->movementForm['reporter_name'] = $resident->full_name;
            $this->movementForm['reporter_nik'] = $resident->nik;
            $this->movementForm['reporter_relationship'] = 'SELF';
            $this->movementForm['reporter_source'] = 'RESIDENT';
            $this->syncReporterSearch($resident);
        }
    }

    public function selectOriginVillage(int $id): void
    {
        $village = $this->villageSearchQuery('origin')->with('district.regency.province')->findOrFail($id);
        $this->movementForm['origin_village_id'] = (string) $village->id;
        if (($this->movementForm['movement_type'] ?? null) === 'DEPARTURE') {
            $this->movementForm['local_hamlet_id'] = '';
            $this->movementForm['local_neighborhood_unit_id'] = '';
        }
        $this->syncVillageSearch('origin', $village);
    }

    public function selectDestinationVillage(int $id): void
    {
        $village = $this->villageSearchQuery('destination')->with('district.regency.province')->findOrFail($id);
        $this->movementForm['destination_village_id'] = (string) $village->id;
        if (($this->movementForm['movement_type'] ?? null) === 'ARRIVAL') {
            $this->movementForm['local_hamlet_id'] = '';
            $this->movementForm['local_neighborhood_unit_id'] = '';
        }
        $this->syncVillageSearch('destination', $village);
    }

    public function save(ManageMovementRegistration $workflow): void
    {
        $this->authorizeServiceWrite();
        $registration = $this->editingUid ? $this->findRegistration($this->editingUid) : null;

        if ($this->movementForm['movement_type'] === 'DEPARTURE' && empty($this->movementForm['reporter_resident_id']) && empty($this->movementForm['reporter_name']) && ! empty($this->movementForm['resident_id'])) {
            $this->selectApplicantAsReporter();
        } elseif ($this->movementForm['movement_type'] === 'ARRIVAL' && empty($this->movementForm['reporter_resident_id']) && empty($this->movementForm['reporter_name'])) {
            $this->movementForm['reporter_name'] = $this->movementForm['full_name'] ?: ($this->isCitizen() ? $this->user()->name : '');
            $this->movementForm['reporter_nik'] = $this->movementForm['nik'];
            $this->movementForm['reporter_source'] = 'MANUAL';
            $this->movementForm['reporter_manual_reason'] = 'Pemohon pindah datang dari luar desa';
            $this->reporterManual = true;
        }

        $validated = $this->validate($this->rules(), [], $this->friendlyValidationAttributes());
        $payload = $this->normalize($validated['movementForm']);
        if ($payload['resident_id']) {
            $this->eligibleResidents()->findOrFail($payload['resident_id']);
        }
        $this->validateLocalEndpoint($payload);
        $workflow->submit($this->user(), $payload, $registration);
        $message = $registration ? 'Perbaikan pengajuan pindah dikirim kembali.' : 'Pengajuan Surat Keterangan Pindah berhasil dikirim.';

        if ($this->openedFromCatalog) {
            session()->flash('citizen_service_notice', $message);
            $this->redirect(\App\Support\PortalPages::url('citizen_services'), navigate: true);

            return;
        }

        $this->closeForm();
        $this->notice = $message;
        $this->flash++;
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $this->findRegistration($uid)->uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;

        if ($this->openedFromCatalog) {
            $this->redirect(\App\Support\PortalPages::url('citizen_services'), navigate: true);
        }
    }

    public function openReview(string $uid): void
    {
        $registration = $this->findRegistration($uid);
        $this->authorizeReview($registration);
        $this->reviewUid = $registration->uid;
        $this->reviewNote = '';
        $this->approvalReason = '';
        $this->resetValidation();
    }

    public function closeReview(): void
    {
        $this->reviewUid = null;
        $this->reviewNote = '';
        $this->approvalReason = '';
        $this->resetValidation();
    }

    public function verifyAndIssue(ManageMovementRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'PENDING' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'verify'), 403);
        $workflow->verify($this->user(), $registration, true);
        $this->closeReview();
        $this->notice = 'Verifikasi selesai. Pengajuan diteruskan ke tahap berikutnya; surat belum diterbitkan.';
        $this->flash++;
    }

    public function verifyAndForward(ManageMovementRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'PENDING' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'verify'), 403);
        $workflow->verify($this->user(), $registration, true, $this->approvalReason);
        $this->closeReview();
        $this->notice = 'Verifikasi selesai. Pengajuan diteruskan ke tahap berikutnya; surat belum diterbitkan.';
        $this->flash++;
    }

    public function approve(ManageMovementRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'VERIFIED' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'sign'), 403);
        $workflow->approve($this->user(), $registration);
        $this->closeReview();
        $this->notice = 'Surat telah ditandatangani dan diterbitkan. Siap dicetak.';
        $this->flash++;
    }

    public function reject(ManageMovementRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        $this->authorizeReview($registration);
        $this->validate(['reviewNote' => ['required', 'string', 'min:5', 'max:1000']]);
        $workflow->reject($this->user(), $registration, $this->reviewNote);
        $this->closeReview();
        $this->notice = 'Pengajuan ditolak dan dapat diperbaiki operator.';
        $this->flash++;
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

    public function render(): View
    {
        return view('livewire.movement-registrations', [
            'table' => $this->tableData(), 'stats' => $this->stats(),
            'residentOptions' => $this->lazyResidentOptions(),
            'reporterOptions' => $this->lazyReporterOptions(),
            'originVillageOptions' => $this->lazyVillageOptions('origin'),
            'destinationVillageOptions' => $this->lazyVillageOptions('destination'),
            'detail' => $this->detailRegistration(),
            'review' => $this->reviewUid ? $this->reviewRegistration() : null,
            'canCreate' => $this->canServiceWrite(),
            'canUpdate' => $this->canServiceWrite(),
            'canReview' => $this->canReview(),
            'canVerify' => $this->canVerify(),
            'canApprove' => $this->canApprove(),
            'isCitizen' => $this->isCitizen(),
            'localHamlets' => $this->localHamlets(),
            'localNeighborhoods' => $this->localNeighborhoods(),
        ]);
    }

    private function rules(): array
    {
        $isManual = $this->reporterManual || (($this->movementForm['reporter_source'] ?? '') === 'MANUAL');

        $rules = [
            'movementForm' => ['required', 'array'],
            'movementForm.movement_type' => ['required', Rule::in(['ARRIVAL', 'DEPARTURE'])],
            'movementForm.resident_id' => ['nullable', 'required_if:movementForm.movement_type,DEPARTURE', 'integer', 'exists:residents,id'],
            'movementForm.nik' => ['required', 'digits:16'], 'movementForm.family_card_number' => ['nullable', 'digits:16'],
            'movementForm.full_name' => ['required', 'string', 'min:2', 'max:255'],
            'movementForm.nickname' => ['nullable', 'string', 'max:255'],
            'movementForm.gender' => ['required', Rule::in(['MALE', 'FEMALE'])],
            'movementForm.citizenship' => ['required', Rule::in(['INDONESIAN_CITIZEN', 'FOREIGN_CITIZEN'])],
            'movementForm.family_relationship' => ['required', Rule::in(['HEAD', 'HUSBAND', 'WIFE', 'CHILD', 'ADOPTED_CHILD', 'DOMESTIC_HELPER', 'CHILD_IN_LAW', 'GRANDCHILD', 'PARENT', 'PARENT_IN_LAW', 'RELATIVE', 'OTHER'])],
            'movementForm.birth_place' => ['nullable', 'string', 'max:255'], 'movementForm.birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'movementForm.origin_village_id' => ['required', 'integer', 'different:movementForm.destination_village_id', 'exists:villages,id'],
            'movementForm.destination_village_id' => ['required', 'integer', 'different:movementForm.origin_village_id', 'exists:villages,id'],
            'movementForm.local_hamlet_id' => ['required', 'integer', 'exists:hamlets,id'],
            'movementForm.local_neighborhood_unit_id' => ['nullable', 'integer', 'exists:neighborhood_units,id'],
            'movementForm.origin_address' => ['required', 'string', 'min:5', 'max:1000'],
            'movementForm.destination_address' => ['required', 'string', 'min:5', 'max:1000'],
            'movementForm.movement_date' => ['required', 'date'], 'movementForm.movement_reason' => ['required', 'string', 'max:255'],
            'movementForm.movement_classification' => ['required', Rule::in(['INDIVIDUAL', 'FAMILY'])],
            'movementForm.family_members_count' => ['required', 'integer', 'min:1', 'max:99'],
            'movementForm.reporter_relationship' => ['required', Rule::in(['SELF', 'SPOUSE', 'CHILD', 'PARENT', 'FAMILY', 'OTHER'])],
            'movementForm.reporter_source' => ['required', Rule::in(['RESIDENT', 'MANUAL'])],
        ];

        if ($isManual) {
            $rules['movementForm.reporter_name'] = ['required', 'string', 'max:255'];
            $rules['movementForm.reporter_nik'] = ['nullable', 'digits:16'];
            $rules['movementForm.reporter_manual_reason'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['movementForm.reporter_resident_id'] = [
                Rule::requiredIf(fn () => empty($this->movementForm['reporter_name'])),
                'nullable',
                'integer',
                'exists:residents,id',
            ];
            $rules['movementForm.reporter_name'] = ['required', 'string', 'max:255'];
            $rules['movementForm.reporter_nik'] = ['nullable', 'digits:16'];
            $rules['movementForm.reporter_manual_reason'] = ['nullable'];
        }

        return $rules;
    }

    private function defaultForm(string $type): array
    {
        $isCitizen = $this->isCitizen();
        $resident = $isCitizen ? $this->user()->resident : null;

        return [
            'movement_type' => $type,
            'resident_id' => '',
            'nik' => '',
            'family_card_number' => '',
            'full_name' => '',
            'nickname' => '',
            'gender' => '',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'family_relationship' => 'OTHER',
            'birth_place' => '',
            'birth_date' => '',
            'origin_village_id' => '',
            'destination_village_id' => '',
            'local_hamlet_id' => '',
            'local_neighborhood_unit_id' => '',
            'origin_address' => '',
            'destination_address' => '',
            'movement_date' => now()->format('Y-m-d'),
            'movement_reason' => '',
            'movement_classification' => 'INDIVIDUAL',
            'family_members_count' => 1,
            'reporter_resident_id' => $resident ? (string) $resident->id : '',
            'reporter_name' => $resident ? $resident->full_name : ($isCitizen ? $this->user()->name : ''),
            'reporter_nik' => $resident ? $resident->nik : '',
            'reporter_relationship' => 'SELF',
            'reporter_source' => ($resident || ! $isCitizen) ? 'RESIDENT' : 'MANUAL',
            'reporter_manual_reason' => '',
        ];
    }

    private function prefillLocalVillage(string $type): void
    {
        $user = $this->user();
        if ($user->scope_type !== 'village') {
            return;
        }
        $village = Village::query()->with('district.regency.province')->find($user->scope_id);
        if (! $village) {
            return;
        }
        $endpoint = $type === 'ARRIVAL' ? 'destination' : 'origin';
        $this->movementForm[$endpoint.'_village_id'] = (string) $village->id;
        $this->syncVillageSearch($endpoint, $village);
    }

    private function validateLocalEndpoint(array $payload): void
    {
        $localId = $payload['movement_type'] === 'ARRIVAL' ? $payload['destination_village_id'] : $payload['origin_village_id'];
        if (! $this->scopedVillages()->whereKey($localId)->exists()) {
            throw ValidationException::withMessages(['movementForm' => 'Wilayah desa setempat tidak sesuai dengan cakupan pengguna.']);
        }
        if (! Hamlet::query()->whereKey($payload['local_hamlet_id'])->where('village_id', $localId)->exists()) {
            throw ValidationException::withMessages(['movementForm.local_hamlet_id' => 'Dusun tidak termasuk dalam desa setempat.']);
        }
        if (($payload['local_neighborhood_unit_id'] ?? null) && ! NeighborhoodUnit::query()->whereKey($payload['local_neighborhood_unit_id'])->where('hamlet_id', $payload['local_hamlet_id'])->exists()) {
            throw ValidationException::withMessages(['movementForm.local_neighborhood_unit_id' => 'RT/RW tidak termasuk dalam dusun yang dipilih.']);
        }
    }

    private function localHamlets(): array
    {
        $localId = ($this->movementForm['movement_type'] ?? 'DEPARTURE') === 'ARRIVAL'
            ? ($this->movementForm['destination_village_id'] ?? null)
            : ($this->movementForm['origin_village_id'] ?? null);

        return $localId ? Hamlet::query()->where('village_id', $localId)->orderBy('name')->pluck('name', 'id')->all() : [];
    }

    private function localNeighborhoods(): array
    {
        $hamletId = $this->movementForm['local_hamlet_id'] ?? null;

        return $hamletId ? NeighborhoodUnit::query()->where('hamlet_id', $hamletId)->orderBy('rw')->orderBy('rt')->get()->mapWithKeys(fn ($unit) => [$unit->id => "RT {$unit->rt} / RW {$unit->rw}"])->all() : [];
    }

    private function tableData(): array
    {
        $query = $this->scopedRegistrations()->with(['resident', 'originVillage', 'destinationVillage', 'reviewer']);
        $query->when($this->search, function (Builder $query): void {
            $term = '%'.trim($this->search).'%';
            $query->where(fn (Builder $query) => $query->where('registration_number', 'like', $term)->orWhere('full_name', 'like', $term)->orWhere('nik', 'like', $term)->orWhere('family_card_number', 'like', $term));
        });
        $query->when($this->typeFilter, fn (Builder $query) => $query->where('movement_type', $this->typeFilter));
        $query->when($this->statusFilter, fn (Builder $query) => $query->where('status', $this->statusFilter));
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return ['rows' => $query->latest()->offset(($this->page - 1) * $perPage)->limit($perPage)->get(), 'total' => $total, 'page' => $this->page,
            'lastPage' => $lastPage, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total)];
    }

    private function stats(): array
    {
        $query = $this->scopedRegistrations();

        return ['total' => (clone $query)->count(), 'pending' => (clone $query)->where('status', 'PENDING')->count(), 'verified' => (clone $query)->where('status', 'VERIFIED')->count(),
            'arrival' => (clone $query)->where('movement_type', 'ARRIVAL')->count(), 'departure' => (clone $query)->where('movement_type', 'DEPARTURE')->count()];
    }

    private function lazyResidentOptions(): array
    {
        $search = trim($this->residentSearch);
        if (! $this->formOpen || $this->movementForm['movement_type'] !== 'DEPARTURE' || mb_strlen($search) < 2) {
            return [];
        }
        if ($search === $this->selectedResidentLabel && $this->movementForm['resident_id']) {
            return [['value' => $this->movementForm['resident_id'], 'label' => $search, 'description' => 'Penduduk terpilih']];
        }

        return $this->eligibleResidents()->where(fn (Builder $query) => $query->where('full_name', 'like', '%'.$search.'%')->orWhere('nik', 'like', '%'.$search.'%')->orWhere('family_card_number', 'like', '%'.$search.'%'))
            ->orderBy('full_name')->limit(20)->get()->map(fn (Resident $resident) => ['value' => $resident->id, 'label' => $resident->full_name.' · '.$resident->nik, 'description' => 'KK '.$resident->family_card_number])->all();
    }

    private function lazyVillageOptions(string $endpoint): array
    {
        $searchProperty = $endpoint.'VillageSearch';
        $selectedProperty = 'selected'.ucfirst($endpoint).'Label';
        $search = trim($this->{$searchProperty});
        $id = $this->movementForm[$endpoint.'_village_id'] ?? null;
        if (! $this->formOpen || mb_strlen($search) < 2) {
            return [];
        }
        if ($search === $this->{$selectedProperty} && $id) {
            return [['value' => $id, 'label' => $search, 'description' => 'Wilayah terpilih']];
        }

        return $this->villageSearchQuery($endpoint)->with('district.regency.province')->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(20)->get()
            ->map(fn (Village $village) => ['value' => $village->id, 'label' => $village->name, 'description' => collect([$village->district?->name, $village->district?->regency?->name, $village->district?->regency?->province?->name])->filter()->implode(' · ')])->all();
    }

    private function villageSearchQuery(string $endpoint): Builder
    {
        $localEndpoint = $this->movementForm['movement_type'] === 'ARRIVAL' ? 'destination' : 'origin';

        return $endpoint === $localEndpoint ? $this->scopedVillages() : Village::query();
    }

    private function eligibleResidents(): Builder
    {
        return $this->scopedResidents()->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE');
    }

    private function detailRegistration(): ?MovementRegistration
    {
        return $this->detailUid ? $this->scopedRegistrations()->with(['resident', 'originVillage.district.regency.province', 'destinationVillage.district.regency.province', 'submitter', 'reviewer'])->where('uid', $this->detailUid)->firstOrFail() : null;
    }

    private function reviewRegistration(): MovementRegistration
    {
        return $this->scopedRegistrations()->with(['originVillage', 'destinationVillage', 'submitter', 'verifier'])->where('uid', $this->reviewUid)->whereIn('status', ['PENDING', 'VERIFIED'])->firstOrFail();
    }

    private function findRegistration(string $uid): MovementRegistration
    {
        return $this->scopedRegistrations()->with(['resident', 'originVillage', 'destinationVillage'])->where('uid', $uid)->firstOrFail();
    }

    private function scopedRegistrations(): Builder
    {
        if ($this->isCitizen()) {
            return MovementRegistration::query()->where('submitted_by', $this->user()->id);
        }

        $scopedIds = $this->scopedVillages()->select('villages.id');

        return MovementRegistration::query()->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->where('movement_type', 'ARRIVAL')->whereIn('destination_village_id', clone $scopedIds))
            ->orWhere(fn (Builder $query) => $query->where('movement_type', 'DEPARTURE')->whereIn('origin_village_id', clone $scopedIds)));
    }

    private function scopedResidents(): Builder
    {
        if ($this->isCitizen()) {
            $number = $this->user()->resident?->family_card_number;

            return $number ? Resident::query()->where('family_card_number', $number) : Resident::query()->whereRaw('1 = 0');
        }

        return Resident::query()->whereIn('village_id', $this->scopedVillages()->select('villages.id'));
    }

    private function scopedVillages(): Builder
    {
        $user = $this->user();
        $query = Village::query();
        if ($user->activeRoleCode() === 'super_admin') {
            return $query;
        }

        if ($user->isCitizen()) {
            $villageId = $user->resident?->village_id;

            return $villageId ? $query->whereKey($villageId) : $query->whereRaw('1 = 0');
        }

        return match ($user->scope_type) {
            'village' => $query->whereKey($user->scope_id), 'district' => $query->where('district_id', $user->scope_id),
            'regency' => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)), default => $query->whereRaw('1 = 0')
        };
    }

    private function syncResidentSearch(Resident $resident): void
    {
        $this->selectedResidentLabel = $resident->full_name.' · '.$resident->nik;
        $this->residentSearch = $this->selectedResidentLabel;
    }

    private function syncReporterSearch(Resident $resident): void
    {
        $this->selectedReporterLabel = $resident->full_name.' · '.$resident->nik;
        $this->reporterSearch = $this->selectedReporterLabel;
    }

    private function lazyReporterOptions(): array
    {
        $search = trim($this->reporterSearch);
        if (! $this->formOpen || mb_strlen($search) < 2) {
            return [];
        }
        if ($search === $this->selectedReporterLabel && ! empty($this->movementForm['reporter_resident_id'])) {
            return [['value' => (int) $this->movementForm['reporter_resident_id'], 'label' => $search, 'description' => 'Penduduk pelapor terpilih']];
        }

        return $this->scopedResidents()
            ->where('verification_status', 'VERIFIED')
            ->where('life_status', 'ALIVE')
            ->where(fn (Builder $query) => $query->where('full_name', 'like', '%'.$search.'%')->orWhere('nik', 'like', '%'.$search.'%')->orWhere('family_card_number', 'like', '%'.$search.'%'))
            ->orderBy('full_name')
            ->limit(20)
            ->get()
            ->map(fn (Resident $resident) => [
                'value' => $resident->id,
                'label' => $resident->full_name.' · '.$resident->nik,
                'description' => 'KK '.$resident->family_card_number.' · '.$resident->current_address,
            ])
            ->all();
    }

    private function syncVillageSearch(string $endpoint, Village $village): void
    {
        $label = $village->name.' · '.collect([$village->district?->name, $village->district?->regency?->name])->filter()->implode(' · ');
        $this->{'selected'.ucfirst($endpoint).'Label'} = $label;
        $this->{$endpoint.'VillageSearch'} = $label;
    }

    private function clearSearchSelections(): void
    {
        $this->residentSearch = $this->selectedResidentLabel = '';
        $this->originVillageSearch = $this->selectedOriginLabel = '';
        $this->destinationVillageSearch = $this->selectedDestinationLabel = '';
        $this->reporterSearch = $this->selectedReporterLabel = '';
        $this->reporterManual = false;
    }

    private function normalize(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if ($value === '') {
                $payload[$key] = null;
            }
        }

        return $payload;
    }

    private function friendlyValidationAttributes(): array
    {
        return [
            'movementForm.resident_id' => 'penduduk',
            'movementForm.nik' => 'NIK',
            'movementForm.family_card_number' => 'nomor KK',
            'movementForm.full_name' => 'nama lengkap',
            'movementForm.gender' => 'jenis kelamin',
            'movementForm.origin_village_id' => 'wilayah asal',
            'movementForm.destination_village_id' => 'wilayah tujuan',
            'movementForm.origin_address' => 'alamat asal',
            'movementForm.destination_address' => 'alamat tujuan',
            'movementForm.movement_date' => 'tanggal pindah',
            'movementForm.movement_reason' => 'alasan pindah',
            'movementForm.reporter_resident_id' => 'penduduk pelapor',
            'movementForm.reporter_name' => 'nama pelapor',
            'movementForm.reporter_nik' => 'NIK pelapor',
            'movementForm.reporter_manual_reason' => 'alasan pelapor manual',
        ];
    }

    private function canReview(): bool
    {
        return $this->canVerify() || $this->canApprove();
    }

    private function canVerify(): bool
    {
        return LetterWorkflowRun::where('state', 'VERIFYING')->where('village_id', $this->user()->scope_id)->get()->contains(fn ($run) => (int) ($run->steps[$run->current_step]['user_id'] ?? 0) === $this->user()->id)
            || $this->user()->hasPermission('population.verify')
            || $this->user()->hasPermission('pelayanan_publik.verify');
    }

    private function canApprove(): bool
    {
        return LetterWorkflowRun::where('state', 'SIGNING')->where('village_id', $this->user()->scope_id)->get()->contains(fn ($run) => (int) ($run->steps[$run->current_step]['user_id'] ?? 0) === $this->user()->id)
            || $this->user()->hasPermission('population.approve')
            || $this->user()->hasPermission('pelayanan_publik.approve');
    }

    private function authorizeReview(MovementRegistration $registration): void
    {
        abort_unless(($registration->status === 'PENDING' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'verify')) || ($registration->status === 'VERIFIED' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'sign')), 403);
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission), 403);
    }

    private function isCitizen(): bool
    {
        return $this->user()->isCitizen();
    }

    private function canServiceWrite(): bool
    {
        return $this->user()->hasPermission('population.create')
            || $this->user()->hasPermission('pelayanan_publik.create');
    }

    private function authorizeServiceView(): void
    {
        abort_unless($this->user()->hasPermission('population.view')
            || $this->user()->hasPermission('pelayanan_publik.view'), 403);
    }

    private function authorizeServiceWrite(): void
    {
        abort_unless($this->canServiceWrite(), 403);
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
