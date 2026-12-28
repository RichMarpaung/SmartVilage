<?php

namespace App\Livewire;

use App\Actions\AttachComplaintFile;
use App\Actions\ConfigureComplaintRouting;
use App\Actions\ManageComplaint;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintRoutingRule;
use App\Models\Resident;
use App\Models\User;
use App\Support\ComplaintScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class ComplaintWorkspace extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $section = 'complaint_list';

    #[Locked]
    public ?int $villageId = null;

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    public string $search = '';

    public string $statusFilter = '';

    public string $urgencyFilter = '';

    public string $assignmentFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public bool $actionOpen = false;

    public string $actionType = '';

    public array $form = [];

    public array $actionForm = [];

    public string $residentSearch = '';

    public string $assigneeSearch = '';

    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public $attachment = null;

    public ?string $notice = null;

    public int $flash = 0;

    public function mount(string $section = 'complaint_list'): void
    {
        if ($section === 'complaints') {
            $section = 'complaint_list';
        }
        if ($section === 'citizen_complaints') {
            $section = 'citizen_complaints_mine';
        }
        $user = $this->user();
        abort_unless($user->hasPermission('pengaduan.view'), 403);
        abort_unless(in_array($section, $this->sections(), true), 404);
        if ($section === 'complaint_reports') {
            abort_unless($user->hasPermission('pengaduan.export'), 403);
        }
        $this->section = $section;
        $this->notice = session()->pull('complaint_notice');
        if ($user->scope_type === 'village') {
            $this->villageId = (int) $user->scope_id;
        }
        if ($user->isCitizen()) {
            abort_unless($user->resident?->village_id, 403, 'Akun belum terhubung ke Data Penduduk desa.');
            $this->villageId = (int) $user->resident->village_id;
        }
        if ($section === 'citizen_complaints_new') {
            $this->openCreate();
        }
    }

    public function selectVillage(int $id, ComplaintScope $scope): void
    {
        abort_if($this->user()->isCitizen(), 403);
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->selectedVillageLabel = $village->name;
        if ($this->formOpen && ! $this->editingUid) {
            $this->form['village_id'] = $village->id;
            $this->form['complaint_category_id'] = '';
            $this->form['reporter_resident_id'] = null;
            $this->residentSearch = '';
        }
        $this->page = 1;
    }

    public function updatedVillageSearch(): void
    {
        if ($this->villageSearch === $this->selectedVillageLabel) {
            return;
        }

        $this->villageId = null;
        $this->selectedVillageLabel = '';
        if ($this->formOpen && ! $this->editingUid) {
            $this->form['village_id'] = null;
            $this->form['complaint_category_id'] = '';
            $this->form['reporter_resident_id'] = null;
            $this->residentSearch = '';
        }
        $this->page = 1;
    }

    public function updatedAssignmentFilter(): void
    {
        $this->page = 1;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedUrgencyFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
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

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission($this->user()->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'), 403);
        $this->resetValidation();
        $this->editingUid = null;
        $this->detailUid = null;
        $this->residentSearch = '';
        $this->attachment = null;
        $this->form = [
            'village_id' => $this->villageId, 'reporter_user_id' => $this->user()->isCitizen() ? $this->user()->id : null,
            'reporter_resident_id' => $this->user()->isCitizen() ? $this->user()->resident_id : null,
            'submission_channel' => $this->user()->isCitizen() ? 'PORTAL' : 'COUNTER', 'type' => 'COMPLAINT', 'urgency' => 'NORMAL',
            'complaint_category_id' => '', 'confidentiality' => 'NORMAL',
            'title' => '', 'description' => '', 'hamlet_id' => '', 'neighborhood_unit_id' => '',
            'location_text' => '', 'latitude' => '', 'longitude' => '',
        ];
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->attachment = null;
        $this->resetValidation();
        $this->leaveCreatePage();
    }

    public function updatedFormComplaintCategoryId(): void
    {
        $category = ComplaintCategory::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('village_id')->orWhere('village_id', $this->villageId))
            ->find($this->form['complaint_category_id'] ?? null);
        $this->form['urgency'] = $category?->default_priority === 'URGENT' ? 'EMERGENCY' : 'NORMAL';
    }

    public function openEdit(string $uid): void
    {
        $record = $this->record($uid);
        abort_unless(in_array($record->status, ['DRAFT', 'REVISION_REQUIRED'], true), 409);
        abort_unless($this->user()->hasPermission($this->user()->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'), 403);
        $this->editingUid = $uid;
        $this->form = $record->only(['village_id', 'reporter_user_id', 'reporter_resident_id', 'submission_channel', 'type', 'urgency', 'complaint_category_id', 'confidentiality', 'title', 'description', 'hamlet_id', 'neighborhood_unit_id', 'location_text', 'latitude', 'longitude']);
        $this->residentSearch = $record->reporterResident?->full_name ?? '';
        $this->formOpen = true;
    }

    public function selectResident(int $id): void
    {
        abort_if($this->user()->isCitizen(), 403);
        $resident = Resident::query()->where('village_id', $this->villageId)->where('life_status', 'ALIVE')->findOrFail($id);
        $this->form['reporter_resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
    }

    public function toggleConfidentiality(): void
    {
        $current = $this->form['confidentiality'] ?? 'NORMAL';
        $this->form['confidentiality'] = $current === 'CONFIDENTIAL' ? 'NORMAL' : 'CONFIDENTIAL';
    }

    public function formatSlaDays(int|float|null $minutes): string
    {
        if (! $minutes || $minutes <= 0) {
            return '0 hari';
        }

        if ($minutes < 60) {
            return $minutes.' menit';
        }

        return ((int) ceil($minutes / 1440)).' hari';
    }

    public function save(ManageComplaint $action, AttachComplaintFile $files): void
    {
        $record = $action->saveDraft($this->user(), $this->form + ['village_id' => $this->villageId], $this->editingUid ? $this->record($this->editingUid) : null);
        if ($this->attachment) {
            $files->handle($this->user(), $record, $this->attachment);
        }
        $this->formOpen = false;
        $this->success('Draf pengaduan berhasil disimpan.');
        $this->leaveCreatePage();
    }

    public function submit(string $uid, ManageComplaint $action): void
    {
        $record = $action->submit($this->user(), $this->record($uid));
        $this->success($record->urgency === 'EMERGENCY' ? 'Pengaduan darurat berhasil diajukan dan langsung diteruskan ke seluruh penerima kategori.' : 'Pengaduan berhasil diajukan untuk verifikasi.');
        $this->leaveCreatePage();
    }

    private function leaveCreatePage(): void
    {
        if ($this->user()->isCitizen() && $this->section === 'citizen_complaints_new') {
            session()->flash('complaint_notice', $this->notice);
            $this->redirectRoute('dashboard', ['page' => 'citizen_complaints_mine'], navigate: true);
        }
    }

    public function showDetail(string $uid): void
    {
        $this->detailUid = $this->record($uid)->uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function openAction(string $uid, string $type): void
    {
        $record = $this->record($uid);
        abort_unless(in_array($type, ['verify', 'revision', 'reject', 'assign', 'follow_up', 'resolve', 'close', 'reopen', 'cancel', 'rate'], true), 404);
        $this->detailUid = $uid;
        $this->actionType = $type;
        $this->attachment = null;
        $this->actionForm = match ($type) {
            'assign' => ['to_user_id' => '', 'instruction' => '', 'due_at' => now()->addDays(5)->format('Y-m-d\TH:i')],
            'follow_up' => ['action_type' => 'FIELD_CHECK', 'public_summary' => '', 'internal_notes' => '', 'result_status' => 'IN_PROGRESS'],
            'rate' => ['rating' => 5, 'review' => '', 'improvement_suggestion' => ''],
            default => ['notes' => ''],
        };
        if (in_array($type, ['follow_up', 'resolve'], true)) {
            $assignments = $record->assignments()->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->get();
            $selected = $assignments->firstWhere('to_user_id', $this->user()->id)
                ?: ($this->user()->hasPermission('pengaduan.assign') ? $assignments->first() : null);
            $this->actionForm['complaint_assignment_id'] = $selected?->id;
        }
        $this->actionOpen = true;
    }

    public function selectAssignee(int $id): void
    {
        $user = User::query()->where('is_active', true)->findOrFail($id);
        $targetVillageId = $this->detailUid ? $this->record($this->detailUid)->village_id : $this->villageId;
        abort_unless($targetVillageId && app(ConfigureComplaintRouting::class)->eligible($user, $targetVillageId), 422);
        if ($this->user()->hasActiveRole('operator_dinas')) {
            abort_unless($this->user()->institution_id && (int) $user->institution_id === (int) $this->user()->institution_id, 403);
        }
        $this->actionForm['to_user_id'] = $user->id;
        $this->assigneeSearch = $user->name;
    }

    public function executeAction(ManageComplaint $action, AttachComplaintFile $files): void
    {
        $record = $this->record((string) $this->detailUid);
        if ($this->attachment && in_array($this->actionType, ['follow_up', 'resolve'], true)) {
            $files->handle($this->user(), $record, $this->attachment, $this->actionType === 'resolve' ? 'RESOLUTION' : 'FIELD_AFTER');
        }
        match ($this->actionType) {
            'verify' => $action->review($this->user(), $record, 'VERIFIED', $this->actionForm['notes'] ?? null),
            'revision' => $action->review($this->user(), $record, 'REVISION_REQUIRED', $this->actionForm['notes'] ?? null),
            'reject' => $action->review($this->user(), $record, 'REJECTED', $this->actionForm['notes'] ?? null),
            'assign' => $action->assign($this->user(), $record, (int) ($this->actionForm['to_user_id'] ?? 0), (string) ($this->actionForm['instruction'] ?? ''), $this->actionForm['due_at'] ?? null),
            'follow_up' => $action->followUp($this->user(), $record, $this->actionForm),
            'resolve' => $action->resolve($this->user(), $record, (string) ($this->actionForm['notes'] ?? ''), isset($this->actionForm['complaint_assignment_id']) ? (int) $this->actionForm['complaint_assignment_id'] : null),
            'close' => $action->close($this->user(), $record),
            'reopen' => $action->reopen($this->user(), $record, (string) ($this->actionForm['notes'] ?? '')),
            'cancel' => $action->cancel($this->user(), $record, (string) ($this->actionForm['notes'] ?? '')),
            'rate' => $action->rate($this->user(), $record, $this->actionForm),
            default => abort(404),
        };
        $this->actionOpen = false;
        $this->detailUid = null;
        $this->success('Tindakan pengaduan berhasil disimpan.');
    }

    public function render(ComplaintScope $scope): View
    {
        abort_unless($this->user()->hasPermission('pengaduan.view'), 403);
        abort_unless(in_array($this->section, $this->sections(), true), 404);
        $table = $this->table();
        $detail = $this->detailUid ? $this->record($this->detailUid)->load(['category', 'reporterResident', 'currentAssignment.assignee', 'currentAssignment.division', 'assignments.assignee', 'assignments.institution', 'assignments.division', 'events', 'followUps', 'attachments', 'rating']) : null;

        $routing = $this->formOpen ? ComplaintRoutingRule::query()->with(['recipients.user', 'recipients.institution'])
            ->where('village_id', $this->villageId)->where('complaint_category_id', $this->form['complaint_category_id'] ?? null)
            ->where('urgency', $this->form['urgency'] ?? 'NORMAL')->where('is_active', true)->first() : null;

        $actor = $this->user();
        $canActOnAssignment = $detail && $detail->assignments->contains(function ($assignment) use ($actor): bool {
            if (! in_array($assignment->status, ['PENDING', 'READ', 'IN_PROGRESS'], true)) {
                return false;
            }
            if ((int) $assignment->to_user_id === (int) $actor->id) {
                return true;
            }
            if ($actor->hasActiveRole('operator_dinas')) {
                return $actor->institution_id && (int) $assignment->institution_id === (int) $actor->institution_id;
            }

            return $actor->hasPermission('pengaduan.assign');
        });

        return view('livewire.complaint-workspace', [
            'routing' => $routing,
            'canActOnAssignment' => $canActOnAssignment,
            'canManageDrafts' => $actor->hasPermission($actor->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'),
            ...$table, 'detail' => $detail,
            'categories' => ComplaintCategory::query()
                ->where('is_active', true)
                ->where(fn (Builder $q) => $q->whereNull('village_id')->orWhere('village_id', $this->villageId))
                ->orderByRaw("CASE WHEN LOWER(name) = 'lainnya' OR LOWER(code) IN ('other', 'lainnya') THEN 1 ELSE 0 END")
                ->orderBy('name')
                ->get(),
            'villageOptions' => $this->villageOptions($scope),
            'residentOptions' => $this->residentOptions(), 'assigneeOptions' => $this->assigneeOptions(),
            'sectionTitle' => $this->sectionTitle(),
            'sectionDescription' => $this->sectionDescription(),
            'stats' => $this->stats(),
            'charts' => (! $this->user()->isCitizen()) ? $this->charts() : null,
        ]);
    }

    private function sectionTitle(): string
    {
        if ($this->user()->isCitizen()) {
            return 'Pengaduan Saya';
        }

        return 'Pengaduan Masyarakat';
    }

    private function sectionDescription(): string
    {
        if ($this->user()->isCitizen()) {
            return 'Pantau status penanganan aspirasi dan pengaduan yang Anda sampaikan kepada pemerintah desa.';
        }

        return 'Kelola tiket, verifikasi pengaduan, disposisi tugas, pantau batas SLA, dan ekspor laporan dari satu tempat.';
    }

    private function table(): array
    {
        $query = app(ComplaintScope::class)->apply($this->user(), Complaint::query())->with(['category', 'reporterResident', 'currentAssignment.assignee', 'currentAssignment.institution', 'currentAssignment.division', 'assignments']);
        if ($this->villageId) {
            $query->where('village_id', $this->villageId);
        }
        $query->when($this->urgencyFilter, fn (Builder $q) => $q->where('urgency', $this->urgencyFilter));
        $query->when($this->statusFilter, fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when($this->search, fn (Builder $q) => $q->where(fn (Builder $search) => $search->where('ticket_number', 'like', '%'.$this->search.'%')->orWhere('title', 'like', '%'.$this->search.'%')));
        if ($this->assignmentFilter === 'mine') {
            $query->whereHas('assignments', fn (Builder $q) => $q->where('to_user_id', $this->user()->id)->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS']));
        }
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / 10));
        $this->page = min($this->page, $lastPage);

        return [
            'rows' => $query->latest('updated_at')->forPage($this->page, 10)->get(), 'total' => $total,
            'page' => $this->page, 'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * 10) + 1 : 0, 'to' => min($this->page * 10, $total),
        ];
    }

    private function stats(): array
    {
        $query = app(ComplaintScope::class)->apply($this->user(), Complaint::query())->when($this->villageId, fn (Builder $q) => $q->where('village_id', $this->villageId));

        return [
            'total' => (clone $query)->whereNotIn('status', ['DRAFT', 'CANCELLED'])->count(),
            'waiting' => (clone $query)->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED'])->count(),
            'progress' => (clone $query)->whereIn('status', ['IN_PROGRESS', 'REOPENED'])->count(),
            'resolved' => (clone $query)->whereIn('status', ['RESOLVED', 'CLOSED'])->count(),
        ];
    }

    private function charts(): array
    {
        $query = app(ComplaintScope::class)->apply($this->user(), Complaint::query())
            ->when($this->villageId, fn (Builder $q) => $q->where('village_id', $this->villageId))
            ->whereNotIn('status', ['DRAFT', 'CANCELLED']);

        $start = now()->startOfMonth()->subMonths(5);
        $months = [];
        for ($index = 0; $index < 6; $index++) {
            $month = $start->copy()->addMonths($index);
            $months[] = [
                'label' => $month->translatedFormat('M Y'),
                'count' => (clone $query)->where('submitted_at', '>=', $month)
                    ->where('submitted_at', '<', $month->copy()->addMonth())->count(),
            ];
        }

        $counts = (clone $query)->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        return [
            'months' => $months,
            'maxMonth' => max(1, ...array_column($months, 'count')),
            'statuses' => [
                ['label' => 'Menunggu proses', 'count' => (int) ($counts['SUBMITTED'] ?? 0) + (int) ($counts['VERIFIED'] ?? 0) + (int) ($counts['ASSIGNED'] ?? 0), 'color' => 'bg-amber-400'],
                ['label' => 'Dalam tindak lanjut', 'count' => (int) ($counts['IN_PROGRESS'] ?? 0) + (int) ($counts['REOPENED'] ?? 0), 'color' => 'bg-sky-500'],
                ['label' => 'Selesai', 'count' => (int) ($counts['RESOLVED'] ?? 0) + (int) ($counts['CLOSED'] ?? 0), 'color' => 'bg-emerald-500'],
                ['label' => 'Perlu perbaikan / ditolak', 'count' => (int) ($counts['REVISION_REQUIRED'] ?? 0) + (int) ($counts['REJECTED'] ?? 0), 'color' => 'bg-rose-400'],
            ],
            'total' => (int) $counts->sum(),
        ];
    }

    private function record(string $uid): Complaint
    {
        return app(ComplaintScope::class)->apply($this->user(), Complaint::query())->where('uid', $uid)->firstOrFail();
    }

    private function residentOptions()
    {
        if ($this->user()->isCitizen() || ! $this->villageId || mb_strlen($this->residentSearch) < 2) {
            return collect();
        }

        return Resident::query()->where('village_id', $this->villageId)->where('life_status', 'ALIVE')->where('full_name', 'like', '%'.$this->residentSearch.'%')->limit(10)->get()
            ->map(fn (Resident $resident) => ['value' => $resident->id, 'label' => $resident->full_name, 'description' => $resident->nik]);
    }

    private function assigneeOptions()
    {
        $targetVillageId = $this->detailUid ? $this->record($this->detailUid)->village_id : $this->villageId;
        $actor = $this->user();
        $isAgencyOperator = $actor->hasActiveRole('operator_dinas');
        $term = trim($this->assigneeSearch);

        if (! $targetVillageId || (! $isAgencyOperator && mb_strlen($term) < 2)) {
            return collect();
        }

        if ($isAgencyOperator && ! $actor->institution_id) {
            return collect();
        }

        return User::query()
            ->with(['institution', 'division', 'roles'])
            ->where('is_active', true)
            ->when($isAgencyOperator, fn (Builder $q) => $q->where('institution_id', $actor->institution_id)->whereKeyNot($actor->id))
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->where('name', 'like', '%'.$term.'%')
                ->orWhereHas('division', fn (Builder $d) => $d->where('name', 'like', '%'.$term.'%'))))
            ->whereHas('roles.permissions', fn (Builder $q) => $q->where('code', 'pengaduan.follow_up'))
            ->limit(50)
            ->get()
            ->filter(fn (User $user) => app(ConfigureComplaintRouting::class)->eligible($user, $targetVillageId))
            ->take(20)
            ->map(fn (User $user) => [
                'value' => $user->id,
                'label' => $user->division ? $user->division->name.' · '.$user->name : $user->name,
                'description' => $user->institution?->name ?? $user->roles->pluck('name')->join(', '),
            ])
            ->values();
    }

    private function villageOptions(ComplaintScope $scope): array
    {
        $term = trim($this->villageSearch);
        if ($this->user()->isCitizen() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->villages($this->user())
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code'])
            ->map(fn ($village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => $village->code,
            ])
            ->all();
    }

    private function sections(): array
    {
        return ['complaint_dashboard', 'complaint_list', 'complaint_reports', 'complaints', 'citizen_complaints', 'citizen_complaints_new', 'citizen_complaints_mine'];
    }

    private function success(string $message): void
    {
        $this->notice = $message;
        $this->flash++;
    }

    private function user(): User
    {
        return auth()->user();
    }
}
