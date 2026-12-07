<?php

namespace App\Livewire;

use App\Actions\ManageBirthRegistration;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\LetterWorkflowRun;
use App\Models\Resident;
use App\Models\User;
use App\Support\LetterWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class BirthRegistrations extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $birthForm = [];

    public string $familyCardSearch = '';

    public string $selectedFamilyCardLabel = '';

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

    public function mount(): void
    {
        $this->authorizeServiceView();
        $this->birthForm = $this->defaultForm();

        if (request()->boolean('create') && $this->canServiceWrite()) {
            $this->openedFromCatalog = $this->user()->isCitizen();
            $this->openCreate();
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

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedFamilyCardSearch(string $value): void
    {
        if ($value !== $this->selectedFamilyCardLabel) {
            $this->clearFamilyCardSelection();
        }
    }

    public function updatedReporterSearch(string $value): void
    {
        if ($value !== $this->selectedReporterLabel) {
            $this->birthForm['reporter_resident_id'] = '';
            $this->birthForm['reporter_name'] = '';
            $this->birthForm['reporter_nik'] = '';
            $this->selectedReporterLabel = '';
        }
    }

    public function updatedReporterManual(bool $value): void
    {
        $this->birthForm['reporter_source'] = $value ? 'MANUAL' : 'RESIDENT';
        if ($value) {
            $this->birthForm['reporter_resident_id'] = '';
            $this->selectedReporterLabel = '';
            $this->reporterSearch = '';
        } else {
            $this->birthForm['reporter_manual_reason'] = '';
        }
    }

    public function selectReporter(int $id): void
    {
        $resident = $this->scopedResidents()->where('life_status', 'ALIVE')->findOrFail($id);
        $this->birthForm['reporter_resident_id'] = (string) $resident->id;
        $this->birthForm['reporter_name'] = $resident->full_name;
        $this->birthForm['reporter_nik'] = $resident->nik;
        $this->birthForm['reporter_source'] = 'RESIDENT';
        $this->birthForm['reporter_manual_reason'] = '';
        $this->reporterManual = false;
        $this->syncReporterSearch($resident);
        $this->resetValidation([
            'birthForm.reporter_resident_id',
            'birthForm.reporter_name',
            'birthForm.reporter_nik',
        ]);
    }

    public function selectFatherAsReporter(): void
    {
        if (! empty($this->birthForm['father_resident_id'])) {
            $this->selectReporter((int) $this->birthForm['father_resident_id']);
            $this->birthForm['reporter_relationship'] = 'FATHER';
        }
    }

    public function selectMotherAsReporter(): void
    {
        if (! empty($this->birthForm['mother_resident_id'])) {
            $this->selectReporter((int) $this->birthForm['mother_resident_id']);
            $this->birthForm['reporter_relationship'] = 'MOTHER';
        }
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
        $this->authorizeServiceWrite();
        $this->editingUid = null;
        $this->birthForm = $this->defaultForm();
        $this->familyCardSearch = '';
        $this->selectedFamilyCardLabel = '';
        $this->reporterSearch = '';
        $this->selectedReporterLabel = '';
        $this->reporterManual = false;
        $this->formOpen = true;
        if ($this->isCitizen() && ($card = $this->scopedCards()->first())) {
            $this->selectFamilyCard($card->id);
        }
        if ($this->isCitizen() && ($resident = $this->user()->resident)) {
            $this->syncReporterSearch($resident);
        }
        $this->clearFeedback();
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeServiceWrite();
        $registration = $this->findRegistration($uid);
        abort_unless($registration->status === 'REJECTED', 422);

        $this->editingUid = $registration->uid;
        $this->birthForm = [
            'family_card_id' => (string) $registration->family_card_id,
            'mother_resident_id' => (string) ($registration->mother_resident_id ?? ''),
            'father_resident_id' => (string) ($registration->father_resident_id ?? ''),
            'mother_name' => $registration->mother_name ?: $registration->mother?->full_name,
            'mother_nik' => $registration->mother_nik ?: $registration->mother?->nik,
            'father_name' => $registration->father_name ?: $registration->father?->full_name,
            'father_nik' => $registration->father_nik ?: $registration->father?->nik,
            'child_nik' => $registration->child_nik,
            'child_name' => $registration->child_name,
            'gender' => $registration->gender,
            'citizenship' => $registration->citizenship,
            'birth_place' => $registration->birth_place,
            'birth_date' => $registration->birth_date->format('Y-m-d'),
            'birth_time' => $registration->birth_time ? substr($registration->birth_time, 0, 5) : '',
            'birth_order' => $registration->birth_order,
            'birth_type' => $registration->birth_type,
            'weight_grams' => $registration->weight_grams ?? '',
            'length_cm' => $registration->length_cm ?? '',
            'birth_attendant' => $registration->birth_attendant ?? '',
            'birth_facility' => $registration->birth_facility ?? '',
            'religion' => $registration->religion,
            'reporter_resident_id' => (string) ($registration->reporter_resident_id ?? ''),
            'reporter_name' => $registration->reporter_name,
            'reporter_nik' => $registration->reporter_nik ?? '',
            'reporter_relationship' => $registration->reporter_relationship,
            'reporter_source' => $registration->reporter_source ?? 'RESIDENT',
            'reporter_manual_reason' => $registration->reporter_manual_reason ?? '',
            'birth_certificate_number' => $registration->birth_certificate_number ?? '',
            'birth_certificate_date' => $registration->birth_certificate_date?->format('Y-m-d') ?? '',
        ];
        $this->syncFamilyCardSearch($registration->familyCard);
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
        $this->clearFeedback();
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->birthForm = $this->defaultForm();
        $this->familyCardSearch = '';
        $this->selectedFamilyCardLabel = '';
        $this->reporterSearch = '';
        $this->selectedReporterLabel = '';
        $this->reporterManual = false;
        $this->resetValidation();

        if ($this->openedFromCatalog) {
            $this->redirect(\App\Support\PortalPages::url('citizen_services'), navigate: true);
        }
    }

    public function selectFamilyCard(int $id): void
    {
        $card = $this->scopedCards()->with('head')->findOrFail($id);
        $this->birthForm['family_card_id'] = (string) $card->id;
        $this->birthForm['mother_resident_id'] = '';
        $this->birthForm['father_resident_id'] = '';
        $this->birthForm['mother_name'] = '';
        $this->birthForm['mother_nik'] = '';
        $this->birthForm['father_name'] = '';
        $this->birthForm['father_nik'] = '';
        $this->syncFamilyCardSearch($card);

        if ($card->head && empty($this->birthForm['reporter_resident_id']) && empty($this->birthForm['reporter_name'])) {
            $this->birthForm['reporter_resident_id'] = (string) $card->head->id;
            $this->birthForm['reporter_name'] = $card->head->full_name;
            $this->birthForm['reporter_nik'] = $card->head->nik;
            $this->birthForm['reporter_relationship'] = $card->head->gender === 'MALE' ? 'FATHER' : 'MOTHER';
            $this->birthForm['reporter_source'] = 'RESIDENT';
            $this->syncReporterSearch($card->head);
        }

        $this->resetValidation('birthForm.family_card_id');
    }

    public function updatedBirthFormMotherResidentId(mixed $id): void
    {
        $this->fillParentIdentity('mother', $id);
    }

    public function updatedBirthFormFatherResidentId(mixed $id): void
    {
        $this->fillParentIdentity('father', $id);
    }

    public function save(ManageBirthRegistration $workflow): void
    {
        $this->authorizeServiceWrite();
        $registration = $this->editingUid ? $this->findRegistration($this->editingUid) : null;

        if (empty($this->birthForm['reporter_resident_id']) && empty($this->birthForm['reporter_name']) && ! empty($this->birthForm['family_card_id'])) {
            $card = $this->scopedCards()->with('head')->find($this->birthForm['family_card_id']);
            if ($card?->head) {
                $this->birthForm['reporter_resident_id'] = (string) $card->head->id;
                $this->birthForm['reporter_name'] = $card->head->full_name;
                $this->birthForm['reporter_nik'] = $card->head->nik;
                $this->birthForm['reporter_relationship'] = $card->head->gender === 'MALE' ? 'FATHER' : 'MOTHER';
                $this->birthForm['reporter_source'] = 'RESIDENT';
            }
        }

        $validated = $this->validate($this->rules($registration), [], $this->friendlyValidationAttributes());

        $payload = $this->normalize($validated['birthForm']);
        $this->scopedCards()->findOrFail($payload['family_card_id']);
        $workflow->submit($this->user(), $payload, $registration);
        $message = $registration
            ? 'Perbaikan data kelahiran diajukan kembali untuk verifikasi.'
            : 'Data kelahiran diajukan untuk verifikasi.';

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

    public function verifyAndIssue(ManageBirthRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'PENDING' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'verify'), 403);
        $workflow->verify($this->user(), $registration, true);
        $this->closeReview();
        $this->notice = 'Verifikasi selesai. Pengajuan diteruskan ke tahap berikutnya; surat belum diterbitkan.';
        $this->flash++;
    }

    public function verifyAndForward(ManageBirthRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'PENDING' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'verify'), 403);
        $workflow->verify($this->user(), $registration, true, $this->approvalReason);
        $this->closeReview();
        $this->notice = 'Verifikasi selesai. Pengajuan diteruskan ke tahap berikutnya; surat belum diterbitkan.';
        $this->flash++;
    }

    public function approve(ManageBirthRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'VERIFIED' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'sign'), 403);
        $workflow->approve($this->user(), $registration);
        $this->closeReview();
        $this->notice = 'Surat telah ditandatangani dan diterbitkan. Siap dicetak.';
        $this->flash++;
    }

    public function reject(ManageBirthRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        $this->authorizeReview($registration);
        $this->validate(['reviewNote' => ['required', 'string', 'min:5', 'max:1000']]);
        $workflow->reject($this->user(), $registration, $this->reviewNote);
        $this->closeReview();
        $this->notice = 'Pengajuan kelahiran ditolak dan dapat diperbaiki operator.';
        $this->flash++;
    }

    public function render(): View
    {
        return view('livewire.birth-registrations', [
            'table' => $this->tableData(),
            'stats' => $this->stats(),
            'familyCardOptions' => $this->lazyFamilyCardOptions(),
            'reporterOptions' => $this->lazyReporterOptions(),
            'parentOptions' => $this->parentOptions(),
            'detail' => $this->detailRegistration(),
            'review' => $this->reviewUid ? $this->reviewRegistration() : null,
            'canCreate' => $this->canServiceWrite(),
            'canUpdate' => $this->canServiceWrite(),
            'canReview' => $this->canReview(),
            'canVerify' => $this->canVerify(),
            'canApprove' => $this->canApprove(),
            'isCitizen' => $this->isCitizen(),
            'genderOptions' => ['MALE' => 'Laki-laki', 'FEMALE' => 'Perempuan'],
            'citizenshipOptions' => ['INDONESIAN_CITIZEN' => 'WNI', 'FOREIGN_CITIZEN' => 'WNA'],
            'birthTypeOptions' => ['SINGLE' => 'Tunggal', 'TWIN' => 'Kembar 2', 'TRIPLET' => 'Kembar 3', 'MULTIPLE' => 'Kembar lebih dari 3'],
            'religionOptions' => ['ISLAM' => 'Islam', 'PROTESTANT' => 'Kristen', 'CATHOLIC' => 'Katolik', 'HINDU' => 'Hindu', 'BUDDHIST' => 'Buddha', 'CONFUCIAN' => 'Khonghucu', 'BELIEF' => 'Kepercayaan'],
        ]);
    }

    private function rules(?BirthRegistration $registration): array
    {
        $isManual = $this->reporterManual || (($this->birthForm['reporter_source'] ?? '') === 'MANUAL');

        $rules = [
            'birthForm' => ['required', 'array'],
            'birthForm.family_card_id' => ['required', 'integer', 'exists:family_cards,id'],
            'birthForm.mother_resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'birthForm.father_resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'birthForm.mother_name' => ['required', 'string', 'min:2', 'max:255'],
            'birthForm.mother_nik' => ['nullable', 'digits:16'],
            'birthForm.father_name' => ['nullable', 'string', 'min:2', 'max:255'],
            'birthForm.father_nik' => ['nullable', 'digits:16', 'required_with:birthForm.father_resident_id'],
            'birthForm.child_nik' => ['nullable', 'digits:16', Rule::unique('birth_registrations', 'child_nik')->ignore($registration?->id), Rule::unique('residents', 'nik')],
            'birthForm.child_name' => ['required', 'string', 'min:2', 'max:255'],
            'birthForm.gender' => ['required', Rule::in(['MALE', 'FEMALE'])],
            'birthForm.citizenship' => ['required', Rule::in(['INDONESIAN_CITIZEN', 'FOREIGN_CITIZEN'])],
            'birthForm.birth_place' => ['required', 'string', 'max:255'],
            'birthForm.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'birthForm.birth_time' => ['nullable', 'date_format:H:i'],
            'birthForm.birth_order' => ['required', 'integer', 'min:1', 'max:20'],
            'birthForm.birth_type' => ['required', Rule::in(['SINGLE', 'TWIN', 'TRIPLET', 'MULTIPLE'])],
            'birthForm.weight_grams' => ['nullable', 'integer', 'min:300', 'max:10000'],
            'birthForm.length_cm' => ['nullable', 'numeric', 'min:15', 'max:100'],
            'birthForm.birth_attendant' => ['nullable', 'string', 'max:255'],
            'birthForm.birth_facility' => ['nullable', 'string', 'max:255'],
            'birthForm.religion' => ['required', Rule::in(['ISLAM', 'PROTESTANT', 'CATHOLIC', 'HINDU', 'BUDDHIST', 'CONFUCIAN', 'BELIEF'])],
            'birthForm.reporter_relationship' => ['required', Rule::in(['FATHER', 'MOTHER', 'FAMILY', 'OTHER'])],
            'birthForm.reporter_source' => ['required', Rule::in(['RESIDENT', 'MANUAL'])],
            'birthForm.birth_certificate_number' => ['nullable', 'string', 'max:255'],
            'birthForm.birth_certificate_date' => ['nullable', 'date', 'after_or_equal:birthForm.birth_date', 'before_or_equal:today'],
        ];

        if ($isManual) {
            $rules['birthForm.reporter_name'] = ['required', 'string', 'max:255'];
            $rules['birthForm.reporter_nik'] = ['nullable', 'digits:16'];
            $rules['birthForm.reporter_manual_reason'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['birthForm.reporter_resident_id'] = [
                Rule::requiredIf(fn () => empty($this->birthForm['reporter_name'])),
                'nullable',
                'integer',
                'exists:residents,id',
            ];
            $rules['birthForm.reporter_name'] = ['required', 'string', 'max:255'];
            $rules['birthForm.reporter_nik'] = ['nullable', 'digits:16'];
            $rules['birthForm.reporter_manual_reason'] = ['nullable'];
        }

        return $rules;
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

    private function defaultForm(): array
    {
        $isCitizen = $this->isCitizen();
        $resident = $isCitizen ? $this->user()->resident : null;

        return [
            'family_card_id' => '', 'mother_resident_id' => '', 'father_resident_id' => '', 'mother_name' => '', 'mother_nik' => '', 'father_name' => '', 'father_nik' => '', 'child_nik' => '', 'child_name' => '', 'gender' => '', 'citizenship' => 'INDONESIAN_CITIZEN',
            'birth_place' => '', 'birth_date' => '', 'birth_time' => '', 'birth_order' => 1, 'birth_type' => 'SINGLE', 'weight_grams' => '', 'length_cm' => '',
            'birth_attendant' => '', 'birth_facility' => '', 'religion' => 'ISLAM',
            'reporter_resident_id' => $resident ? (string) $resident->id : '',
            'reporter_name' => $resident ? $resident->full_name : ($isCitizen ? $this->user()->name : ''),
            'reporter_nik' => $resident ? $resident->nik : '',
            'reporter_relationship' => 'FAMILY',
            'reporter_source' => ($resident || ! $isCitizen) ? 'RESIDENT' : 'MANUAL',
            'reporter_manual_reason' => '',
            'birth_certificate_number' => '', 'birth_certificate_date' => '',
        ];
    }

    private function tableData(): array
    {
        $query = $this->scopedRegistrations()->with(['familyCard.head', 'mother', 'father', 'reviewer']);
        $query->when($this->search, function (Builder $query): void {
            $term = '%'.trim($this->search).'%';
            $query->where(fn (Builder $q) => $q->where('registration_number', 'like', $term)->orWhere('child_name', 'like', $term)->orWhere('child_nik', 'like', $term)->orWhereHas('familyCard', fn (Builder $q) => $q->where('number', 'like', $term)));
        });
        $query->when($this->statusFilter, fn (Builder $q) => $q->where('status', $this->statusFilter));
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
            'approved' => (clone $query)->where('status', 'APPROVED')->count(), 'thisMonth' => (clone $query)->where('status', 'APPROVED')->whereBetween('birth_date', [now()->startOfMonth(), now()->endOfMonth()])->count()];
    }

    private function lazyFamilyCardOptions(): array
    {
        $search = trim($this->familyCardSearch);
        if (! $this->formOpen || mb_strlen($search) < 2) {
            return [];
        }
        if ($search === $this->selectedFamilyCardLabel && $this->birthForm['family_card_id']) {
            return [['value' => $this->birthForm['family_card_id'], 'label' => $search, 'description' => 'Kartu keluarga terpilih']];
        }

        return $this->scopedCards()->with('head')->where(fn (Builder $q) => $q->where('number', 'like', '%'.$search.'%')->orWhereHas('head', fn (Builder $q) => $q->where('full_name', 'like', '%'.$search.'%')))
            ->orderBy('number')->limit(20)->get()->map(fn (FamilyCard $card) => ['value' => $card->id, 'label' => $card->number.' · '.($card->head?->full_name ?? 'Belum ada kepala keluarga'), 'description' => $card->address])->all();
    }

    private function parentOptions(): array
    {
        $cardId = $this->birthForm['family_card_id'] ?? null;
        if (! $cardId) {
            return ['mothers' => [], 'fathers' => []];
        }
        $card = $this->scopedCards()->find($cardId);
        if (! $card) {
            return ['mothers' => [], 'fathers' => []];
        }
        $members = Resident::query()->where('family_card_number', $card->number)->where('verification_status', 'VERIFIED')->orderBy('full_name')->get();

        return ['mothers' => $members->where('gender', 'FEMALE')->mapWithKeys(fn (Resident $r) => [$r->id => $r->full_name.' · '.$r->nik])->all(),
            'fathers' => $members->where('gender', 'MALE')->mapWithKeys(fn (Resident $r) => [$r->id => $r->full_name.' · '.$r->nik])->all()];
    }

    private function detailRegistration(): ?BirthRegistration
    {
        return $this->detailUid ? $this->scopedRegistrations()->with(['familyCard.village.district.regency', 'familyCard.hamlet', 'familyCard.neighborhoodUnit', 'child', 'mother', 'father', 'submitter', 'reviewer'])->where('uid', $this->detailUid)->firstOrFail() : null;
    }

    private function reviewRegistration(): BirthRegistration
    {
        return $this->scopedRegistrations()->with(['familyCard.village', 'mother', 'father', 'submitter', 'verifier'])->where('uid', $this->reviewUid)->whereIn('status', ['PENDING', 'VERIFIED'])->firstOrFail();
    }

    private function findRegistration(string $uid): BirthRegistration
    {
        return $this->scopedRegistrations()->with('familyCard.head')->where('uid', $uid)->firstOrFail();
    }

    private function scopedRegistrations(): Builder
    {
        if ($this->isCitizen()) {
            return BirthRegistration::query()->where('submitted_by', $this->user()->id);
        }

        return BirthRegistration::query()->whereHas('familyCard', fn (Builder $q) => $this->applyCardScope($q));
    }

    private function scopedCards(): Builder
    {
        return $this->applyCardScope(FamilyCard::query())->where('status', 'ACTIVE');
    }

    private function applyCardScope(Builder $query): Builder
    {
        $user = $this->user();
        if ($user->activeRoleCode() === 'super_admin') {
            return $query;
        }

        if ($user->isCitizen()) {
            $number = $user->resident?->family_card_number;

            return $number ? $query->where('number', $number) : $query->whereRaw('1 = 0');
        }

        return match ($user->scope_type) {
            'village' => $query->where('village_id', $user->scope_id),
            'district' => $query->whereHas('village', fn (Builder $q) => $q->where('district_id', $user->scope_id)),
            'regency' => $query->whereHas('village.district', fn (Builder $q) => $q->where('regency_id', $user->scope_id)), default => $query->whereRaw('1 = 0')
        };
    }

    private function syncFamilyCardSearch(FamilyCard $card): void
    {
        $this->selectedFamilyCardLabel = $card->number.' · '.($card->head?->full_name ?? 'Belum ada kepala keluarga');
        $this->familyCardSearch = $this->selectedFamilyCardLabel;
    }

    private function clearFamilyCardSelection(): void
    {
        $this->birthForm['family_card_id'] = '';
        $this->birthForm['mother_resident_id'] = '';
        $this->birthForm['father_resident_id'] = '';
        $this->birthForm['mother_name'] = '';
        $this->birthForm['mother_nik'] = '';
        $this->birthForm['father_name'] = '';
        $this->birthForm['father_nik'] = '';
        $this->selectedFamilyCardLabel = '';
    }

    private function fillParentIdentity(string $type, mixed $id): void
    {
        if (! $id) {
            return;
        }

        $cardId = $this->birthForm['family_card_id'] ?? null;
        $card = $cardId ? $this->scopedCards()->find($cardId) : null;
        $resident = $card ? Resident::query()
            ->where('family_card_number', $card->number)
            ->where('verification_status', 'VERIFIED')
            ->find($id) : null;

        if ($resident) {
            $this->birthForm[$type.'_name'] = $resident->full_name;
            $this->birthForm[$type.'_nik'] = $resident->nik;
        }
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
        if ($search === $this->selectedReporterLabel && ! empty($this->birthForm['reporter_resident_id'])) {
            return [['value' => (int) $this->birthForm['reporter_resident_id'], 'label' => $search, 'description' => 'Penduduk pelapor terpilih']];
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

    private function scopedResidents(): Builder
    {
        return $this->applyResidentScope(Resident::query());
    }

    private function applyResidentScope(Builder $query): Builder
    {
        $user = $this->user();
        if ($user->activeRoleCode() === 'super_admin') {
            return $query;
        }

        if ($user->isCitizen()) {
            $number = $user->resident?->family_card_number;

            return $number ? $query->where('family_card_number', $number) : $query->whereRaw('1 = 0');
        }

        return match ($user->scope_type) {
            'village' => $query->where('village_id', $user->scope_id),
            'district' => $query->whereHas('village', fn (Builder $q) => $q->where('district_id', $user->scope_id)),
            'regency' => $query->whereHas('village.district', fn (Builder $q) => $q->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0')
        };
    }

    private function friendlyValidationAttributes(): array
    {
        return [
            'birthForm.family_card_id' => 'Kartu Keluarga',
            'birthForm.mother_name' => 'nama ibu kandung',
            'birthForm.mother_nik' => 'NIK ibu',
            'birthForm.father_name' => 'nama ayah kandung',
            'birthForm.father_nik' => 'NIK ayah',
            'birthForm.child_nik' => 'NIK bayi',
            'birthForm.child_name' => 'nama lengkap bayi',
            'birthForm.gender' => 'jenis kelamin',
            'birthForm.birth_place' => 'tempat lahir',
            'birthForm.birth_date' => 'tanggal lahir',
            'birthForm.birth_time' => 'waktu lahir',
            'birthForm.birth_order' => 'urutan kelahiran',
            'birthForm.weight_grams' => 'berat bayi',
            'birthForm.length_cm' => 'panjang bayi',
            'birthForm.reporter_resident_id' => 'penduduk pelapor',
            'birthForm.reporter_name' => 'nama pelapor',
            'birthForm.reporter_nik' => 'NIK pelapor',
            'birthForm.reporter_manual_reason' => 'alasan pelapor manual',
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

    private function authorizeReview(BirthRegistration $registration): void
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

    private function clearFeedback(): void
    {
        $this->notice = null;
        $this->error = null;
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
