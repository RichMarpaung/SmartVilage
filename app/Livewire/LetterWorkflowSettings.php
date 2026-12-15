<?php

namespace App\Livewire;

use App\Actions\ManageLetterWorkflowSettings;
use App\Models\LetterWorkflowRun;
use App\Models\LetterWorkflowSetting;
use App\Models\Position;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LetterWorkflow;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LetterWorkflowSettings extends Component
{
    #[Locked]
    public ?int $villageId = null;

    #[Locked]
    public ?int $runId = null;

    public string $villageSearch = '';

    public bool $formOpen = false;

    public bool $transferOpen = false;

    public array $form = [];

    public string $reason = '';

    public string $positionId = '';

    public int $page = 1;

    public string $typeFilter = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $actor = $this->actor();
        abort_unless($actor->hasPermission('profil_desa.manage') || $actor->hasPermission('profil_desa.approve'), 403);
        if ($actor->scope_type === 'village') {
            $this->villageId = $actor->scope_id;
        }
    }

    public function selectVillage(int $id): void
    {
        app(ManageLetterWorkflowSettings::class)->authorize($this->actor(), $id);
        $this->villageId = $id;
        $this->villageSearch = Village::findOrFail($id)->name;
        $this->formOpen = $this->transferOpen = false;
        $this->page = 1;
    }

    public function edit(string $type): void
    {
        $this->authorizeVillage();
        abort_unless(isset(LetterWorkflow::types()[$type]), 404);
        $setting = LetterWorkflowSetting::where('village_id', $this->villageId)->where('letter_type', $type)->first();
        $codes = $type === 'outgoing' ? ['kaur_tata_usaha', 'sekretaris_desa'] : ['kasi_pemerintahan'];
        $this->form = ['letter_type' => $type, 'verifier_position_ids' => $setting?->verifier_position_ids ?? collect($codes)->map(fn ($code) => Position::where('code', $code)->value('id'))->all(), 'signer_position_id' => $setting?->signer_position_id ?? Position::where('code', 'kepala_desa')->value('id')];
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function addStep(): void
    {
        $this->authorizeVillage();
        if (count($this->form['verifier_position_ids'] ?? []) < 5) {
            $this->form['verifier_position_ids'][] = '';
        }
    }

    public function removeStep(int $index): void
    {
        $this->authorizeVillage();
        if (count($this->form['verifier_position_ids'] ?? []) > 1) {
            unset($this->form['verifier_position_ids'][$index]);
            $this->form['verifier_position_ids'] = array_values($this->form['verifier_position_ids']);
        }
    }

    public function save(ManageLetterWorkflowSettings $action): void
    {
        $this->authorizeVillage();
        $action->save($this->actor(), $this->villageId, $this->form);
        $this->formOpen = false;
        $this->notice = 'Alur disimpan. Pengajuan yang sudah berjalan tetap memakai penanggung jawab sebelumnya.';
    }

    public function openTransfer(int $id): void
    {
        $this->authorizeVillage();
        $run = LetterWorkflowRun::where('village_id', $this->villageId)->findOrFail($id);
        abort_unless(in_array($run->state, ['VERIFYING', 'SIGNING'], true), 422);
        $this->runId = $run->id;
        $this->positionId = '';
        $this->reason = '';
        $this->transferOpen = true;
        $this->resetValidation();
    }

    public function transfer(ManageLetterWorkflowSettings $action): void
    {
        $this->authorizeVillage();
        $run = LetterWorkflowRun::where('village_id', $this->villageId)->findOrFail($this->runId);
        $action->reassign($this->actor(), $run->id, (int) $this->positionId, $this->reason);
        $this->transferOpen = false;
        $this->notice = 'Tugas dialihkan dan alasannya tercatat dalam riwayat surat.';
    }

    public function updatedTypeFilter(): void
    {
        $this->page = 1;
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render()
    {
        if ($this->villageId) {
            $this->authorizeVillage();
        }
        $settings = $this->villageId ? LetterWorkflowSetting::where('village_id', $this->villageId)->get()->keyBy('letter_type') : collect();
        $q = LetterWorkflowRun::where('village_id', $this->villageId ?? 0)->whereIn('state', ['VERIFYING', 'SIGNING'])->when($this->typeFilter, fn ($q) => $q->where('letter_type', $this->typeFilter));
        $total = $q->count();
        $last = max(1, (int) ceil($total / 10));
        $this->page = max(1, min($this->page, $last));

        return view('livewire.letter-workflow-settings', ['types' => LetterWorkflow::types(), 'settings' => $settings,
            'positions' => Position::where('is_active', true)->orderBy('sort_order')->get(),
            'runs' => $q->latest('id')->forPage($this->page, 10)->get(), 'total' => $total, 'lastPage' => $last,
            'from' => $total ? ($this->page - 1) * 10 + 1 : 0, 'to' => min($this->page * 10, $total),
            'villageOptions' => mb_strlen($this->villageSearch) >= 2 ? app(AdministrationScope::class)->apply($this->actor(), Village::query(), 'villages.id')->where('name', 'like', '%'.mb_substr($this->villageSearch, 0, 100).'%')->limit(15)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all() : []]);
    }

    private function actor(): User
    {
        return auth()->user() ?? abort(403);
    }

    private function authorizeVillage(): void
    {
        app(ManageLetterWorkflowSettings::class)->authorize($this->actor(), $this->villageId ?? 0);
    }
}
