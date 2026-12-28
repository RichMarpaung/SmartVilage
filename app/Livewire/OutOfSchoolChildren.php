<?php

namespace App\Livewire;

use App\Models\Hamlet;
use App\Models\OutOfSchoolChild;
use App\Models\Resident;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\PopulationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

class OutOfSchoolChildren extends Component
{
    public const SECTIONS = [
        'ats_dashboard' => 'Ringkasan & Deteksi Usia',
        'ats_statistics' => 'Statistik',
        'ats_records' => 'Data Anak Tidak Sekolah',
        'ats_schooling' => 'Anak Bersekolah',
        'ats_followups' => 'Tindak Lanjut & Rekap',
    ];

    public string $section = 'ats_dashboard';

    public string $radarMode = 'mismatch';

    public string $recordMode = 'ats';

    public string $search = '';

    public string $levelFilter = '';

    public string $villageFilter = '';

    public string $categoryFilter = '';

    public string $hamletFilter = '';

    public string $followUpStatusFilter = '';

    public string $followUpPlanFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public bool $followUpModalOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public ?int $detailResidentId = null;

    public string $residentSearch = '';

    public string $selectedResidentLabel = '';

    public array $form = [];

    public array $followUpForm = [];

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    private ?array $cachedSummary = null;

    public function mount(string $section = 'ats_dashboard'): void
    {
        $this->authorizeView();
        $this->section = array_key_exists($section, self::SECTIONS) ? $section : 'ats_dashboard';
        $this->form = $this->defaultForm();
        $this->followUpForm = $this->defaultFollowUpForm();
    }

