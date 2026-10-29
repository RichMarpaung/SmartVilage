<?php

namespace App\Livewire;

use App\Actions\ManageSocialAssistanceApplication;
use App\Actions\ManageSocialAssistanceProgram;
use App\Actions\RecordSocialAssistanceDistribution;
use App\Actions\TransitionSocialAssistanceApplication;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceProgram;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Support\SocialAssistanceCatalog;
use App\Support\SocialAssistanceScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class SocialAssistanceWorkspace extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $section = 'bansos_programs';

    #[Locked]
    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $search = '';

    public string $status = '';

    public int $page = 1;

    public bool $formOpen = false;

    #[Locked]
    public string $formType = '';

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    public array $form = [];

    public string $familySearch = '';

    public bool $reviewOpen = false;

    public string $reviewAction = '';

    public array $review = [];

    public $decisionDocument;

    public bool $distributionOpen = false;

    public array $distribution = [];

    public $distributionEvidence;

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(string $section = 'bansos_programs'): void
    {
        abort_unless($this->user()->hasPermission('bansos.view'), 403);
        abort_unless(in_array($section, $this->sections(), true), 404);
        if ($section === 'bansos_reports') {
            abort_unless($this->user()->hasPermission('bansos.export'), 403);
        }
        $this->section = $section;
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, SocialAssistanceScope $scope): void
    {
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->resetList();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatus(): void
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
        abort_unless($this->villageId, 422);
        $this->formType = $this->section === 'bansos_programs' ? 'program' : 'application';
        abort_unless($this->user()->hasPermission($this->formType === 'program' ? 'bansos.manage' : 'bansos.submit'), 403);
        $this->editingUid = null;
        $this->detailUid = null;
        $this->familySearch = '';
        $this->form = $this->formType === 'program' ? [
            'code' => '', 'name' => '', 'category' => 'BLT_DD', 'source_level' => 'VILLAGE', 'source_name' => '',
            'benefit_type' => 'CASH', 'distribution_unit' => 'rupiah', 'default_benefit_value' => '', 'recipient_quota' => '',
            'period_label' => (string) now()->year, 'starts_at' => today()->format('Y-m-d'), 'ends_at' => today()->endOfYear()->format('Y-m-d'),
            'application_opens_at' => today()->format('Y-m-d'), 'application_closes_at' => today()->addMonth()->format('Y-m-d'),
            'eligibility_notes' => '', 'requires_musdes' => false, 'required_special_category' => '',
        ] : [
            'social_assistance_program_id' => '', 'family_card_id' => '', 'recipient_type' => 'FAMILY', 'resident_id' => '',
            'family_socioeconomic_profile_id' => '', 'special_population_record_id' => '', 'source' => 'VILLAGE_DATA',
            'eligibility_notes' => '', 'proposal_notes' => '', 'requested_value' => '',
        ];
        $this->formOpen = true;
    }

    public function openEdit(string $uid): void
    {
        if ($this->section === 'bansos_programs') {
            abort_unless($this->user()->hasPermission('bansos.manage'), 403);
            $record = $this->program($uid);
            $this->formType = 'program';
            $this->form = $record->only(['code', 'name', 'category', 'source_level', 'source_name', 'benefit_type', 'distribution_unit', 'default_benefit_value', 'recipient_quota', 'period_label', 'eligibility_notes', 'requires_musdes', 'required_special_category']);
            foreach (['starts_at', 'ends_at', 'application_opens_at', 'application_closes_at'] as $field) {
                $this->form[$field] = $record->{$field}->format('Y-m-d');
            }
        } else {
            abort_unless($this->user()->hasPermission('bansos.manage'), 403);
            $record = $this->application($uid);
            $this->formType = 'application';
            $this->form = $record->only(['social_assistance_program_id', 'family_card_id', 'recipient_type', 'resident_id', 'family_socioeconomic_profile_id', 'special_population_record_id', 'source', 'eligibility_notes', 'proposal_notes', 'requested_value']);
            $this->familySearch = $record->familyCard->number.' · '.($record->familyCard->head?->full_name ?? 'Tanpa kepala keluarga');
        }
        $this->editingUid = $uid;
        $this->formOpen = true;
    }

    public function selectFamily(int $id): void
    {
        $card = FamilyCard::query()->where('village_id', $this->villageId)->where('status', 'ACTIVE')->with('head')->findOrFail($id);
        $this->form['family_card_id'] = $card->id;
        $this->familySearch = $card->number.' · '.($card->head?->full_name ?? 'Tanpa kepala keluarga');
        $this->form['resident_id'] = '';
        $this->form['family_socioeconomic_profile_id'] = '';
        $this->form['special_population_record_id'] = '';
    }

    public function updatedFamilySearch(): void
    {
        if (empty($this->form['family_card_id'])) {
            return;
        }
        $card = FamilyCard::query()->where('village_id', $this->villageId)->with('head')->find($this->form['family_card_id']);
        $label = $card ? $card->number.' · '.($card->head?->full_name ?? 'Tanpa kepala keluarga') : null;
        if ($this->familySearch === $label) {
            return;
        }
        foreach (['family_card_id', 'resident_id', 'family_socioeconomic_profile_id', 'special_population_record_id'] as $field) {
            $this->form[$field] = '';
        }
    }

    public function save(ManageSocialAssistanceProgram $programAction, ManageSocialAssistanceApplication $applicationAction): void
    {
        if ($this->formType === 'program') {
            $record = $this->editingUid ? $this->program($this->editingUid) : null;
            $programAction->save($this->user(), $this->form + ['village_id' => $this->villageId], $record);
        } else {
            $record = $this->editingUid ? $this->application($this->editingUid) : null;
            $applicationAction->saveDraft($this->user(), $this->form, $record);
        }
        $this->formOpen = false;
        $this->success('Data bantuan sosial berhasil disimpan.');
    }

    public function transitionProgram(string $uid, string $target, ManageSocialAssistanceProgram $action): void
    {
        $action->transition($this->user(), $this->program($uid), $target);
        $this->success('Status program berhasil diperbarui.');
    }

    public function submitApplication(string $uid, ManageSocialAssistanceApplication $action): void
    {
        $action->submit($this->user(), $this->application($uid));
        $this->detailUid = $uid;
        $this->success('Calon penerima berhasil diajukan untuk verifikasi.');
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->resetValidation();
    }

    public function openReview(string $action): void
    {
        abort_unless($this->detailUid, 422);
        $record = $this->application($this->detailUid);
        abort_unless($this->user()->hasPermission(in_array($action, ['VERIFY', 'REVISION'], true) ? 'bansos.verify' : 'bansos.approve'), 403);
        $this->reviewAction = $action;
        $this->review = ['notes' => '', 'approved_value' => $record->requested_value, 'decision_method' => $record->program->requires_musdes ? 'MUSDES' : 'DECREE', 'decision_reference' => '', 'decision_date' => today()->format('Y-m-d')];
        $this->decisionDocument = null;
        $this->reviewOpen = true;
    }

    public function saveReview(TransitionSocialAssistanceApplication $action): void
    {
        $action->handle($this->user(), $this->application($this->detailUid), $this->reviewAction, $this->review, $this->decisionDocument);
        $this->reviewOpen = false;
        $this->success('Tahap pengajuan berhasil diperbarui.');
    }

    public function openDistribution(): void
    {
        abort_unless($this->user()->hasPermission('bansos.distribute'), 403);
        $record = $this->application($this->detailUid);
        $this->distribution = ['scheduled_for' => '', 'distributed_at' => today()->format('Y-m-d'), 'value' => max(0, (float) $record->approved_value - $record->distributedValue()), 'method' => $record->program->benefit_type === 'CASH' ? 'CASH' : ($record->program->benefit_type === 'SERVICE' ? 'SERVICE' : 'GOODS_PICKUP'), 'location' => '', 'received_by_resident_id' => '', 'receipt_number' => '', 'notes' => ''];
        $this->distributionEvidence = null;
        $this->distributionOpen = true;
    }

    public function saveDistribution(RecordSocialAssistanceDistribution $action): void
    {
        $this->validate(['distributionEvidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']]);
        $action->record($this->user(), $this->application($this->detailUid), $this->distribution, $this->distributionEvidence);
        $this->distributionOpen = false;
        $this->success('Penyaluran dan bukti serah berhasil dicatat.');
    }

    public function render(SocialAssistanceScope $scope): View
    {
        $table = $this->table();
        $detail = $this->detailUid ? $this->application($this->detailUid)->load([
            'distributions.receiver', 'familyCard.head', 'resident', 'socioeconomicProfile', 'specialPopulationRecord',
            ...($this->user()->hasPermission('bansos.audit') ? ['events.actor'] : []),
        ]) : null;
        $families = collect();
        if ($this->villageId && $this->formOpen && $this->formType === 'application') {
            $families = FamilyCard::query()->where('village_id', $this->villageId)->where('status', 'ACTIVE')->with('head')
                ->when($this->familySearch, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('number', 'like', '%'.$this->familySearch.'%')->orWhereHas('head', fn (Builder $head) => $head->where('full_name', 'like', '%'.$this->familySearch.'%'))))->limit(10)->get()
                ->map(fn (FamilyCard $card) => ['value' => $card->id, 'label' => $card->number.' · '.($card->head?->full_name ?? 'Tanpa kepala keluarga'), 'meta' => $card->address]);
        }
        $cardId = (int) ($this->form['family_card_id'] ?? $detail?->family_card_id ?? 0);
        $selectedCard = $cardId ? FamilyCard::query()->where('village_id', $this->villageId)->find($cardId) : null;
        $cardId = $selectedCard?->id;

        return view('livewire.social-assistance-workspace', [
            'table' => $table, 'detail' => $detail, 'villageOptions' => $this->villageOptions($scope),
            'families' => $families, 'programs' => $this->villageId ? SocialAssistanceProgram::query()->where('village_id', $this->villageId)->orderByDesc('starts_at')->get() : collect(),
            'members' => $selectedCard ? $selectedCard->members()->where('life_status', 'ALIVE')->where('verification_status', 'VERIFIED')->orderBy('full_name')->get() : collect(),
            'profiles' => $cardId ? FamilySocioeconomicProfile::query()->where('family_card_id', $cardId)->latest('assessed_at')->latest('version')->get() : collect(),
            'specialRecords' => $cardId ? SpecialPopulationRecord::query()->where('status', 'APPROVED')->where(fn (Builder $query) => $query->where('family_card_id', $cardId)->orWhereHas('resident', fn (Builder $resident) => $resident->where('family_card_id', $cardId)))->get() : collect(),
            'catalog' => SocialAssistanceCatalog::all(),
        ]);
    }

    private function table(): array
    {
        if (! $this->villageId) {
            return ['rows' => collect(), 'total' => 0, 'page' => 1, 'lastPage' => 1];
        }
        $query = $this->section === 'bansos_programs'
            ? SocialAssistanceProgram::query()->where('village_id', $this->villageId)->withCount('applications')->when($this->search, fn (Builder $q) => $q->where(fn (Builder $i) => $i->where('name', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%')))
            : SocialAssistanceApplication::query()->whereHas('program', fn (Builder $q) => $q->where('village_id', $this->villageId))->with(['program', 'familyCard.head', 'resident'])->withSum('activeDistributions as distributed_value', 'value')->when($this->search, fn (Builder $q) => $q->where(fn (Builder $i) => $i->whereHas('familyCard', fn (Builder $c) => $c->where('number', 'like', '%'.$this->search.'%'))->orWhereHas('resident', fn (Builder $r) => $r->where('full_name', 'like', '%'.$this->search.'%'))->orWhereHas('program', fn (Builder $p) => $p->where('name', 'like', '%'.$this->search.'%'))));
        if ($this->section === 'bansos_verification') {
            $query->whereIn('status', ['SUBMITTED', 'VERIFIED', 'REVISION_REQUIRED']);
        }
        if ($this->section === 'bansos_distributions') {
            $query->whereIn('status', ['APPROVED', 'PARTIALLY_DISTRIBUTED', 'DISTRIBUTED']);
        }
        if ($this->status) {
            $query->where('status', $this->status);
        }
        $total = $query->count();
        $last = max(1, (int) ceil($total / 10));
        $this->page = min($this->page, $last);

        return ['rows' => $query->latest('id')->forPage($this->page, 10)->get(), 'total' => $total, 'page' => $this->page, 'lastPage' => $last];
    }

    private function program(string $uid): SocialAssistanceProgram
    {
        return app(SocialAssistanceScope::class)->apply($this->user(), SocialAssistanceProgram::query())->where('uid', $uid)->firstOrFail();
    }

    private function application(string $uid): SocialAssistanceApplication
    {
        return app(SocialAssistanceScope::class)->apply($this->user(), SocialAssistanceApplication::query())->where('uid', $uid)->with(['program', 'familyCard.head', 'resident'])->firstOrFail();
    }

    private function resetList(): void
    {
        $this->page = 1;
        $this->search = '';
        $this->status = '';
        $this->detailUid = null;
    }

    private function villageOptions(SocialAssistanceScope $scope): array
    {
        if (mb_strlen(trim($this->villageSearch)) < 2) {
            return [];
        }

        return $scope->villages($this->user())
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$this->villageSearch.'%')
                ->orWhere('code', 'like', '%'.$this->villageSearch.'%'))
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn ($village): array => ['value' => $village->id, 'label' => $village->name, 'description' => $village->code])
            ->all();
    }

    private function success(string $message): void
    {
        $this->notice = $message;
        $this->error = null;
        $this->flash++;
    }

    private function user(): User
    {
        return auth()->user();
    }

    private function sections(): array
    {
        return ['bansos_programs', 'bansos_recipients', 'bansos_verification', 'bansos_distributions', 'bansos_reports'];
    }
}
