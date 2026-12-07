<?php

namespace App\Livewire;

use App\Actions\ManageDeathRegistration;
use App\Models\DeathRegistration;
use App\Models\LetterWorkflowRun;
use App\Models\Resident;
use App\Models\User;
use App\Support\LetterWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class DeathRegistrations extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $deathForm = [];

    public string $residentSearch = '';

    public string $selectedResidentLabel = '';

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
        $this->deathForm = $this->defaultForm();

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

    public function updatedResidentSearch(string $value): void
    {
        if ($value !== $this->selectedResidentLabel) {
            $this->deathForm['resident_id'] = '';
            $this->selectedResidentLabel = '';
        }
    }

    public function updatedReporterSearch(string $value): void
    {
        if ($value !== $this->selectedReporterLabel) {
            $this->deathForm['reporter_resident_id'] = '';
            $this->deathForm['reporter_name'] = '';
            $this->deathForm['reporter_nik'] = '';
            $this->selectedReporterLabel = '';
        }
    }

    public function updatedReporterManual(bool $value): void
    {
        $this->deathForm['reporter_source'] = $value ? 'MANUAL' : 'RESIDENT';
        if ($value) {
            $this->deathForm['reporter_resident_id'] = '';
            $this->selectedReporterLabel = '';
            $this->reporterSearch = '';
        } else {
            $this->deathForm['reporter_manual_reason'] = '';
        }
    }

    public function selectReporter(int $id): void
    {
        $resident = $this->scopedResidents()->where('life_status', 'ALIVE')->findOrFail($id);
        $this->deathForm['reporter_resident_id'] = (string) $resident->id;
        $this->deathForm['reporter_name'] = $resident->full_name;
        $this->deathForm['reporter_nik'] = $resident->nik;
        $this->deathForm['reporter_source'] = 'RESIDENT';
        $this->deathForm['reporter_manual_reason'] = '';
        $this->reporterManual = false;
        $this->syncReporterSearch($resident);
        $this->resetValidation([
            'deathForm.reporter_resident_id',
            'deathForm.reporter_name',
            'deathForm.reporter_nik',
        ]);
    }

    public function selectFamilyMemberAsReporter(int $id): void
    {
        $this->selectReporter($id);
    }

    public function openCreate(): void
    {
        $this->authorizeServiceWrite();
        $this->editingUid = null;
        $this->deathForm = $this->defaultForm();
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->reporterSearch = '';
        $this->selectedReporterLabel = '';
        $this->reporterManual = false;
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
        $this->deathForm = [
            'resident_id' => (string) $registration->resident_id,
            'death_date' => $registration->death_date->format('Y-m-d'),
            'death_time' => $registration->death_time ? substr($registration->death_time, 0, 5) : '',
            'death_place' => $registration->death_place,
            'cause_category' => $registration->cause_category,
            'death_cause' => $registration->death_cause,
            'certifier_name' => $registration->certifier_name ?? '',
            'medical_certificate_number' => $registration->medical_certificate_number ?? '',
            'reporter_resident_id' => (string) ($registration->reporter_resident_id ?? ''),
            'reporter_name' => $registration->reporter_name,
            'reporter_nik' => $registration->reporter_nik ?? '',
            'reporter_relationship' => $registration->reporter_relationship,
            'reporter_source' => $registration->reporter_source ?? 'RESIDENT',
            'reporter_manual_reason' => $registration->reporter_manual_reason ?? '',
            'death_certificate_number' => $registration->death_certificate_number ?? '',
            'death_certificate_date' => $registration->death_certificate_date?->format('Y-m-d') ?? '',
        ];
        $this->syncResidentSearch($registration->resident);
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
        $this->notice = null;
        $this->error = null;
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->deathForm = $this->defaultForm();
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->reporterSearch = '';
        $this->selectedReporterLabel = '';
        $this->reporterManual = false;
        $this->resetValidation();

        if ($this->openedFromCatalog) {
            $this->redirect(\App\Support\PortalPages::url('citizen_services'), navigate: true);
        }
    }

    public function selectResident(int $id): void
    {
        $resident = $this->eligibleResidents()->findOrFail($id);
        $this->deathForm['resident_id'] = (string) $resident->id;
        $this->syncResidentSearch($resident);
        $this->resetValidation('deathForm.resident_id');
    }

    public function save(ManageDeathRegistration $workflow): void
    {
        $this->authorizeServiceWrite();
        $registration = $this->editingUid ? $this->findRegistration($this->editingUid) : null;
        $validated = $this->validate($this->rules(), [], $this->friendlyValidationAttributes());
        $resident = $this->scopedResidents()->findOrFail($validated['deathForm']['resident_id']);

        if ($resident->birth_date && $validated['deathForm']['death_date'] < $resident->birth_date->format('Y-m-d')) {
            throw ValidationException::withMessages(['deathForm.death_date' => 'Tanggal meninggal tidak boleh sebelum tanggal lahir penduduk.']);
        }

        $workflow->submit($this->user(), $this->normalize($validated['deathForm']), $registration);
        $message = $registration ? 'Perbaikan pengajuan kematian dikirim kembali.' : 'Pengajuan Surat Keterangan Kematian berhasil dikirim.';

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

    public function verifyAndIssue(ManageDeathRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'PENDING' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'verify'), 403);
        $workflow->verify($this->user(), $registration, true);
        $this->closeReview();
        $this->notice = 'Verifikasi selesai. Pengajuan diteruskan ke tahap berikutnya; surat belum diterbitkan.';
        $this->flash++;
    }

    public function verifyAndForward(ManageDeathRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'PENDING' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'verify'), 403);
        $workflow->verify($this->user(), $registration, true, $this->approvalReason);
        $this->closeReview();
        $this->notice = 'Verifikasi selesai. Pengajuan diteruskan ke tahap berikutnya; surat belum diterbitkan.';
        $this->flash++;
    }

    public function approve(ManageDeathRegistration $workflow): void
    {
        $registration = $this->reviewRegistration();
        abort_unless($registration->status === 'VERIFIED' && app(LetterWorkflow::class)->canAct($this->user(), $registration, 'sign'), 403);
        $workflow->approve($this->user(), $registration);
        $this->closeReview();
        $this->notice = 'Surat telah ditandatangani dan diterbitkan. Siap dicetak.';
        $this->flash++;
    }

    public function reject(ManageDeathRegistration $workflow): void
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
        return view('livewire.death-registrations', [
            'table' => $this->tableData(),
            'stats' => $this->stats(),
            'residentOptions' => $this->lazyResidentOptions(),
            'reporterOptions' => $this->lazyReporterOptions(),
            'familySuggestions' => $this->familyMemberSuggestions(),
            'detail' => $this->detailRegistration(),
            'review' => $this->reviewUid ? $this->reviewRegistration() : null,
            'canCreate' => $this->canServiceWrite(),
            'canUpdate' => $this->canServiceWrite(),
            'canReview' => $this->canReview(),
            'canVerify' => $this->canVerify(),
            'canApprove' => $this->canApprove(),
            'isCitizen' => $this->isCitizen(),
            'causeOptions' => $this->causeOptions(),
        ]);
    }

    private function rules(): array
    {
        $isManual = $this->reporterManual || (($this->deathForm['reporter_source'] ?? '') === 'MANUAL');

        $rules = [
            'deathForm' => ['required', 'array'],
            'deathForm.resident_id' => ['required', 'integer', 'exists:residents,id'],
            'deathForm.death_date' => ['required', 'date', 'before_or_equal:today'],
            'deathForm.death_time' => ['nullable', 'date_format:H:i'],
            'deathForm.death_place' => ['required', 'string', 'max:255'],
            'deathForm.cause_category' => ['required', Rule::in(array_keys($this->causeOptions()))],
            'deathForm.death_cause' => ['required', 'string', 'min:3', 'max:1000'],
            'deathForm.certifier_name' => ['nullable', 'string', 'max:255'],
            'deathForm.medical_certificate_number' => ['nullable', 'string', 'max:255'],
            'deathForm.reporter_relationship' => ['required', Rule::in(['SPOUSE', 'CHILD', 'PARENT', 'FAMILY', 'OTHER'])],
            'deathForm.reporter_source' => ['required', Rule::in(['RESIDENT', 'MANUAL'])],
            'deathForm.death_certificate_number' => ['nullable', 'string', 'max:255'],
            'deathForm.death_certificate_date' => ['nullable', 'date', 'after_or_equal:deathForm.death_date', 'before_or_equal:today'],
        ];

        if ($isManual) {
            $rules['deathForm.reporter_name'] = ['required', 'string', 'max:255'];
            $rules['deathForm.reporter_nik'] = ['nullable', 'digits:16'];
            $rules['deathForm.reporter_manual_reason'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['deathForm.reporter_resident_id'] = [
                Rule::requiredIf(fn () => empty($this->deathForm['reporter_name'])),
                'nullable',
                'integer',
                'exists:residents,id',
            ];
            $rules['deathForm.reporter_name'] = ['required', 'string', 'max:255'];
            $rules['deathForm.reporter_nik'] = ['nullable', 'digits:16'];
            $rules['deathForm.reporter_manual_reason'] = ['nullable'];
        }

        return $rules;
    }

    private function defaultForm(): array
    {
        $isCitizen = $this->isCitizen();
        $resident = $isCitizen ? $this->user()->resident : null;

        return [
            'resident_id' => '',
            'death_date' => '',
            'death_time' => '',
            'death_place' => '',
            'cause_category' => 'ILLNESS',
            'death_cause' => '',
            'certifier_name' => '',
            'medical_certificate_number' => '',
            'reporter_resident_id' => $resident ? (string) $resident->id : '',
            'reporter_name' => $resident ? $resident->full_name : ($isCitizen ? $this->user()->name : ''),
            'reporter_nik' => $resident ? $resident->nik : '',
            'reporter_relationship' => 'FAMILY',
            'reporter_source' => ($resident || ! $isCitizen) ? 'RESIDENT' : 'MANUAL',
            'reporter_manual_reason' => '',
            'death_certificate_number' => '',
            'death_certificate_date' => '',
        ];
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

    private function tableData(): array
    {
        $query = $this->scopedRegistrations()->with(['resident', 'familyCard.head', 'reviewer']);
        $query->when($this->search, function (Builder $query): void {
            $term = '%'.trim($this->search).'%';
            $query->where(fn (Builder $query) => $query->where('registration_number', 'like', $term)
                ->orWhereHas('resident', fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)->orWhere('family_card_number', 'like', $term)));
        });
        $query->when($this->statusFilter, fn (Builder $query) => $query->where('status', $this->statusFilter));
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return [
            'rows' => $query->latest()->offset(($this->page - 1) * $perPage)->limit($perPage)->get(),
            'total' => $total, 'page' => $this->page, 'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
        ];
    }

    private function stats(): array
    {
        $query = $this->scopedRegistrations();

        return [
            'total' => (clone $query)->count(),
            'pending' => (clone $query)->where('status', 'PENDING')->count(),
            'verified' => (clone $query)->where('status', 'VERIFIED')->count(),
            'approved' => (clone $query)->where('status', 'APPROVED')->count(),
            'thisMonth' => (clone $query)->whereBetween('death_date', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ];
    }

    private function lazyResidentOptions(): array
    {
        $search = trim($this->residentSearch);
        if (! $this->formOpen || mb_strlen($search) < 2) {
            return [];
        }
        if ($search === $this->selectedResidentLabel && $this->deathForm['resident_id']) {
            return [['value' => $this->deathForm['resident_id'], 'label' => $search, 'description' => 'Penduduk terpilih']];
        }

        return $this->eligibleResidents()
            ->where(fn (Builder $query) => $query->where('full_name', 'like', '%'.$search.'%')->orWhere('nik', 'like', '%'.$search.'%')->orWhere('family_card_number', 'like', '%'.$search.'%'))
            ->orderBy('full_name')->limit(20)->get()->map(fn (Resident $resident) => [
                'value' => $resident->id,
                'label' => $resident->full_name.' · '.$resident->nik,
                'description' => 'KK '.$resident->family_card_number.' · '.$resident->current_address,
            ])->all();
    }

    private function detailRegistration(): ?DeathRegistration
    {
        return $this->detailUid ? $this->scopedRegistrations()->with(['resident.village.district.regency', 'resident.hamlet', 'familyCard', 'submitter', 'reviewer'])->where('uid', $this->detailUid)->firstOrFail() : null;
    }

    private function reviewRegistration(): DeathRegistration
    {
        return $this->scopedRegistrations()->with(['resident', 'familyCard', 'submitter', 'verifier'])->where('uid', $this->reviewUid)->whereIn('status', ['PENDING', 'VERIFIED'])->firstOrFail();
    }

    private function findRegistration(string $uid): DeathRegistration
    {
        return $this->scopedRegistrations()->with(['resident', 'familyCard'])->where('uid', $uid)->firstOrFail();
    }

    private function eligibleResidents(): Builder
    {
        $editingId = $this->editingUid ? DeathRegistration::query()->where('uid', $this->editingUid)->value('resident_id') : null;

        return $this->scopedResidents()->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')
            ->where(fn (Builder $query) => $query->whereDoesntHave('deathRegistration')->when($editingId, fn (Builder $query) => $query->orWhereKey($editingId)));
    }

    private function scopedRegistrations(): Builder
    {
        if ($this->isCitizen()) {
            return DeathRegistration::query()->where('submitted_by', $this->user()->id);
        }

        return DeathRegistration::query()->whereHas('resident', fn (Builder $query) => $this->applyResidentScope($query));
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
            'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
            'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0'),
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
        if ($search === $this->selectedReporterLabel && ! empty($this->deathForm['reporter_resident_id'])) {
            return [['value' => (int) $this->deathForm['reporter_resident_id'], 'label' => $search, 'description' => 'Penduduk pelapor terpilih']];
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

    private function familyMemberSuggestions(): array
    {
        $deceasedId = $this->deathForm['resident_id'] ?? null;
        if (! $deceasedId) {
            return [];
        }
        $deceased = Resident::find($deceasedId);
        if (! $deceased || empty($deceased->family_card_number)) {
            return [];
        }

        return Resident::query()
            ->where('family_card_number', $deceased->family_card_number)
            ->where('id', '!=', $deceased->id)
            ->where('life_status', 'ALIVE')
            ->where('verification_status', 'VERIFIED')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'nik', 'family_relationship'])
            ->map(fn (Resident $r) => [
                'id' => $r->id,
                'name' => $r->full_name,
                'nik' => $r->nik,
                'relationship' => match ($r->family_relationship) {
                    'HEAD' => 'Kepala Keluarga',
                    'HUSBAND' => 'Suami',
                    'WIFE' => 'Istri',
                    'CHILD' => 'Anak',
                    'PARENT' => 'Orang Tua',
                    default => 'Keluarga',
                },
            ])
            ->all();
    }

    private function causeOptions(): array
    {
        return ['ILLNESS' => 'Sakit', 'ACCIDENT' => 'Kecelakaan', 'OLD_AGE' => 'Usia Lanjut', 'MATERNAL' => 'Kematian Ibu', 'OTHER' => 'Lainnya'];
    }

    private function friendlyValidationAttributes(): array
    {
        return [
            'deathForm.resident_id' => 'penduduk',
            'deathForm.death_date' => 'tanggal meninggal',
            'deathForm.death_time' => 'waktu meninggal',
            'deathForm.death_place' => 'tempat meninggal',
            'deathForm.cause_category' => 'kategori penyebab',
            'deathForm.death_cause' => 'penyebab kematian',
            'deathForm.reporter_resident_id' => 'penduduk pelapor',
            'deathForm.reporter_name' => 'nama pelapor',
            'deathForm.reporter_nik' => 'NIK pelapor',
            'deathForm.reporter_manual_reason' => 'alasan pelapor manual',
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

    private function authorizeReview(DeathRegistration $registration): void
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