    public function switchSection(string $section): void
    {
        abort_unless(array_key_exists($section, self::SECTIONS), 404);
        $this->section = $section;
        $this->page = 1;
        $this->closeForm();
        $this->closeFollowUpModal();
        $this->closeDetail();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedRadarMode(): void
    {
        $this->page = 1;
    }

    public function updatedRecordMode(): void
    {
        $this->page = 1;
    }

    public function updatedLevelFilter(): void
    {
        $this->page = 1;
    }

    public function updatedVillageFilter(): void
    {
        $this->hamletFilter = '';
        $this->page = 1;
    }

    public function updatedCategoryFilter(): void
    {
        $this->page = 1;
    }

    public function updatedHamletFilter(): void
    {
        $this->page = 1;
    }

    public function updatedFollowUpStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedFollowUpPlanFilter(): void
    {
        $this->page = 1;
    }

    public function updatedResidentSearch(): void
    {
        if ($this->residentSearch !== $this->selectedResidentLabel) {
            $this->form['resident_id'] = '';
            $this->selectedResidentLabel = '';
        }
    }

    public function updatedFormCategory(string $value): void
    {
        $level = (string) ($this->form['education_level'] ?? 'SD');
        $currentEducation = $this->selectedResidentEducation();

        if ($value === 'ACTIVE_SCHOOL') {
            $this->form['follow_up_status'] = 'RESOLVED';
            $this->form['last_grade'] = 'Aktif Bersekolah Sesuai Jenjang';
            $this->form['reason'] = 'DATA_UNUPDATED';
            $this->form['sync_resident_education'] = true;
        }

        $this->form['resident_education_target'] = $this->suggestedResidentEducation($level, $value, $currentEducation);
    }

    public function updatedFormEducationLevel(string $value): void
    {
        $category = (string) ($this->form['category'] ?? 'DROPPED_OUT');
        $currentEducation = $this->selectedResidentEducation();

        $this->form['resident_education_target'] = $this->suggestedResidentEducation($value, $category, $currentEducation);
    }

    public function updatedFollowUpFormEducationLevel(string $value): void
    {
        $this->refreshFollowUpResidentEducationTarget();
    }

    public function updatedFollowUpFormFollowUpStatus(string $value): void
    {
        $this->refreshFollowUpResidentEducationTarget();
    }

    public function updatedFollowUpFormMarkActiveSchool(mixed $value): void
    {
        if (! empty($value)) {
            $this->followUpForm['follow_up_status'] = 'RESOLVED';
            $this->followUpForm['sync_resident_education'] = true;
        }

        $this->refreshFollowUpResidentEducationTarget();
    }

    public function nextPage(): void
    {
        $lastPage = match ($this->section) {
            'ats_dashboard' => $this->radarTableData()['lastPage'],
            'ats_schooling' => $this->schoolChildrenTableData()['lastPage'],
            'ats_followups' => $this->followUpsTableData()['lastPage'],
            default => $this->recordsTableData()['lastPage'],
        };

        if ($this->page < $lastPage) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function openCreate(?int $residentId = null, ?string $presetCategory = null): void
    {
        $this->authorizeManage();
        $this->editingUid = null;
        $this->form = $this->defaultForm();
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';

        if ($residentId !== null) {
            $resident = $this->scopedSchoolAgeResidents()->with('outOfSchoolChild')->findOrFail($residentId);
            if ($resident->outOfSchoolChild) {
                $this->openEdit($resident->outOfSchoolChild->uid, $presetCategory);

                return;
            }
            $this->applyResidentToForm($resident, $presetCategory);
        }

        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openEdit(string $uid, ?string $overrideCategory = null): void
    {
        $this->authorizeManage();
        $record = $this->findRecord($uid);
        $resident = $record->resident;

        $this->editingUid = $record->uid;
        $this->form = [
            'resident_id' => (string) $record->resident_id,
            'category' => $overrideCategory ?: $record->category,
            'education_level' => $record->education_level,
            'last_grade' => $record->last_grade ?? '',
            'last_school_name' => $record->last_school_name ?? '',
            'dropout_year' => $record->dropout_year ? (string) $record->dropout_year : '',
            'reason' => $record->reason ?? ($overrideCategory === 'ACTIVE_SCHOOL' ? 'DATA_UNUPDATED' : 'ECONOMIC'),
            'reason_notes' => $record->reason_notes ?? '',
            'follow_up_status' => $overrideCategory === 'ACTIVE_SCHOOL' ? 'RESOLVED' : $record->follow_up_status,
            'follow_up_plan' => $record->follow_up_plan ?? ($overrideCategory === 'ACTIVE_SCHOOL' ? 'DATA_SYNC' : 'RETURN_FORMAL'),
            'target_institution_name' => $record->target_institution_name ?? '',
            'follow_up_notes' => $record->follow_up_notes ?? '',
            'assessed_at' => $record->assessed_at?->format('Y-m-d') ?? today()->format('Y-m-d'),
            'sync_resident_education' => true,
            'resident_education_target' => $this->suggestedResidentEducation($record->education_level, $overrideCategory ?: $record->category, $resident?->education),
        ];

        if ($resident) {
            $age = (int) ($resident->birth_date?->age ?? 0);
            $this->selectedResidentLabel = "{$resident->full_name} · {$resident->nik} ({$age} thn)";
            $this->residentSearch = $this->selectedResidentLabel;
        }

        $this->formOpen = true;
        $this->resetValidation();
    }

    public function selectResident(int $id): void
    {
        $this->authorizeManage();
        $resident = $this->scopedSchoolAgeResidents()->with('outOfSchoolChild')->findOrFail($id);

        if ($resident->outOfSchoolChild && ! $this->editingUid) {
            $this->openEdit($resident->outOfSchoolChild->uid);

            return;
        }

        $this->applyResidentToForm($resident);
        $this->resetValidation(['form.resident_id']);
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->form = $this->defaultForm();
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeManage();
        $validated = $this->validate($this->rules(), $this->validationMessages())['form'];

        $resident = $this->scopedSchoolAgeResidents()->findOrFail((int) $validated['resident_id']);
        $user = $this->user();

        $existing = $this->editingUid
            ? $this->findRecord($this->editingUid)
            : OutOfSchoolChild::query()->where('resident_id', $resident->id)->first();

        $isActiveSchool = $validated['category'] === 'ACTIVE_SCHOOL';
        $followUpStatus = $isActiveSchool ? 'RESOLVED' : $validated['follow_up_status'];

        $payload = [
            'village_id' => $resident->village_id,
            'resident_id' => $resident->id,
            'family_card_id' => $resident->family_card_id,
            'category' => $validated['category'],
            'education_level' => $validated['education_level'],
            'last_grade' => $validated['last_grade'] !== '' ? $validated['last_grade'] : ($isActiveSchool ? 'Aktif Bersekolah Sesuai Jenjang' : null),
            'last_school_name' => $validated['last_school_name'] !== '' ? trim($validated['last_school_name']) : null,
            'dropout_year' => $validated['dropout_year'] !== '' ? (int) $validated['dropout_year'] : null,
            'reason' => $isActiveSchool ? 'DATA_UNUPDATED' : ($validated['reason'] ?: null),
            'reason_notes' => $validated['reason_notes'] !== '' ? trim($validated['reason_notes']) : null,
            'follow_up_status' => $followUpStatus,
            'follow_up_plan' => $validated['follow_up_plan'] !== '' ? $validated['follow_up_plan'] : null,
            'target_institution_name' => $validated['target_institution_name'] !== '' ? trim($validated['target_institution_name']) : null,
            'follow_up_notes' => $validated['follow_up_notes'] !== '' ? trim($validated['follow_up_notes']) : null,
            'assessed_at' => $validated['assessed_at'] ?: today()->format('Y-m-d'),
            'followed_up_at' => in_array($followUpStatus, ['HOME_VISIT', 'REFERRED_PKBM', 'RETURNED_FORMAL', 'RESOLVED'], true)
                ? ($existing?->followed_up_at ?? now())
                : null,
            'updated_by' => $user->id,
        ];

        if ($existing) {
            $existing->update($payload);
            $record = $existing;
            $action = 'ats_updated';
        } else {
            $record = OutOfSchoolChild::query()->create([
                ...$payload,
                'created_by' => $user->id,
            ]);
            $action = 'ats_created';
        }

        $syncedEducationLabel = null;
        if (! empty($validated['sync_resident_education'])) {
            $targetEducation = ! empty($validated['resident_education_target'])
                ? (string) $validated['resident_education_target']
                : $this->suggestedResidentEducation($record->education_level, $record->category, $resident->education);

            $schoolName = $isActiveSchool
                ? ($payload['last_school_name'] ?: $payload['target_institution_name'])
                : $payload['last_school_name'];

            $this->syncResidentEducation(
                resident: $resident,
                category: $record->category,
                targetEducation: $targetEducation,
                schoolName: $schoolName,
                schoolGrade: $payload['last_grade'],
            );

            $syncedEducationLabel = OutOfSchoolChild::RESIDENT_EDUCATION_LABELS[$targetEducation] ?? $targetEducation;
        }

        $this->logActivity(
            $action,
            $record,
            ($existing ? 'Memperbarui' : 'Mencatat').' data Anak Tidak Sekolah: '.$resident->full_name.' ('.(OutOfSchoolChild::CATEGORIES[$record->category] ?? $record->category).')',
        );

        $syncNote = $syncedEducationLabel ? " Pendidikan di Data Penduduk diperbarui menjadi {$syncedEducationLabel}." : '';
        $this->notice = ($isActiveSchool
            ? "Status pendidikan {$resident->full_name} berhasil dikonfirmasi sebagai Aktif Bersekolah."
            : ($existing
                ? "Data pemantauan pendidikan {$resident->full_name} berhasil diperbarui."
                : "Data Anak Tidak Sekolah untuk {$resident->full_name} berhasil disimpan.")).$syncNote;
        $this->error = null;
        $this->flash++;
        $this->closeForm();
    }

    public function openFollowUpModal(string $uid): void
    {
        $this->authorizeManage();
        $record = $this->findRecord($uid);

        $this->editingUid = $record->uid;
        $this->followUpForm = [
            'education_level' => $record->education_level,
            'follow_up_status' => $record->follow_up_status,
            'follow_up_plan' => $record->follow_up_plan ?? 'RETURN_FORMAL',
            'target_institution_name' => $record->target_institution_name ?? '',
            'follow_up_notes' => $record->follow_up_notes ?? '',
            'mark_active_school' => $record->category === 'ACTIVE_SCHOOL',
            'sync_resident_education' => true,
            'resident_education_target' => $this->suggestedResidentEducation(
                $record->education_level,
                in_array($record->follow_up_status, ['RETURNED_FORMAL', 'RESOLVED'], true) ? 'ACTIVE_SCHOOL' : $record->category,
                $record->resident?->education,
            ),
        ];
        $this->followUpModalOpen = true;
        $this->resetValidation();
    }

    public function closeFollowUpModal(): void
    {
        $this->followUpModalOpen = false;
        $this->editingUid = null;
        $this->followUpForm = $this->defaultFollowUpForm();
        $this->resetValidation();
    }

    public function saveFollowUp(): void
    {
        $this->authorizeManage();
        $record = $this->findRecord((string) $this->editingUid);

        $validated = $this->validate([
            'followUpForm.education_level' => ['nullable', Rule::in(array_keys(OutOfSchoolChild::EDUCATION_LEVELS))],
            'followUpForm.follow_up_status' => ['required', Rule::in(array_keys(OutOfSchoolChild::FOLLOW_UP_STATUSES))],
            'followUpForm.follow_up_plan' => ['nullable', Rule::in(array_keys(OutOfSchoolChild::FOLLOW_UP_PLANS))],
            'followUpForm.target_institution_name' => ['nullable', 'string', 'max:160'],
            'followUpForm.follow_up_notes' => ['nullable', 'string', 'max:1500'],
            'followUpForm.mark_active_school' => ['boolean'],
            'followUpForm.sync_resident_education' => ['boolean'],
            'followUpForm.resident_education_target' => ['nullable', Rule::in(array_keys(OutOfSchoolChild::RESIDENT_EDUCATION_LABELS))],
        ])['followUpForm'];

        $markActive = ! empty($validated['mark_active_school']) || in_array($validated['follow_up_status'], ['RETURNED_FORMAL', 'RESOLVED'], true);
        $newLevel = ! empty($validated['education_level']) ? (string) $validated['education_level'] : $record->education_level;
        $newCategory = ! empty($validated['mark_active_school']) ? 'ACTIVE_SCHOOL' : $record->category;
        $newFollowUpStatus = ! empty($validated['mark_active_school']) ? 'RESOLVED' : $validated['follow_up_status'];
        $targetInstitution = $validated['target_institution_name'] !== '' ? trim($validated['target_institution_name']) : null;

        $record->update([
            'education_level' => $newLevel,
            'category' => $newCategory,
            'follow_up_status' => $newFollowUpStatus,
            'follow_up_plan' => $validated['follow_up_plan'] ?: null,
            'target_institution_name' => $targetInstitution,
            'last_school_name' => $markActive && $targetInstitution ? $targetInstitution : $record->last_school_name,
            'follow_up_notes' => $validated['follow_up_notes'] !== '' ? trim($validated['follow_up_notes']) : null,
            'followed_up_at' => now(),
            'updated_by' => $this->user()->id,
        ]);

        $shouldSync = ! empty($validated['sync_resident_education']) || $markActive;
        $syncedEducationLabel = null;

        if ($shouldSync && $record->resident) {
            $effectiveCategory = $markActive ? 'ACTIVE_SCHOOL' : $newCategory;
            $targetEducation = ! empty($validated['resident_education_target'])
                ? (string) $validated['resident_education_target']
                : $this->suggestedResidentEducation($newLevel, $effectiveCategory, $record->resident->education);

            $this->syncResidentEducation(
                resident: $record->resident,
                category: $effectiveCategory,
                targetEducation: $targetEducation,
                schoolName: $targetInstitution ?: $record->last_school_name,
                schoolGrade: $markActive ? 'Aktif Bersekolah Sesuai Jenjang' : $record->last_grade,
            );

            $syncedEducationLabel = OutOfSchoolChild::RESIDENT_EDUCATION_LABELS[$targetEducation] ?? $targetEducation;
        }

        $this->logActivity(
            'ats_followup_updated',
            $record,
            'Memperbarui tindak lanjut ATS untuk '.($record->resident?->full_name ?? 'Penduduk').' menjadi '.(OutOfSchoolChild::FOLLOW_UP_STATUSES[$record->follow_up_status] ?? $record->follow_up_status),
        );

        $syncNote = $syncedEducationLabel ? " Pendidikan di Data Penduduk diperbarui menjadi {$syncedEducationLabel}." : '';
        $this->notice = 'Tindak lanjut pendampingan pendidikan berhasil diperbarui.'.$syncNote;
        $this->error = null;
        $this->flash++;
        $this->closeFollowUpModal();
    }

    public function openDetail(?string $uid = null, ?int $residentId = null): void
    {
        if ($uid) {
            $record = $this->findRecord($uid);
            $this->detailUid = $record->uid;
            $this->detailResidentId = $record->resident_id;

            return;
        }

        if ($residentId) {
            $resident = $this->scopedSchoolAgeResidents()->with('outOfSchoolChild')->findOrFail($residentId);
            $this->detailResidentId = $resident->id;
            $this->detailUid = $resident->outOfSchoolChild?->uid;
        }
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->detailResidentId = null;
    }

    public function delete(string $uid): void
    {
        $this->authorizeManage();
        $record = $this->findRecord($uid);
        $name = $record->resident?->full_name ?? 'Anak';

        $this->logActivity('ats_deleted', $record, "Menghapus catatan pemantauan ATS untuk {$name}");
        $record->delete();

        $this->notice = "Catatan pemantauan pendidikan untuk {$name} berhasil dihapus.";
        $this->error = null;
        $this->flash++;
    }

    public function render(): View
    {
        $selectedResident = ! empty($this->form['resident_id'])
            ? $this->scopedSchoolAgeResidents()
                ->with(['village', 'hamlet', 'neighborhoodUnit', 'familyCard'])
                ->find((int) $this->form['resident_id'])
            : null;

        $selectedResidentAnalysis = $selectedResident
            ? OutOfSchoolChild::analyzeResident($selectedResident)
            : null;

        $followUpRecord = $this->followUpModalOpen && $this->editingUid
            ? $this->findRecord($this->editingUid)
            : null;

        return view('livewire.out-of-school-children', [
            'sections' => self::SECTIONS,
            'categories' => OutOfSchoolChild::CATEGORIES,
            'atsCategories' => OutOfSchoolChild::ATS_CATEGORIES,
            'educationLevels' => OutOfSchoolChild::EDUCATION_LEVELS,
            'lastGrades' => OutOfSchoolChild::LAST_GRADES,
            'reasons' => OutOfSchoolChild::REASONS,
            'followUpStatuses' => OutOfSchoolChild::FOLLOW_UP_STATUSES,
            'followUpPlans' => OutOfSchoolChild::FOLLOW_UP_PLANS,
            'residentEducationLabels' => OutOfSchoolChild::RESIDENT_EDUCATION_LABELS,
            'villageOptions' => $this->villageOptions(),
            'isMultiVillage' => count($this->villageOptions()) > 1,
            'hamletOptions' => $this->hamletOptions(),
            'summary' => $this->summaryStats(),
            'radarTable' => $this->radarTableData(),
            'recordsTable' => $this->recordsTableData(),
            'schoolChildrenTable' => $this->schoolChildrenTableData(),
            'followUpsTable' => $this->followUpsTableData(),
            'residentOptions' => $this->formOpen ? $this->residentOptions() : [],
            'selectedResident' => $selectedResident,
            'selectedResidentAnalysis' => $selectedResidentAnalysis,
            'followUpRecord' => $followUpRecord,
            'detailData' => $this->detailModalData(),
            'canManage' => $this->canManage(),
        ]);
    }

    private function applyResidentToForm(Resident $resident, ?string $presetCategory = null): void
    {
        $analysis = OutOfSchoolChild::analyzeResident($resident);
        $category = $presetCategory ?: $analysis['suggested_category'];
        $isActiveSchool = $category === 'ACTIVE_SCHOOL';

        $this->form = [
            ...$this->defaultForm(),
            'resident_id' => (string) $resident->id,
            'category' => $category,
            'education_level' => $analysis['expected_level'],
            'last_grade' => $isActiveSchool ? 'Aktif Bersekolah Sesuai Jenjang' : $analysis['suggested_grade'],
            'reason' => $isActiveSchool ? 'DATA_UNUPDATED' : ($category === 'NEVER_SCHOOLED' ? 'FAMILY_ISSUE' : 'ECONOMIC'),
            'follow_up_status' => $isActiveSchool ? 'RESOLVED' : 'IDENTIFIED',
            'follow_up_plan' => $isActiveSchool
                ? 'DATA_SYNC'
                : match ($analysis['expected_level']) {
                    'PAUD', 'SD' => 'RETURN_FORMAL',
                    'SMP' => 'PKBM_PAKET_B',
                    default => 'PKBM_PAKET_C',
                },
            'sync_resident_education' => true,
            'resident_education_target' => $this->suggestedResidentEducation($analysis['expected_level'], $category, $resident->education),
        ];

        $this->selectedResidentLabel = "{$resident->full_name} · {$resident->nik} ({$analysis['age']} thn)";
        $this->residentSearch = $this->selectedResidentLabel;
    }

    private function suggestedResidentEducation(string $level, string $category, ?string $currentEducation): string
    {
        if ($category === 'ACTIVE_SCHOOL') {
            return match ($level) {
                'SD' => 'ELEMENTARY',
                'SMP' => 'JUNIOR_HIGH',
                'SMA_SMK' => 'SENIOR_HIGH',
                default => 'NONE',
            };
        }

        if ($category === 'NEVER_SCHOOLED') {
            return 'NONE';
        }

        return match ($level) {
            'SMP' => 'ELEMENTARY',
            'SMA_SMK' => 'JUNIOR_HIGH',
            default => 'NONE',
        };
    }

    private function syncResidentEducation(
        Resident $resident,
        string $category,
        string $targetEducation,
        ?string $schoolName = null,
        ?string $schoolGrade = null,
    ): void {
        $educationStatus = match ($category) {
            'ACTIVE_SCHOOL' => 'SEDANG_SEKOLAH',
            'NEVER_SCHOOLED' => 'BELUM_SEKOLAH',
            'DROPPED_OUT' => 'PUTUS_SEKOLAH',
            'NOT_CONTINUING' => 'TAMAT',
            default => $resident->education_status,
        };

        $updatePayload = [
            'education' => $targetEducation,
            'education_status' => $educationStatus,
        ];

        if ($schoolName !== null && trim($schoolName) !== '') {
            $updatePayload['school_name'] = trim($schoolName);
        }

        if ($schoolGrade !== null && trim($schoolGrade) !== '') {
            $updatePayload['school_grade'] = trim($schoolGrade);
        }

        $resident->update($updatePayload);
    }

    private function selectedResidentEducation(): ?string
    {
        $residentId = (int) ($this->form['resident_id'] ?? 0);
        if ($residentId <= 0) {
            return null;
        }

        return Resident::query()->whereKey($residentId)->value('education');
    }

    private function refreshFollowUpResidentEducationTarget(): void
    {
        $record = $this->editingUid ? $this->scopedRecords()->with('resident')->where('uid', $this->editingUid)->first() : null;
        $level = (string) ($this->followUpForm['education_level'] ?? $record?->education_level ?? 'SD');
        $isActive = ! empty($this->followUpForm['mark_active_school'])
            || in_array((string) ($this->followUpForm['follow_up_status'] ?? ''), ['RETURNED_FORMAL', 'RESOLVED'], true);
        $effectiveCategory = $isActive ? 'ACTIVE_SCHOOL' : ($record?->category ?? 'DROPPED_OUT');

        $this->followUpForm['resident_education_target'] = $this->suggestedResidentEducation(
            $level,
            $effectiveCategory,
            $record?->resident?->education,
        );
    }

    private function defaultForm(): array
    {
        return [
            'resident_id' => '',
            'category' => 'DROPPED_OUT',
            'education_level' => 'SD',
            'last_grade' => 'Kelas 4 SD (Tidak Tamat)',
            'last_school_name' => '',
            'dropout_year' => '',
            'reason' => 'ECONOMIC',
            'reason_notes' => '',
            'follow_up_status' => 'IDENTIFIED',
            'follow_up_plan' => 'RETURN_FORMAL',
            'target_institution_name' => '',
            'follow_up_notes' => '',
            'assessed_at' => today()->format('Y-m-d'),
            'sync_resident_education' => true,
            'resident_education_target' => 'NONE',
        ];
    }

    private function defaultFollowUpForm(): array
    {
        return [
            'education_level' => 'SD',
            'follow_up_status' => 'HOME_VISIT',
            'follow_up_plan' => 'RETURN_FORMAL',
            'target_institution_name' => '',
            'follow_up_notes' => '',
            'mark_active_school' => false,
            'sync_resident_education' => true,
            'resident_education_target' => 'ELEMENTARY',
        ];
    }

    private function rules(): array
    {
        return [
            'form.resident_id' => ['required', 'integer'],
            'form.category' => ['required', Rule::in(array_keys(OutOfSchoolChild::CATEGORIES))],
            'form.education_level' => ['required', Rule::in(array_keys(OutOfSchoolChild::EDUCATION_LEVELS))],
            'form.last_grade' => ['nullable', 'string', 'max:80'],
            'form.last_school_name' => ['nullable', 'string', 'max:160'],
            'form.dropout_year' => ['nullable', 'integer', 'min:2010', 'max:'.((int) now()->format('Y') + 1)],
            'form.reason' => ['nullable', Rule::in(array_keys(OutOfSchoolChild::REASONS))],
            'form.reason_notes' => ['nullable', 'string', 'max:1500'],
            'form.follow_up_status' => ['required', Rule::in(array_keys(OutOfSchoolChild::FOLLOW_UP_STATUSES))],
            'form.follow_up_plan' => ['nullable', Rule::in(array_keys(OutOfSchoolChild::FOLLOW_UP_PLANS))],
            'form.target_institution_name' => ['nullable', 'string', 'max:160'],
            'form.follow_up_notes' => ['nullable', 'string', 'max:1500'],
            'form.assessed_at' => ['required', 'date'],
            'form.sync_resident_education' => ['boolean'],
            'form.resident_education_target' => ['nullable', Rule::in(array_keys(OutOfSchoolChild::RESIDENT_EDUCATION_LABELS))],
        ];
    }

    private function validationMessages(): array
    {
        return [
            'form.resident_id.required' => 'Pilih penduduk usia sekolah (5–18 tahun) terlebih dahulu.',
            'form.category.required' => 'Pilih kategori status pendidikan anak.',
            'form.education_level.required' => 'Pilih jenjang pendidikan.',
            'form.assessed_at.required' => 'Tanggal pendataan wajib diisi.',
        ];
    }

    private function summaryStats(): array
    {
        if ($this->cachedSummary !== null) {
            return $this->cachedSummary;
        }

        $residents = $this->scopedSchoolAgeResidents()
            ->with(['outOfSchoolChild', 'hamlet'])
            ->when($this->villageFilter !== '', fn (Builder $q) => $q->where('residents.village_id', (int) $this->villageFilter))
            ->get();

        $byLevel = [
            'PAUD' => ['label' => 'PAUD / TK', 'age_range' => '5 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
            'SD' => ['label' => 'SD / Sederajat', 'age_range' => '6–12 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
            'SMP' => ['label' => 'SMP / Sederajat', 'age_range' => '13–15 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
            'SMA_SMK' => ['label' => 'SMA / SMK', 'age_range' => '16–18 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
        ];

        $unverifiedMismatchCount = 0;
        $totalDetectedCount = 0;

        foreach ($residents as $resident) {
            $record = $resident->outOfSchoolChild;
            $analysis = OutOfSchoolChild::analyzeResident($resident, $record);
            $level = $analysis['expected_level'];

            if (isset($byLevel[$level])) {
                $byLevel[$level]['total_age']++;
            }

            $isRecordedAts = $record && $record->category !== 'ACTIVE_SCHOOL';
            $isConfirmedActive = $record && ($record->category === 'ACTIVE_SCHOOL' || $record->follow_up_status === 'RESOLVED');

            if (($analysis['is_mismatch'] && ! $isConfirmedActive) || $isRecordedAts) {
                $totalDetectedCount++;
                if (isset($byLevel[$level])) {
                    $byLevel[$level]['radar_mismatch']++;
                }
            }

            if ($analysis['is_mismatch'] && ! $record) {
                $unverifiedMismatchCount++;
            }
        }

        $records = $this->scopedRecords()
            ->with(['resident.hamlet'])
            ->when($this->villageFilter !== '', fn (Builder $q) => $q->where('out_of_school_children.village_id', (int) $this->villageFilter))
            ->get();
        $atsRecords = $records->where('category', '!=', 'ACTIVE_SCHOOL');

        foreach ($atsRecords as $atsRecord) {
            if (isset($byLevel[$atsRecord->education_level])) {
                $byLevel[$atsRecord->education_level]['recorded_ats']++;
            }
        }

        $hamletRecap = $atsRecords
            ->groupBy(fn (OutOfSchoolChild $item) => $item->resident?->hamlet?->name ?? 'Belum Memiliki Dusun')
            ->map(fn (Collection $group, string $hamletName) => [
                'hamlet' => $hamletName,
                'total' => $group->count(),
                'never_schooled' => $group->where('category', 'NEVER_SCHOOLED')->count(),
                'dropped_out' => $group->where('category', 'DROPPED_OUT')->count(),
                'not_continuing' => $group->where('category', 'NOT_CONTINUING')->count(),
                'followed_up' => $group->whereIn('follow_up_status', ['HOME_VISIT', 'REFERRED_PKBM', 'RETURNED_FORMAL', 'RESOLVED'])->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        return $this->cachedSummary = [
            'school_age_total' => $residents->count(),
            'detected_total' => $totalDetectedCount,
            'unrecorded_mismatch' => $unverifiedMismatchCount,
            'ats_total' => $atsRecords->count(),
            'never_schooled' => $atsRecords->where('category', 'NEVER_SCHOOLED')->count(),
            'dropped_out' => $atsRecords->where('category', 'DROPPED_OUT')->count(),
            'not_continuing' => $atsRecords->where('category', 'NOT_CONTINUING')->count(),
            'active_school_verified' => $records->where('category', 'ACTIVE_SCHOOL')->count(),
            'followup_identified' => $atsRecords->where('follow_up_status', 'IDENTIFIED')->count(),
            'followup_home_visit' => $atsRecords->where('follow_up_status', 'HOME_VISIT')->count(),
            'followup_pkbm' => $atsRecords->where('follow_up_status', 'REFERRED_PKBM')->count(),
            'followup_resolved' => $records->whereIn('follow_up_status', ['RETURNED_FORMAL', 'RESOLVED'])->count(),
            'by_level' => $byLevel,
            'by_hamlet' => $hamletRecap,
        ];
    }

    private function radarTableData(): array
    {
        $query = $this->scopedSchoolAgeResidents()
            ->with(['village.district.regency', 'hamlet', 'neighborhoodUnit', 'outOfSchoolChild'])
            ->when($this->villageFilter !== '', fn (Builder $q) => $q->where('residents.village_id', (int) $this->villageFilter))
            ->when($this->hamletFilter !== '', fn (Builder $q) => $q->where('hamlet_id', (int) $this->hamletFilter))
            ->when($this->search !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('full_name', 'like', $term)
                        ->orWhere('nik', 'like', $term)
                        ->orWhere('family_card_number', 'like', $term)
                        ->orWhere('father_name', 'like', $term)
                        ->orWhere('mother_name', 'like', $term);
                });
            })
            ->orderBy('birth_date', 'desc')
            ->orderBy('full_name');

        $items = $query->get()
            ->map(function (Resident $resident): array {
                $record = $resident->outOfSchoolChild;
                $analysis = OutOfSchoolChild::analyzeResident($resident, $record);

                return [
                    'resident' => $resident,
                    'record' => $record,
                    'analysis' => $analysis,
                ];
            })
            ->filter(function (array $row): bool {
                $analysis = $row['analysis'];
                $record = $row['record'];

                if ($this->levelFilter !== '' && $analysis['expected_level'] !== $this->levelFilter) {
                    return false;
                }

                $isConfirmedActive = $record && ($record->category === 'ACTIVE_SCHOOL' || $record->follow_up_status === 'RESOLVED');
                $isRecordedAts = $record && $record->category !== 'ACTIVE_SCHOOL';

                return match ($this->radarMode) {
                    'unrecorded_mismatch' => $analysis['is_mismatch'] && ! $record,
                    'all_age' => true,
                    default => ($analysis['is_mismatch'] && ! $isConfirmedActive) || $isRecordedAts,
                };
            })
            ->values();

        return $this->paginateCollection($items, 10);
    }

    private function recordsTableData(): array
    {
        $query = $this->scopedRecords()
            ->with(['resident.village.district.regency', 'resident.hamlet', 'resident.neighborhoodUnit', 'creator', 'updater'])
            ->when($this->recordMode === 'ats', fn (Builder $q) => $q->where('category', '!=', 'ACTIVE_SCHOOL'))
            ->when($this->recordMode === 'active_school', fn (Builder $q) => $q->where('category', 'ACTIVE_SCHOOL'))
            ->when($this->levelFilter !== '', fn (Builder $q) => $q->where('education_level', $this->levelFilter))
            ->when($this->categoryFilter !== '', fn (Builder $q) => $q->where('category', $this->categoryFilter))
            ->when($this->villageFilter !== '', fn (Builder $q) => $q->where('out_of_school_children.village_id', (int) $this->villageFilter))
            ->when($this->hamletFilter !== '', fn (Builder $q) => $q->whereHas('resident', fn (Builder $rq) => $rq->where('hamlet_id', (int) $this->hamletFilter)))
            ->when($this->search !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('last_school_name', 'like', $term)
                        ->orWhere('last_grade', 'like', $term)
                        ->orWhere('target_institution_name', 'like', $term)
                        ->orWhereHas('resident', function (Builder $rq) use ($term): void {
                            $rq->where('full_name', 'like', $term)
                                ->orWhere('nik', 'like', $term)
                                ->orWhere('family_card_number', 'like', $term)
                                ->orWhere('father_name', 'like', $term)
                                ->orWhere('mother_name', 'like', $term);
                        });
                });
            })
            ->latest('updated_at');

        $perPage = 10;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($this->page, $lastPage);

        $rows = $query->forPage($page, $perPage)->get();

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'lastPage' => $lastPage,
            'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
            'to' => $total > 0 ? min($total, $page * $perPage) : 0,
        ];
    }

    private function followUpsTableData(): array
    {
        $query = $this->scopedRecords()
            ->with(['resident.village.district.regency', 'resident.hamlet', 'resident.neighborhoodUnit', 'creator', 'updater'])
            ->where('category', '!=', 'ACTIVE_SCHOOL')
            ->when($this->levelFilter !== '', fn (Builder $q) => $q->where('education_level', $this->levelFilter))
            ->when($this->categoryFilter !== '', fn (Builder $q) => $q->where('category', $this->categoryFilter))
            ->when($this->followUpStatusFilter !== '', fn (Builder $q) => $q->where('follow_up_status', $this->followUpStatusFilter))
            ->when($this->followUpPlanFilter !== '', fn (Builder $q) => $q->where('follow_up_plan', $this->followUpPlanFilter))
            ->when($this->villageFilter !== '', fn (Builder $q) => $q->where('out_of_school_children.village_id', (int) $this->villageFilter))
            ->when($this->hamletFilter !== '', fn (Builder $q) => $q->whereHas('resident', fn (Builder $rq) => $rq->where('hamlet_id', (int) $this->hamletFilter)))
            ->when($this->search !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('last_school_name', 'like', $term)
                        ->orWhere('last_grade', 'like', $term)
                        ->orWhere('target_institution_name', 'like', $term)
                        ->orWhereHas('resident', function (Builder $rq) use ($term): void {
                            $rq->where('full_name', 'like', $term)
                                ->orWhere('nik', 'like', $term)
                                ->orWhere('family_card_number', 'like', $term)
                                ->orWhere('father_name', 'like', $term)
                                ->orWhere('mother_name', 'like', $term);
                        });
                });
            })
            ->latest('updated_at');

