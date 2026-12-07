<?php

namespace App\Livewire;

use App\Actions\AttachStuntingEvidence;
use App\Actions\ImportStuntingMeasurement;
use App\Actions\ManageStuntingFollowUp;
use App\Actions\ManageStuntingTargets;
use App\Actions\ManageStuntingTransfer;
use App\Actions\RecordStuntingService;
use App\Models\AdministrativeAreaGeometry;
use App\Models\BirthRegistration;
use App\Models\FamilyCardLocation;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Hamlet;
use App\Models\HealthFacility;
use App\Models\Resident;
use App\Models\StuntingEducationMaterial;
use App\Models\StuntingEnrollment;
use App\Models\StuntingIntervention;
use App\Models\StuntingRecord;
use App\Models\StuntingReportSnapshot;
use App\Models\StuntingSession;
use App\Models\StuntingStaffAssignment;
use App\Models\StuntingVisit;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\VillageBudgetLine;
use App\Models\VillageFinanceTransaction;
use App\Models\VillageOrganization;
use App\Support\ChildGrowthCalculator;
use App\Support\LocalTime;
use App\Support\MapConfiguration;
use App\Support\StuntingCatalog;
use App\Support\StuntingReport;
use App\Support\StuntingScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class StuntingWorkspace extends Component
{
    use WithFileUploads;

    public $evidenceFile = null;

    public const SECTIONS = [
        'dashboard' => ['Dashboard', 'view'], 'children' => ['Sasaran Balita', 'individual'], 'pregnancies' => ['Ibu Hamil', 'individual'],
        'sessions' => ['Sesi Posyandu', 'individual'], 'records' => ['Pelayanan & Pengukuran', 'individual'], 'validation' => ['Validasi Data', 'validate'],
        'risks' => ['Keluarga & Risiko', 'individual'], 'interventions' => ['Intervensi & Monitoring', 'view'], 'visits' => ['Jadwal & Kunjungan', 'individual'],
        'education' => ['Edukasi', 'view'], 'map' => ['Peta & Konvergensi', 'view'], 'reports' => ['Laporan', 'export'],
        'assignments' => ['Penugasan Petugas', 'assign'], 'audit' => ['Audit Trail', 'audit'], 'transfers' => ['Transfer Riwayat', 'transfer'],
    ];

    #[Locked]
    public string $section = 'dashboard';

    public string $search = '';

    public string $statusFilter = '';

    public string $start = '';

    public string $end = '';

    #[Locked]
    public ?int $villageId = null;

    public string $villageSearch = '';

    public ?int $posyanduId = null;

    public ?int $hamletId = null;

    public string $posyanduSearch = '';

    public string $hamletSearch = '';

    public bool $unmeasuredOnly = false;

    public int $page = 1;

    public bool $formOpen = false;

    #[Locked]
    public string $formType = '';

    #[Locked]
    public ?string $detailUid = null;

    #[Locked]
    public ?string $correctionUid = null;

    #[Locked]
    public string $token = '';

    public array $form = [];

    public array $referenceSearch = [];

    public string $reviewNote = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public bool $individualMap = false;

    public bool $detailReport = false;

    public ?string $snapshotUid = null;

    public string $revisionReason = '';

    public function mount(string $section = 'stunting_dashboard'): void
    {
        $this->section = Str::after($section, 'stunting_');
        $this->authorizeSection();
        $this->start = LocalTime::now()->startOfMonth()->toDateString();
        $this->end = LocalTime::now()->toDateString();
    }

    public function updated(string $key): void
    {
        if (in_array($key, ['search', 'statusFilter', 'villageId', 'start', 'end', 'unmeasuredOnly', 'posyanduId', 'hamletId', 'detailReport'], true)) {
            $this->page = 1;
            $this->detailUid = null;
            $this->snapshotUid = null;
        }
        if ($key === 'form.kind') {
            $this->form['payload'] = [];
        }
        if ($key === 'form.enrollment_id') {
            unset($this->form['session_id'], $this->form['intervention_id'], $this->form['ddk_profile_id']);
        }
    }

    public function nextPage(): void
    {
        $this->page = min($this->page + 1, $this->query()->paginate(15)->lastPage());
    }

    public function selectVillage(int $id): void
    {
        $this->authorizeSection();
        $v = app(StuntingScope::class)->villages($this->user())->findOrFail($id);
        $this->villageId = $v->id;
        $this->villageSearch = $v->name;
        $this->page = 1;
        $this->snapshotUid = null;
    }

    public function clearVillage(): void
    {
        $this->villageId = null;
        $this->villageSearch = '';
        $this->page = 1;
        $this->snapshotUid = null;
    }

    public function selectReportReference(string $value): void
    {
        $this->authorizeSection();
        [$type, $id] = explode(':', $value, 2);
        abort_unless(in_array($type, ['posyandu', 'hamlet'], true), 422);
        $r = $this->reportReferenceQuery($type)->findOrFail((int) $id);
        $this->{$type.'Id'} = $r->id;
        $this->{$type.'Search'} = $r->name;
        $this->page = 1;
        $this->snapshotUid = null;
    }

    public function clearReportReferences(): void
    {
        $this->posyanduId = null;
        $this->hamletId = null;
        $this->posyanduSearch = '';
        $this->hamletSearch = '';
        $this->page = 1;
        $this->snapshotUid = null;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function openForm(string $type, ?string $correctionUid = null): void
    {
        $this->authorizeSection();
        $permission = $this->formPermission($type);
        abort_unless($this->user()->hasPermission('stunting.'.$permission), 403);
        $this->resetValidation();
        $this->formType = $type;
        $this->correctionUid = $correctionUid;
        $this->token = (string) Str::uuid();
        $this->referenceSearch = [];
        $this->form = ['kind' => $this->section === 'pregnancies' ? 'PREGNANCY' : 'CHILD', 'starts_at' => LocalTime::now()->toDateString(),
            'service_date' => LocalTime::now()->toDateString(), 'recorded_at' => LocalTime::now()->toDateString(), 'payload' => []];
        if ($type === 'record') {
            $this->form['kind'] = $this->section === 'risks' ? 'RISK' : ($this->section === 'pregnancies' ? 'ANC' : 'MEASUREMENT');
            if (! isset($this->recordKinds()[$this->form['kind']])) {
                $this->form['kind'] = array_key_first($this->recordKinds());
            }
        }
        if ($correctionUid) {
            abort_unless($type === 'record' && $this->user()->hasPermission('stunting.correct'), 403);
            $record = app(StuntingScope::class)->apply($this->user(), StuntingRecord::query())->where('uid', $correctionUid)->firstOrFail();
            $this->form = $record->only(['kind', 'enrollment_id', 'session_id', 'intervention_id', 'ddk_profile_id', 'education_material_id', 'finance_transaction_id', 'measurement_record_id']);
            $this->form['recorded_at'] = $record->recorded_at->toDateString();
            $this->form['payload'] = array_intersect_key($record->payload, StuntingCatalog::fields($record->kind));
            $this->form['payload']['correction_reason'] = '';
            $this->referenceSearch['enrollment_id'] = $record->enrollment->subject->name();
        }
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->form = [];
        $this->referenceSearch = [];
        $this->resetValidation();
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->reviewNote = '';
        $this->evidenceFile = null;
    }

    public function showDetail(string $uid): void
    {
        $this->authorizeSection();
        $this->query()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
    }

    public function chooseReference(string $value): void
    {
        [$field, $id] = explode(':', $value, 2);
        abort_unless(array_key_exists($field, $this->formFields()) && ($this->formFields()[$field][1] ?? null) === 'reference', 422);
        $record = $this->referenceQuery($field)->findOrFail((int) $id);
        $this->form[$field] = $record->id;
        $this->referenceSearch[$field] = $this->referenceLabel($record);
        if ($field === 'resident_id') {
            unset($this->form['birth_registration_id']);
        }
        if ($field === 'birth_registration_id') {
            unset($this->form['resident_id']);
        }
    }

    public function save(): void
    {
        $this->authorizeSection();
        abort_unless($this->user()->hasPermission('stunting.'.$this->formPermission($this->formType)), 403);
        $actor = $this->user();
        $f = $this->form;
        $uid = null;
        if (in_array($this->formType, ['record', 'intervention', 'visit'], true)) {
            $this->validate(['form.enrollment_id' => ['required', 'integer', 'min:1']], [
                'form.enrollment_id.required' => 'Pilih sasaran terlebih dahulu.',
                'form.enrollment_id.integer' => 'Pilih sasaran dari daftar yang tersedia.',
                'form.enrollment_id.min' => 'Pilih sasaran dari daftar yang tersedia.',
            ], ['form.enrollment_id' => 'Sasaran']);
            $e = app(StuntingScope::class)->apply($actor, StuntingEnrollment::query())->findOrFail($f['enrollment_id'] ?? 0);
            $uid = $e->uid;
        }
        match ($this->formType) {
            'target' => app(ManageStuntingTargets::class)->register($actor, $f),
            'session' => app(ManageStuntingTargets::class)->session($actor, $f),
            'assignment' => app(ManageStuntingTargets::class)->assign($actor, $f),
            'record' => app(RecordStuntingService::class)->handle($actor, $uid, $f, $this->token, $this->correctionUid),
            'intervention' => app(ManageStuntingFollowUp::class)->intervention($actor, $uid, $f, $this->token),
            'visit' => app(ManageStuntingFollowUp::class)->schedule($actor, $uid, $f, $this->token),
            'education' => app(ManageStuntingFollowUp::class)->education($actor, $f),
            'transfer' => app(ManageStuntingTransfer::class)->request($actor, $f),
            default => abort(422),
        };
        $this->closeForm();
        $this->message('Data tersimpan. Catatan pelayanan masih draf sampai diajukan dan divalidasi.');
    }

    public function transitionRecord(string $uid, string $action): void
    {
        $this->authorizeSection();
        app(RecordStuntingService::class)->transition($this->user(), $uid, $action, $this->reviewNote);
        $this->message('Status pelayanan diperbarui.');
    }

    public function uploadEvidence(): void
    {
        $this->authorizeSection();
        $this->validate(['evidenceFile' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120']);
        abort_unless($this->detailUid && in_array($this->section, ['records', 'validation', 'risks'], true), 422);
        app(AttachStuntingEvidence::class)->handle($this->user(), $this->detailUid, $this->evidenceFile);
        $this->evidenceFile = null;
        $this->message('Bukti terenkripsi tersimpan.');
    }

    public function importLegacy(): void
    {
        $this->authorizeSection();
        abort_unless($this->detailUid && $this->section === 'children', 422);
        $d = $this->validate(['form.legacy_uid' => 'required|string', 'form.legacy_method' => 'required|in:LENGTH,HEIGHT', 'form.legacy_oedema' => 'required|boolean'])['form'];
        app(ImportStuntingMeasurement::class)->handle($this->user(), $this->detailUid, $d['legacy_uid'], $d['legacy_method'], (bool) $d['legacy_oedema'], (string) Str::uuid());
        $this->message('Pengukuran lama ditautkan sebagai draf. Ajukan untuk validasi petugas.');
    }

    public function decideIntervention(string $uid, string $status): void
    {
        $this->authorizeSection();
        app(ManageStuntingFollowUp::class)->decideIntervention($this->user(), $uid, $status);
        $this->message('Status intervensi diperbarui.');
    }

    public function publish(string $uid): void
    {
        $this->authorizeSection();
        app(ManageStuntingFollowUp::class)->publish($this->user(), $uid);
        $this->message('Materi edukasi diterbitkan.');
    }

    public function revoke(string $uid): void
    {
        $this->authorizeSection();
        app(ManageStuntingTargets::class)->revokeAssignment($this->user(), $uid);
        $this->message('Penugasan dicabut.');
    }

    public function closeSession(string $uid): void
    {
        $this->authorizeSection();
        app(ManageStuntingTargets::class)->closeSession($this->user(), $uid);
        $this->message('Sesi Posyandu ditutup. Koreksi riwayat tetap melalui versi baru.');
    }

    public function closeEnrollment(): void
    {
        $this->authorizeSection();
        abort_unless($this->detailUid && in_array($this->section, ['children', 'pregnancies'], true), 422);
        app(ManageStuntingTargets::class)->close($this->user(), $this->detailUid, $this->form);
        $this->message('Kepesertaan ditutup; riwayat tetap tersimpan.');
    }

    public function finishVisit(): void
    {
        $this->authorizeSection();
        abort_unless($this->detailUid && $this->section === 'visits', 422);
        app(ManageStuntingFollowUp::class)->finishVisit($this->user(), $this->detailUid, ($this->form['result_record_id'] ?? null) ?: null);
        $this->message('Jadwal diperbarui.');
    }

    public function finalizeReport(): void
    {
        $this->authorizeSection();
        $s = app(StuntingReport::class)->finalize($this->user(), $this->filters(), $this->snapshotUid, $this->revisionReason);
        $this->snapshotUid = $s->uid;
        $this->message('Snapshot final tersimpan. Unduhan menggunakan angka yang dibekukan.');
    }

    public function updatedSnapshotUid(): void
    {
        if (! $this->snapshotUid) {
            return;
        }
        $s = app(StuntingReport::class)->snapshot($this->user(), $this->snapshotUid);
        $this->start = $s->filters['start'];
        $this->end = $s->filters['end'];
        $this->villageId = $s->filters['village_id'] ?? null;
        $this->posyanduId = $s->filters['posyandu_id'] ?? null;
        $this->hamletId = $s->filters['hamlet_id'] ?? null;
        $this->detailReport = (bool) ($s->filters['detail'] ?? false);
    }

    public function decideTransfer(string $decision): void
    {
        $this->authorizeSection();
        abort_unless($this->section === 'transfers' && $this->detailUid, 422);
        app(ManageStuntingTransfer::class)->decide($this->user(), $this->detailUid, $decision, $this->reviewNote);
        $this->message('Status transfer diperbarui.');
    }

    public function render()
    {
        $this->authorizeSection();
        $reportMode = in_array($this->section, ['dashboard', 'reports', 'map'], true);
        $table = $reportMode ? null : $this->query()->latest('id')->paginate(15, ['*'], 'page', max(1, $this->page));
        $detail = $this->detailUid && ! $reportMode ? $this->query()->where('uid', $this->detailUid)->firstOrFail() : null;
        $report = null;
        if ($reportMode) {
            try {
                $report = $this->snapshotUid ? app(StuntingReport::class)->snapshot($this->user(), $this->snapshotUid)->payload : app(StuntingReport::class)->data($this->user(), $this->filters());
            } catch (ValidationException $exception) {
                $this->setErrorBag($exception->validator->errors());
                $report = ['rows' => [], 'filters' => $this->filters(), 'definition' => 'Lengkapi periode laporan yang valid.', 'reference' => ChildGrowthCalculator::VERSION, 'generated_at' => '—', 'comparison' => null];
            }
        }
        $references = [];
        if ($this->formOpen) {
            foreach ($this->formFields() as $field => $definition) {
                if ($definition[1] === 'reference') {
                    $term = trim($this->referenceSearch[$field] ?? '');
                    $references[$field] = mb_strlen($term) < 2 ? [] : $this->referenceQuery($field, $term)->limit(15)->get()->map(fn ($r) => ['value' => $field.':'.$r->id, 'label' => $this->referenceLabel($r)])->all();
                }
            }
        }
        $history = $detail instanceof StuntingEnrollment ? $detail->records()->orderBy('recorded_at')->orderBy('id')->get() : collect();

        $villageTerm = trim($this->villageSearch);
        $mapData = $this->section === 'map' ? $this->mapData($report) : null;
        $mapOptions = $this->section === 'map' ? $this->mapOptions($report) : null;

        return view('livewire.stunting-workspace', [
            'title' => self::SECTIONS[$this->section][0], 'table' => $table, 'detail' => $detail, 'report' => $report,
            'references' => $references, 'fields' => $this->formOpen ? $this->formFields() : [], 'history' => $history,
            'hasMultipleVillages' => app(StuntingScope::class)->villages($this->user())->limit(2)->count() > 1,
            'villageOptions' => app(StuntingScope::class)->villages($this->user())
                ->when($villageTerm !== '', fn (Builder $q) => $q->where('name', 'like', '%'.$villageTerm.'%'))
                ->orderBy('name')->limit(15)->get()
                ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all(),
            'reportReferenceOptions' => collect(['posyandu', 'hamlet'])->mapWithKeys(function ($type) {
                $term = trim((string) $this->{$type.'Search'});

                return [$type => $this->reportReferenceQuery($type)
                    ->when($term !== '', fn (Builder $q) => $q->where('name', 'like', '%'.$term.'%'))
                    ->orderBy('name')->limit(15)->get()
                    ->map(fn ($r) => ['value' => $type.':'.$r->id, 'label' => $r->name])->all()];
            })->all(),
            'createType' => $this->createType(), 'user' => $this->user(), 'mapData' => $mapData, 'mapOptions' => $mapOptions,
            'growth' => $detail instanceof StuntingEnrollment && $detail->subject->kind === 'CHILD' ? $this->growth($history) : [],
            'sharedHistory' => $detail instanceof StuntingEnrollment ? app(ManageStuntingTransfer::class)->sharedRecords($this->user(), $detail)->get() : collect(),
            'savedReports' => $this->section === 'reports' ? StuntingReportSnapshot::where('created_by', $this->user()->id)->latest('id')->limit(25)->get()
                ->filter(fn ($s) => $s->access_scope === app(StuntingReport::class)->access($this->user())) : collect(),
        ]);
    }

    private function query(): Builder
    {
        $this->authorizeSection();
        $individual = ! in_array($this->section, ['education', 'assignments', 'audit'], true) && ! ($this->section === 'interventions' && ! $this->user()->hasPermission('stunting.individual'));
        $q = match ($this->section) {
            'children', 'pregnancies' => StuntingEnrollment::with(['subject.resident', 'subject.birth', 'posyandu'])->whereHas('subject', fn ($q) => $q->where('kind', $this->section === 'children' ? 'CHILD' : 'PREGNANCY')),
            'sessions' => StuntingSession::with('posyandu'),
            'records', 'validation', 'risks' => StuntingRecord::with(['enrollment.subject.resident', 'enrollment.subject.birth', 'enrollment.posyandu', 'replacement'])->when($this->section === 'validation', fn ($q) => $q->where('status', 'SUBMITTED')->whereDoesntHave('replacement'))->when($this->section === 'risks', fn ($q) => $q->where('kind', 'RISK')),
            'interventions' => StuntingIntervention::with($individual ? ['enrollment.subject.resident', 'enrollment.subject.birth', 'responsibleUser'] : ['responsibleUser']),
            'visits' => StuntingVisit::with(['enrollment.subject.resident', 'enrollment.subject.birth', 'responsibleUser']),
            'education' => StuntingEducationMaterial::query(), 'assignments' => StuntingStaffAssignment::with(['user', 'posyandu']),
            'audit' => UserActivityLog::where('action', 'like', 'STUNTING_%'),
            'transfers' => app(ManageStuntingTransfer::class)->visible($this->user()),
            default => abort(404),
        };
        if ($this->section === 'audit') {
            $q->where(function ($visible) {
                app(StuntingScope::class)->apply($this->user(), $visible, false)
                    ->orWhere(fn ($own) => $own->whereNull('village_id')->where('actor_id', $this->user()->id));
            });
        } elseif ($this->section !== 'transfers') {
            app(StuntingScope::class)->apply($this->user(), $q, $individual);
        }
        if ($this->section === 'validation' && $this->user()->activeRoleCode() === 'tpps_desa') {
            $q->whereIn('kind', ['RISK', 'VISIT', 'EVALUATION']);
        }
        $q->when($this->villageId, fn ($q, $id) => $q->where('village_id', $id));
        if (in_array($this->section, ['children', 'pregnancies'], true)) {
            $q->when($this->posyanduId, fn ($q, $id) => $q->where('posyandu_id', $id))->when($this->hamletId, fn ($q, $id) => $q->where('hamlet_id', $id));
        }
        if ($this->section === 'children' && $this->unmeasuredOnly) {
            try {
                app(StuntingReport::class)->filters($this->filters());
            } catch (ValidationException $exception) {
                $this->setErrorBag($exception->validator->errors());

                return $q->whereRaw('1 = 0');
            }
            $q->whereDate('starts_at', '<=', $this->end)
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $this->end))
                ->whereDate('birth_date_snapshot', '>', CarbonImmutable::parse($this->end)->subYears(5))
                ->whereDoesntHave('records', fn ($q) => $q->where('kind', 'MEASUREMENT')->whereBetween('recorded_at', [$this->start, $this->end])->whereDoesntHave('replacement'));
        }
        if ($this->statusFilter && ! in_array($this->section, ['children', 'pregnancies', 'assignments', 'audit'], true)) {
            $q->where('status', $this->statusFilter);
        }
        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            if (in_array($this->section, ['children', 'pregnancies'], true)) {
                $q->whereHas('subject', fn ($q) => $q->whereHas('resident', fn ($q) => $q->where('full_name', 'like', $term))->orWhereHas('birth', fn ($q) => $q->where('child_name', 'like', $term)));
            } elseif ($this->section === 'education') {
                $q->where('title', 'like', $term);
            } elseif ($this->section === 'audit') {
                $q->where('action', 'like', $term);
            } else {
                $q->where('uid', 'like', $term);
            }
        }

        return $q;
    }

    private function referenceQuery(string $field, string $term = ''): Builder
    {
        abort_unless($this->formOpen && $this->user()->hasPermission('stunting.'.$this->formPermission($this->formType)), 403);
        $scope = app(StuntingScope::class);
        $actor = $this->user();
        $villages = $scope->villages($actor)->select('villages.id');
        $e = ! empty($this->form['enrollment_id']) ? $scope->apply($actor, StuntingEnrollment::query())->findOrFail($this->form['enrollment_id']) : null;
        $q = match ($field) {
            'resident_id', 'mother_id', 'father_id' => Resident::whereIn('village_id', $villages)->where('life_status', 'ALIVE')->where('full_name', 'like', '%'.$term.'%'),
            'birth_registration_id' => BirthRegistration::whereHas('familyCard', fn ($q) => $q->whereIn('village_id', $villages))->whereIn('status', ['VERIFIED', 'APPROVED'])->where('child_name', 'like', '%'.$term.'%'),
            'posyandu_id' => VillageOrganization::whereIn('village_id', $villages)->where('type', 'POSYANDU')->where('is_active', true)->where('name', 'like', '%'.$term.'%'),
            'village_id' => $scope->villages($actor)->where('name', 'like', '%'.$term.'%'),
            'enrollment_id' => $scope->apply($actor, StuntingEnrollment::with('subject'))->whereHas('subject', fn ($q) => $q->whereHas('resident', fn ($q) => $q->where('full_name', 'like', '%'.$term.'%'))->orWhereHas('birth', fn ($q) => $q->where('child_name', 'like', '%'.$term.'%'))),
            'source_enrollment_id' => StuntingEnrollment::with('subject')->where('subject_id', $e?->subject_id ?? 0)->whereKeyNot($e?->id ?? 0)->whereNotNull('ends_at')->where('uid', 'like', '%'.$term.'%'),
            'user_id', 'responsible_user_id' => User::where('is_active', true)->whereHas('roles', fn ($q) => $q->whereIn('code', StuntingScope::STAFF_ROLES))
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('scope_type', 'village')->whereIn('scope_id', $villages))
                    ->orWhereIn('id', StuntingStaffAssignment::whereIn('village_id', $villages)->select('user_id')))->where('name', 'like', '%'.$term.'%'),
            'session_id' => $scope->apply($actor, StuntingSession::with('posyandu'))->where('posyandu_id', $e?->posyandu_id ?? 0)->where('service_date', 'like', '%'.$term.'%'),
            'intervention_id' => StuntingIntervention::where('enrollment_id', $e?->id ?? 0)->where('status', 'APPROVED')->where('service_code', 'like', '%'.$term.'%'),
            'ddk_profile_id' => FamilySocioeconomicProfile::where('family_card_id', $e?->family_card_id ?? 0)->where('assessed_at', 'like', '%'.$term.'%'),
            'measurement_record_id' => $scope->apply($actor, StuntingRecord::query())->where('kind', 'MEASUREMENT')->where('status', 'VALIDATED')->whereDoesntHave('replacement')->whereHas('enrollment', fn ($q) => $q->where('family_card_id', $e?->family_card_id ?? 0))->where('recorded_at', 'like', '%'.$term.'%'),
            'education_material_id' => StuntingEducationMaterial::where('village_id', $e?->village_id ?? 0)->where('status', 'PUBLISHED')->where('title', 'like', '%'.$term.'%'),
            'budget_line_id' => $actor->hasPermission('apbdes.view') ? VillageBudgetLine::with('accountCode')->whereHas('budget', fn ($q) => $q->where('village_id', $e?->village_id ?? 0)->where('status', 'APPROVED'))->whereHas('accountCode', fn ($q) => $q->where('name', 'like', '%'.$term.'%')) : abort(403),
            'finance_transaction_id' => $actor->hasPermission('pengeluaran_keuangan.view') ? VillageFinanceTransaction::where('village_id', $e?->village_id ?? 0)->where('status', 'POSTED')->where('transaction_type', 'EXPENSE')->where('transaction_number', 'like', '%'.$term.'%') : abort(403),
            default => abort(422),
        };

        return $q;
    }

    private function referenceLabel($r): string
    {
        return match (true) {
            $r instanceof StuntingEnrollment => $r->subject->name().' · '.$r->starts_at->format('d/m/Y'),
            $r instanceof StuntingSession => $r->posyandu->name.' · '.$r->service_date->format('d/m/Y'),
            $r instanceof FamilySocioeconomicProfile => 'DDK v'.$r->version.' · '.$r->assessed_at->format('d/m/Y'),
            $r instanceof StuntingRecord => $r->recorded_at->format('d/m/Y').' · '.$r->uid,
            $r instanceof StuntingIntervention => (StuntingCatalog::SERVICES[$r->service_code] ?? $r->service_code).' · '.$r->uid,
            $r instanceof VillageBudgetLine => $r->accountCode->name.' · '.$r->amount,
            default => $r->full_name ?? $r->child_name ?? $r->name ?? $r->title ?? $r->transaction_number ?? $r->uid,
        };
    }

    private function formFields(): array
    {
        return match ($this->formType) {
            'transfer' => ['enrollment_id' => ['Kepesertaan tujuan (dalam penugasan Anda)', 'reference'], 'source_enrollment_id' => ['Kepesertaan sebelumnya (cari kode UID)', 'reference'], 'consent_reference' => ['Referensi persetujuan pemilik data / wali dan alasan transfer', 'textarea']],
            'target' => ['kind' => ['Jenis sasaran', ['CHILD' => 'Balita', 'PREGNANCY' => 'Ibu hamil']], 'resident_id' => ['Penduduk', 'reference'], 'birth_registration_id' => ['Atau pengajuan kelahiran (tanpa NIK)', 'reference'], 'posyandu_id' => ['Posyandu', 'reference'], 'mother_id' => ['Ibu (opsional)', 'reference'], 'father_id' => ['Ayah (opsional)', 'reference'], 'starts_at' => ['Tanggal mulai', 'date'], 'expected_delivery_at' => ['Perkiraan persalinan (ibu hamil)', 'date'], 'notes' => ['Riwayat kelahiran / penyakit dan catatan awal', 'textarea']],
            'session' => ['posyandu_id' => ['Posyandu', 'reference'], 'service_date' => ['Tanggal pelayanan', 'date']],
            'assignment' => ['user_id' => ['Petugas', 'reference'], 'village_id' => ['Desa', 'reference'], 'posyandu_id' => ['Posyandu (kosong untuk seluruh desa)', 'reference'], 'role_code' => ['Peran penugasan', array_combine(StuntingScope::STAFF_ROLES, ['Kader Posyandu', 'Bidan', 'Petugas Gizi', 'TPPS Desa', 'Pendamping Keluarga', 'Auditor Stunting'])], 'starts_at' => ['Mulai penugasan', 'date'], 'ends_at' => ['Akhir penugasan (opsional)', 'date'], 'reference' => ['Nomor surat penugasan', 'text']],
            'record' => ['kind' => ['Jenis catatan', $this->recordKinds()], 'enrollment_id' => ['Sasaran', 'reference'], 'recorded_at' => ['Tanggal pelayanan', 'date'], 'session_id' => ['Sesi Posyandu (cari tanggal YYYY-MM-DD)', 'reference'], 'intervention_id' => ['Intervensi (opsional)', 'reference'], 'ddk_profile_id' => ['Versi DDK (cari tanggal YYYY-MM-DD)', 'reference'], ...(($this->form['kind'] ?? '') === 'RISK' ? ['measurement_record_id' => ['Pengukuran sah sumber risiko (cari tanggal)', 'reference']] : []), 'education_material_id' => ['Materi edukasi (opsional)', 'reference'], 'finance_transaction_id' => ['Bukti pengeluaran (opsional)', 'reference']],
            'intervention' => ['enrollment_id' => ['Sasaran', 'reference'], 'category' => ['Kategori', ['SPECIFIC' => 'Spesifik', 'SENSITIVE' => 'Sensitif']], 'service_code' => ['Jenis intervensi', StuntingCatalog::SERVICES], 'starts_at' => ['Mulai', 'date'], 'due_at' => ['Target selesai', 'date'], 'responsible_user_id' => ['Penanggung jawab', 'reference'], 'budget_line_id' => ['Referensi anggaran (opsional)', 'reference'], 'plan' => ['Rencana, target, dan indikator keberhasilan', 'textarea'], 'source_reference' => ['Sumber program / bukti', 'textarea']],
            'visit' => ['enrollment_id' => ['Sasaran', 'reference'], 'kind' => ['Kegiatan', ['HOME_VISIT' => 'Kunjungan rumah', 'POSYANDU' => 'Posyandu', 'COUNSELING' => 'Konseling', 'MONITORING' => 'Monitoring']], 'scheduled_at' => ['Waktu lokal pelayanan', 'datetime-local'], 'responsible_user_id' => ['Petugas penerima pengingat', 'reference'], 'notes' => ['Catatan privat', 'textarea']],
            'education' => ['village_id' => ['Desa', 'reference'], 'title' => ['Judul materi', 'text'], 'category' => ['Kategori', ['NUTRITION' => 'Gizi', 'PREGNANCY' => 'Kehamilan', 'HYGIENE' => 'Kebersihan', 'PARENTING' => 'Pengasuhan']], 'source_url' => ['Sumber rujukan', 'url'], 'content' => ['Isi materi (tanpa data pribadi)', 'textarea']],
            default => [],
        };
    }

    private function createType(): ?string
    {
        $type = match ($this->section) {
            'transfers' => 'transfer',
            'children', 'pregnancies' => 'target', 'sessions' => 'session', 'records', 'risks' => 'record', 'interventions' => 'intervention', 'visits' => 'visit', 'education' => 'education', 'assignments' => 'assignment', default => null
        };

        return $type && $this->user()->hasPermission('stunting.'.$this->formPermission($type)) ? $type : null;
    }

    private function formPermission(string $type): string
    {
        return match ($type) {
            'transfer' => 'transfer',
            'target' => 'register', 'session', 'record' => 'input', 'assignment' => 'assign', 'intervention' => 'intervene', 'visit' => 'schedule', 'education' => 'educate', default => abort(422)
        };
    }

    private function recordKinds(): array
    {
        return collect(StuntingCatalog::KINDS)->filter(fn ($label, $kind) => match ($this->user()->activeRoleCode()) {
            'pendamping_keluarga' => in_array($kind, ['RISK', 'VISIT'], true),
            'tpps_desa' => in_array($kind, ['RISK', 'VISIT', 'EVALUATION'], true),
            'bidan', 'operator_puskesmas' => true,
            default => $kind !== 'ANC',
        })->all();
    }

    private function filters(): array
    {
        return ['start' => $this->start, 'end' => $this->end, 'village_id' => $this->villageId, 'posyandu_id' => $this->posyanduId, 'hamlet_id' => $this->hamletId, 'detail' => $this->detailReport];
    }

    private function reportReferenceQuery(string $type): Builder
    {
        $scope = app(StuntingScope::class);
        $q = $type === 'posyandu' ? VillageOrganization::where('type', 'POSYANDU') : Hamlet::query();
        $q->whereIn('village_id', $scope->villages($this->user())->select('villages.id'))->when($this->villageId, fn ($q, $id) => $q->where('village_id', $id));
        if ($type === 'posyandu' && in_array($this->user()->activeRoleCode(), StuntingScope::STAFF_ROLES, true)) {
            $q->where(fn ($q) => $q->whereIn('id', $scope->assignments($this->user())->select('posyandu_id'))
                ->orWhereIn('village_id', $scope->assignments($this->user())->whereNull('posyandu_id')->select('village_id')));
        }

        return $q;
    }

    private function user(): User
    {
        return auth()->user() ?? abort(401);
    }

    private function authorizeSection(): void
    {
        abort_unless(isset(self::SECTIONS[$this->section]) && $this->user()->hasPermission('stunting.view') && $this->user()->hasPermission('stunting.'.self::SECTIONS[$this->section][1]), 403);
    }

    private function message(string $message): void
    {
        $this->notice = $message;
        $this->flash++;
    }

    private function growth($records): array
    {
        return $records->where('kind', 'MEASUREMENT')->where('status', 'VALIDATED')->filter(fn ($r) => ! $r->replacement()->exists())
            ->map(fn ($r) => ['date' => $r->recorded_at->toDateString(), 'days' => $r->payload['assessment']['age_days'], 'hfa' => $r->payload['assessment']['z_scores']['hfa'], 'weight' => $r->payload['weight_kg'], 'height' => $r->payload['height_cm']])->values()->all();
    }

    private function mapData(array $report): array
    {
        $scope = app(StuntingScope::class);
        $features = [];
        if ($this->individualMap) {
            abort_unless($this->user()->hasPermission('stunting.map_individual') && $this->user()->hasPermission('stunting.individual'), 403);
            $enrollments = $scope->apply($this->user(), StuntingEnrollment::query())->whereIn('village_id', array_column($report['rows'], 'village_id'))
                ->whereDate('starts_at', '<=', $this->end)->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $this->end))
                ->when($this->posyanduId, fn ($q, $id) => $q->where('posyandu_id', $id))->when($this->hamletId, fn ($q, $id) => $q->where('hamlet_id', $id))->with('subject')->get();
            $enrollments = $enrollments->filter(fn ($e) => $e->subject->kind === 'PREGNANCY' || $e->birth_date_snapshot->copy()->addYears(5)->gt($this->end));
            foreach ($enrollments as $e) {
                $location = FamilyCardLocation::where('family_card_id', $e->family_card_id)->where('village_id', $e->village_id)->where('is_current', true)->whereNotNull('privacy_consent_reference')->first();
                if ($location) {
                    $records = $e->records()->whereBetween('recorded_at', [$this->start, $this->end])->where('status', 'VALIDATED')->whereDoesntHave('replacement')->orderByDesc('recorded_at')->orderByDesc('id')->get();
                    $measurement = $records->firstWhere('kind', 'MEASUREMENT');
                    $risk = StuntingRecord::whereIn('enrollment_id', $enrollments->pluck('id'))
                        ->whereHas('enrollment', fn ($q) => $q->where('family_card_id', $e->family_card_id))
                        ->where('kind', 'RISK')->where('status', 'VALIDATED')->whereDoesntHave('replacement')
                        ->whereBetween('recorded_at', [$this->start, $this->end])->orderByDesc('recorded_at')->orderByDesc('id')->first();
                    $classification = $measurement?->payload['assessment']['classifications']['hfa'] ?? 'UNAVAILABLE';
                    $hasRisk = ($risk?->payload['risk_summary'] ?? '') === 'FOLLOW_UP';
                    $color = in_array($classification, ['STUNTED', 'SEVERELY_STUNTED'], true) ? '#dc2626' : ($hasRisk ? '#d97706' : ($classification === 'UNAVAILABLE' ? '#78716c' : '#059669'));
                    $features[] = ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [(float) $location->longitude, (float) $location->latitude]], 'properties' => ['label' => $e->subject->name(), 'summary' => (StuntingCatalog::CLASSES[$classification] ?? 'Belum dinilai').($hasRisk ? ' · Risiko keluarga perlu tindak lanjut' : ''), 'color' => $color]];
                }
            }
        } else {
            foreach (AdministrativeAreaGeometry::whereIn('village_id', array_column($report['rows'], 'village_id'))->where('area_level', 'VILLAGE')->where('is_current', true)->get() as $area) {
                $row = collect($report['rows'])->firstWhere('village_id', $area->village_id);
                $features[] = ['type' => 'Feature', 'geometry' => $area->geojson['geometry'] ?? $area->geojson, 'properties' => ['label' => $row['village'], 'summary' => $row['stunted'].' kasus dari '.$row['validated'].' hasil sah · '.$row['risk_families'].' keluarga berisiko', 'color' => '#059669']];
            }
        }

        return ['type' => 'FeatureCollection', 'features' => $features];
    }

    /**
     * Opsi peta stunting yang disesuaikan dengan cakupan desa operator atau wilayah kerja Puskesmas.
     *
     * @return array<string, mixed>
     */
    private function mapOptions(array $report): array
    {
        $user = $this->user();
        $scope = app(StuntingScope::class);

        $scopedVillages = $scope->villages($user)
            ->with('district.regency')
            ->when($this->villageId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('name')
            ->get();

        $villageIds = $scopedVillages->pluck('id')->all();
        $singleVillage = $scopedVillages->count() === 1 ? $scopedVillages->first() : null;
        $districtNames = $scopedVillages->pluck('district.name')->filter()->unique()->values();
        $singleDistrictName = $districtNames->count() === 1 ? (string) $districtNames->first() : null;

        $baseOptions = MapConfiguration::options($user, $singleVillage ?? $scopedVillages->first());

        $presets = [];
        $scopeSummary = 'Seluruh Wilayah Cakupan';
        $searchPlaceholder = 'Cari alamat, dusun, jalan...';

        if ($singleVillage) {
            $scopeSummary = 'Desa '.$singleVillage->name.($singleVillage->district ? ' · Kec. '.$singleVillage->district->name : '');
            $searchPlaceholder = "Cari alamat, dusun, Posyandu di Desa {$singleVillage->name}...";

            $presets[] = [
                'name' => 'Desa '.$singleVillage->name,
                'latitude' => (float) $baseOptions['defaultLatitude'],
                'longitude' => (float) $baseOptions['defaultLongitude'],
                'zoom' => 15,
            ];

            // Tambahkan fokus cepat Dusun yang memiliki geometri di desa ini
            $hamletGeos = AdministrativeAreaGeometry::query()
                ->with('hamlet:id,name')
                ->where('village_id', $singleVillage->id)
                ->where('area_level', 'HAMLET')
                ->where('is_current', true)
                ->whereNotNull('center_latitude')
                ->whereNotNull('center_longitude')
                ->limit(4)
                ->get();

            foreach ($hamletGeos as $geo) {
                $label = $geo->hamlet?->name ?: $geo->area_name;
                if ($label) {
                    $presets[] = [
                        'name' => $label,
                        'latitude' => (float) $geo->center_latitude,
                        'longitude' => (float) $geo->center_longitude,
                        'zoom' => 16,
                    ];
                }
            }

            // Tambahkan fokus cepat Faskes/Posyandu di desa ini
            $facilities = HealthFacility::query()
                ->where('village_id', $singleVillage->id)
                ->where('is_active', true)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderByRaw("CASE WHEN facility_type = 'PUSKESMAS' THEN 0 WHEN facility_type = 'POSYANDU' THEN 1 ELSE 2 END")
                ->limit(max(0, 6 - count($presets)))
                ->get(['name', 'latitude', 'longitude']);

            foreach ($facilities as $fac) {
                $presets[] = [
                    'name' => $fac->name,
                    'latitude' => (float) $fac->latitude,
                    'longitude' => (float) $fac->longitude,
                    'zoom' => 16,
                ];
            }
        } elseif ($scopedVillages->isNotEmpty() && ($singleDistrictName !== null || $user->activeRoleCode() === 'operator_puskesmas')) {
            $scopeSummary = $user->activeRoleCode() === 'operator_puskesmas'
                ? 'Wilayah Kerja Puskesmas'.($singleDistrictName ? " Kec. {$singleDistrictName}" : '')." ({$scopedVillages->count()} desa)"
                : "Kecamatan {$singleDistrictName} ({$scopedVillages->count()} desa)";
            $searchPlaceholder = $singleDistrictName
                ? "Cari alamat, desa, Posyandu di Kec. {$singleDistrictName}..."
                : 'Cari alamat, desa, atau Posyandu dalam wilayah kerja...';

            // Fokus utama Puskesmas jika sudah dititik di peta
            $puskesmas = HealthFacility::query()
                ->whereIn('village_id', $villageIds)
                ->where('facility_type', 'PUSKESMAS')
                ->where('is_active', true)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->first(['name', 'latitude', 'longitude']);

            if ($puskesmas) {
                $baseOptions['defaultLatitude'] = (float) $puskesmas->latitude;
                $baseOptions['defaultLongitude'] = (float) $puskesmas->longitude;
                $baseOptions['defaultZoom'] = 13;
                $presets[] = [
                    'name' => $puskesmas->name,
                    'latitude' => (float) $puskesmas->latitude,
                    'longitude' => (float) $puskesmas->longitude,
                    'zoom' => 15,
                ];
            }

            $priorityVillageIds = collect($report['rows'] ?? [])
                ->sortByDesc(fn (array $row): int => ((int) ($row['stunted'] ?? 0) * 100) + (int) ($row['children'] ?? 0))
                ->pluck('village_id')
                ->values()
                ->all();

            $orderedVillages = $scopedVillages
                ->sortBy(function ($v) use ($priorityVillageIds): array {
                    $idx = array_search($v->id, $priorityVillageIds, true);

                    return [$idx === false ? 9999 : $idx, $v->name];
                })
                ->take(6);

            foreach ($orderedVillages as $v) {
                $vOpt = MapConfiguration::options($user, $v);
                $presets[] = [
                    'name' => 'Desa '.$v->name,
                    'latitude' => (float) $vOpt['defaultLatitude'],
                    'longitude' => (float) $vOpt['defaultLongitude'],
                    'zoom' => 15,
                ];
            }
        } else {
            $presets = $baseOptions['presets'] ?? MapConfiguration::presets();
            $scopeSummary = $scopedVillages->count().' desa dalam cakupan';
            $searchPlaceholder = 'Cari alamat, desa, dusun di Mamuju Tengah...';
        }

        return [
            'tileUrl' => $baseOptions['tileUrl'],
            'attribution' => $baseOptions['attribution'],
            'defaultLatitude' => (float) $baseOptions['defaultLatitude'],
            'defaultLongitude' => (float) $baseOptions['defaultLongitude'],
            'defaultZoom' => (int) $baseOptions['defaultZoom'],
            'defaultAddress' => $baseOptions['defaultAddress'],
            'searchPlaceholder' => $searchPlaceholder,
            'scopeSummary' => $scopeSummary,
            'presets' => $presets,
        ];
    }
}
