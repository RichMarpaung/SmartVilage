<?php

namespace App\Livewire;

use App\Actions\ManageVillageAgenda;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\User;
use App\Models\VillageAgenda;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LocalTime;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class VillageAgendas extends Component
{
    use InteractsWithAdministrationVillage, WithPagination;

    public string $search = '';

    public string $status = '';

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public string $outcome = '';

    public string $cancellationReason = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('agenda_desa.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('agenda_desa.manage'), 403);
        $this->form = ['title' => '', 'description' => '', 'location' => '', 'starts_at' => LocalTime::now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => '', 'responsible_user_id' => ''];
        $this->initializeAdministrationVillage();
        $this->form['responsible_user_id'] = $this->villageUsers()->first()?->id ?? '';
        $this->editingUid = null;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageVillageAgenda $workflow): void
    {
        $this->enforceAdministrationVillageScope();
        $payload = $this->validatedForm();
        $payload['starts_at'] = LocalTime::fromInput($payload['starts_at']);
        $payload['ends_at'] = LocalTime::fromInput($payload['ends_at'] ?? null);
        $agenda = $this->editingUid
            ? $workflow->update($this->user(), $this->scopedAgendas()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $workflow->create($this->user(), $payload);
        $this->formOpen = false;
        $this->detailUid = $agenda->uid;
        $this->notice = $this->editingUid ? 'Draft agenda berhasil diperbarui.' : 'Draft agenda berhasil dibuat.';
        $this->editingUid = null;
    }

    public function openEdit(): void
    {
        abort_unless($this->user()->hasPermission('agenda_desa.manage'), 403);
        $agenda = $this->detailAgenda();
        abort_unless($agenda->status === 'DRAFT', 403);
        $this->editingUid = $agenda->uid;
        $this->form = [
            'title' => $agenda->title, 'description' => $agenda->description ?? '', 'location' => $agenda->location ?? '',
            'starts_at' => LocalTime::input($agenda->starts_at), 'ends_at' => LocalTime::input($agenda->ends_at),
            'responsible_user_id' => $agenda->responsible_user_id,
        ];
        $this->initializeAdministrationVillage((int) $agenda->village_id);
        $this->formOpen = true;
    }

    public function showDetail(string $uid): void
    {
        $this->scopedAgendas()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->outcome = '';
        $this->cancellationReason = '';
        $this->notice = null;
    }

    public function schedule(ManageVillageAgenda $workflow): void
    {
        $workflow->schedule($this->user(), $this->detailAgenda());
        $this->notice = 'Agenda dijadwalkan dan reminder dibuat.';
    }

    public function start(ManageVillageAgenda $workflow): void
    {
        $workflow->start($this->user(), $this->detailAgenda());
        $this->notice = 'Agenda dimulai.';
    }

    public function complete(ManageVillageAgenda $workflow): void
    {
        $this->validate(['outcome' => ['required', 'string', 'max:10000']]);
        $workflow->complete($this->user(), $this->detailAgenda(), $this->outcome);
        $this->notice = 'Agenda selesai dan hasil kegiatan dicatat.';
    }

    public function cancel(ManageVillageAgenda $workflow): void
    {
        $this->validate(['cancellationReason' => ['required', 'string', 'max:3000']]);
        $workflow->cancel($this->user(), $this->detailAgenda(), $this->cancellationReason);
        $this->notice = 'Agenda dibatalkan.';
    }

    public function render(AdministrationScope $scope): View
    {
        $query = $scope->apply($this->user(), VillageAgenda::query(), 'village_agendas.village_id')->with(['responsibleUser', 'reminders'])
            ->when($this->search, fn ($builder) => $builder->where(fn ($nested) => $nested->where('title', 'like', '%'.$this->search.'%')->orWhere('location', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))->orderBy('starts_at');
        $detail = $this->detailUid ? (clone $query)->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.village-agendas', ['agendas' => $query->paginate(12), 'detail' => $detail, 'canManage' => $this->user()->hasPermission('agenda_desa.manage'), 'villageUsers' => $this->villageUsers(), 'villageOptions' => $this->administrationVillageOptions($scope), 'requiresVillageSelection' => $this->requiresAdministrationVillageSelection()]);
    }

    private function validatedForm(): array
    {
        return $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'], 'form.title' => ['required', 'string', 'max:255'], 'form.description' => ['nullable', 'string', 'max:10000'],
            'form.location' => ['nullable', 'string', 'max:255'], 'form.starts_at' => ['required', 'date'],
            'form.ends_at' => ['nullable', 'date', 'after:form.starts_at'], 'form.responsible_user_id' => ['required', 'integer', 'exists:users,id'],
        ])['form'];
    }

    private function villageUsers()
    {
        $villageId = (int) ($this->form['village_id'] ?? ($this->user()->scope_type === 'village' ? $this->user()->scope_id : 0));

        return User::query()->where('scope_type', 'village')->where('scope_id', $villageId)->where('is_active', true)->orderBy('name')->get();
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->form['responsible_user_id'] = $village ? $this->villageUsers()->first()?->id ?? '' : '';
    }

    private function scopedAgendas()
    {
        return app(AdministrationScope::class)->apply($this->user(), VillageAgenda::query(), 'village_agendas.village_id');
    }

    private function detailAgenda(): VillageAgenda
    {
        abort_unless($this->detailUid, 404);

        return $this->scopedAgendas()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
