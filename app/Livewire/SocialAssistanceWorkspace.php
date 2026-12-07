<?php

namespace App\Livewire;

use App\Actions\ManageSocialAssistanceApplication;
use App\Actions\ManageSocialAssistanceProgram;
use App\Actions\RecordSocialAssistanceDistribution;
use App\Actions\TransitionSocialAssistanceApplication;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Resident;
use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceProgram;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Models\Village;
use App\Support\SocialAssistanceCatalog;
use App\Support\SocialAssistanceScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

    #[Locked]
    public ?string $selectedProgramUid = null;

    public string $programSubTab = 'recipients';

    public string $programStatusFilter = '';

    public bool $closeConfirmOpen = false;

    public ?string $closeTargetUid = null;

    public bool $actionConfirmOpen = false;

    public string $actionConfirmType = '';

    public ?string $actionConfirmUid = null;

    public string $actionConfirmTitle = '';

    public string $actionConfirmMessage = '';

    public string $actionConfirmNote = '';

    public string $actionConfirmButtonLabel = '';

    public string $actionConfirmVariant = 'primary';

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

    public bool $screeningOpen = false;

    public ?string $screeningProgramUid = null;

    public array $screeningFilters = [
        'target_type' => 'FAMILY',
        'head_only' => false,
        'min_age' => null,
        'max_age' => null,
        'max_income' => null,
        'max_decile' => null,
        'gender' => '',
        'disability_only' => false,
        'hamlet_id' => '',
        'search' => '',
        'sort_by' => 'income_asc',
    ];

    public array $selectedCandidateKeys = [];

    public function mount(string $section = 'bansos_programs'): void
    {
        abort_unless($this->user()->hasPermission('bansos.view'), 403);
        if ($section === 'bansos') {
            $section = 'bansos_programs';
        }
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
        if ($this->selectedProgramUid) {
            $this->openCreateApplicationForProgram();
            return;
        }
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
            'target_recipient_type' => 'FAMILY', 'criteria_family_head_only' => false, 'criteria_min_age' => '',
            'criteria_max_age' => '', 'criteria_max_income' => '', 'criteria_max_decile' => '',
            'criteria_gender' => '', 'criteria_disability_only' => false,
        ] : [
            'social_assistance_program_id' => '', 'family_card_id' => '', 'recipient_type' => 'FAMILY', 'resident_id' => '',
            'family_socioeconomic_profile_id' => '', 'special_population_record_id' => '', 'source' => 'VILLAGE_DATA',
            'eligibility_notes' => '', 'proposal_notes' => '', 'requested_value' => '',
        ];
        $this->formOpen = true;
    }

    public function selectProgram(string $uid): void
    {
        $program = $this->program($uid);
        $this->selectedProgramUid = $uid;
        $this->screeningProgramUid = $uid;
        $this->loadScreeningFiltersFromProgram($program);
        $this->selectedCandidateKeys = [];
        $this->programSubTab = 'recipients';
        $this->programStatusFilter = '';
        $this->page = 1;
        $this->search = '';
    }

    public function clearSelectedProgram(): void
    {
        $this->selectedProgramUid = null;
        $this->screeningProgramUid = null;
        $this->selectedCandidateKeys = [];
        $this->programSubTab = 'recipients';
        $this->programStatusFilter = '';
        $this->page = 1;
        $this->search = '';
    }

    public function switchProgramSubTab(string $tab): void
    {
        $this->programSubTab = $tab;
        if ($tab === 'screening') {
            $this->screeningOpen = true;
            if ($this->selectedProgramUid && ! $this->screeningProgramUid) {
                $this->screeningProgramUid = $this->selectedProgramUid;
                $this->loadScreeningFiltersFromProgram($this->program($this->selectedProgramUid));
            }
        }
    }

    public function updatedProgramStatusFilter(): void
    {
        $this->page = 1;
    }

    public function openCreateApplicationForProgram(): void
    {
        abort_unless($this->selectedProgramUid, 422);
        $program = $this->program($this->selectedProgramUid);
        $this->formType = 'application';
        abort_unless($this->user()->hasPermission('bansos.submit'), 403);
        $this->editingUid = null;
        $this->detailUid = null;
        $this->familySearch = '';
        $this->form = [
            'social_assistance_program_id' => $program->id,
            'family_card_id' => '',
            'recipient_type' => $program->target_recipient_type ?: 'FAMILY',
            'resident_id' => '',
            'family_socioeconomic_profile_id' => '',
            'special_population_record_id' => '',
            'source' => 'VILLAGE_DATA',
            'eligibility_notes' => '',
            'proposal_notes' => '',
            'requested_value' => $program->default_benefit_value ?: '',
        ];
        $this->formOpen = true;
    }

    public function confirmCloseProgram(string $uid): void
    {
        $this->closeTargetUid = $uid;
        $this->closeConfirmOpen = true;
    }

    public function cancelCloseProgram(): void
    {
        $this->closeConfirmOpen = false;
        $this->closeTargetUid = null;
    }

    public function executeCloseProgram(ManageSocialAssistanceProgram $action): void
    {
        abort_unless($this->closeTargetUid, 422);
        $this->transitionProgram($this->closeTargetUid, 'CLOSED', $action);
        $this->closeConfirmOpen = false;
        $this->closeTargetUid = null;
    }

    public function reviewDirectly(string $applicationUid, string $action): void
    {
        $this->detailUid = $applicationUid;
        $this->openReview($action);
    }

    public function distributeDirectly(string $applicationUid): void
    {
        $this->detailUid = $applicationUid;
        $this->openDistribution();
    }

    public function submitAllDrafts(ManageSocialAssistanceApplication $action): void
    {
        abort_unless($this->selectedProgramUid, 422);
        abort_unless($this->user()->hasPermission('bansos.submit'), 403);
        $program = $this->program($this->selectedProgramUid);
        $drafts = $program->applications()->whereIn('status', ['DRAFT', 'REVISION_REQUIRED'])->get();
        if ($drafts->isEmpty()) {
            $this->fail('Tidak ada calon penerima berstatus Draf untuk diajukan.');

            return;
        }
        $count = 0;
        $firstError = null;
        foreach ($drafts as $draft) {
            try {
                $action->submit($this->user(), $draft);
                $count++;
            } catch (ValidationException $exception) {
                $firstError ??= collect($exception->errors())->flatten()->first();
            }
        }
        if ($count === 0 && $firstError) {
            $this->fail($firstError);

            return;
        }
        if ($firstError) {
            $this->success("Sebanyak {$count} dari {$drafts->count()} calon berhasil diajukan. Sebagian tertunda: {$firstError}");

            return;
        }
        $this->success("Sebanyak {$count} calon penerima berhasil diajukan untuk verifikasi.");
    }

    public function openEdit(string $uid): void
    {
        $isEditingProgram = $this->section === 'bansos_programs'
            && (! $this->selectedProgramUid || $uid === $this->selectedProgramUid);

        if ($isEditingProgram) {
            abort_unless($this->user()->hasPermission('bansos.manage'), 403);
            $record = $this->program($uid);
            $this->formType = 'program';
            $this->form = $record->only([
                'code', 'name', 'category', 'source_level', 'source_name', 'benefit_type', 'distribution_unit',
                'default_benefit_value', 'recipient_quota', 'period_label', 'eligibility_notes', 'requires_musdes',
                'required_special_category', 'target_recipient_type', 'criteria_family_head_only', 'criteria_min_age',
                'criteria_max_age', 'criteria_max_income', 'criteria_max_decile', 'criteria_gender', 'criteria_disability_only',
            ]);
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
        try {
            $action->transition($this->user(), $this->program($uid), $target);
            $this->success('Status program berhasil diperbarui.');
        } catch (ValidationException $exception) {
            $this->fail((string) (collect($exception->errors())->flatten()->first() ?: 'Status program tidak dapat diperbarui.'));
        }
    }

    public function confirmSubmitApplication(string $uid): void
    {
        abort_unless($this->user()->hasPermission('bansos.submit'), 403);
        $record = $this->application($uid);
        $name = $record->recipient_type === 'INDIVIDUAL'
            ? ($record->resident?->full_name ?? 'Calon Penerima')
            : ($record->familyCard->head?->full_name ?? 'Keluarga');
        $cardNumber = $record->familyCard->number;

        $this->actionConfirmType = 'submit';
        $this->actionConfirmUid = $uid;
        $this->actionConfirmTitle = 'Ajukan Calon ke Tahap Verifikasi?';
        $this->actionConfirmMessage = "Calon penerima atas nama {$name} (KK {$cardNumber}) akan diteruskan ke Sekretaris Desa / Kasi Kesejahteraan untuk diverifikasi.";
        $this->actionConfirmNote = '<strong>Catatan:</strong> Selama belum diproses verifikator, Anda masih dapat menarik kembali pengajuan ini dengan tombol <strong>Batal Ajukan</strong>.';
        $this->actionConfirmButtonLabel = 'Ya, Ajukan Verifikasi';
        $this->actionConfirmVariant = 'primary';
        $this->actionConfirmOpen = true;
    }

    public function confirmSubmitAllDrafts(): void
    {
        abort_unless($this->selectedProgramUid, 422);
        abort_unless($this->user()->hasPermission('bansos.submit'), 403);
        $program = $this->program($this->selectedProgramUid);
        $count = $program->applications()->whereIn('status', ['DRAFT', 'REVISION_REQUIRED'])->count();

        if ($count === 0) {
            $this->fail('Tidak ada calon penerima berstatus Draf untuk diajukan.');

            return;
        }

        $this->actionConfirmType = 'submit_all';
        $this->actionConfirmUid = null;
        $this->actionConfirmTitle = "Ajukan Semua Draf ke Verifikasi ({$count} Calon)?";
        $this->actionConfirmMessage = "Sebanyak {$count} calon penerima berstatus Draf pada program {$program->name} akan diajukan sekaligus ke tahap verifikasi.";
        $this->actionConfirmNote = '<strong>Catatan:</strong> Pengajuan yang belum diverifikasi tetap dapat dibatalkan satu per satu melalui tombol <strong>Batal Ajukan</strong>.';
        $this->actionConfirmButtonLabel = "Ya, Ajukan Semua ({$count})";
        $this->actionConfirmVariant = 'primary';
        $this->actionConfirmOpen = true;
    }

    public function confirmCancelSubmission(string $uid): void
    {
        abort_unless($this->user()->hasPermission('bansos.submit') || $this->user()->hasPermission('bansos.manage'), 403);
        $record = $this->application($uid);
        $name = $record->recipient_type === 'INDIVIDUAL'
            ? ($record->resident?->full_name ?? 'Calon Penerima')
            : ($record->familyCard->head?->full_name ?? 'Keluarga');
        $cardNumber = $record->familyCard->number;

        $this->actionConfirmType = 'cancel_submit';
        $this->actionConfirmUid = $uid;
        $this->actionConfirmTitle = 'Tarik Pengajuan ke Draf?';
        $this->actionConfirmMessage = "Pengajuan atas nama {$name} (KK {$cardNumber}) akan ditarik dari antrean verifikasi dan dikembalikan ke status Draf.";
        $this->actionConfirmNote = '<strong>Catatan:</strong> Data calon tetap tersimpan di daftar sebagai Draf agar dapat diedit atau diajukan kembali.';
        $this->actionConfirmButtonLabel = 'Ya, Kembalikan ke Draf';
        $this->actionConfirmVariant = 'warning';
        $this->actionConfirmOpen = true;
    }

    public function confirmRemoveCandidate(string $uid): void
    {
        abort_unless($this->user()->hasPermission('bansos.submit') || $this->user()->hasPermission('bansos.manage'), 403);
        $record = $this->application($uid);
        $name = $record->recipient_type === 'INDIVIDUAL'
            ? ($record->resident?->full_name ?? 'Calon Penerima')
            : ($record->familyCard->head?->full_name ?? 'Keluarga');
        $cardNumber = $record->familyCard->number;

        $this->actionConfirmType = 'remove_candidate';
        $this->actionConfirmUid = $uid;
        $this->actionConfirmTitle = 'Batalkan & Hapus dari Daftar Calon?';
        $this->actionConfirmMessage = "Calon penerima atas nama {$name} (KK {$cardNumber}) akan dibatalkan dan dihapus permanen dari daftar calon penerima program {$record->program->name}.";
        $this->actionConfirmNote = '<strong>Peringatan:</strong> Data pengajuan ini akan dihapus dari daftar calon penerima. Jika di kemudian hari diperlukan, warga tersebut dapat dijaring atau didaftarkan kembali.';
        $this->actionConfirmButtonLabel = 'Ya, Batalkan & Hapus';
        $this->actionConfirmVariant = 'danger';
        $this->actionConfirmOpen = true;
    }

    public function cancelActionConfirm(): void
    {
        $this->actionConfirmOpen = false;
        $this->actionConfirmType = '';
        $this->actionConfirmUid = null;
        $this->actionConfirmTitle = '';
        $this->actionConfirmMessage = '';
        $this->actionConfirmNote = '';
        $this->actionConfirmButtonLabel = '';
        $this->actionConfirmVariant = 'primary';
    }

    public function executeActionConfirm(ManageSocialAssistanceApplication $action): void
    {
        $type = $this->actionConfirmType;
        $uid = $this->actionConfirmUid;
        $this->cancelActionConfirm();

        if ($type === 'submit' && $uid) {
            $this->submitApplication($uid, $action);
        } elseif ($type === 'submit_all') {
            $this->submitAllDrafts($action);
        } elseif ($type === 'cancel_submit' && $uid) {
            $this->cancelSubmission($uid, $action);
        } elseif ($type === 'remove_candidate' && $uid) {
            $this->removeCandidate($uid, $action);
        }
    }

    public function submitApplication(string $uid, ManageSocialAssistanceApplication $action): void
    {
        try {
            $action->submit($this->user(), $this->application($uid));
            $this->success('Calon penerima berhasil diajukan untuk verifikasi.');
        } catch (ValidationException $exception) {
            $this->fail((string) (collect($exception->errors())->flatten()->first() ?: 'Calon penerima belum dapat diajukan untuk verifikasi.'));
        }
    }

    public function cancelSubmission(string $uid, ManageSocialAssistanceApplication $action): void
    {
        try {
            $action->cancelSubmission($this->user(), $this->application($uid));
            $this->success('Pengajuan verifikasi dibatalkan dan dikembalikan ke status Draf.');
        } catch (ValidationException $exception) {
            $this->fail((string) (collect($exception->errors())->flatten()->first() ?: 'Pengajuan tidak dapat dibatalkan.'));
        }
    }

    public function removeCandidate(string $uid, ManageSocialAssistanceApplication $action): void
    {
        try {
            $action->removeCandidate($this->user(), $this->application($uid));
            if ($this->detailUid === $uid) {
                $this->detailUid = null;
            }
            $this->success('Calon penerima berhasil dibatalkan dan dihapus dari daftar.');
        } catch (ValidationException $exception) {
            $this->fail((string) (collect($exception->errors())->flatten()->first() ?: 'Calon penerima tidak dapat dihapus dari daftar.'));
        }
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

    public function openCandidateScreening(?string $programUid = null): void
    {
        abort_unless($this->user()->hasPermission('bansos.submit') || $this->user()->hasPermission('bansos.manage'), 403);
        abort_unless($this->villageId, 422);

        $programs = SocialAssistanceProgram::query()
            ->where('village_id', $this->villageId)
            ->whereIn('status', ['DRAFT', 'OPEN'])
            ->orderByDesc('starts_at')
            ->get();

        if ($programs->isEmpty()) {
            $this->error = 'Belum ada program bantuan yang aktif atau dibuka.';
            return;
        }

        $targetProgram = $programUid ? $programs->firstWhere('uid', $programUid) : $programs->first();
        if (! $targetProgram) {
            $targetProgram = $programs->first();
        }

        $this->screeningProgramUid = $targetProgram->uid;
        $this->loadScreeningFiltersFromProgram($targetProgram);
        $this->selectedCandidateKeys = [];
        $this->screeningOpen = true;
    }

    public function closeCandidateScreening(): void
    {
        $this->screeningOpen = false;
        $this->screeningProgramUid = null;
        $this->selectedCandidateKeys = [];
    }

    public function updatedScreeningProgramUid(): void
    {
        if (! $this->screeningProgramUid) {
            return;
        }
        $program = SocialAssistanceProgram::query()
            ->where('village_id', $this->villageId)
            ->where('uid', $this->screeningProgramUid)
            ->first();

        if ($program) {
            $this->loadScreeningFiltersFromProgram($program);
            $this->selectedCandidateKeys = [];
        }
    }

    private function loadScreeningFiltersFromProgram(SocialAssistanceProgram $program): void
    {
        $this->screeningFilters = [
            'target_type' => $program->target_recipient_type ?: 'FAMILY',
            'head_only' => (bool) $program->criteria_family_head_only,
            'min_age' => $program->criteria_min_age,
            'max_age' => $program->criteria_max_age,
            'max_income' => $program->criteria_max_income,
            'max_decile' => $program->criteria_max_decile,
            'gender' => $program->criteria_gender ?: '',
            'disability_only' => (bool) $program->criteria_disability_only,
            'hamlet_id' => '',
            'search' => '',
            'sort_by' => ($program->category === 'ELDERLY' || ($program->criteria_min_age ?? 0) >= 55) ? 'age_desc' : 'income_asc',
        ];
    }

    public function toggleCandidateSelection(string $key): void
    {
        if (in_array($key, $this->selectedCandidateKeys, true)) {
            $this->selectedCandidateKeys = array_values(array_diff($this->selectedCandidateKeys, [$key]));
        } else {
            $this->selectedCandidateKeys[] = $key;
        }
    }

    public function toggleSelectAllCandidates(): void
    {
        $candidates = $this->getScreenedCandidates();
        $allKeys = $candidates->pluck('key')->all();

        if (count($this->selectedCandidateKeys) >= count($allKeys) && ! empty($allKeys)) {
            $this->selectedCandidateKeys = [];
        } else {
            $this->selectedCandidateKeys = $allKeys;
        }
    }

    public function enrollSelectedCandidates(ManageSocialAssistanceApplication $applicationAction): void
    {
        abort_unless($this->user()->hasPermission('bansos.submit') || $this->user()->hasPermission('bansos.manage'), 403);
        if (empty($this->selectedCandidateKeys)) {
            $this->error = 'Pilih sedikitnya satu kandidat yang akan didaftarkan.';
            return;
        }

        $program = SocialAssistanceProgram::query()
            ->where('village_id', $this->villageId)
            ->where('uid', $this->screeningProgramUid)
            ->firstOrFail();

        $candidates = $this->getScreenedCandidates()->keyBy('key');
        $enrolledCount = 0;

        DB::transaction(function () use ($program, $candidates, &$enrolledCount, $applicationAction): void {
            foreach ($this->selectedCandidateKeys as $key) {
                $candidate = $candidates->get($key);
                if (! $candidate) {
                    continue;
                }

                $payload = [
                    'social_assistance_program_id' => $program->id,
                    'family_card_id' => $candidate['family_card_id'],
                    'recipient_type' => $candidate['type'],
                    'resident_id' => $candidate['resident_id'],
                    'family_socioeconomic_profile_id' => $candidate['ddk_profile_id'],
                    'special_population_record_id' => $candidate['special_record_id'],
                    'source' => 'VILLAGE_DATA',
                    'requested_value' => $program->default_benefit_value ?: 300000,
                    'eligibility_notes' => 'Terjaring otomatis kriteria: ' . implode(', ', $candidate['badges']),
                    'proposal_notes' => 'Penjaringan sistem Smart Village mandiri berdasarkan data kependudukan dan DDK.',
                ];

                $applicationAction->saveDraft($this->user(), $payload);
                $enrolledCount++;
            }
        });

        $this->screeningOpen = false;
        $this->selectedCandidateKeys = [];
        if ($this->selectedProgramUid) {
            $this->screeningProgramUid = $this->selectedProgramUid;
            $this->programSubTab = 'recipients';
        } else {
            $this->screeningProgramUid = null;
        }
        $this->success("Berhasil mendaftarkan {$enrolledCount} kandidat ke status Draf. Klik 'Ajukan Verifikasi' untuk melanjutkan ke tahap verifikasi.");
    }

    public function getScreenedCandidates(): Collection
    {
        if (! $this->villageId || ! $this->screeningProgramUid) {
            return collect();
        }

        $program = SocialAssistanceProgram::query()
            ->where('village_id', $this->villageId)
            ->where('uid', $this->screeningProgramUid)
            ->first();

        if (! $program) {
            return collect();
        }

        $existingKeys = SocialAssistanceApplication::query()
            ->where('social_assistance_program_id', $program->id)
            ->whereNotIn('status', ['REJECTED'])
            ->pluck('active_recipient_key')
            ->filter()
            ->all();

        $targetType = $this->screeningFilters['target_type'] ?? $program->target_recipient_type ?? 'FAMILY';
        $headOnly = $this->screeningFilters['head_only'] ?? $program->criteria_family_head_only;
        $minAge = $this->screeningFilters['min_age'] ?? $program->criteria_min_age;
        $maxAge = $this->screeningFilters['max_age'] ?? $program->criteria_max_age;
        $maxIncome = $this->screeningFilters['max_income'] ?? $program->criteria_max_income;
        $maxDecile = $this->screeningFilters['max_decile'] ?? $program->criteria_max_decile;
        $gender = $this->screeningFilters['gender'] ?? $program->criteria_gender;
        $disabilityOnly = $this->screeningFilters['disability_only'] ?? $program->criteria_disability_only;
        $hamletId = $this->screeningFilters['hamlet_id'] ?? null;
        $search = trim($this->screeningFilters['search'] ?? '');
        $sortBy = $this->screeningFilters['sort_by'] ?? 'income_asc';

        if ($targetType === 'FAMILY' || $headOnly) {
            $query = FamilyCard::query()
                ->where('family_cards.village_id', $this->villageId)
                ->where('family_cards.status', 'ACTIVE')
                ->whereHas('head', fn ($q) => $q->where('life_status', 'ALIVE')->where('verification_status', 'VERIFIED'))
                ->with([
                    'head',
                    'hamlet',
                    'socioeconomicProfiles' => fn ($q) => $q->latest('assessed_at')->latest('version'),
                    'decileRecords' => fn ($q) => $q->latest('source_date'),
                ]);

            if ($hamletId) {
                $query->where('family_cards.hamlet_id', $hamletId);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('family_cards.number', 'like', "%{$search}%")
                        ->orWhereHas('head', fn ($h) => $h->where('full_name', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"));
                });
            }

            $families = $query->get();
            $candidates = collect();

            foreach ($families as $family) {
                $key = 'F:' . $family->id;
                if (in_array($key, $existingKeys, true)) {
                    continue;
                }

                $head = $family->head;
                if (! $head) {
                    continue;
                }

                $age = $head->birth_date ? \Carbon\Carbon::parse($head->birth_date)->age : null;
                $latestProfile = $family->socioeconomicProfiles->first();
                $income = $latestProfile?->monthly_income ?? $head->monthly_income ?? 0;
                $latestDecile = $family->decileRecords->first()?->decile;

                if ($minAge !== null && $minAge !== '' && ($age === null || $age < (int) $minAge)) {
                    continue;
                }
                if ($maxAge !== null && $maxAge !== '' && ($age === null || $age > (int) $maxAge)) {
                    continue;
                }
                if ($gender && $head->gender !== $gender) {
                    continue;
                }
                if ($maxIncome !== null && $maxIncome !== '' && $income > (int) $maxIncome) {
                    continue;
                }
                if ($maxDecile !== null && $maxDecile !== '' && ($latestDecile === null || $latestDecile > (int) $maxDecile)) {
                    continue;
                }
                if ($disabilityOnly && ! ($head->has_disability || ! empty($head->disability_description))) {
                    continue;
                }

                $badges = ['Kepala Keluarga'];
                if ($head->has_disability) {
                    $badges[] = 'Disabilitas: ' . ($head->disability_description ?: 'Ya');
                }
                if ($age !== null) {
                    $badges[] = "Usia {$age} thn";
                }
                if ($latestDecile !== null) {
                    $badges[] = "Desil {$latestDecile}";
                }
                if ($income > 0) {
                    $badges[] = 'Rp ' . number_format($income, 0, ',', '.');
                } else {
                    $badges[] = 'Tanpa Penghasilan';
                }

                $candidates->push([
                    'key' => $key,
                    'type' => 'FAMILY',
                    'family_card_id' => $family->id,
                    'resident_id' => null,
                    'name' => $head->full_name,
                    'nik' => $head->nik,
                    'family_card_number' => $family->number,
                    'relationship_label' => 'Kepala Keluarga',
                    'age' => $age,
                    'gender' => $head->gender === 'MALE' ? 'Laki-laki' : 'Perempuan',
                    'hamlet' => $family->hamlet?->name ?? 'Dusun Induk',
                    'address' => $family->address,
                    'decile' => $latestDecile,
                    'income' => $income,
                    'ddk_profile_id' => $latestProfile?->id,
                    'special_record_id' => null,
                    'badges' => $badges,
                ]);
            }
        } else {
            $query = Resident::query()
                ->where('residents.village_id', $this->villageId)
                ->where('residents.life_status', 'ALIVE')
                ->where('residents.verification_status', 'VERIFIED')
                ->with([
                    'familyCard.hamlet',
                    'familyCard.socioeconomicProfiles' => fn ($q) => $q->latest('assessed_at')->latest('version'),
                    'familyCard.decileRecords' => fn ($q) => $q->latest('source_date'),
                ]);

            if ($hamletId) {
                $query->whereHas('familyCard', fn ($fc) => $fc->where('hamlet_id', $hamletId));
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('residents.full_name', 'like', "%{$search}%")
                        ->orWhere('residents.nik', 'like', "%{$search}%")
                        ->orWhere('residents.family_card_number', 'like', "%{$search}%");
                });
            }

            $residents = $query->get();
            $candidates = collect();

            foreach ($residents as $resident) {
                $key = 'R:' . $resident->id;
                if (in_array($key, $existingKeys, true)) {
                    continue;
                }

                $age = $resident->birth_date ? \Carbon\Carbon::parse($resident->birth_date)->age : null;
                $family = $resident->familyCard;
                $latestProfile = $family?->socioeconomicProfiles->first();
                $income = $resident->monthly_income ?? $latestProfile?->monthly_income ?? 0;
                $latestDecile = $family?->decileRecords->first()?->decile;

                if ($minAge !== null && $minAge !== '' && ($age === null || $age < (int) $minAge)) {
                    continue;
                }
                if ($maxAge !== null && $maxAge !== '' && ($age === null || $age > (int) $maxAge)) {
                    continue;
                }
                if ($gender && $resident->gender !== $gender) {
                    continue;
                }
                if ($maxIncome !== null && $maxIncome !== '' && $income > (int) $maxIncome) {
                    continue;
                }
                if ($maxDecile !== null && $maxDecile !== '' && ($latestDecile === null || $latestDecile > (int) $maxDecile)) {
                    continue;
                }
                if ($disabilityOnly && ! ($resident->has_disability || ! empty($resident->disability_description))) {
                    continue;
                }

                $relLabel = [
                    'HEAD' => 'Kepala Keluarga',
                    'SPOUSE' => 'Istri/Suami',
                    'CHILD' => 'Anak',
                    'PARENT' => 'Orang Tua',
                ][$resident->family_relationship] ?? 'Lainnya';

                $badges = [$relLabel];
                if ($resident->has_disability) {
                    $badges[] = 'Disabilitas: ' . ($resident->disability_description ?: 'Ya');
                }
                if ($age !== null) {
                    $badges[] = "Usia {$age} thn";
                }
                if ($latestDecile !== null) {
                    $badges[] = "Desil {$latestDecile}";
                }
                if ($income > 0) {
                    $badges[] = 'Rp ' . number_format($income, 0, ',', '.');
                } else {
                    $badges[] = 'Tanpa Penghasilan';
                }

                $candidates->push([
                    'key' => $key,
                    'type' => 'INDIVIDUAL',
                    'family_card_id' => $resident->family_card_id,
                    'resident_id' => $resident->id,
                    'name' => $resident->full_name,
                    'nik' => $resident->nik,
                    'family_card_number' => $resident->family_card_number,
                    'relationship_label' => $relLabel,
                    'age' => $age,
                    'gender' => $resident->gender === 'MALE' ? 'Laki-laki' : 'Perempuan',
                    'hamlet' => $family?->hamlet?->name ?? 'Dusun Induk',
                    'address' => $resident->current_address ?: ($family?->address ?? '-'),
                    'decile' => $latestDecile,
                    'income' => $income,
                    'ddk_profile_id' => $latestProfile?->id,
                    'special_record_id' => null,
                    'badges' => $badges,
                ]);
            }
        }

        return match ($sortBy) {
            'income_asc' => $candidates->sortBy('income')->values(),
            'income_desc' => $candidates->sortByDesc('income')->values(),
            'decile_asc' => $candidates->sortBy(fn ($c) => $c['decile'] ?? 99)->values(),
            'age_desc' => $candidates->sortByDesc('age')->values(),
            'age_asc' => $candidates->sortBy('age')->values(),
            'name_asc' => $candidates->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            default => $candidates->sortBy('income')->values(),
        };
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

        $screeningProgram = $this->screeningProgramUid
            ? SocialAssistanceProgram::query()->where('village_id', $this->villageId)->where('uid', $this->screeningProgramUid)->first()
            : null;

        $selectedProgram = $this->selectedProgramUid
            ? $this->program($this->selectedProgramUid)
            : null;
        $selectedProgramStats = $this->selectedProgramStats($selectedProgram);

        return view('livewire.social-assistance-workspace', [
            'table' => $table, 'detail' => $detail, 'villageOptions' => $this->villageOptions($scope),
            'families' => $families, 'programs' => $this->villageId ? SocialAssistanceProgram::query()->where('village_id', $this->villageId)->orderByDesc('starts_at')->get() : collect(),
            'members' => $selectedCard ? $selectedCard->members()->where('life_status', 'ALIVE')->where('verification_status', 'VERIFIED')->orderBy('full_name')->get() : collect(),
            'profiles' => $cardId ? FamilySocioeconomicProfile::query()->where('family_card_id', $cardId)->latest('assessed_at')->latest('version')->get() : collect(),
            'specialRecords' => $cardId ? SpecialPopulationRecord::query()->where('status', 'APPROVED')->where(fn (Builder $query) => $query->where('family_card_id', $cardId)->orWhereHas('resident', fn (Builder $resident) => $resident->where('family_card_id', $cardId)))->get() : collect(),
            'catalog' => SocialAssistanceCatalog::all(),
            'screenedCandidates' => ($this->screeningOpen || ($this->selectedProgramUid && $this->programSubTab === 'screening')) ? $this->getScreenedCandidates() : collect(),
            'screeningProgram' => $screeningProgram ?? $selectedProgram,
            'selectedProgram' => $selectedProgram,
            'selectedProgramStats' => $selectedProgramStats,
            'hamlets' => $this->villageId ? (Village::find($this->villageId)?->hamlets()->where('is_active', true)->get() ?? collect()) : collect(),
        ]);
    }

    private function table(): array
    {
        if (! $this->villageId) {
            return ['rows' => collect(), 'total' => 0, 'page' => 1, 'lastPage' => 1];
        }

        if ($this->selectedProgramUid) {
            $program = $this->program($this->selectedProgramUid);
            $query = SocialAssistanceApplication::query()
                ->where('social_assistance_program_id', $program->id)
                ->with(['program', 'familyCard.head', 'resident'])
                ->withSum('activeDistributions as distributed_value', 'value');

            if ($this->programStatusFilter) {
                if ($this->programStatusFilter === 'DRAFT') {
                    $query->whereIn('status', ['DRAFT', 'REVISION_REQUIRED']);
                } else {
                    $query->where('status', $this->programStatusFilter);
                }
            }

            if ($this->search) {
                $query->where(fn (Builder $q) => $q->whereHas('familyCard', fn (Builder $c) => $c->where('number', 'like', '%'.$this->search.'%'))
                    ->orWhereHas('resident', fn (Builder $r) => $r->where('full_name', 'like', '%'.$this->search.'%')));
            }

            $total = $query->count();
            $last = max(1, (int) ceil($total / 10));
            $this->page = min($this->page, $last);

            return ['rows' => $query->latest('id')->forPage($this->page, 10)->get(), 'total' => $total, 'page' => $this->page, 'lastPage' => $last];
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

    private function selectedProgramStats(?SocialAssistanceProgram $program): array
    {
        if (! $program) {
            return [];
        }

        $base = SocialAssistanceApplication::query()->where('social_assistance_program_id', $program->id);

        return [
            'total' => (clone $base)->count(),
            'quota' => $program->recipient_quota,
            'draft' => (clone $base)->whereIn('status', ['DRAFT', 'REVISION_REQUIRED'])->count(),
            'submitted' => (clone $base)->where('status', 'SUBMITTED')->count(),
            'verified' => (clone $base)->where('status', 'VERIFIED')->count(),
            'approved' => (clone $base)->where('status', 'APPROVED')->count(),
            'distributed' => (clone $base)->whereIn('status', ['PARTIALLY_DISTRIBUTED', 'DISTRIBUTED'])->count(),
            'rejected' => (clone $base)->where('status', 'REJECTED')->count(),
        ];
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

    private function fail(string $message): void
    {
        $this->error = $message;
        $this->notice = null;
        $this->flash++;
    }

    private function user(): User
    {
        return auth()->user();
    }

    public function switchSection(string $section): void
    {
        abort_unless(in_array($section, $this->sections(), true), 404);
        $this->section = $section === 'bansos' ? 'bansos_programs' : $section;
        $this->selectedProgramUid = null;
        $this->page = 1;
        $this->search = '';
        $this->status = '';
    }

    private function sections(): array
    {
        return ['bansos', 'bansos_programs', 'bansos_recipients', 'bansos_verification', 'bansos_distributions', 'bansos_reports'];
    }
}
