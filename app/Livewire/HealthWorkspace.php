<?php

namespace App\Livewire;

use App\Actions\ManageStuntingFollowUp;
use App\Actions\ManageStuntingTargets;
use App\Actions\RecordResidentHealthMeasurement;
use App\Actions\RecordStuntingService;
use App\Actions\RecordUserActivity;
use App\Models\Hamlet;
use App\Models\HealthFacility;
use App\Models\HealthProgram;
use App\Models\HealthProgramRegistration;
use App\Models\Institution;
use App\Models\PuskesmasVisit;
use App\Models\Resident;
use App\Models\ResidentDiseaseRecord;
use App\Models\ResidentHealthMeasurement;
use App\Models\StuntingEnrollment;
use App\Models\StuntingIntervention;
use App\Models\StuntingRecord;
use App\Models\StuntingSubject;
use App\Models\StuntingVisit;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use App\Notifications\HealthProgramPublishedNotification;
use App\Support\AdministrationScope;
use App\Support\ChildGrowthCalculator;
use App\Support\LocalTime;
use App\Support\PopulationScope;
use App\Support\SensitiveData;
use App\Support\StuntingCatalog;
use App\Support\StuntingScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class HealthWorkspace extends Component
{
    public const SECTIONS = [
        'health_overview' => 'Ringkasan Kesehatan',
        'health_programs' => 'Imunisasi & Kegiatan',
        'health_diseases' => 'Penyakit Masyarakat',
        'health_puskesmas' => 'Layanan Puskesmas & Rujukan',
        'health_measurements' => 'Pemeriksaan & Pengukuran',
        'health_stunting' => 'Stunting & Posyandu',
    ];

    public string $section = 'health_overview';

    public string $stuntingSection = 'map';

    public bool $stuntingLoaded = false;

    public bool $stuntingMapLoaded = false;

    public bool $showAdvancedStunting = false;

    public bool $diseaseFormOpen = false;

    public bool $visitFormOpen = false;

    public bool $measurementFormOpen = false;

    public ?string $editingUid = null;

    public array $diseaseForm = [];

    public array $visitForm = [];

    public array $measurementForm = [];

    public string $measurementToken = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(string $section = 'health_overview'): void
    {
        $this->authorizeView();

        $canHealth = $this->canViewHealth();
        $canStunting = $this->canViewStunting();

        if (! $canHealth && $canStunting) {
            $this->section = 'health_stunting';
            $this->stuntingLoaded = true;
        } elseif (array_key_exists($section, self::SECTIONS)) {
            $this->section = ($section === 'health_stunting' && ! $canStunting) ? 'health_overview' : $section;
            if ($this->section === 'health_stunting') {
                $this->stuntingLoaded = true;
            }
        } else {
            $this->section = 'health_overview';
        }

        $this->diseaseForm = $this->defaultDiseaseForm();
        $this->visitForm = $this->defaultVisitForm();
        $this->measurementForm = $this->defaultMeasurementForm();
        $this->measurementToken = (string) Str::uuid();
    }

    public function switchSection(string $section): void
    {
        abort_unless(array_key_exists($section, self::SECTIONS), 404);
        if ($section === 'health_stunting') {
            abort_unless($this->canViewStunting(), 403);
            $this->stuntingLoaded = true;
        } else {
            abort_unless($this->canViewHealth(), 403);
        }

        $this->section = $section;
        $this->closeModals();
    }

    public function loadStunting(): void
    {
        abort_unless($this->canViewStunting(), 403);
        $this->section = 'health_stunting';
        $this->stuntingLoaded = true;
    }

    public function loadStuntingMap(): void
    {
        abort_unless($this->canViewStunting(), 403);
        $this->stuntingLoaded = true;
        $this->stuntingMapLoaded = true;
    }

    public function switchStuntingSection(string $key): void
    {
        abort_unless($this->canViewStunting(), 403);
        $definition = StuntingWorkspace::SECTIONS[$key] ?? null;
        abort_unless($definition && $this->user()->hasPermission('stunting.'.$definition[1]), 403);
        $this->stuntingSection = $key;
        $this->stuntingLoaded = true;
    }

    /**
     * Pencarian penduduk ringan via AJAX tanpa re-render seluruh halaman.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Renderless]
    public function searchResidentsAsync(string $term = ''): array
    {
        $this->authorizeManageHealth();
        $clean = trim($term);

        return $this->scopedResidents()
            ->select(['id', 'full_name', 'nik', 'family_card_number', 'birth_date', 'hamlet_id', 'bpjs_status', 'bpjs_number', 'healthcare_facility', 'chronic_disease'])
            ->with(['hamlet:id,name'])
            ->when($clean !== '', function (Builder $q) use ($clean): void {
                $like = '%'.$clean.'%';
                $q->where(fn (Builder $inner) => $inner
                    ->where('full_name', 'like', $like)
                    ->orWhere('nik', 'like', $like)
                    ->orWhere('family_card_number', 'like', $like));
            })
            ->orderBy('full_name')
            ->limit(15)
            ->get()
            ->map(fn (Resident $resident): array => [
                'id' => $resident->id,
                'label' => $this->formatResidentLabel($resident),
                'nik' => $resident->nik,
                'hamlet' => $resident->hamlet?->name ?? 'Tanpa Dusun',
                'bpjs_status' => $resident->bpjs_status ?: '',
                'bpjs_number' => $resident->bpjs_number ?: '',
                'healthcare_facility' => $resident->healthcare_facility ?: '',
                'chronic_disease' => $resident->chronic_disease ?: '',
            ])
            ->all();
    }

    public function openCreateDisease(): void
    {
        $this->authorizeManageHealth();
        $this->closeModals();
        $this->diseaseForm = $this->defaultDiseaseForm();
        $this->diseaseFormOpen = true;
    }

    public function openEditDisease(string $uid): void
    {
        $this->authorizeManageHealth();
        $record = $this->scopedDiseaseRecords()->with(['resident.hamlet', 'institution'])->where('uid', $uid)->firstOrFail();

        $this->closeModals();
        $this->editingUid = $record->uid;
        $isPreset = in_array($record->disease_name, ResidentDiseaseRecord::COMMON_DISEASES, true);

        $this->diseaseForm = [
            'resident_id' => (string) $record->resident_id,
            'institution_id' => $record->institution_id ? (string) $record->institution_id : '',
            'facility_manual' => $record->facility_source === 'MANUAL',
            'facility_name' => $record->facility_name ?? '',
            'disease_category' => $record->disease_category,
            'disease_preset' => $isPreset ? $record->disease_name : 'Lainnya (Isi Manual)',
            'disease_name' => $record->disease_name,
            'icd_code' => $record->icd_code ?? '',
            'severity' => $record->severity,
            'status' => $record->status,
            'diagnosed_at' => $record->diagnosed_at?->format('Y-m-d') ?? LocalTime::now()->toDateString(),
            'recovered_at' => $record->recovered_at?->format('Y-m-d') ?? '',
            'is_contagious' => (bool) $record->is_contagious,
            'is_outbreak_alert' => (bool) $record->is_outbreak_alert,
            'symptoms' => $record->symptoms ?? '',
            'treatment_notes' => $record->treatment_notes ?? '',
            'sync_to_resident' => (bool) $record->sync_to_resident,
        ];
        $this->diseaseFormOpen = true;
    }

    public function saveDisease(?array $payloadFromClient = null, ?string $editingUidFromClient = null): void
    {
        $this->authorizeManageHealth();

        if ($payloadFromClient !== null) {
            $this->diseaseForm = array_merge($this->defaultDiseaseForm(), $payloadFromClient);
            $this->editingUid = $editingUidFromClient ?: null;
        }

        $validated = $this->validate([
            'diseaseForm.resident_id' => ['required', 'integer'],
            'diseaseForm.institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'diseaseForm.facility_manual' => ['boolean'],
            'diseaseForm.facility_name' => ['nullable', 'string', 'max:160'],
            'diseaseForm.disease_category' => ['required', Rule::in(array_keys(ResidentDiseaseRecord::CATEGORIES))],
            'diseaseForm.disease_name' => ['required', 'string', 'max:120'],
            'diseaseForm.icd_code' => ['nullable', 'string', 'max:20'],
            'diseaseForm.severity' => ['required', Rule::in(array_keys(ResidentDiseaseRecord::SEVERITIES))],
            'diseaseForm.status' => ['required', Rule::in(array_keys(ResidentDiseaseRecord::STATUSES))],
            'diseaseForm.diagnosed_at' => ['required', 'date'],
            'diseaseForm.recovered_at' => ['nullable', 'date', 'after_or_equal:diseaseForm.diagnosed_at'],
            'diseaseForm.is_contagious' => ['boolean'],
            'diseaseForm.is_outbreak_alert' => ['boolean'],
            'diseaseForm.symptoms' => ['nullable', 'string', 'max:1500'],
            'diseaseForm.treatment_notes' => ['nullable', 'string', 'max:1500'],
            'diseaseForm.sync_to_resident' => ['boolean'],
        ], [
            'diseaseForm.resident_id.required' => 'Pilih penduduk terlebih dahulu.',
            'diseaseForm.disease_name.required' => 'Nama penyakit wajib diisi.',
            'diseaseForm.diagnosed_at.required' => 'Tanggal diagnosa wajib diisi.',
        ])['diseaseForm'];

        $resident = $this->scopedResidents()->findOrFail((int) $validated['resident_id']);
        $isManualFacility = ! empty($validated['facility_manual']) || empty($validated['institution_id']);
        $institutionId = ! $isManualFacility && ! empty($validated['institution_id']) ? (int) $validated['institution_id'] : null;
        $facilityName = trim((string) ($validated['facility_name'] ?? '')) ?: null;

        if ($institutionId === null && $facilityName === null) {
            $facilityName = $resident->healthcare_facility ?: null;
        }

        $payload = [
            'village_id' => $resident->village_id,
            'resident_id' => $resident->id,
            'institution_id' => $institutionId,
            'facility_name' => $institutionId ? null : $facilityName,
            'facility_source' => $institutionId ? 'REFERENCE' : 'MANUAL',
            'disease_category' => $validated['disease_category'],
            'disease_name' => trim($validated['disease_name']),
            'icd_code' => trim((string) ($validated['icd_code'] ?? '')) ?: null,
            'severity' => $validated['severity'],
            'status' => $validated['status'],
            'diagnosed_at' => $validated['diagnosed_at'],
            'recovered_at' => $validated['status'] === 'RECOVERED'
                ? ($validated['recovered_at'] ?: LocalTime::now()->toDateString())
                : ($validated['recovered_at'] ?: null),
            'is_contagious' => (bool) ($validated['is_contagious'] ?? false),
            'is_outbreak_alert' => (bool) ($validated['is_outbreak_alert'] ?? false),
            'symptoms' => trim((string) ($validated['symptoms'] ?? '')) ?: null,
            'treatment_notes' => trim((string) ($validated['treatment_notes'] ?? '')) ?: null,
            'sync_to_resident' => (bool) ($validated['sync_to_resident'] ?? true),
            'updated_by' => $this->user()->id,
        ];

        $existing = $this->editingUid
            ? $this->scopedDiseaseRecords()->where('uid', $this->editingUid)->firstOrFail()
            : null;

        if ($existing) {
            $existing->update($payload);
            $record = $existing->fresh(['institution']);
            $action = 'RESIDENT_DISEASE_UPDATED';
            $message = "Catatan penyakit {$resident->full_name} ({$record->disease_name}) berhasil diperbarui.";
        } else {
            $record = ResidentDiseaseRecord::query()->create([
                ...$payload,
                'created_by' => $this->user()->id,
            ])->load('institution');
            $action = 'RESIDENT_DISEASE_CREATED';
            $message = "Catatan penyakit {$resident->full_name} ({$record->disease_name}) berhasil disimpan.";
        }

        if ($record->sync_to_resident) {
            $this->syncResidentChronicDisease($resident, $record->resolvedFacilityName());
        }

        app(RecordUserActivity::class)->handle(
            $this->user(),
            $action,
            $message,
            $record,
            after: ['disease_name' => $record->disease_name, 'status' => $record->status],
            villageId: $resident->village_id,
        );

        $this->section = 'health_diseases';
        $this->notice = $message;
        $this->error = null;
        $this->flash++;
        $this->closeModals();
        $this->dispatch('health-modal-closed');
    }

    public function openCreateVisit(): void
    {
        $this->authorizeManageHealth();
        $this->closeModals();
        $this->visitForm = $this->defaultVisitForm();
        $this->visitFormOpen = true;
    }

    public function openEditVisit(string $uid): void
    {
        $this->authorizeManageHealth();
        $visit = $this->scopedPuskesmasVisits()->with(['resident.hamlet', 'institution'])->where('uid', $uid)->firstOrFail();

        $this->closeModals();
        $this->editingUid = $visit->uid;
        $this->visitForm = [
            'resident_id' => (string) $visit->resident_id,
            'institution_id' => $visit->institution_id ? (string) $visit->institution_id : '',
            'facility_manual' => $visit->facility_source === 'MANUAL',
            'facility_name' => $visit->facility_name ?? '',
            'visit_date' => $visit->visit_date?->format('Y-m-d') ?? LocalTime::now()->toDateString(),
            'service_unit' => $visit->service_unit,
            'funding_type' => $visit->funding_type,
            'complaint' => $visit->complaint,
            'diagnosis' => $visit->diagnosis ?? '',
            'treatment' => $visit->treatment ?? '',
            'blood_pressure' => $visit->blood_pressure ?? '',
            'body_temperature_c' => $visit->body_temperature_c !== null ? (string) $visit->body_temperature_c : '',
            'referral_status' => $visit->referral_status,
            'referral_target' => $visit->referral_target ?? '',
            'referral_notes' => $visit->referral_notes ?? '',
            'follow_up_date' => $visit->follow_up_date?->format('Y-m-d') ?? '',
            'officer_name' => $visit->officer_name ?? '',
            'sync_to_resident' => true,
        ];
        $this->visitFormOpen = true;
    }

    public function saveVisit(?array $payloadFromClient = null, ?string $editingUidFromClient = null): void
    {
        $this->authorizeManageHealth();

        if ($payloadFromClient !== null) {
            $this->visitForm = array_merge($this->defaultVisitForm(), $payloadFromClient);
            $this->editingUid = $editingUidFromClient ?: null;
        }

        $validated = $this->validate([
            'visitForm.resident_id' => ['required', 'integer'],
            'visitForm.institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'visitForm.facility_manual' => ['boolean'],
            'visitForm.facility_name' => ['nullable', 'string', 'max:160'],
            'visitForm.visit_date' => ['required', 'date'],
            'visitForm.service_unit' => ['required', Rule::in(array_keys(PuskesmasVisit::SERVICE_UNITS))],
            'visitForm.funding_type' => ['required', Rule::in(array_keys(PuskesmasVisit::FUNDING_TYPES))],
            'visitForm.complaint' => ['required', 'string', 'max:1500'],
            'visitForm.diagnosis' => ['nullable', 'string', 'max:255'],
            'visitForm.treatment' => ['nullable', 'string', 'max:1500'],
            'visitForm.blood_pressure' => ['nullable', 'string', 'max:20'],
            'visitForm.body_temperature_c' => ['nullable', 'numeric', 'between:30,45'],
            'visitForm.referral_status' => ['required', Rule::in(array_keys(PuskesmasVisit::REFERRAL_STATUSES))],
            'visitForm.referral_target' => ['nullable', 'string', 'max:160'],
            'visitForm.referral_notes' => ['nullable', 'string', 'max:1500'],
            'visitForm.follow_up_date' => ['nullable', 'date', 'after_or_equal:visitForm.visit_date'],
            'visitForm.officer_name' => ['nullable', 'string', 'max:120'],
            'visitForm.sync_to_resident' => ['boolean'],
        ], [
            'visitForm.resident_id.required' => 'Pilih penduduk terlebih dahulu.',
            'visitForm.visit_date.required' => 'Tanggal kunjungan wajib diisi.',
            'visitForm.complaint.required' => 'Keluhan / alasan kunjungan wajib diisi.',
        ])['visitForm'];

        $resident = $this->scopedResidents()->findOrFail((int) $validated['resident_id']);
        $isManualFacility = ! empty($validated['facility_manual']) || empty($validated['institution_id']);
        $institutionId = ! $isManualFacility && ! empty($validated['institution_id']) ? (int) $validated['institution_id'] : null;
        $facilityName = trim((string) ($validated['facility_name'] ?? '')) ?: null;

        if ($institutionId === null && $facilityName === null) {
            $facilityName = $resident->healthcare_facility ?: 'Puskesmas / Pustu Desa';
        }

        $payload = [
            'village_id' => $resident->village_id,
            'resident_id' => $resident->id,
            'institution_id' => $institutionId,
            'facility_name' => $institutionId ? null : $facilityName,
            'facility_source' => $institutionId ? 'REFERENCE' : 'MANUAL',
            'visit_date' => $validated['visit_date'],
            'service_unit' => $validated['service_unit'],
            'funding_type' => $validated['funding_type'],
            'complaint' => trim($validated['complaint']),
            'diagnosis' => trim((string) ($validated['diagnosis'] ?? '')) ?: null,
            'treatment' => trim((string) ($validated['treatment'] ?? '')) ?: null,
            'blood_pressure' => trim((string) ($validated['blood_pressure'] ?? '')) ?: null,
            'body_temperature_c' => $validated['body_temperature_c'] !== '' && $validated['body_temperature_c'] !== null
                ? number_format((float) $validated['body_temperature_c'], 1, '.', '')
                : null,
            'referral_status' => $validated['referral_status'],
            'referral_target' => trim((string) ($validated['referral_target'] ?? '')) ?: null,
            'referral_notes' => trim((string) ($validated['referral_notes'] ?? '')) ?: null,
            'follow_up_date' => $validated['follow_up_date'] ?: null,
            'officer_name' => trim((string) ($validated['officer_name'] ?? '')) ?: null,
            'updated_by' => $this->user()->id,
        ];

        $existing = $this->editingUid
            ? $this->scopedPuskesmasVisits()->where('uid', $this->editingUid)->firstOrFail()
            : null;

        if ($existing) {
            $existing->update($payload);
            $visit = $existing->fresh(['institution']);
            $action = 'PUSKESMAS_VISIT_UPDATED';
            $message = "Data kunjungan Puskesmas {$resident->full_name} berhasil diperbarui.";
        } else {
            $visit = PuskesmasVisit::query()->create([
                ...$payload,
                'created_by' => $this->user()->id,
            ])->load('institution');
            $action = 'PUSKESMAS_VISIT_CREATED';
            $message = "Kunjungan Puskesmas {$resident->full_name} berhasil dicatat.";
        }

        if (! empty($validated['sync_to_resident'])) {
            $residentUpdate = [];
            $resolvedFacility = $visit->resolvedFacilityName();
            if ($resolvedFacility !== '' && $resolvedFacility !== 'Puskesmas / Faskes Desa') {
                $residentUpdate['healthcare_facility'] = $resolvedFacility;
            }
            if (in_array($visit->funding_type, ['BPJS_PBI', 'BPJS_NON_PBI'], true) && blank($resident->bpjs_status)) {
                $residentUpdate['bpjs_status'] = $visit->funding_type === 'BPJS_PBI' ? 'PBI' : 'NON_PBI';
            }
            if ($residentUpdate !== []) {
                $resident->update($residentUpdate);
            }
        }

        app(RecordUserActivity::class)->handle(
            $this->user(),
            $action,
            $message,
            $visit,
            after: ['service_unit' => $visit->service_unit, 'referral_status' => $visit->referral_status],
            villageId: $resident->village_id,
        );

        $this->section = 'health_puskesmas';
        $this->notice = $message;
        $this->error = null;
        $this->flash++;
        $this->closeModals();
        $this->dispatch('health-modal-closed');
    }

    public function openCreateMeasurement(): void
    {
        $this->authorizeManageHealth();
        $this->closeModals();
        $this->measurementForm = $this->defaultMeasurementForm();
        $this->measurementToken = (string) Str::uuid();
        $this->measurementFormOpen = true;
    }

    public function saveMeasurement(RecordResidentHealthMeasurement $recorder, ?array $payloadFromClient = null): void
    {
        $this->authorizeManageHealth();

        if ($payloadFromClient !== null) {
            $this->measurementForm = array_merge($this->defaultMeasurementForm(), $payloadFromClient);
            $this->measurementToken = (string) Str::uuid();
        }

        $this->validate([
            'measurementForm.resident_id' => ['required', 'integer'],
        ], [
            'measurementForm.resident_id.required' => 'Pilih penduduk terlebih dahulu.',
        ]);

        $resident = $this->scopedResidents()->findOrFail((int) $this->measurementForm['resident_id']);

        try {
            $recorder->handle($this->user(), $resident, [
                'measured_at' => $this->measurementForm['measured_at'] ?? LocalTime::now()->toDateString(),
                'height_cm' => $this->measurementForm['height_cm'] ?? '',
                'weight_kg' => $this->measurementForm['weight_kg'] ?? '',
                'notes' => $this->measurementForm['notes'] ?? '',
            ], $this->measurementToken);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $mappedKey = str_replace('healthForm.', 'measurementForm.', $key);
                foreach ($messages as $msg) {
                    $this->addError($mappedKey, $msg);
                }
            }

            return;
        }

        $this->section = 'health_measurements';
        $this->notice = "Pengukuran kesehatan untuk {$resident->full_name} berhasil dicatat.";
        $this->error = null;
        $this->flash++;
        $this->closeModals();
        $this->dispatch('health-modal-closed');
    }

    public function deleteRecord(string $type, string $uid): void
    {
        $this->authorizeManageHealth();
        abort_unless(in_array($type, ['disease', 'visit'], true), 404);

        if ($type === 'disease') {
            $record = $this->scopedDiseaseRecords()->with('resident')->where('uid', $uid)->firstOrFail();
            $resident = $record->resident;
            $label = $record->disease_name;
            $villageId = $record->village_id;
            $record->delete();

            if ($resident && $record->sync_to_resident) {
                $this->syncResidentChronicDisease($resident, null);
            }

            app(RecordUserActivity::class)->handle(
                $this->user(),
                'RESIDENT_DISEASE_DELETED',
                "Catatan penyakit {$label} dihapus.",
                $record,
                villageId: $villageId,
            );
            $this->section = 'health_diseases';
            $this->notice = "Catatan penyakit ({$label}) berhasil dihapus.";
        } elseif ($type === 'program') {
            $program = $this->scopedHealthPrograms()->where('uid', $uid)->firstOrFail();
            $title = $program->title;
            $villageId = $program->village_id;
            $program->delete();

            app(RecordUserActivity::class)->handle(
                $this->user(),
                'HEALTH_PROGRAM_DELETED',
                "Jadwal kegiatan kesehatan {$title} dihapus.",
                $program,
                villageId: $villageId,
            );
            $this->section = 'health_programs';
            $this->notice = "Jadwal kegiatan kesehatan ({$title}) berhasil dihapus.";
        } else {
            $visit = $this->scopedPuskesmasVisits()->where('uid', $uid)->firstOrFail();
            $villageId = $visit->village_id;
            $visit->delete();

            app(RecordUserActivity::class)->handle(
                $this->user(),
                'PUSKESMAS_VISIT_DELETED',
                'Catatan kunjungan Puskesmas dihapus.',
                $visit,
                villageId: $villageId,
            );
            $this->section = 'health_puskesmas';
            $this->notice = 'Catatan kunjungan Puskesmas berhasil dihapus.';
        }

        $this->flash++;
        $this->dispatch('health-modal-closed');
    }

    public function saveProgram(?array $payloadFromClient = null, ?string $editingUidFromClient = null): void
    {
        $this->authorizeManageHealth();

        $input = $payloadFromClient ?? [];
        $editingUid = $editingUidFromClient ?: null;

        $validator = validator($input, [
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(array_keys(HealthProgram::CATEGORIES))],
            'target_group' => ['required', Rule::in(array_keys(HealthProgram::TARGET_GROUPS))],
            'village_id' => ['nullable', 'integer', 'exists:villages,id'],
            'hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'health_facility_id' => ['nullable', 'integer', 'exists:health_facilities,id'],
            'vaccine_or_service' => ['nullable', 'string', 'max:160'],
            'location_name' => ['required', 'string', 'max:180'],
            'location_address' => ['nullable', 'string', 'max:255'],
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'requirements' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'officer_in_charge' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'status' => ['required', Rule::in(array_keys(HealthProgram::STATUSES))],
            'notify_citizens' => ['boolean'],
        ], [], [
            'title' => 'Judul kegiatan',
            'category' => 'Jenis kegiatan',
            'target_group' => 'Kelompok sasaran',
            'location_name' => 'Lokasi pelaksanaan',
            'event_date' => 'Tanggal pelaksanaan',
            'start_time' => 'Jam mulai',
            'end_time' => 'Jam selesai',
            'quota' => 'Kuota peserta',
        ]);

        $data = $validator->validate();
        $user = $this->user();

        $villageId = ! empty($data['village_id']) ? (int) $data['village_id'] : null;
        if ($villageId !== null) {
            abort_unless(app(AdministrationScope::class)->allowsVillage($user, $villageId), 403);
            $districtId = (int) Village::query()->whereKey($villageId)->value('district_id');
        } else {
            if ($user->scope_type === 'village' && $user->scope_id) {
                $villageId = (int) $user->scope_id;
                $districtId = (int) Village::query()->whereKey($villageId)->value('district_id');
            } elseif ($user->scope_type === 'district' && $user->scope_id) {
                $districtId = (int) $user->scope_id;
            } else {
                $firstVillage = app(AdministrationScope::class)->apply($user, Village::query(), 'villages.id')->first();
                abort_unless($firstVillage !== null, 403);
                $villageId = $firstVillage->id;
                $districtId = $firstVillage->district_id;
            }
        }

        $hamletId = ! empty($data['hamlet_id']) ? (int) $data['hamlet_id'] : null;
        if ($hamletId !== null && $villageId !== null) {
            $hamletValid = Hamlet::query()->whereKey($hamletId)->where('village_id', $villageId)->exists();
            if (! $hamletValid) {
                $hamletId = null;
            }
        }

        $facilityId = ! empty($data['health_facility_id']) ? (int) $data['health_facility_id'] : null;
        $facility = $facilityId ? HealthFacility::query()->find($facilityId) : null;

        $attributes = [
            'district_id' => $districtId,
            'village_id' => $villageId,
            'hamlet_id' => $hamletId,
            'health_facility_id' => $facility?->id,
            'institution_id' => $facility?->institution_id ?? $user->institution_id,
            'title' => trim($data['title']),
            'category' => $data['category'],
            'target_group' => $data['target_group'],
            'vaccine_or_service' => filled($data['vaccine_or_service'] ?? null) ? trim((string) $data['vaccine_or_service']) : null,
            'location_name' => trim($data['location_name']),
            'location_address' => filled($data['location_address'] ?? null) ? trim((string) $data['location_address']) : ($facility?->address ?: null),
            'event_date' => $data['event_date'],
            'start_time' => trim($data['start_time']),
            'end_time' => trim($data['end_time']),
            'quota' => filled($data['quota'] ?? null) ? (int) $data['quota'] : null,
            'requirements' => filled($data['requirements'] ?? null) ? trim((string) $data['requirements']) : null,
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'officer_in_charge' => filled($data['officer_in_charge'] ?? null) ? trim((string) $data['officer_in_charge']) : $user->name,
            'contact_phone' => filled($data['contact_phone'] ?? null) ? trim((string) $data['contact_phone']) : ($facility?->phone ?: $user->phone),
            'status' => $data['status'],
            'updated_by' => $user->id,
        ];

        if ($editingUid) {
            $program = $this->scopedHealthPrograms()->where('uid', $editingUid)->firstOrFail();
            if ($attributes['status'] === 'OPEN' && ! $program->published_at) {
                $attributes['published_at'] = now();
            }
            $program->update($attributes);
            $action = 'HEALTH_PROGRAM_UPDATED';
            $message = "Jadwal kegiatan \"{$program->title}\" berhasil diperbarui.";
        } else {
            $attributes['published_at'] = in_array($attributes['status'], ['OPEN', 'ONGOING'], true) ? now() : null;
            $attributes['created_by'] = $user->id;
            $program = HealthProgram::query()->create($attributes);
            $action = 'HEALTH_PROGRAM_CREATED';
            $message = "Jadwal kegiatan \"{$program->title}\" berhasil dibuat.";
        }

        if (! empty($data['notify_citizens']) && in_array($program->status, ['OPEN', 'ONGOING'], true)) {
            $sent = $this->sendProgramNotifications($program);
            $message .= " Notifikasi dikirim ke {$sent} akun warga.";
        }

        app(RecordUserActivity::class)->handle(
            $user,
            $action,
            $message,
            $program,
            villageId: $program->village_id,
        );

        $this->section = 'health_programs';
        $this->notice = $message;
        $this->error = null;
        $this->flash++;
        $this->dispatch('health-modal-closed');
    }

    public function publishAndNotifyProgram(string $uid): void
    {
        $this->authorizeManageHealth();
        $program = $this->scopedHealthPrograms()->where('uid', $uid)->firstOrFail();

        if ($program->status === 'DRAFT') {
            $program->status = 'OPEN';
        }
        if (! $program->published_at) {
            $program->published_at = now();
        }
        $program->save();

        $sent = $this->sendProgramNotifications($program);

        app(RecordUserActivity::class)->handle(
            $this->user(),
            'HEALTH_PROGRAM_NOTIFIED',
            "Jadwal \"{$program->title}\" dipublikasikan & notifikasi dikirim ke {$sent} warga.",
            $program,
            villageId: $program->village_id,
        );

        $this->section = 'health_programs';
        $this->notice = "Kegiatan \"{$program->title}\" aktif di Portal Warga & notifikasi dikirim ke {$sent} akun warga.";
        $this->error = null;
        $this->flash++;
    }

    public function updateRegistrationStatus(string $registrationUid, string $status, ?string $officerNotes = null): void
    {
        $this->authorizeManageHealth();
        abort_unless(array_key_exists($status, HealthProgramRegistration::STATUSES), 422);

        $registration = HealthProgramRegistration::query()
            ->with(['program', 'resident'])
            ->where('uid', $registrationUid)
            ->firstOrFail();

        $this->scopedHealthPrograms()->whereKey($registration->health_program_id)->firstOrFail();

        $updates = [
            'status' => $status,
            'officer_notes' => $officerNotes !== null ? trim($officerNotes) : $registration->officer_notes,
        ];
        if ($status === 'ATTENDED' && ! $registration->attended_at) {
            $updates['attended_at'] = now();
        } elseif ($status === 'SERVED') {
            $updates['attended_at'] = $registration->attended_at ?? now();
            $updates['served_at'] = now();
        } elseif ($status === 'CANCELLED') {
            $updates['cancelled_at'] = now();
        }

        $registration->update($updates);

        $this->section = 'health_programs';
        $this->notice = 'Status peserta '.$registration->resident?->full_name.' diubah menjadi '.HealthProgramRegistration::STATUSES[$status].'.';
        $this->error = null;
        $this->flash++;
    }

    public function registerResidentToProgram(string $programUid, int $residentId, ?string $notes = null): void
    {
        $this->authorizeManageHealth();
        $program = $this->scopedHealthPrograms()->where('uid', $programUid)->firstOrFail();
        $resident = $this->scopedResidents()->findOrFail($residentId);

        if ($program->quota !== null) {
            $activeCount = $program->activeRegistrations()->count();
            $existingActive = HealthProgramRegistration::query()
                ->where('health_program_id', $program->id)
                ->where('resident_id', $resident->id)
                ->where('status', '!=', 'CANCELLED')
                ->exists();
            if (! $existingActive && $activeCount >= $program->quota) {
                $this->error = 'Kuota peserta untuk kegiatan ini sudah penuh.';
                $this->flash++;

                return;
            }
        }

        $existing = HealthProgramRegistration::query()
            ->where('health_program_id', $program->id)
            ->where('resident_id', $resident->id)
            ->first();

        if ($existing) {
            $existing->update([
                'status' => 'REGISTERED',
                'cancelled_at' => null,
                'officer_notes' => filled($notes) ? trim((string) $notes) : $existing->officer_notes,
            ]);
            $reg = $existing;
        } else {
            $nextQueue = ((int) HealthProgramRegistration::query()->where('health_program_id', $program->id)->max('queue_number')) + 1;
            $reg = HealthProgramRegistration::query()->create([
                'health_program_id' => $program->id,
                'resident_id' => $resident->id,
                'registered_by_user_id' => $this->user()->id,
                'queue_number' => $nextQueue,
                'ticket_code' => 'KES-'.strtoupper(Str::random(6)).'-'.str_pad((string) $nextQueue, 3, '0', STR_PAD_LEFT),
                'status' => 'REGISTERED',
                'officer_notes' => filled($notes) ? trim((string) $notes) : 'Didaftarkan oleh petugas',
            ]);
        }

        $this->section = 'health_programs';
        $this->notice = "{$resident->full_name} berhasil didaftarkan (Antrean #{$reg->queue_number} · {$reg->ticket_code}).";
        $this->error = null;
        $this->flash++;
    }

    /**
     * Layani peserta kegiatan (Posyandu / Imunisasi / Pemeriksaan Kesehatan) sekaligus
     * meneruskan hasil secara otomatis:
     * - Pengukuran BB/TB balita (<5 thn) yang terindikasi Pendek / Sangat Pendek (WHO < -2 SD)
     *   otomatis masuk ke Pemantauan Stunting.
     * - Temuan penyakit otomatis masuk ke Penyakit Masyarakat.
     */
    public function recordProgramServiceOutcome(string $registrationUid, array $payload = []): void
    {
        $this->authorizeManageHealth();

        $registration = HealthProgramRegistration::query()
            ->with(['program', 'resident.village'])
            ->where('uid', $registrationUid)
            ->firstOrFail();

        $program = $this->scopedHealthPrograms()->whereKey($registration->health_program_id)->firstOrFail();
        $resident = $registration->resident;
        abort_unless($resident instanceof Resident, 422);

        $today = LocalTime::now()->toDateString();
        $serviceNotes = trim((string) ($payload['service_notes'] ?? ''));
        $heightCm = isset($payload['height_cm']) && $payload['height_cm'] !== '' ? (float) $payload['height_cm'] : null;
        $weightKg = isset($payload['weight_kg']) && $payload['weight_kg'] !== '' ? (float) $payload['weight_kg'] : null;
        $method = in_array(($payload['method'] ?? ''), ['LENGTH', 'HEIGHT'], true)
            ? $payload['method']
            : ($resident->birth_date && $resident->birth_date->diffInMonths(LocalTime::now()) < 24 ? 'LENGTH' : 'HEIGHT');
        $flagStunting = ! empty($payload['flag_stunting']);
        $hasDisease = ! empty($payload['has_disease']) && filled($payload['disease_name'] ?? null);

        $summaryParts = [];

        // 1. Pengukuran BB/TB (jika diisi)
        if ($heightCm !== null && $weightKg !== null) {
            app(RecordResidentHealthMeasurement::class)->handle($this->user(), $resident, [
                'measured_at' => $today,
                'height_cm' => $heightCm,
                'weight_kg' => $weightKg,
                'notes' => $serviceNotes !== '' ? $serviceNotes : 'Pengukuran pada kegiatan: '.$program->title,
            ], (string) Str::uuid());

            $summaryParts[] = "BB {$weightKg} kg / TB {$heightCm} cm dicatat";

            // Cek otomatis WHO Z-Score bila balita (< 5 tahun)
            $isToddler = $resident->birth_date && $resident->birth_date->copy()->addYears(5)->gt(LocalTime::now());
            if ($isToddler) {
                $assessment = app(ChildGrowthCalculator::class)->assess(
                    $resident->birth_date->toDateString(),
                    $today,
                    $resident->gender,
                    ['weight_kg' => $weightKg, 'height_cm' => $heightCm, 'method' => $method, 'oedema' => false],
                );
                $hfaClass = $assessment['classifications']['hfa'] ?? 'UNAVAILABLE';
                $hfaZ = $assessment['z_scores']['hfa'] ?? null;
                $isStunted = in_array($hfaClass, ['STUNTED', 'SEVERELY_STUNTED'], true);

                if (($isStunted || $flagStunting) && $this->user()->hasPermission('stunting.register') && $this->user()->hasPermission('stunting.input')) {
                    $enrollment = $this->findOrEnrollStuntingChild($resident, $today);
                    if ($enrollment) {
                        $stuntingRecord = app(RecordStuntingService::class)->handle($this->user(), $enrollment->uid, [
                            'kind' => 'MEASUREMENT',
                            'recorded_at' => $today,
                            'payload' => [
                                'weight_kg' => $weightKg,
                                'height_cm' => $heightCm,
                                'method' => $method,
                                'oedema' => '0',
                                'source' => $program->category === 'POSYANDU' ? 'POSYANDU' : 'HEALTH_FACILITY',
                                'notes' => $serviceNotes !== '' ? $serviceNotes : 'Terdeteksi dari kegiatan: '.$program->title,
                                'repeat_reason' => 'Pengukuran lanjutan pada kegiatan kesehatan.',
                            ],
                        ], (string) Str::uuid());

                        if ($this->user()->hasPermission('stunting.submit')) {
                            app(RecordStuntingService::class)->transition($this->user(), $stuntingRecord->uid, 'SUBMIT');
                        }

                        $statusText = StuntingCatalog::CLASSES[$hfaClass] ?? 'Perlu Pantauan';
                        $zText = $hfaZ !== null ? ' ('.number_format($hfaZ, 2).' SD)' : '';
                        $summaryParts[] = "Terindikasi {$statusText}{$zText} → otomatis masuk ke Pemantauan Stunting";
                    }
                }
            }
        }

        // 2. Temuan Penyakit Masyarakat (jika dicentang)
        if ($hasDisease) {
            $diseaseName = trim((string) $payload['disease_name']);
            $category = array_key_exists($payload['disease_category'] ?? '', ResidentDiseaseRecord::CATEGORIES)
                ? $payload['disease_category']
                : 'INFECTIOUS';
            $severity = array_key_exists($payload['disease_severity'] ?? '', ResidentDiseaseRecord::SEVERITIES)
                ? $payload['disease_severity']
                : 'MODERATE';

            $diseaseRecord = ResidentDiseaseRecord::query()->create([
                'village_id' => $resident->village_id,
                'resident_id' => $resident->id,
                'institution_id' => $program->institution_id,
                'facility_name' => $program->institution_id ? null : $program->location_name,
                'facility_source' => $program->institution_id ? 'REFERENCE' : 'MANUAL',
                'disease_category' => $category,
                'disease_name' => $diseaseName,
                'severity' => $severity,
                'status' => 'ACTIVE',
                'diagnosed_at' => $today,
                'is_contagious' => $category === 'INFECTIOUS' || $category === 'OUTBREAK',
                'is_outbreak_alert' => $category === 'OUTBREAK',
                'symptoms' => trim((string) ($payload['disease_symptoms'] ?? '')) ?: null,
                'treatment_notes' => $serviceNotes ?: 'Dicatat dari kegiatan: '.$program->title,
                'sync_to_resident' => true,
                'created_by' => $this->user()->id,
                'updated_by' => $this->user()->id,
            ]);

            $this->syncResidentChronicDisease($resident, $diseaseRecord->resolvedFacilityName());
            $summaryParts[] = "Temuan penyakit ({$diseaseName}) masuk ke Penyakit Masyarakat";
        }

        // 3. Tandai peserta selesai dilayani
        $registration->update([
            'status' => 'SERVED',
            'attended_at' => $registration->attended_at ?? now(),
            'served_at' => now(),
            'officer_notes' => $serviceNotes !== '' ? $serviceNotes : ($summaryParts !== [] ? implode(' · ', $summaryParts) : $registration->officer_notes),
        ]);

        $this->section = 'health_programs';
        $this->notice = "Pelayanan {$resident->full_name} selesai.".($summaryParts !== [] ? ' '.implode('. ', $summaryParts).'.' : '');
        $this->error = null;
        $this->flash++;
        $this->dispatch('health-modal-closed');
    }

    public function recordChildMeasurement(string $enrollmentUid, array $payload = []): void
    {
        abort_unless($this->canViewStunting() && $this->user()->hasPermission('stunting.input'), 403);

        $enrollment = app(StuntingScope::class)->apply($this->user(), StuntingEnrollment::query())
            ->with('subject.resident')
            ->where('uid', $enrollmentUid)
            ->firstOrFail();

        $validated = validator($payload, [
            'recorded_at' => ['required', 'date'],
            'weight_kg' => ['required', 'numeric', 'between:0.5,80'],
            'height_cm' => ['required', 'numeric', 'between:30,150'],
            'method' => ['required', Rule::in(['LENGTH', 'HEIGHT'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        $record = app(RecordStuntingService::class)->handle($this->user(), $enrollment->uid, [
            'kind' => 'MEASUREMENT',
            'recorded_at' => $validated['recorded_at'],
            'payload' => [
                'weight_kg' => (float) $validated['weight_kg'],
                'height_cm' => (float) $validated['height_cm'],
                'method' => $validated['method'],
                'oedema' => '0',
                'source' => 'POSYANDU',
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: 'Pengukuran pemantauan berkala.',
                'repeat_reason' => 'Pengukuran pemantauan ulang.',
            ],
        ], (string) Str::uuid());

        if ($this->user()->hasPermission('stunting.submit')) {
            app(RecordStuntingService::class)->transition($this->user(), $record->uid, 'SUBMIT');
        }

        $hfaClass = $record->payload['assessment']['classifications']['hfa'] ?? 'UNAVAILABLE';
        $statusLabel = StuntingCatalog::CLASSES[$hfaClass] ?? 'Tercatat';

        $this->section = 'health_stunting';
        $this->notice = "Pengukuran {$enrollment->subject->name()} tersimpan ({$statusLabel}) dan siap divalidasi.";
        $this->error = null;
        $this->flash++;
        $this->dispatch('health-modal-closed');
    }

    public function validateStuntingRecord(string $recordUid, string $decision = 'VALIDATE', ?string $note = null): void
    {
        abort_unless($this->canViewStunting() && $this->user()->hasPermission('stunting.validate'), 403);
        app(RecordStuntingService::class)->transition($this->user(), $recordUid, $decision, $note);

        $this->section = 'health_stunting';
        $this->notice = $decision === 'VALIDATE' ? 'Hasil pengukuran stunting berhasil divalidasi.' : 'Pengukuran dikembalikan untuk verifikasi ulang.';
        $this->error = null;
        $this->flash++;
    }

    public function decideStuntingIntervention(string $interventionUid, string $decision): void
    {
        abort_unless($this->canViewStunting() && $this->user()->hasPermission('stunting.approve'), 403);
        app(ManageStuntingFollowUp::class)->decideIntervention($this->user(), $interventionUid, $decision);

        $this->section = 'health_stunting';
        $this->notice = 'Status intervensi stunting berhasil diperbarui.';
        $this->error = null;
        $this->flash++;
    }

    private function findOrEnrollStuntingChild(Resident $resident, string $today): ?StuntingEnrollment
    {
        $subject = StuntingSubject::query()->where('resident_id', $resident->id)->first();
        if ($subject) {
            $active = $subject->enrollments()->whereNull('ends_at')->first();
            if ($active) {
                return $active;
            }
        }

        if (! $resident->family_card_id) {
            return null;
        }

        $posyandu = VillageOrganization::query()
            ->where('village_id', $resident->village_id)
            ->where('type', 'POSYANDU')
            ->where('is_active', true)
            ->first();

        if (! $posyandu) {
            $posyandu = VillageOrganization::query()->create([
                'village_id' => $resident->village_id,
                'type' => 'POSYANDU',
                'name' => 'Posyandu '.($resident->village?->name ?? 'Desa'),
                'is_active' => true,
            ]);
        }

        return app(ManageStuntingTargets::class)->register($this->user(), [
            'kind' => 'CHILD',
            'resident_id' => $resident->id,
            'posyandu_id' => $posyandu->id,
            'starts_at' => $today,
            'notes' => 'Masuk otomatis dari hasil pemeriksaan kegiatan kesehatan.',
        ]);
    }

    private function sendProgramNotifications(HealthProgram $program): int
    {
        $citizenUsers = User::query()
            ->where('is_active', true)
            ->whereNotNull('resident_id')
            ->whereHas('roles', fn (Builder $q) => $q->where('code', 'masyarakat'))
            ->whereHas('resident', function (Builder $q) use ($program): void {
                if ($program->hamlet_id) {
                    $q->where('hamlet_id', $program->hamlet_id);
                } elseif ($program->village_id) {
                    $q->where('village_id', $program->village_id);
                } elseif ($program->district_id) {
                    $q->whereHas('village', fn (Builder $v) => $v->where('district_id', $program->district_id));
                }
            })
            ->get();

        if ($citizenUsers->isNotEmpty()) {
            Notification::send($citizenUsers, new HealthProgramPublishedNotification($program));
        }

        $program->update([
            'notified_at' => now(),
            'notified_count' => $citizenUsers->count(),
        ]);

        return $citizenUsers->count();
    }

    public function selectResident(int $id): void
    {
        $this->authorizeManageHealth();
        $resident = $this->scopedResidents()->findOrFail($id);

        $this->diseaseForm['resident_id'] = (string) $resident->id;
        $this->visitForm['resident_id'] = (string) $resident->id;
        $this->measurementForm['resident_id'] = (string) $resident->id;
    }

    public function selectFacility(int $id): void
    {
        $this->authorizeManageHealth();
        $institution = Institution::query()->where('is_active', true)->findOrFail($id);

        $this->diseaseForm['institution_id'] = (string) $institution->id;
        $this->diseaseForm['facility_manual'] = false;
        $this->visitForm['institution_id'] = (string) $institution->id;
        $this->visitForm['facility_manual'] = false;
    }

    public function closeModals(): void
    {
        $this->diseaseFormOpen = false;
        $this->visitFormOpen = false;
        $this->measurementFormOpen = false;
        $this->editingUid = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $canHealth = $this->canViewHealth();
        $canStunting = $this->canViewStunting();
        $availableSections = collect(self::SECTIONS)
            ->filter(fn (string $label, string $key): bool => $key === 'health_stunting' ? $canStunting : $canHealth)
            ->all();

        $allowedStuntingSections = $canStunting
            ? collect(StuntingWorkspace::SECTIONS)
                ->filter(fn (array $definition): bool => $this->user()->hasPermission('stunting.'.$definition[1]))
                ->map(fn (array $definition): string => $definition[0])
                ->all()
            : [];

        if ($allowedStuntingSections !== [] && ! array_key_exists($this->stuntingSection, $allowedStuntingSections)) {
            $this->stuntingSection = (string) array_key_first($allowedStuntingSections);
        }

        $clientData = ($canHealth && $this->section !== 'health_stunting') ? $this->buildClientDataset() : [
            'overview' => null,
            'diseases' => [],
            'visits' => [],
            'measurements' => [],
            'programs' => [],
            'healthFacilities' => [],
            'villages' => [],
            'facilities' => [],
            'hamlets' => [],
        ];

        $stuntingMonitoring = ($canStunting && $this->section === 'health_stunting') ? $this->buildStuntingMonitoringData() : [
            'children' => [],
            'interventions' => [],
            'visits' => [],
            'summary' => ['stunted' => 0, 'severely_stunted' => 0, 'pending_validation' => 0, 'total_children' => 0, 'active_interventions' => 0, 'upcoming_visits' => 0],
            'can_individual' => false,
            'can_input' => false,
            'can_validate' => false,
            'can_approve' => false,
        ];

        return view('livewire.health-workspace', [
            'availableSections' => $availableSections,
            'allowedStuntingSections' => $allowedStuntingSections,
            'canViewHealth' => $canHealth,
            'canManageHealth' => $this->canManageHealth(),
            'canViewStunting' => $canStunting,
            'stuntingMonitoring' => $stuntingMonitoring,
            'overview' => $clientData['overview'],
            'diseasesJson' => $clientData['diseases'],
            'visitsJson' => $clientData['visits'],
            'measurementsJson' => $clientData['measurements'],
            'programsJson' => $clientData['programs'],
            'healthFacilitiesJson' => $clientData['healthFacilities'],
            'villageOptions' => $clientData['villages'],
            'facilitiesJson' => $clientData['facilities'],
            'hamletOptions' => $clientData['hamlets'],
            'diseaseCategories' => ResidentDiseaseRecord::CATEGORIES,
            'commonDiseases' => ResidentDiseaseRecord::COMMON_DISEASES,
            'diseaseSeverities' => ResidentDiseaseRecord::SEVERITIES,
            'diseaseStatuses' => ResidentDiseaseRecord::STATUSES,
            'serviceUnits' => PuskesmasVisit::SERVICE_UNITS,
            'fundingTypes' => PuskesmasVisit::FUNDING_TYPES,
            'referralStatuses' => PuskesmasVisit::REFERRAL_STATUSES,
            'programCategories' => HealthProgram::CATEGORIES,
            'programTargets' => HealthProgram::TARGET_GROUPS,
            'programStatuses' => HealthProgram::STATUSES,
            'registrationStatuses' => HealthProgramRegistration::STATUSES,
        ]);
    }

    private function buildClientDataset(): array
    {
        $isOverview = $this->section === 'health_overview';
        $needDiseases = $isOverview || in_array($this->section, ['health_diseases', 'health_measurements'], true);
        $needVisits = $isOverview || in_array($this->section, ['health_programs', 'health_puskesmas'], true);
        $needMeasurements = $isOverview || in_array($this->section, ['health_diseases', 'health_measurements'], true);
        $needPrograms = in_array($this->section, ['health_programs', 'health_puskesmas'], true);
        $needFacilitiesLookup = in_array($this->section, ['health_programs', 'health_puskesmas', 'health_diseases', 'health_measurements'], true);

        // 1. Resident aggregate stats (only needed on Overview)
        $totalResidents = 0;
        $bpjsActive = 0;
        $residentsWithChronic = 0;
        if ($isOverview) {
            $residentStats = $this->scopedResidents()
                ->selectRaw("
                    COUNT(*) as total_residents,
                    SUM(CASE WHEN (bpjs_number IS NOT NULL AND bpjs_number != '') OR bpjs_status IN ('PBI', 'NON_PBI', 'ACTIVE') THEN 1 ELSE 0 END) as bpjs_active,
                    SUM(CASE WHEN chronic_disease IS NOT NULL AND chronic_disease != '' THEN 1 ELSE 0 END) as residents_with_chronic
                ")
                ->first();
            $totalResidents = (int) ($residentStats->total_residents ?? 0);
            $bpjsActive = (int) ($residentStats->bpjs_active ?? 0);
            $residentsWithChronic = (int) ($residentStats->residents_with_chronic ?? 0);
        }

        // 2. Disease records (only when on overview / diseases / measurements)
        $diseaseModels = $needDiseases
            ? $this->scopedDiseaseRecords()
                ->with(['resident:id,full_name,nik,hamlet_id,village_id,bpjs_status,healthcare_facility', 'resident.hamlet:id,name', 'resident.village:id,name', 'institution:id,name'])
                ->orderByDesc('is_outbreak_alert')
                ->orderByDesc('diagnosed_at')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
            : collect();

        $diseases = $isOverview ? [] : $diseaseModels->map(fn (ResidentDiseaseRecord $rec): array => [
            'uid' => $rec->uid,
            'resident_id' => $rec->resident_id,
            'resident_name' => $rec->resident?->full_name ?? '-',
            'resident_label' => $rec->resident ? $this->formatResidentLabel($rec->resident) : '-',
            'resident_nik_masked' => SensitiveData::maskIdentifier($rec->resident?->nik),
            'hamlet_id' => $rec->resident?->hamlet_id ? (string) $rec->resident->hamlet_id : '',
            'hamlet_name' => $rec->resident?->hamlet?->name ?? 'Tanpa Dusun',
            'village_name' => $rec->resident?->village?->name ?? '-',
            'institution_id' => $rec->institution_id ? (string) $rec->institution_id : '',
            'facility_source' => $rec->facility_source,
            'facility_name' => $rec->facility_name ?? '',
            'resolved_facility' => $rec->resolvedFacilityName(),
            'disease_category' => $rec->disease_category,
            'disease_category_label' => ResidentDiseaseRecord::CATEGORIES[$rec->disease_category] ?? $rec->disease_category,
            'disease_name' => $rec->disease_name,
            'icd_code' => $rec->icd_code ?? '',
            'severity' => $rec->severity,
            'severity_label' => ResidentDiseaseRecord::SEVERITIES[$rec->severity] ?? $rec->severity,
            'status' => $rec->status,
            'status_label' => ResidentDiseaseRecord::STATUSES[$rec->status] ?? $rec->status,
            'diagnosed_at' => $rec->diagnosed_at?->format('Y-m-d') ?? '',
            'diagnosed_at_fmt' => $rec->diagnosed_at?->format('d/m/Y') ?? '-',
            'recovered_at' => $rec->recovered_at?->format('Y-m-d') ?? '',
            'recovered_at_fmt' => $rec->recovered_at?->format('d/m/Y') ?? '-',
            'is_contagious' => (bool) $rec->is_contagious,
            'is_outbreak_alert' => (bool) $rec->is_outbreak_alert,
            'symptoms' => $rec->symptoms ?? '',
            'treatment_notes' => $rec->treatment_notes ?? '',
            'sync_to_resident' => (bool) $rec->sync_to_resident,
            'search_blob' => mb_strtolower(implode(' ', [
                $rec->resident?->full_name,
                $rec->resident?->nik,
                $rec->disease_name,
                $rec->icd_code,
                $rec->resolvedFacilityName(),
                $rec->symptoms,
            ])),
        ])->values()->all();

        // 3. Puskesmas visits (only when on overview / programs / puskesmas)
        $visitModels = $needVisits
            ? $this->scopedPuskesmasVisits()
                ->with(['resident:id,full_name,nik,hamlet_id,village_id,bpjs_status,bpjs_number,healthcare_facility', 'resident.hamlet:id,name', 'resident.village:id,name', 'institution:id,name'])
                ->orderByDesc('visit_date')
                ->orderByDesc('id')
                ->limit($isOverview ? 50 : 300)
                ->get()
            : collect();

        $visits = $visitModels->map(fn (PuskesmasVisit $vis): array => [
            'uid' => $vis->uid,
            'resident_id' => $vis->resident_id,
            'resident_name' => $vis->resident?->full_name ?? '-',
            'resident_label' => $vis->resident ? $this->formatResidentLabel($vis->resident) : '-',
            'resident_nik_masked' => SensitiveData::maskIdentifier($vis->resident?->nik),
            'hamlet_id' => $vis->resident?->hamlet_id ? (string) $vis->resident->hamlet_id : '',
            'hamlet_name' => $vis->resident?->hamlet?->name ?? 'Tanpa Dusun',
            'village_name' => $vis->resident?->village?->name ?? '-',
            'institution_id' => $vis->institution_id ? (string) $vis->institution_id : '',
            'facility_source' => $vis->facility_source,
            'facility_name' => $vis->facility_name ?? '',
            'resolved_facility' => $vis->resolvedFacilityName(),
            'visit_date' => $vis->visit_date?->format('Y-m-d') ?? '',
            'visit_date_fmt' => $vis->visit_date?->format('d/m/Y') ?? '-',
            'service_unit' => $vis->service_unit,
            'service_unit_label' => PuskesmasVisit::SERVICE_UNITS[$vis->service_unit] ?? $vis->service_unit,
            'funding_type' => $vis->funding_type,
            'funding_type_label' => PuskesmasVisit::FUNDING_TYPES[$vis->funding_type] ?? $vis->funding_type,
            'complaint' => $vis->complaint,
            'complaint_short' => Str::limit($vis->complaint, 65),
            'diagnosis' => $vis->diagnosis ?? '',
            'treatment' => $vis->treatment ?? '',
            'blood_pressure' => $vis->blood_pressure ?? '',
            'body_temperature_c' => $vis->body_temperature_c !== null ? (string) $vis->body_temperature_c : '',
            'referral_status' => $vis->referral_status,
            'referral_status_label' => PuskesmasVisit::REFERRAL_STATUSES[$vis->referral_status] ?? $vis->referral_status,
            'referral_target' => $vis->referral_target ?? '',
            'referral_notes' => $vis->referral_notes ?? '',
            'follow_up_date' => $vis->follow_up_date?->format('Y-m-d') ?? '',
            'follow_up_date_fmt' => $vis->follow_up_date?->format('d/m/Y') ?? '-',
            'officer_name' => $vis->officer_name ?? '',
            'search_blob' => mb_strtolower(implode(' ', [
                $vis->resident?->full_name,
                $vis->resident?->nik,
                $vis->complaint,
                $vis->diagnosis,
                $vis->resolvedFacilityName(),
                $vis->referral_target,
                $vis->officer_name,
            ])),
        ])->values()->all();

        // 4. Health measurements (only count on overview, full list on diseases/measurements)
        $measurementCount = 0;
        $measurements = [];
        if ($isOverview) {
            $measurementCount = $this->scopedMeasurements()->whereDoesntHave('replacement')->count();
        } elseif ($needMeasurements) {
            $measurementModels = $this->scopedMeasurements()
                ->with(['resident:id,full_name,nik,hamlet_id,village_id', 'resident.hamlet:id,name', 'resident.village:id,name', 'creator:id,name'])
                ->whereDoesntHave('replacement')
                ->orderByDesc('measured_at')
                ->orderByDesc('id')
                ->limit(200)
                ->get();
            $measurementCount = $measurementModels->count();
            $measurements = $measurementModels->map(function (ResidentHealthMeasurement $item): array {
                $bmi = $item->bmi();
                $bmiLabel = $bmi === null ? '-' : ($bmi < 18.5 ? 'Kurang' : ($bmi < 25 ? 'Normal' : ($bmi < 30 ? 'Berlebih' : 'Obesitas')));

                return [
                    'uid' => $item->uid,
                    'resident_name' => $item->resident?->full_name ?? '-',
                    'hamlet_id' => $item->resident?->hamlet_id ? (string) $item->resident->hamlet_id : '',
                    'hamlet_name' => $item->resident?->hamlet?->name ?? '-',
                    'village_name' => $item->resident?->village?->name ?? '-',
                    'measured_at_fmt' => $item->measured_at?->format('d/m/Y') ?? '-',
                    'height_cm' => (string) $item->height_cm,
                    'weight_kg' => (string) $item->weight_kg,
                    'bmi' => $bmi !== null ? (string) $bmi : '-',
                    'bmi_label' => $bmiLabel,
                    'notes' => $item->notes ?: 'Tidak ada catatan',
                    'creator_name' => $item->creator?->name ?? '-',
                    'search_blob' => mb_strtolower(implode(' ', [
                        $item->resident?->full_name,
                        $item->resident?->nik,
                        $item->resident?->hamlet?->name,
                    ])),
                ];
            })->values()->all();
        }

        $allFacilities = ($isOverview || $needFacilitiesLookup)
            ? Institution::query()
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN name LIKE '%Puskesmas%' OR name LIKE '%Kesehatan%' OR name LIKE '%Rumah Sakit%' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'type'])
            : collect();

        $hamlets = $needFacilitiesLookup
            ? app(AdministrationScope::class)
                ->apply($this->user(), Hamlet::query()->where('is_active', true), 'hamlets.village_id')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all()
            : [];

        $villages = $needPrograms
            ? app(AdministrationScope::class)
                ->apply($this->user(), Village::query(), 'villages.id')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all()
            : [];

        $mappedFacilityModels = ($isOverview || $needPrograms)
            ? app(AdministrationScope::class)
                ->apply($this->user(), HealthFacility::query()->where('is_active', true), 'health_facilities.village_id')
                ->with('village:id,name')
                ->orderByRaw("CASE WHEN has_igd = 1 THEN 0 WHEN facility_type = 'PUSKESMAS' THEN 1 ELSE 2 END")
                ->orderBy('name')
                ->get()
            : collect();

        $mappedHealthFacilities = $mappedFacilityModels
            ->map(fn (HealthFacility $f): array => [
                'id' => (string) $f->id,
                'uid' => $f->uid,
                'name' => $f->name,
                'facility_type' => $f->facility_type,
                'type_label' => HealthFacility::TYPES[$f->facility_type] ?? $f->facility_type,
                'village_name' => $f->village?->name ?? '-',
                'address' => $f->address ?? '',
                'phone' => $f->phone ?? '',
                'operating_hours' => $f->operating_hours ?? '',
                'has_igd' => (bool) $f->has_igd,
                'bpjs_partner' => (bool) $f->bpjs_partner,
                'ambulance_count' => (int) ($f->ambulance_count ?? 0),
                'bed_count' => (int) ($f->bed_count ?? 0),
                'doctor_count' => (int) ($f->doctor_count ?? 0),
                'midwife_count' => (int) ($f->midwife_count ?? 0),
                'nurse_count' => (int) ($f->nurse_count ?? 0),
                'has_inpatient' => (bool) $f->has_inpatient,
                'has_maternity' => (bool) $f->has_maternity,
                'has_lab' => (bool) $f->has_lab,
                'has_pharmacy' => (bool) $f->has_pharmacy,
                'service_labels' => $f->serviceLabels(),
                'resource_summary' => $f->resourceSummary(),
                'village_id' => $f->village_id ? (string) $f->village_id : '',
            ])
            ->values()
            ->all();

        $programs = [];
        if ($needPrograms) {
            $programModels = $this->scopedHealthPrograms()
                ->with([
                    'village:id,name',
                    'district:id,name',
                    'hamlet:id,name',
                    'healthFacility:id,name,facility_type,address',
                    'registrations.resident:id,full_name,nik,gender,birth_date,hamlet_id',
                    'registrations.resident.hamlet:id,name',
                ])
                ->orderByDesc('event_date')
                ->orderByDesc('id')
                ->limit(150)
                ->get();

            $programs = $programModels->map(function (HealthProgram $p): array {
                $activeRegs = $p->registrations->where('status', '!=', 'CANCELLED');

                return [
                    'uid' => $p->uid,
                    'title' => $p->title,
                    'category' => $p->category,
                    'category_label' => $p->categoryLabel(),
                    'target_group' => $p->target_group,
                    'target_group_label' => $p->targetGroupLabel(),
                    'vaccine_or_service' => $p->vaccine_or_service ?? '',
                    'village_id' => $p->village_id ? (string) $p->village_id : '',
                    'village_name' => $p->village?->name ?? ($p->district ? 'Seluruh Kec. '.$p->district->name : 'Wilayah Kerja'),
                    'hamlet_id' => $p->hamlet_id ? (string) $p->hamlet_id : '',
                    'hamlet_name' => $p->hamlet?->name ?? 'Semua Dusun',
                    'health_facility_id' => $p->health_facility_id ? (string) $p->health_facility_id : '',
                    'location_name' => $p->location_name,
                    'location_address' => $p->location_address ?? '',
                    'event_date' => $p->event_date?->format('Y-m-d') ?? '',
                    'event_date_fmt' => $p->event_date?->translatedFormat('d M Y') ?? '-',
                    'start_time' => $p->start_time,
                    'end_time' => $p->end_time,
                    'quota' => $p->quota,
                    'registered_count' => $activeRegs->count(),
                    'served_count' => $p->registrations->where('status', 'SERVED')->count(),
                    'requirements' => $p->requirements ?? '',
                    'description' => $p->description ?? '',
                    'officer_in_charge' => $p->officer_in_charge ?? '',
                    'contact_phone' => $p->contact_phone ?? '',
                    'status' => $p->status,
                    'status_label' => $p->statusLabel(),
                    'notified_at_fmt' => $p->notified_at?->translatedFormat('d M Y H:i') ?? null,
                    'notified_count' => (int) $p->notified_count,
                    'registrations' => $p->registrations->map(fn (HealthProgramRegistration $r): array => [
                        'uid' => $r->uid,
                        'queue_number' => $r->queue_number,
                        'ticket_code' => $r->ticket_code,
                        'resident_name' => $r->resident?->full_name ?? '-',
                        'resident_nik_masked' => SensitiveData::maskIdentifier($r->resident?->nik),
                        'resident_age' => $r->resident?->birth_date ? $r->resident->birth_date->age.' thn' : '-',
                        'resident_is_toddler' => $r->resident?->birth_date ? $r->resident->birth_date->copy()->addYears(5)->gt(LocalTime::now()) : false,
                        'resident_age_months' => $r->resident?->birth_date ? (int) $r->resident->birth_date->diffInMonths(LocalTime::now()) : null,
                        'hamlet_name' => $r->resident?->hamlet?->name ?? '-',
                        'status' => $r->status,
                        'status_label' => $r->statusLabel(),
                        'citizen_notes' => $r->citizen_notes ?? '',
                        'officer_notes' => $r->officer_notes ?? '',
                    ])->values()->all(),
                    'search_blob' => mb_strtolower(implode(' ', [
                        $p->title,
                        $p->categoryLabel(),
                        $p->targetGroupLabel(),
                        $p->vaccine_or_service,
                        $p->location_name,
                        $p->village?->name,
                        $p->officer_in_charge,
                    ])),
                ];
            })->values()->all();
        }

        $overview = null;
        if ($isOverview) {
            $activeDiseases = $diseaseModels->whereIn('status', ['ACTIVE', 'UNDER_TREATMENT', 'REFERRED']);
            $contagiousActive = $activeDiseases->filter(fn ($r) => $r->is_contagious || $r->is_outbreak_alert)->count();
            $recoveredDiseases = $diseaseModels->where('status', 'RECOVERED')->count();

            $topDiseases = $diseaseModels
                ->groupBy('disease_name')
                ->map(fn ($group, $name) => [
                    'disease_name' => $name,
                    'category_label' => ResidentDiseaseRecord::CATEGORIES[$group->first()->disease_category] ?? $group->first()->disease_category,
                    'total_cases' => $group->count(),
                    'active_cases' => $group->whereIn('status', ['ACTIVE', 'UNDER_TREATMENT', 'REFERRED'])->count(),
                ])
                ->sortByDesc('active_cases')
                ->sortByDesc('total_cases')
                ->take(6)
                ->values()
                ->all();

            $monthStart = LocalTime::now()->startOfMonth()->toDateString();
            $monthEnd = LocalTime::now()->endOfMonth()->toDateString();
            $visitsThisMonth = $visitModels->filter(fn ($v) => $v->visit_date && $v->visit_date->toDateString() >= $monthStart && $v->visit_date->toDateString() <= $monthEnd)->count();
            $referredCount = $visitModels->whereIn('referral_status', ['REFERRED_PUSKESMAS', 'REFERRED_HOSPITAL'])->count();

            $stuntingCount = $this->canViewStunting()
                ? app(StuntingScope::class)->apply($this->user(), StuntingEnrollment::query(), false)->whereNull('ends_at')->count()
                : 0;

            $healthFacilities = $allFacilities->filter(fn ($i) => Str::contains(mb_strtolower($i->name.' '.$i->type), ['puskesmas', 'kesehatan', 'rumah sakit', 'posyandu', 'klinik', 'health']))->take(8)->values();

            $overview = [
                'total_residents' => $totalResidents,
                'bpjs_active' => $bpjsActive,
                'bpjs_percent' => $totalResidents > 0 ? round(($bpjsActive / $totalResidents) * 100, 1) : 0,
                'residents_with_chronic' => $residentsWithChronic,
                'active_diseases' => $activeDiseases->count(),
                'contagious_active' => $contagiousActive,
                'recovered_diseases' => $recoveredDiseases,
                'visits_this_month' => $visitsThisMonth,
                'referred_count' => $referredCount,
                'measurement_count' => $measurementCount,
                'stunting_active' => $stuntingCount,
                'open_programs' => 0,
                'program_registrations' => 0,
                'top_diseases' => $topDiseases,
                'recent_visits' => array_slice($visits, 0, 5),
                'facilities' => $healthFacilities,
                'mapped_facilities' => $mappedHealthFacilities,
                'total_ambulances' => (int) $mappedFacilityModels->sum('ambulance_count'),
                'total_beds' => (int) $mappedFacilityModels->sum('bed_count'),
                'total_health_staff' => (int) $mappedFacilityModels->sum(fn (HealthFacility $f) => (int) $f->doctor_count + (int) $f->midwife_count + (int) $f->nurse_count),
            ];
        }

        return [
            'overview' => $overview,
            'diseases' => $diseases,
            'visits' => $isOverview ? [] : $visits,
            'measurements' => $measurements,
            'programs' => $programs,
            'healthFacilities' => $needPrograms ? $mappedHealthFacilities : [],
            'villages' => $villages,
            'facilities' => $needFacilitiesLookup ? $allFacilities->map(fn ($i) => ['id' => (string) $i->id, 'name' => $i->name, 'code' => $i->code ?? ''])->values()->all() : [],
            'hamlets' => $hamlets,
        ];
    }

    /**
     * Ringkasan fokus anak stunting untuk halaman Pemantauan Stunting yang sederhana (3 tab).
     *
     * @return array<string, mixed>
     */
    private function buildStuntingMonitoringData(): array
    {
        $user = $this->user();
        $canIndividual = $user->hasPermission('stunting.individual');
        $canValidateRole = in_array($user->activeRoleCode(), ['bidan', 'petugas_gizi', 'operator_puskesmas'], true) && $user->hasPermission('stunting.validate');
        $scope = app(StuntingScope::class);

        $children = [];
        $stuntedCount = 0;
        $severelyCount = 0;
        $pendingValCount = 0;

        if ($canIndividual) {
            $enrollments = $scope->apply($user, StuntingEnrollment::query())
                ->whereNull('ends_at')
                ->whereHas('subject', fn (Builder $q) => $q->where('kind', 'CHILD'))
                ->with([
                    'subject.resident:id,full_name,birth_date,gender',
                    'subject.birth:id,child_name,birth_date,gender',
                    'posyandu:id,name',
                    'village:id,name',
                    'records' => fn ($q) => $q->where('kind', 'MEASUREMENT')->whereDoesntHave('replacement')->orderByDesc('recorded_at')->orderByDesc('id'),
                ])
                ->orderByDesc('id')
                ->limit(200)
                ->get();

            foreach ($enrollments as $e) {
                $validated = $e->records->firstWhere('status', 'VALIDATED');
                $latestAny = $e->records->first();
                $primary = $validated ?? $latestAny;
                $hfaClass = $primary?->payload['assessment']['classifications']['hfa'] ?? 'UNAVAILABLE';
                $hfaZ = $primary?->payload['assessment']['z_scores']['hfa'] ?? null;
                $isStunted = in_array($hfaClass, ['STUNTED', 'SEVERELY_STUNTED'], true);
                if ($isStunted) {
                    $stuntedCount++;
                }
                if ($hfaClass === 'SEVERELY_STUNTED') {
                    $severelyCount++;
                }
                if ($latestAny && $latestAny->status === 'SUBMITTED') {
                    $pendingValCount++;
                }

                $ageMonths = $e->birth_date_snapshot ? (int) $e->birth_date_snapshot->diffInMonths(LocalTime::now()) : null;
                $growthPoints = $e->records
                    ->where('status', 'VALIDATED')
                    ->sortBy('recorded_at')
                    ->map(fn (StuntingRecord $r): array => [
                        'date' => $r->recorded_at->format('d/m/Y'),
                        'days' => (int) ($r->payload['assessment']['age_days'] ?? 0),
                        'hfa' => isset($r->payload['assessment']['z_scores']['hfa']) ? round((float) $r->payload['assessment']['z_scores']['hfa'], 2) : null,
                        'weight_kg' => $r->payload['weight_kg'] ?? null,
                        'height_cm' => $r->payload['height_cm'] ?? null,
                    ])
                    ->values()
                    ->all();

                $children[] = [
                    'uid' => $e->uid,
                    'name' => $e->subject->name(),
                    'age_months' => $ageMonths,
                    'age_label' => $ageMonths !== null ? ($ageMonths >= 12 ? floor($ageMonths / 12).' thn '.($ageMonths % 12).' bln' : $ageMonths.' bln') : '-',
                    'gender_label' => $e->gender_snapshot === 'MALE' ? 'Laki-laki' : 'Perempuan',
                    'birth_date_fmt' => $e->birth_date_snapshot?->format('d/m/Y') ?? '-',
                    'posyandu_name' => $e->posyandu?->name ?? '-',
                    'village_name' => $e->village?->name ?? '-',
                    'weight_kg' => $primary?->payload['weight_kg'] ?? null,
                    'height_cm' => $primary?->payload['height_cm'] ?? null,
                    'recorded_at_fmt' => $primary?->recorded_at?->format('d/m/Y') ?? 'Belum diukur',
                    'hfa_class' => $hfaClass,
                    'hfa_label' => StuntingCatalog::CLASSES[$hfaClass] ?? 'Belum dinilai',
                    'hfa_z' => $hfaZ !== null ? round((float) $hfaZ, 2) : null,
                    'is_stunted' => $isStunted,
                    'record_status' => $primary?->status ?? 'NONE',
                    'record_status_label' => $primary ? (StuntingCatalog::STATUSES[$primary->status] ?? $primary->status) : 'Belum diukur',
                    'pending_record_uid' => ($latestAny && $latestAny->status === 'SUBMITTED') ? $latestAny->uid : null,
                    'can_validate_pending' => $canValidateRole && $latestAny && $latestAny->status === 'SUBMITTED' && $latestAny->created_by !== $user->id && $latestAny->submitted_by !== $user->id,
                    'notes' => $primary?->payload['notes'] ?? ($e->notes ?? ''),
                    'growth_points' => $growthPoints,
                ];
            }

            // Urutkan: Sangat Pendek & Pendek di paling atas
            usort($children, function (array $a, array $b): int {
                $rank = fn (string $c): int => match ($c) {
                    'SEVERELY_STUNTED' => 0,
                    'STUNTED' => 1,
                    'UNAVAILABLE' => 2,
                    default => 3,
                };

                return $rank($a['hfa_class']) <=> $rank($b['hfa_class']);
            });
        }

        $interventions = $scope->apply($user, StuntingIntervention::query(), $canIndividual)
            ->with($canIndividual ? ['enrollment.subject.resident:id,full_name', 'enrollment.subject.birth:id,child_name', 'responsibleUser:id,name'] : ['responsibleUser:id,name'])
            ->orderByRaw("CASE WHEN status = 'PLANNED' THEN 0 WHEN status = 'APPROVED' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (StuntingIntervention $i): array => [
                'uid' => $i->uid,
                'child_name' => $canIndividual ? ($i->enrollment?->subject?->name() ?? '-') : 'Sasaran Terproteksi',
                'service_label' => StuntingCatalog::SERVICES[$i->service_code] ?? $i->service_code,
                'category_label' => $i->category === 'SPECIFIC' ? 'Spesifik' : 'Sensitif',
                'plan' => $i->plan,
                'due_at_fmt' => $i->due_at?->format('d/m/Y') ?? '-',
                'responsible_name' => $i->responsibleUser?->name ?? '-',
                'status' => $i->status,
                'status_label' => StuntingCatalog::STATUSES[$i->status] ?? $i->status,
            ])->values()->all();

        $visits = $canIndividual
            ? $scope->apply($user, StuntingVisit::query())
                ->with(['enrollment.subject.resident:id,full_name', 'enrollment.subject.birth:id,child_name', 'responsibleUser:id,name'])
                ->orderBy('scheduled_at')
                ->limit(50)
                ->get()
                ->map(fn (StuntingVisit $v): array => [
                    'uid' => $v->uid,
                    'child_name' => $v->enrollment?->subject?->name() ?? '-',
                    'kind_label' => match ($v->kind) {
                        'HOME_VISIT' => 'Kunjungan Rumah',
                        'POSYANDU' => 'Posyandu',
                        'COUNSELING' => 'Konseling Gizi',
                        default => 'Monitoring',
                    },
                    'scheduled_at_fmt' => $v->scheduled_at?->timezone(config('app.display_timezone', 'Asia/Makassar'))->format('d/m/Y H:i') ?? '-',
                    'responsible_name' => $v->responsibleUser?->name ?? '-',
                    'status' => $v->status,
                    'status_label' => StuntingCatalog::STATUSES[$v->status] ?? $v->status,
                    'notes' => $v->notes ?? '',
                ])->values()->all()
            : [];

        return [
            'children' => $children,
            'interventions' => $interventions,
            'visits' => $visits,
            'summary' => [
                'stunted' => $stuntedCount,
                'severely_stunted' => $severelyCount,
                'pending_validation' => $pendingValCount,
                'total_children' => count($children),
                'active_interventions' => collect($interventions)->whereIn('status', ['PLANNED', 'APPROVED'])->count(),
                'upcoming_visits' => collect($visits)->where('status', 'SCHEDULED')->count(),
            ],
            'can_individual' => $canIndividual,
            'can_input' => $user->hasPermission('stunting.input'),
            'can_validate' => $canValidateRole,
            'can_approve' => $user->hasPermission('stunting.approve'),
        ];
    }

    private function syncResidentChronicDisease(Resident $resident, ?string $facilityName): void
    {
        $activeDiseases = ResidentDiseaseRecord::query()
            ->where('resident_id', $resident->id)
            ->whereIn('status', ['ACTIVE', 'UNDER_TREATMENT', 'REFERRED'])
            ->orderByDesc('diagnosed_at')
            ->pluck('disease_name')
            ->unique()
            ->values()
            ->all();

        $updates = [
            'chronic_disease' => $activeDiseases !== [] ? implode(', ', $activeDiseases) : null,
        ];

        if ($facilityName !== null && $facilityName !== '' && $facilityName !== 'Belum tercatat') {
            $updates['healthcare_facility'] = $facilityName;
        }

        $resident->update($updates);
    }

    private function formatResidentLabel(Resident $resident): string
    {
        $age = $resident->birth_date ? ' ('.$resident->birth_date->age.' thn)' : '';

        return "{$resident->full_name} · {$resident->nik}{$age}";
    }

    private function isSubVillageRole(): bool
    {
        return in_array($this->user()->activeRoleCode(), ['ketua_rt', 'ketua_rw', 'kepala_dusun'], true);
    }

    private function scopedResidents(): Builder
    {
        return app(PopulationScope::class)->applyResidents(
            $this->user(),
            Resident::query()->where('life_status', 'ALIVE'),
        );
    }

    private function scopedDiseaseRecords(): Builder
    {
        $user = $this->user();
        $query = app(AdministrationScope::class)->apply($user, ResidentDiseaseRecord::query(), 'resident_disease_records.village_id');

        if ($this->isSubVillageRole()) {
            $scope = app(PopulationScope::class);
            $query->whereHas('resident', fn (Builder $q) => $scope->applyResidents($user, $q));
        }

        return $query;
    }

    private function scopedPuskesmasVisits(): Builder
    {
        $user = $this->user();
        $query = app(AdministrationScope::class)->apply($user, PuskesmasVisit::query(), 'puskesmas_visits.village_id');

        if ($this->isSubVillageRole()) {
            $scope = app(PopulationScope::class);
            $query->whereHas('resident', fn (Builder $q) => $scope->applyResidents($user, $q));
        }

        return $query;
    }

    private function scopedMeasurements(): Builder
    {
        $user = $this->user();
        $query = app(AdministrationScope::class)->apply($user, ResidentHealthMeasurement::query(), 'resident_health_measurements.access_village_id');

        if ($this->isSubVillageRole()) {
            $scope = app(PopulationScope::class);
            $query->whereHas('resident', fn (Builder $q) => $scope->applyResidents($user, $q));
        }

        return $query;
    }

    private function scopedHealthPrograms(): Builder
    {
        $user = $this->user();
        if ($user->activeRoleCode() === 'super_admin') {
            return HealthProgram::query();
        }

        $allowedVillageIds = app(AdministrationScope::class)->apply($user, Village::query(), 'villages.id')->pluck('id');
        $allowedDistrictIds = Village::query()->whereIn('id', $allowedVillageIds)->distinct()->pluck('district_id');

        return HealthProgram::query()->where(function (Builder $q) use ($allowedVillageIds, $allowedDistrictIds): void {
            $q->whereIn('village_id', $allowedVillageIds)
                ->orWhere(fn (Builder $d) => $d->whereNull('village_id')->whereIn('district_id', $allowedDistrictIds));
        });
    }

    private function defaultDiseaseForm(): array
    {
        return [
            'resident_id' => '',
            'institution_id' => '',
            'facility_manual' => false,
            'facility_name' => '',
            'disease_category' => 'INFECTIOUS',
            'disease_preset' => '',
            'disease_name' => '',
            'icd_code' => '',
            'severity' => 'MODERATE',
            'status' => 'ACTIVE',
            'diagnosed_at' => LocalTime::now()->toDateString(),
            'recovered_at' => '',
            'is_contagious' => false,
            'is_outbreak_alert' => false,
            'symptoms' => '',
            'treatment_notes' => '',
            'sync_to_resident' => true,
        ];
    }

    private function defaultVisitForm(): array
    {
        return [
            'resident_id' => '',
            'institution_id' => '',
            'facility_manual' => false,
            'facility_name' => '',
            'visit_date' => LocalTime::now()->toDateString(),
            'service_unit' => 'POLI_UMUM',
            'funding_type' => 'BPJS_PBI',
            'complaint' => '',
            'diagnosis' => '',
            'treatment' => '',
            'blood_pressure' => '',
            'body_temperature_c' => '',
            'referral_status' => 'NONE',
            'referral_target' => '',
            'referral_notes' => '',
            'follow_up_date' => '',
            'officer_name' => '',
            'sync_to_resident' => true,
        ];
    }

    private function defaultMeasurementForm(): array
    {
        return [
            'resident_id' => '',
            'measured_at' => LocalTime::now()->toDateString(),
            'height_cm' => '',
            'weight_kg' => '',
            'notes' => '',
        ];
    }

    private function authorizeView(): void
    {
        abort_unless($this->canViewHealth() || $this->canViewStunting(), 403);
    }

    private function authorizeManageHealth(): void
    {
        abort_unless($this->canManageHealth(), 403);
    }

    private function canViewHealth(): bool
    {
        $user = $this->user();
        if ($user->isCitizen()) {
            return false;
        }

        return $user->hasPermission('kesehatan_penduduk.view')
            || ($user->hasActiveRole('operator_dinas') && $user->institution?->code === 'dinas_kesehatan');
    }

    private function canManageHealth(): bool
    {
        $user = $this->user();

        return $this->canViewHealth() && $user->hasPermission('kesehatan_penduduk.manage');
    }

    private function canViewStunting(): bool
    {
        $user = $this->user();

        return ! $user->isCitizen() && $user->hasPermission('stunting.view');
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
