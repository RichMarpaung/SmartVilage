<?php

namespace App\Livewire;

use App\Actions\ManageVillageAgenda;
use App\Models\District;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAgenda;
use App\Support\AgendaScope;
use App\Support\LocalTime;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class VillageAgendas extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $agendaType = '';

    public string $ownerLevel = '';

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public string $ownerSearch = '';

    public string $selectedOwnerLabel = '';

    public string $responsibleSearch = '';

    public string $selectedResponsibleLabel = '';

    public string $outcome = '';

    public string $cancellationReason = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('agenda_desa.view'), 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'agendaType', 'ownerLevel'], true)) {
            $this->resetPage();
            $this->detailUid = null;
        }
    }

    public function updatedFormAgendaType(): void
    {
        $this->clearOwner();
        $this->clearResponsible();
        $this->initializeFixedOwner();
        $this->resetValidation();
    }

    public function updatedOwnerSearch(): void
    {
        if ($this->ownerSearch !== $this->selectedOwnerLabel) {
            $this->clearOwner(false);
            $this->clearResponsible();
        }
    }

    public function updatedResponsibleSearch(): void
    {
        if ($this->responsibleSearch !== $this->selectedResponsibleLabel) {
            $this->form['responsible_user_id'] = '';
            $this->selectedResponsibleLabel = '';
        }
    }

    public function openCreate(): void
    {
        abort_unless($this->canCreate(), 403);
        $this->editingUid = null;
        $this->detailUid = null;
        $this->form = [
            'agenda_type' => $this->defaultAgendaType(), 'village_id' => '', 'district_id' => '', 'regency_id' => '',
            'title' => '', 'description' => '', 'location' => '',
            'starts_at' => LocalTime::now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => '', 'responsible_user_id' => '',
        ];
        $this->ownerSearch = '';
        $this->selectedOwnerLabel = '';
        $this->clearResponsible();
        $this->initializeFixedOwner();
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openEdit(): void
    {
        $agenda = $this->detailAgenda();
        abort_unless(app(AgendaScope::class)->canManage($this->user(), $agenda) && $agenda->status === 'DRAFT', 403);
        $this->editingUid = $agenda->uid;
        $this->form = [
            'agenda_type' => $agenda->agenda_type, 'village_id' => $agenda->village_id ?? '',
            'district_id' => $agenda->district_id ?? '', 'regency_id' => $agenda->regency_id ?? '',
            'title' => $agenda->title, 'description' => $agenda->description ?? '', 'location' => $agenda->location ?? '',
            'starts_at' => LocalTime::input($agenda->starts_at), 'ends_at' => LocalTime::input($agenda->ends_at),
            'responsible_user_id' => $agenda->responsible_user_id,
        ];
        $this->ownerSearch = $agenda->ownerLabel();
        $this->selectedOwnerLabel = $this->ownerSearch;
        $this->responsibleSearch = $agenda->responsibleUser->name;
        $this->selectedResponsibleLabel = $this->responsibleSearch;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function selectOwner(int $id): void
    {
        abort_unless($this->canCreate(), 403);
        $type = $this->form['agenda_type'] ?? '';
        $this->clearOwner(false);
        if ($type === 'DISTRICT_AGENDA') {
            $record = District::query()->with('regency')->findOrFail($id);
            $this->form['district_id'] = $record->id;
            $label = 'Kecamatan '.$record->name;
        } elseif ($type === 'REGENCY_AGENDA') {
            $record = Regency::query()->findOrFail($id);
            $this->form['regency_id'] = $record->id;
            $label = ($record->type ?: 'Kabupaten').' '.$record->name;
        } else {
            $record = Village::query()->findOrFail($id);
            $this->form['village_id'] = $record->id;
            $label = 'Desa '.$record->name;
        }
        $this->ownerSearch = $label;
        $this->selectedOwnerLabel = $label;
        $this->clearResponsible();
    }

    public function selectResponsible(int $id): void
    {
        $user = $this->responsibleQuery()->findOrFail($id);
        $this->form['responsible_user_id'] = $user->id;
        $this->responsibleSearch = $user->name;
        $this->selectedResponsibleLabel = $user->name;
    }

    public function save(ManageVillageAgenda $workflow): void
    {
        $payload = $this->validatedForm();
        $payload['starts_at'] = LocalTime::fromInput($payload['starts_at']);
        $payload['ends_at'] = LocalTime::fromInput($payload['ends_at'] ?? null);
        $agenda = $this->editingUid
            ? $workflow->update($this->user(), $this->visibleAgendas()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $workflow->create($this->user(), $payload);
        $this->formOpen = false;
        $this->detailUid = $agenda->uid;
        $this->notice = $this->editingUid ? 'Draft agenda berhasil diperbarui.' : 'Draft agenda berhasil dibuat.';
        $this->editingUid = null;
    }

    public function showDetail(string $uid): void
    {
        $this->visibleAgendas()->where('uid', $uid)->firstOrFail();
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

    public function render(): View
    {
        $query = $this->visibleAgendas()
            ->when($this->search, fn (Builder $builder) => $builder->where(fn (Builder $nested) => $nested->where('title', 'like', '%'.$this->search.'%')->orWhere('location', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $builder) => $builder->where('status', $this->status))
            ->when($this->agendaType, fn (Builder $builder) => $builder->where('agenda_type', $this->agendaType))
            ->when($this->ownerLevel === 'VILLAGE', fn (Builder $builder) => $builder->whereNotNull('village_id'))
            ->when($this->ownerLevel === 'DISTRICT', fn (Builder $builder) => $builder->whereNotNull('district_id'))
            ->when($this->ownerLevel === 'REGENCY', fn (Builder $builder) => $builder->whereNotNull('regency_id'))
            ->orderBy('starts_at');
        $agendas = $query->paginate(10);
        $detail = $this->detailUid ? $this->visibleAgendas()->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.village-agendas', [
            'agendas' => $agendas, 'detail' => $detail,
            'canCreate' => $this->canCreate(), 'canManageDetail' => $detail && app(AgendaScope::class)->canManage($this->user(), $detail),
            'agendaTypes' => VillageAgenda::TYPES, 'allowedAgendaTypes' => $this->allowedAgendaTypes(),
            'ownerOptions' => $this->ownerOptions(), 'responsibleOptions' => $this->responsibleOptions(),
            'requiresOwnerSelection' => $this->user()->activeRoleCode() === 'super_admin',
        ]);
    }

    private function validatedForm(): array
    {
        return $this->validate([
            'form.agenda_type' => ['required', Rule::in($this->allowedAgendaTypes())],
            'form.village_id' => [Rule::requiredIf(fn () => in_array($this->form['agenda_type'] ?? '', VillageAgenda::VILLAGE_TYPES, true)), 'nullable', 'integer', 'exists:villages,id'],
            'form.district_id' => [Rule::requiredIf(fn () => ($this->form['agenda_type'] ?? '') === 'DISTRICT_AGENDA'), 'nullable', 'integer', 'exists:districts,id'],
            'form.regency_id' => [Rule::requiredIf(fn () => ($this->form['agenda_type'] ?? '') === 'REGENCY_AGENDA'), 'nullable', 'integer', 'exists:regencies,id'],
            'form.title' => ['required', 'string', 'max:255'], 'form.description' => ['nullable', 'string', 'max:10000'],
            'form.location' => ['nullable', 'string', 'max:255'], 'form.starts_at' => ['required', 'date'],
            'form.ends_at' => ['nullable', 'date', 'after:form.starts_at'], 'form.responsible_user_id' => ['required', 'integer', 'exists:users,id'],
        ])['form'];
    }

    private function allowedAgendaTypes(): array
    {
        $user = $this->user();
        if ($user->activeRoleCode() === 'super_admin') {
            return array_keys(VillageAgenda::TYPES);
        }
        if ($user->hasPermission('agenda_desa.manage_district')) {
            return ['DISTRICT_AGENDA'];
        }
        if ($user->hasPermission('agenda_desa.manage_regency')) {
            return ['REGENCY_AGENDA'];
        }

        return $user->hasPermission('agenda_desa.manage') ? VillageAgenda::VILLAGE_TYPES : [];
    }

    private function defaultAgendaType(): string
    {
        return match ($this->user()->scope_type) {
            'district' => 'DISTRICT_AGENDA',
            'regency' => 'REGENCY_AGENDA',
            default => 'MEETING',
        };
    }

    private function canCreate(): bool
    {
        return $this->allowedAgendaTypes() !== [];
    }

    private function initializeFixedOwner(): void
    {
        $user = $this->user();
        if ($user->activeRoleCode() === 'super_admin') {
            return;
        }
        if ($user->scope_type === 'district') {
            $record = District::query()->findOrFail($user->scope_id);
            $this->form['district_id'] = $record->id;
            $this->ownerSearch = $this->selectedOwnerLabel = 'Kecamatan '.$record->name;
        } elseif ($user->scope_type === 'regency') {
            $record = Regency::query()->findOrFail($user->scope_id);
            $this->form['regency_id'] = $record->id;
            $this->ownerSearch = $this->selectedOwnerLabel = ($record->type ?: 'Kabupaten').' '.$record->name;
        } elseif ($user->scope_type === 'village') {
            $record = Village::query()->findOrFail($user->scope_id);
            $this->form['village_id'] = $record->id;
            $this->ownerSearch = $this->selectedOwnerLabel = 'Desa '.$record->name;
        }
    }

    private function clearOwner(bool $clearSearch = true): void
    {
        $this->form['village_id'] = '';
        $this->form['district_id'] = '';
        $this->form['regency_id'] = '';
        if ($clearSearch) {
            $this->ownerSearch = '';
        }
        $this->selectedOwnerLabel = '';
    }

    private function clearResponsible(): void
    {
        $this->form['responsible_user_id'] = '';
        $this->responsibleSearch = '';
        $this->selectedResponsibleLabel = '';
    }

    private function ownerOptions(): array
    {
        if (! $this->formOpen || $this->user()->activeRoleCode() !== 'super_admin' || mb_strlen(trim($this->ownerSearch)) < 2) {
            return [];
        }
        $term = '%'.trim($this->ownerSearch).'%';
        $type = $this->form['agenda_type'] ?? '';
        if ($type === 'DISTRICT_AGENDA') {
            return District::query()->with('regency')->where('name', 'like', $term)->orderBy('name')->limit(20)->get()->map(fn (District $record) => ['value' => $record->id, 'label' => 'Kecamatan '.$record->name, 'description' => $record->regency?->name ?? '—'])->all();
        }
        if ($type === 'REGENCY_AGENDA') {
            return Regency::query()->where('name', 'like', $term)->orderBy('name')->limit(20)->get()->map(fn (Regency $record) => ['value' => $record->id, 'label' => ($record->type ?: 'Kabupaten').' '.$record->name, 'description' => $record->code])->all();
        }

        return Village::query()->with('district')->where(fn (Builder $query) => $query->where('name', 'like', $term)->orWhere('code', 'like', $term))->orderBy('name')->limit(20)->get()->map(fn (Village $record) => ['value' => $record->id, 'label' => 'Desa '.$record->name, 'description' => 'Kecamatan '.$record->district->name])->all();
    }

    private function responsibleOptions(): array
    {
        if (! $this->formOpen || mb_strlen(trim($this->responsibleSearch)) < 2 || ! $this->hasSelectedOwner()) {
            return [];
        }
        $term = '%'.trim($this->responsibleSearch).'%';

        return $this->responsibleQuery()->where(fn (Builder $query) => $query->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('username', 'like', $term))->orderBy('name')->limit(20)->get()->map(fn (User $record) => ['value' => $record->id, 'label' => $record->name, 'description' => $record->email ?? $record->username])->all();
    }

    private function responsibleQuery(): Builder
    {
        $type = $this->form['agenda_type'] ?? '';
        $query = User::query()->where('is_active', true);
        if ($type === 'DISTRICT_AGENDA') {
            return $query->where('scope_type', 'district')->where('scope_id', $this->form['district_id'] ?? 0);
        }
        if ($type === 'REGENCY_AGENDA') {
            return $query->where('scope_type', 'regency')->where('scope_id', $this->form['regency_id'] ?? 0);
        }
        $query->where('scope_type', 'village')->where('scope_id', $this->form['village_id'] ?? 0);
        if ($type === 'VILLAGE_HEAD') {
            $query->whereHas('roles', fn (Builder $roles) => $roles->where('code', 'kepala_desa'));
        }

        return $query;
    }

    private function hasSelectedOwner(): bool
    {
        return ! empty($this->form['village_id']) || ! empty($this->form['district_id']) || ! empty($this->form['regency_id']);
    }

    private function visibleAgendas(): Builder
    {
        return app(AgendaScope::class)->visible($this->user())->with(['village', 'district.regency', 'regency', 'responsibleUser', 'reminders']);
    }

    private function detailAgenda(): VillageAgenda
    {
        abort_unless($this->detailUid, 404);

        return $this->visibleAgendas()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
