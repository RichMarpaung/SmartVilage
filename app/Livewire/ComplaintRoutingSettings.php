<?php

namespace App\Livewire;

use App\Actions\ConfigureComplaintRouting;
use App\Models\ComplaintCategory;
use App\Models\ComplaintRoutingRule;
use App\Models\Institution;
use App\Models\User;
use App\Support\ComplaintScope;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ComplaintRoutingSettings extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $villageId = null;

    #[Locked]
    public ?string $editingUid = null;

    public string $villageSearch = '';

    public string $search = '';

    public string $urgencyFilter = '';

    public bool $formOpen = false;

    public array $form = [];

    public string $userSearch = '';

    public string $institutionSearch = '';

    public ?int $institutionId = null;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorizeSettings();
        if (auth()->user()->scope_type === 'village') {
            $this->villageId = (int) auth()->user()->scope_id;
        }
    }

    private function authorizeSettings(): void
    {
        abort_unless(auth()->user()?->hasPermission('pengaduan.configure'), 403);
    }

    public function selectVillage(int $id): void
    {
        $this->authorizeSettings();
        $village = app(ComplaintScope::class)->villages(auth()->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->formOpen = false;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedUrgencyFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeSettings();
        abort_unless($this->villageId, 422);
        $this->resetValidation();
        $this->editingUid = null;
        $this->form = ['complaint_category_id' => '', 'urgency' => 'NORMAL', 'response_sla_minutes' => 1440, 'resolution_sla_minutes' => 7200, 'is_active' => true, 'recipients' => []];
        $this->clearRecipientSearch();
        $this->formOpen = true;
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeSettings();
        $rule = $this->rules()->with('recipients')->where('uid', $uid)->firstOrFail();
        $this->resetValidation();
        $this->editingUid = $rule->uid;
        $this->form = $rule->only(['complaint_category_id', 'urgency', 'response_sla_minutes', 'resolution_sla_minutes', 'is_active']);
        $this->form['recipients'] = $rule->recipients->map(fn ($r) => $r->only(['user_id', 'institution_id']))->all();
        $this->clearRecipientSearch();
        $this->formOpen = true;
    }

    public function updatedFormUrgency(): void
    {
        $emergency = ($this->form['urgency'] ?? '') === 'EMERGENCY';
        $this->form['response_sla_minutes'] = $emergency ? 15 : 1440;
        $this->form['resolution_sla_minutes'] = $emergency ? 120 : 7200;
    }

    public function selectInstitution(int $id): void
    {
        $this->authorizeSettings();
        $institution = Institution::query()->where('is_active', true)->findOrFail($id);
        $this->institutionId = $institution->id;
        $this->institutionSearch = $institution->name;
    }

    public function updatedInstitutionSearch(): void
    {
        $this->institutionId = null;
    }

    public function selectRecipient(int $id): void
    {
        $this->authorizeSettings();
        $user = User::query()->findOrFail($id);
        abort_unless($this->villageId && app(ConfigureComplaintRouting::class)->eligible($user, $this->villageId, $this->institutionId), 422);
        if (! collect($this->form['recipients'] ?? [])->contains(fn ($r) => (int) $r['user_id'] === $id)) {
            $this->form['recipients'][] = ['user_id' => $id, 'institution_id' => $this->institutionId ?? $user->institution_id];
        }
        $this->clearRecipientSearch();
    }

    public function removeRecipient(int $index): void
    {
        $this->authorizeSettings();
        unset($this->form['recipients'][$index]);
        $this->form['recipients'] = array_values($this->form['recipients']);
    }

    public function save(ConfigureComplaintRouting $action): void
    {
        $this->authorizeSettings();
        $payload = [...$this->form, 'village_id' => $this->villageId];
        if ($this->editingUid) {
            $rule = $this->rules()->where('uid', $this->editingUid)->firstOrFail();
            $payload['complaint_category_id'] = $rule->complaint_category_id;
            $payload['urgency'] = $rule->urgency;
        }
        $action->handle(auth()->user(), $payload);
        $this->formOpen = false;
        $this->notice = 'Pengaturan tujuan dan SLA pengaduan berhasil disimpan.';
    }

    private function clearRecipientSearch(): void
    {
        $this->userSearch = '';
        $this->institutionSearch = '';
        $this->institutionId = null;
    }

    private function rules(): Builder
    {
        return ComplaintRoutingRule::query()->whereIn('village_id', app(ComplaintScope::class)->villages(auth()->user())->select('villages.id'))
            ->where('village_id', $this->villageId);
    }

    public function render()
    {
        $this->authorizeSettings();
        $scope = app(ComplaintScope::class);
        $recipientIds = collect($this->form['recipients'] ?? [])->pluck('user_id');
        $institutionIds = collect($this->form['recipients'] ?? [])->pluck('institution_id')->filter();
        $userOptions = [];
        if ($this->formOpen && $this->villageId && (mb_strlen(trim($this->userSearch)) >= 2 || $this->institutionId !== null)) {
            $officeSelected = $this->institutionId && Institution::query()->whereKey($this->institutionId)->where('code', 'kantor_desa')->exists();
            $term = trim($this->userSearch);
            $userOptions = User::query()
                ->with(['roles', 'division'])
                ->where('is_active', true)
                ->when($term !== '', fn (Builder $query) => $query->where('name', 'like', '%'.$term.'%'))
                ->when($this->institutionId, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('institution_id', $this->institutionId)
                    ->when($officeSelected, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query->whereNull('institution_id')->where('scope_type', 'village')))))
                ->orderBy('name')->limit(50)->get()
                ->filter(fn ($user) => app(ConfigureComplaintRouting::class)->eligible($user, $this->villageId, $this->institutionId))
                ->sortBy(fn ($user) => $user->hasRole('operator_dinas') ? 0 : 1)
                ->take(20)->map(fn ($user) => ['value' => $user->id, 'label' => $user->name, 'description' => collect([$user->roles->pluck('name')->join(', '), $user->division?->name])->filter()->join(' · ')])->values()->all();
        }

        return view('livewire.complaint-routing-settings', [
            'rules' => $this->rules()->with(['category', 'recipients.user', 'recipients.institution'])
                ->when($this->search, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('name', 'like', '%'.trim($this->search).'%')))
                ->when($this->urgencyFilter, fn ($q) => $q->where('urgency', $this->urgencyFilter))->latest()->paginate(10),
            'categories' => ComplaintCategory::query()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('village_id')->orWhere('village_id', $this->villageId))
                ->orderByRaw("CASE WHEN LOWER(name) = 'lainnya' OR LOWER(code) IN ('other', 'lainnya') THEN 1 ELSE 0 END")
                ->orderBy('name')
                ->get(),
            'villageOptions' => mb_strlen(trim($this->villageSearch)) >= 2 ? $scope->villages(auth()->user())->where('name', 'like', '%'.trim($this->villageSearch).'%')->limit(20)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => $v->code])->all() : [],
            'institutionOptions' => mb_strlen(trim($this->institutionSearch)) >= 2 ? Institution::query()->where('is_active', true)->where('name', 'like', '%'.trim($this->institutionSearch).'%')->limit(20)->get()->map(fn ($i) => ['value' => $i->id, 'label' => $i->name, 'description' => $i->code])->all() : [],
            'userOptions' => $userOptions,
            'selectedUsers' => User::query()->whereIn('id', $recipientIds)->get()->filter(fn ($user) => $this->villageId && app(ConfigureComplaintRouting::class)->eligible($user, $this->villageId))->keyBy('id'),
            'selectedInstitutions' => Institution::query()->whereIn('id', $institutionIds)->get()->keyBy('id'),
        ]);
    }
}