        $perPage = 10;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($this->page, $lastPage);

        $rows = $query->forPage($page, $perPage)->get();

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'lastPage' => $lastPage,
            'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
            'to' => $total > 0 ? min($total, $page * $perPage) : 0,
        ];
    }

    private function schoolChildrenTableData(): array
    {
        $query = $this->scopedSchoolAgeResidents()
            ->with(['village.district.regency', 'hamlet', 'neighborhoodUnit', 'outOfSchoolChild'])
            ->when($this->villageFilter !== '', fn (Builder $q) => $q->where('residents.village_id', (int) $this->villageFilter))
            ->when($this->hamletFilter !== '', fn (Builder $q) => $q->where('hamlet_id', (int) $this->hamletFilter))
            ->when($this->levelFilter !== '', function (Builder $q): void {
                if ($this->levelFilter === 'PAUD') {
                    $q->where(fn (Builder $sq) => $sq->where('education', 'NONE')->where('birth_date', '>=', today()->subYears(6)->format('Y-m-d')));
                } elseif ($this->levelFilter === 'SD') {
                    $q->where('education', 'ELEMENTARY');
                } elseif ($this->levelFilter === 'SMP') {
                    $q->where('education', 'JUNIOR_HIGH');
                } elseif ($this->levelFilter === 'SMA_SMK') {
                    $q->where('education', 'SENIOR_HIGH');
                }
            })
            ->when($this->search !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('full_name', 'like', $term)
                        ->orWhere('nik', 'like', $term)
                        ->orWhere('family_card_number', 'like', $term)
                        ->orWhere('father_name', 'like', $term)
                        ->orWhere('mother_name', 'like', $term)
                        ->orWhere('school_name', 'like', $term);
                });
            })
            ->orderBy('birth_date', 'desc')
            ->orderBy('full_name');

        $perPage = 10;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($this->page, $lastPage);

        $rows = $query->forPage($page, $perPage)->get()->map(function (Resident $resident): array {
            $record = $resident->outOfSchoolChild;
            $analysis = OutOfSchoolChild::analyzeResident($resident, $record);

            return [
                'resident' => $resident,
                'record' => $record,
                'analysis' => $analysis,
            ];
        });

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'lastPage' => $lastPage,
            'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
            'to' => $total > 0 ? min($total, $page * $perPage) : 0,
        ];
    }

    private function paginateCollection(Collection $items, int $perPage): array
    {
        $total = $items->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($this->page, $lastPage);

        return [
            'rows' => $items->forPage($page, $perPage)->values(),
            'total' => $total,
            'page' => $page,
            'lastPage' => $lastPage,
            'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
            'to' => $total > 0 ? min($total, $page * $perPage) : 0,
        ];
    }

    private function residentOptions(): array
    {
        $term = trim($this->residentSearch);
        $query = $this->scopedSchoolAgeResidents()
            ->with(['hamlet', 'outOfSchoolChild'])
            ->when($term !== '' && $term !== $this->selectedResidentLabel, function (Builder $q) use ($term): void {
                $like = '%'.$term.'%';
                $q->where(function (Builder $inner) use ($like): void {
                    $inner->where('full_name', 'like', $like)
                        ->orWhere('nik', 'like', $like)
                        ->orWhere('family_card_number', 'like', $like);
                });
            })
            ->orderBy('full_name')
            ->limit(20);

        return $query->get()->map(function (Resident $resident): array {
            $analysis = OutOfSchoolChild::analyzeResident($resident, $resident->outOfSchoolChild);

            return [
                'value' => $resident->id,
                'label' => "{$resident->full_name} · {$resident->nik} ({$analysis['age']} thn)",
                'description' => ($resident->hamlet?->name ?? 'Tanpa Dusun').' · DDK: '.$analysis['recorded_education_label'].' · '.$analysis['expected_grade_label'],
            ];
        })->all();
    }

    private function detailModalData(): ?array
    {
        if (! $this->detailUid && ! $this->detailResidentId) {
            return null;
        }

        if ($this->detailUid) {
            $record = $this->scopedRecords()
                ->with(['resident.village.district.regency', 'resident.hamlet', 'resident.neighborhoodUnit', 'creator', 'updater'])
                ->where('uid', $this->detailUid)
                ->first();

            if (! $record || ! $record->resident) {
                return null;
            }

            return [
                'resident' => $record->resident,
                'record' => $record,
                'analysis' => OutOfSchoolChild::analyzeResident($record->resident, $record),
            ];
        }

        $resident = $this->scopedSchoolAgeResidents()
            ->with(['village.district.regency', 'hamlet', 'neighborhoodUnit', 'outOfSchoolChild.creator', 'outOfSchoolChild.updater'])
            ->find($this->detailResidentId);

        if (! $resident) {
            return null;
        }

        return [
            'resident' => $resident,
            'record' => $resident->outOfSchoolChild,
            'analysis' => OutOfSchoolChild::analyzeResident($resident, $resident->outOfSchoolChild),
        ];
    }

    private function villageOptions(): array
    {
        $villageIds = $this->scopedSchoolAgeResidents()
            ->select('residents.village_id')
            ->distinct()
            ->pluck('residents.village_id');

        return Village::query()
            ->whereIn('id', $villageIds)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    private function hamletOptions(): array
    {
        $villageIds = $this->scopedSchoolAgeResidents()
            ->when($this->villageFilter !== '', fn (Builder $q) => $q->where('residents.village_id', (int) $this->villageFilter))
            ->select('residents.village_id')
            ->distinct()
            ->pluck('residents.village_id');

        return Hamlet::query()
            ->whereIn('village_id', $villageIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    private function scopedSchoolAgeResidents(): Builder
    {
        $minBirthDate = today()->subYears(19)->addDay()->format('Y-m-d');
        $maxBirthDate = today()->subYears(5)->format('Y-m-d');

        $query = Resident::query()
            ->where('life_status', 'ALIVE')
            ->whereNotNull('birth_date')
            ->whereBetween('birth_date', [$minBirthDate, $maxBirthDate]);

        return app(PopulationScope::class)->applyResidents($this->user(), $query);
    }

    private function scopedRecords(): Builder
    {
        $user = $this->user();
        $scope = app(PopulationScope::class);

        return OutOfSchoolChild::query()
            ->whereHas('resident', function (Builder $residentQuery) use ($user, $scope): void {
                $residentQuery->where('life_status', 'ALIVE');
                $scope->applyResidents($user, $residentQuery);
            });
    }

    private function findRecord(string $uid): OutOfSchoolChild
    {
        return $this->scopedRecords()
            ->with(['resident.village', 'resident.hamlet', 'resident.neighborhoodUnit'])
            ->where('uid', $uid)
            ->firstOrFail();
    }

    private function logActivity(string $action, OutOfSchoolChild $record, string $description): void
    {
        $user = $this->user();

        UserActivityLog::query()->create([
            'actor_user_id' => $user->id,
            'village_id' => $record->village_id,
            'module' => 'anak_tidak_sekolah',
            'action' => $action,
            'subject_type' => OutOfSchoolChild::class,
            'subject_id' => $record->id,
            'description' => $description,
            'metadata' => [
                'resident_id' => $record->resident_id,
                'category' => $record->category,
                'education_level' => $record->education_level,
                'follow_up_status' => $record->follow_up_status,
            ],
            'occurred_at' => now(),
        ]);
    }

    private function canView(): bool
    {
        $user = $this->user();

        return ! $user->isCitizen() && (
            $user->hasPermission('population.view')
            || $user->hasPermission('administrasi_penduduk.view')
            || $user->hasPermission('bansos.view')
            || $user->hasPermission('stunting.view')
        );
    }

    private function canManage(): bool
    {
        $user = $this->user();

        return ! $user->isCitizen() && (
            $user->hasPermission('population.create')
            || $user->hasPermission('population.update')
            || $user->hasPermission('population.verify')
        );
    }

    private function authorizeView(): void
    {
        abort_unless($this->canView(), 403);
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
