<?php

namespace App\Livewire;

use App\Actions\RecordUserActivity;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageOrganization;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class VillageOrganizations extends Component
{
    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $search = '';

    public int $page = 1;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public array $memberForm = [];

    public string $memberSearch = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('lembaga_desa.view'), 403);
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, AdministrationScope $scope): void
    {
        $this->villageId = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id)->id;
        $this->page = 1;
        $this->detailUid = null;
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
        $this->page++;
    }

    public function showDetail(string $uid): void
    {
        $this->query()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->memberForm = [
            'source_type' => 'RESIDENT',
            'resident_id' => '',
            'official_name' => '',
            'position_name' => 'Anggota',
            'decision_number' => '',
            'started_at' => today()->toDateString(),
        ];
        $this->memberSearch = '';
        $this->resetValidation();
    }

    public function selectMemberResident(int $id): void
    {
        $resident = Resident::query()
            ->where('village_id', (int) $this->villageId)
            ->where('life_status', 'ALIVE')
            ->findOrFail($id);
        $this->memberForm['resident_id'] = $resident->id;
        $this->memberForm['official_name'] = $resident->full_name;
        $this->memberSearch = $resident->full_name;
    }

    public function addMember(RecordUserActivity $activity): void
    {
        abort_unless($this->user()->hasPermission('lembaga_desa.manage') && app(AdministrationScope::class)->allowsVillage($this->user(), (int) $this->villageId), 403);
        $org = $this->query()->where('uid', (string) $this->detailUid)->firstOrFail();

        $rules = [
            'memberForm.source_type' => ['required', 'in:RESIDENT,MANUAL'],
            'memberForm.position_name' => ['required', 'string', 'max:120'],
            'memberForm.decision_number' => ['nullable', 'string', 'max:120'],
            'memberForm.started_at' => ['required', 'date'],
        ];
        if (($this->memberForm['source_type'] ?? 'RESIDENT') === 'RESIDENT') {
            $rules['memberForm.resident_id'] = ['required', 'integer', 'exists:residents,id'];
        } else {
            $rules['memberForm.official_name'] = ['required', 'string', 'max:255'];
        }

        $data = $this->validate($rules, [
            'memberForm.resident_id.required' => 'Pilih penduduk desa terlebih dahulu.',
            'memberForm.official_name.required' => 'Nama anggota wajib diisi.',
            'memberForm.position_name.required' => 'Jabatan/peran di lembaga wajib diisi.',
        ])['memberForm'];

        $resident = ($data['source_type'] === 'RESIDENT')
            ? Resident::query()->where('village_id', (int) $this->villageId)->findOrFail((int) $data['resident_id'])
            : null;

        $positionId = Position::query()->where('is_active', true)->orderByDesc('sort_order')->value('id');
        abort_unless($positionId, 422, 'Referensi jabatan belum tersedia.');

        $assignment = VillageOfficialAssignment::query()->create([
            'village_id' => $org->village_id,
            'village_organization_id' => $org->id,
            'position_id' => $positionId,
            'resident_id' => $resident?->id,
            'source_type' => $data['source_type'],
            'official_name' => $resident ? $resident->full_name : trim((string) $data['official_name']),
            'position_name' => trim((string) $data['position_name']),
            'appointment_type' => 'DEFINITIVE',
            'appointment_decision_number' => trim((string) ($data['decision_number'] ?? '')) ?: 'SK-'.$org->type.'/'.now()->year,
            'appointment_decision_date' => $data['started_at'],
            'started_at' => $data['started_at'],
            'status' => 'ACTIVE',
            'created_by' => $this->user()->id,
            'updated_by' => $this->user()->id,
        ]);

        $activity->handle($this->user(), 'VILLAGE_ORGANIZATION_MEMBER_ADDED', 'Anggota lembaga desa ditambahkan.', $org, null, $assignment->only(['official_name', 'position_name']), (int) $this->villageId);

        $this->memberForm = [
            'source_type' => 'RESIDENT',
            'resident_id' => '',
            'official_name' => '',
            'position_name' => 'Anggota',
            'decision_number' => '',
            'started_at' => today()->toDateString(),
        ];
        $this->memberSearch = '';
        $this->notice = 'Anggota lembaga berhasil ditambahkan.';
    }

    public function removeMember(string $assignmentUid, RecordUserActivity $activity): void
    {
        abort_unless($this->user()->hasPermission('lembaga_desa.manage') && app(AdministrationScope::class)->allowsVillage($this->user(), (int) $this->villageId), 403);
        $org = $this->query()->where('uid', (string) $this->detailUid)->firstOrFail();
        $member = $org->assignments()->where('uid', $assignmentUid)->firstOrFail();
        $member->update([
            'status' => 'ENDED',
            'ended_at' => today(),
            'updated_by' => $this->user()->id,
        ]);
        $activity->handle($this->user(), 'VILLAGE_ORGANIZATION_MEMBER_REMOVED', 'Anggota lembaga desa dinonaktifkan.', $org, null, $member->only(['official_name', 'position_name']), (int) $this->villageId);
        $this->notice = 'Anggota lembaga berhasil dinonaktifkan.';
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('lembaga_desa.manage') && $this->villageId, 403);
        $this->editingUid = null;
        $this->form = ['type' => 'LPM', 'name' => '', 'legal_basis_number' => '', 'established_at' => '', 'notes' => '', 'is_active' => true];
        $this->formOpen = true;
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('lembaga_desa.manage'), 403);
        $o = $this->query()->where('uid', $uid)->firstOrFail();
        $this->editingUid = $uid;
        $this->form = ['type' => $o->type, 'name' => $o->name, 'legal_basis_number' => $o->legal_basis_number ?? '', 'established_at' => $o->established_at?->format('Y-m-d') ?? '', 'notes' => $o->notes ?? '', 'is_active' => $o->is_active];
        $this->formOpen = true;
    }

    public function save(RecordUserActivity $activity): void
    {
        abort_unless($this->user()->hasPermission('lembaga_desa.manage') && app(AdministrationScope::class)->allowsVillage($this->user(), (int) $this->villageId), 403);
        $data = $this->validate(['form.type' => ['required', 'in:'.implode(',', array_keys(VillageOrganization::TYPES))], 'form.name' => ['required', 'string', 'max:255'], 'form.legal_basis_number' => ['nullable', 'string', 'max:255'], 'form.established_at' => ['nullable', 'date'], 'form.notes' => ['nullable', 'string', 'max:2000'], 'form.is_active' => ['boolean']])['form'];
        $o = $this->editingUid ? $this->query()->where('uid', $this->editingUid)->firstOrFail() : new VillageOrganization(['village_id' => $this->villageId]);
        $before = $o->exists ? $o->toArray() : null;
        $o->fill($data)->save();
        $activity->handle($this->user(), $before ? 'VILLAGE_ORGANIZATION_UPDATED' : 'VILLAGE_ORGANIZATION_CREATED', $before ? 'Data lembaga/unit desa diperbarui.' : 'Data lembaga/unit desa ditambahkan.', $o, $before, $o->fresh()->toArray(), (int) $this->villageId);
        $this->formOpen = false;
        $this->notice = 'Data lembaga/unit desa berhasil disimpan.';
    }

    public function toggleStatus(string $uid, RecordUserActivity $activity): void
    {
        abort_unless($this->user()->hasPermission('lembaga_desa.manage'), 403);
        $o = $this->query()->where('uid', $uid)->firstOrFail();
        $before = $o->toArray();
        $o->update(['is_active' => ! $o->is_active]);
        $activity->handle($this->user(), 'VILLAGE_ORGANIZATION_STATUS_CHANGED', 'Status lembaga/unit desa diubah.', $o, $before, $o->fresh()->toArray(), (int) $this->villageId);
    }

    public function render(AdministrationScope $scope): View
    {
        $query = $this->query()
            ->withCount(['assignments as active_members_count' => fn (Builder $q) => $q->where('status', 'ACTIVE')])
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('name', 'like', '%'.trim($this->search).'%')
                ->orWhere('legal_basis_number', 'like', '%'.trim($this->search).'%')))
            ->orderBy('type')->orderBy('name');
        $total = $this->villageId ? (clone $query)->count() : 0;
        $lastPage = max(1, (int) ceil($total / 10));
        $this->page = min(max(1, $this->page), $lastPage);
        $rows = $this->villageId ? $query->offset(($this->page - 1) * 10)->limit(10)->get() : collect();

        $memberOptions = [];
        if ($this->detailUid && $this->villageId && mb_strlen(trim($this->memberSearch)) >= 2) {
            $term = '%'.trim($this->memberSearch).'%';
            $memberOptions = Resident::query()
                ->where('village_id', $this->villageId)
                ->where('life_status', 'ALIVE')
                ->where(fn (Builder $q) => $q->where('full_name', 'like', $term)->orWhere('nik_last4', 'like', $term))
                ->orderBy('full_name')
                ->limit(15)
                ->get(['id', 'full_name', 'nik_last4'])
                ->map(fn (Resident $r) => ['value' => $r->id, 'label' => $r->full_name, 'description' => $r->nik_last4 ? 'NIK ••••'.$r->nik_last4 : 'Penduduk desa'])
                ->all();
        }

        return view('livewire.village-organizations', [
            'table' => ['rows' => $rows, 'total' => $total, 'page' => $this->page, 'lastPage' => $lastPage, 'from' => $total ? (($this->page - 1) * 10) + 1 : 0, 'to' => min($this->page * 10, $total)],
            'detail' => $this->detailUid ? $this->query()->with(['assignments' => fn ($q) => $q->where('status', 'ACTIVE')->orderBy('id')])->where('uid', $this->detailUid)->firstOrFail() : null,
            'memberOptions' => $memberOptions,
            'types' => VillageOrganization::TYPES,
            'canManage' => $this->user()->hasPermission('lembaga_desa.manage'),
            'requiresVillageSelection' => $this->user()->scope_type !== 'village',
            'villageOptions' => $scope->apply($this->user(), Village::query(), 'villages.id')->orderBy('name')->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => $v->code])->all(),
        ]);
    }

    private function query(): Builder
    {
        return VillageOrganization::query()->where('village_id', $this->villageId ?? 0);
    }

    private function user(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User, 401);

        return $u;
    }
}
