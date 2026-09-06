<?php

namespace App\Livewire;

use App\Actions\ManageVillageHeadDecision;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageHeadDecision;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class VillageHeadDecisions extends Component
{
    use InteractsWithAdministrationVillage;

    public string $search = '';

    public int $page = 1;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    public ?int $registerVillageId = null;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('keputusan_kepala_desa.view'), 403);

        if ($this->user()->scope_type === 'village') {
            $village = Village::query()->find($this->user()->scope_id);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRegisterVillageSearch(): void
    {
        if ($this->registerVillageSearch === $this->selectedRegisterVillageLabel) {
            return;
        }

        $this->registerVillageId = null;
        $this->selectedRegisterVillageLabel = '';
        $this->detailUid = null;
        $this->resetPage();
    }

    public function selectRegisterVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->registerVillageId = $village->id;
        $this->registerVillageSearch = $village->name;
        $this->selectedRegisterVillageLabel = $village->name;
        $this->detailUid = null;
        $this->resetPage();
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->decisionQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('keputusan_kepala_desa.manage'), 403);
        $this->form = $this->emptyForm();
        $this->initializeAdministrationVillage();
        $this->editingUid = null;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('keputusan_kepala_desa.manage'), 403);
        $decision = $this->scopedDecisions()->where('uid', $uid)->firstOrFail();
        $this->editingUid = $decision->uid;
        $this->form = [
            'village_id' => $decision->village_id,
            'decision_number' => $decision->decision_number,
            'decision_at' => $decision->decision_at->format('Y-m-d'),
            'title' => $decision->title,
            'summary' => $decision->summary,
            'reported_number' => $decision->reported_number ?? '',
            'reported_at' => $decision->reported_at?->format('Y-m-d') ?? '',
            'notes' => $decision->notes ?? '',
        ];
        $this->initializeAdministrationVillage((int) $decision->village_id);
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageHeadDecision $manager): void
    {
        abort_unless($this->user()->hasPermission('keputusan_kepala_desa.manage'), 403);
        $this->enforceAdministrationVillageScope();
        $payload = $this->validatedForm();
        $decision = $this->editingUid
            ? $manager->update($this->user(), $this->scopedDecisions()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $manager->create($this->user(), $payload);

        $wasEditing = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->detailUid = $decision->uid;
        $this->registerVillageId = (int) $decision->village_id;
        $this->registerVillageSearch = $decision->village?->name ?? $this->registerVillageSearch;
        $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        $this->notice = $wasEditing
            ? 'Catatan Buku Keputusan Kepala Desa berhasil diperbarui.'
            : 'Catatan Buku Keputusan Kepala Desa berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedDecisions()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function render(AdministrationScope $scope): View
    {
        return view('livewire.village-head-decisions', [
            'table' => $this->tableData($this->decisionQuery()),
            'detail' => $this->detailUid
                ? $this->scopedDecisions()->with(['creator', 'updater'])->where('uid', $this->detailUid)->firstOrFail()
                : null,
            'canManage' => $this->user()->hasPermission('keputusan_kepala_desa.manage'),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'registerVillageOptions' => $this->registerVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'printVillageId' => $this->registerVillageId,
        ]);
    }

    private function decisionQuery(): Builder
    {
        return $this->scopedDecisions()
            ->with(['village', 'creator', 'updater'])
            ->when($this->registerVillageId, fn (Builder $query) => $query->where('village_id', $this->registerVillageId))
            ->when($this->search, function (Builder $query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(fn (Builder $nested) => $nested
                    ->where('decision_number', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('summary', 'like', $term));
            })
            ->orderByDesc('decision_at')
            ->orderByDesc('id');
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);
        $rows = $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return [
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
            'rows' => $rows,
        ];
    }

    private function resetPage(): void
    {
        $this->page = 1;
    }

    private function validatedForm(): array
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        $decisionAt = (string) ($this->form['decision_at'] ?? '');
        $uniqueNumber = Rule::unique('village_head_decisions', 'decision_number')
            ->where(fn ($query) => $query->where('village_id', $villageId)->whereDate('decision_at', $decisionAt));

        if ($this->editingUid) {
            $uniqueNumber->ignore($this->scopedDecisions()->where('uid', $this->editingUid)->value('id'));
        }

        $payload = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.decision_number' => ['required', 'string', 'max:120', $uniqueNumber],
            'form.decision_at' => ['required', 'date'],
            'form.title' => ['required', 'string', 'max:255'],
            'form.summary' => ['required', 'string', 'max:10000'],
            'form.reported_number' => ['nullable', 'string', 'max:120', 'required_with:form.reported_at'],
            'form.reported_at' => ['nullable', 'date', 'required_with:form.reported_number'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'form.decision_number.unique' => 'Nomor keputusan tersebut sudah dicatat pada tanggal yang sama.',
            'form.*.required_with' => 'Nomor dan tanggal pelaporan harus diisi berpasangan.',
        ])['form'];

        foreach (['reported_number', 'reported_at', 'notes'] as $field) {
            $payload[$field] = blank($payload[$field] ?? null) ? null : $payload[$field];
        }

        return $payload;
    }

    private function emptyForm(): array
    {
        return [
            'village_id' => '',
            'decision_number' => '',
            'decision_at' => now()->format('Y-m-d'),
            'title' => '',
            'summary' => '',
            'reported_number' => '',
            'reported_at' => '',
            'notes' => '',
        ];
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => 'Kode wilayah '.$village->code,
            ])
            ->all();
    }

    private function scopedDecisions(): Builder
    {
        return app(AdministrationScope::class)->apply(
            $this->user(),
            VillageHeadDecision::query(),
            'village_head_decisions.village_id',
        );
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
