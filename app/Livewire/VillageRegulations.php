<?php

namespace App\Livewire;

use App\Actions\ManageVillageRegulation;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRegulation;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class VillageRegulations extends Component
{
    use InteractsWithAdministrationVillage;

    public string $search = '';

    public string $type = '';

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
        abort_unless($this->user()->hasPermission('peraturan_desa.view'), 403);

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

    public function updatedType(): void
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

    public function updatedFormRegulationType(string $value): void
    {
        if ($value !== 'VILLAGE_REGULATION') {
            $this->form['agreement_at'] = '';
            $this->resetValidation('form.agreement_at');
        }
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->regulationQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('peraturan_desa.manage'), 403);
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
        abort_unless($this->user()->hasPermission('peraturan_desa.manage'), 403);
        $regulation = $this->scopedRegulations()->where('uid', $uid)->firstOrFail();
        $this->editingUid = $regulation->uid;
        $this->form = [
            'village_id' => $regulation->village_id,
            'regulation_type' => $regulation->regulation_type,
            'regulation_number' => $regulation->regulation_number,
            'stipulated_at' => $regulation->stipulated_at->format('Y-m-d'),
            'title' => $regulation->title,
            'summary' => $regulation->summary,
            'agreement_at' => $regulation->agreement_at?->format('Y-m-d') ?? '',
            'reported_number' => $regulation->reported_number ?? '',
            'reported_at' => $regulation->reported_at?->format('Y-m-d') ?? '',
            'village_gazette_number' => $regulation->village_gazette_number ?? '',
            'village_gazette_promulgated_at' => $regulation->village_gazette_promulgated_at?->format('Y-m-d') ?? '',
            'village_news_number' => $regulation->village_news_number ?? '',
            'village_news_promulgated_at' => $regulation->village_news_promulgated_at?->format('Y-m-d') ?? '',
            'notes' => $regulation->notes ?? '',
        ];
        $this->initializeAdministrationVillage((int) $regulation->village_id);
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageRegulation $manager): void
    {
        abort_unless($this->user()->hasPermission('peraturan_desa.manage'), 403);
        $this->enforceAdministrationVillageScope();
        $payload = $this->validatedForm();
        $regulation = $this->editingUid
            ? $manager->update($this->user(), $this->scopedRegulations()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $manager->create($this->user(), $payload);

        $wasEditing = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->detailUid = $regulation->uid;
        $this->registerVillageId = (int) $regulation->village_id;
        $this->registerVillageSearch = $regulation->village?->name ?? $this->registerVillageSearch;
        $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        $this->notice = $wasEditing
            ? 'Catatan Buku Peraturan di Desa berhasil diperbarui.'
            : 'Catatan Buku Peraturan di Desa berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedRegulations()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function render(AdministrationScope $scope): View
    {
        $query = $this->regulationQuery();
        $detail = $this->detailUid
            ? (clone $query)->where('uid', $this->detailUid)->firstOrFail()
            : null;

        return view('livewire.village-regulations', [
            'table' => $this->tableData($query),
            'detail' => $detail,
            'types' => VillageRegulation::TYPES,
            'canManage' => $this->user()->hasPermission('peraturan_desa.manage'),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'registerVillageOptions' => $this->registerVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'printVillageId' => $this->registerVillageId ?? $detail?->village_id,
        ]);
    }

    private function regulationQuery(): Builder
    {
        return $this->scopedRegulations()
            ->with(['village', 'creator', 'updater'])
            ->when($this->registerVillageId, fn (Builder $query) => $query->where('village_id', $this->registerVillageId))
            ->when($this->search, function (Builder $query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(fn (Builder $nested) => $nested
                    ->where('regulation_number', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('summary', 'like', $term));
            })
            ->when($this->type, fn (Builder $query) => $query->where('regulation_type', $this->type))
            ->orderByDesc('stipulated_at')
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
        $type = (string) ($this->form['regulation_type'] ?? '');
        $stipulatedAt = (string) ($this->form['stipulated_at'] ?? '');
        $uniqueNumber = Rule::unique('village_regulations', 'regulation_number')
            ->where(fn ($query) => $query
                ->where('village_id', $villageId)
                ->where('regulation_type', $type)
                ->whereDate('stipulated_at', $stipulatedAt));

        if ($this->editingUid) {
            $id = $this->scopedRegulations()->where('uid', $this->editingUid)->value('id');
            $uniqueNumber->ignore($id);
        }

        $payload = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.regulation_type' => ['required', Rule::in(array_keys(VillageRegulation::TYPES))],
            'form.regulation_number' => ['required', 'string', 'max:120', $uniqueNumber],
            'form.stipulated_at' => ['required', 'date'],
            'form.title' => ['required', 'string', 'max:255'],
            'form.summary' => ['required', 'string', 'max:10000'],
            'form.agreement_at' => ['required_if:form.regulation_type,VILLAGE_REGULATION', 'prohibited_unless:form.regulation_type,VILLAGE_REGULATION', 'nullable', 'date'],
            'form.reported_number' => ['nullable', 'string', 'max:120', 'required_with:form.reported_at'],
            'form.reported_at' => ['nullable', 'date', 'required_with:form.reported_number'],
            'form.village_gazette_number' => ['nullable', 'string', 'max:120', 'required_with:form.village_gazette_promulgated_at'],
            'form.village_gazette_promulgated_at' => ['nullable', 'date', 'required_with:form.village_gazette_number'],
            'form.village_news_number' => ['nullable', 'string', 'max:120', 'required_with:form.village_news_promulgated_at'],
            'form.village_news_promulgated_at' => ['nullable', 'date', 'required_with:form.village_news_number'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'form.agreement_at.required_if' => 'Tanggal kesepakatan Pemerintah Desa dan BPD wajib diisi untuk Peraturan Desa.',
            'form.agreement_at.prohibited_unless' => 'Tanggal kesepakatan hanya berlaku untuk Peraturan Desa.',
            'form.regulation_number.unique' => 'Nomor peraturan tersebut sudah tercatat untuk jenis dan tanggal penetapan yang sama.',
            'form.*.required_with' => 'Nomor dan tanggal harus diisi berpasangan.',
        ])['form'];

        foreach ([
            'agreement_at', 'reported_number', 'reported_at', 'village_gazette_number',
            'village_gazette_promulgated_at', 'village_news_number',
            'village_news_promulgated_at', 'notes',
        ] as $field) {
            $payload[$field] = blank($payload[$field] ?? null) ? null : $payload[$field];
        }

        return $payload;
    }

    private function emptyForm(): array
    {
        return [
            'village_id' => '',
            'regulation_type' => 'VILLAGE_REGULATION',
            'regulation_number' => '',
            'stipulated_at' => now()->format('Y-m-d'),
            'title' => '',
            'summary' => '',
            'agreement_at' => '',
            'reported_number' => '',
            'reported_at' => '',
            'village_gazette_number' => '',
            'village_gazette_promulgated_at' => '',
            'village_news_number' => '',
            'village_news_promulgated_at' => '',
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
            ->map(fn ($village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => 'Kode wilayah '.$village->code,
            ])
            ->all();
    }

    private function scopedRegulations(): Builder
    {
        return app(AdministrationScope::class)->apply(
            $this->user(),
            VillageRegulation::query(),
            'village_regulations.village_id',
        );
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
