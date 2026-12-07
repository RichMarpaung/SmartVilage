<?php

namespace App\Livewire;

use App\Actions\RecordUserActivity;
use App\Models\Hamlet;
use App\Models\HealthFacility;
use App\Models\Institution;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\MapConfiguration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class HealthFacilitiesMap extends Component
{
    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $form = [];

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(): void
    {
        $this->authorizeView();
        $this->form = $this->defaultForm();
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
        $this->editingUid = null;
        $this->form = $this->defaultForm();
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeManage();
        $facility = $this->scopedQuery()->where('uid', $uid)->firstOrFail();

        $this->editingUid = $facility->uid;
        $this->form = [
            'village_id' => (string) $facility->village_id,
            'hamlet_id' => $facility->hamlet_id ? (string) $facility->hamlet_id : '',
            'institution_id' => $facility->institution_id ? (string) $facility->institution_id : '',
            'name' => $facility->name,
            'facility_type' => $facility->facility_type,
            'address' => $facility->address ?? '',
            'phone' => $facility->phone ?? '',
            'operating_hours' => $facility->operating_hours ?? '',
            'has_igd' => (bool) $facility->has_igd,
            'bpjs_partner' => (bool) $facility->bpjs_partner,
            'ambulance_count' => (int) ($facility->ambulance_count ?? 0),
            'bed_count' => (int) ($facility->bed_count ?? 0),
            'doctor_count' => (int) ($facility->doctor_count ?? 0),
            'midwife_count' => (int) ($facility->midwife_count ?? 0),
            'nurse_count' => (int) ($facility->nurse_count ?? 0),
            'has_inpatient' => (bool) $facility->has_inpatient,
            'has_maternity' => (bool) $facility->has_maternity,
            'has_lab' => (bool) $facility->has_lab,
            'has_pharmacy' => (bool) $facility->has_pharmacy,
            'available_services' => is_array($facility->available_services) ? array_values($facility->available_services) : [],
            'is_active' => (bool) $facility->is_active,
            'latitude' => $facility->latitude !== null ? (string) $facility->latitude : '',
            'longitude' => $facility->longitude !== null ? (string) $facility->longitude : '',
            'notes' => $facility->notes ?? '',
        ];
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->form = $this->defaultForm();
        $this->resetValidation();
    }

    public function save(?array $clientPayload = null, ?string $clientEditingUid = null): void
    {
        $this->authorizeManage();

        if ($clientPayload !== null) {
            $this->form = array_merge($this->defaultForm(), $clientPayload);
            $this->editingUid = $clientEditingUid ?: null;
        }

        $validated = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'form.institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'form.name' => ['required', 'string', 'max:160'],
            'form.facility_type' => ['required', Rule::in(array_keys(HealthFacility::TYPES))],
            'form.address' => ['nullable', 'string', 'max:255'],
            'form.phone' => ['nullable', 'string', 'max:32'],
            'form.operating_hours' => ['nullable', 'string', 'max:80'],
            'form.has_igd' => ['boolean'],
            'form.bpjs_partner' => ['boolean'],
            'form.ambulance_count' => ['nullable', 'integer', 'min:0', 'max:500'],
            'form.bed_count' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'form.doctor_count' => ['nullable', 'integer', 'min:0', 'max:500'],
            'form.midwife_count' => ['nullable', 'integer', 'min:0', 'max:500'],
            'form.nurse_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'form.has_inpatient' => ['boolean'],
            'form.has_maternity' => ['boolean'],
            'form.has_lab' => ['boolean'],
            'form.has_pharmacy' => ['boolean'],
            'form.available_services' => ['nullable', 'array'],
            'form.available_services.*' => [Rule::in(array_keys(HealthFacility::SERVICE_OPTIONS))],
            'form.is_active' => ['boolean'],
            'form.latitude' => ['required', 'numeric', 'between:-90,90'],
            'form.longitude' => ['required', 'numeric', 'between:-180,180'],
            'form.notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'form.village_id.required' => 'Pilih desa terlebih dahulu.',
            'form.name.required' => 'Nama fasilitas kesehatan wajib diisi.',
            'form.latitude.required' => 'Silakan klik titik lokasi pada peta atau isi koordinat Latitude.',
            'form.longitude.required' => 'Silakan klik titik lokasi pada peta atau isi koordinat Longitude.',
        ])['form'];

        $villageId = (int) $validated['village_id'];
        abort_unless(app(AdministrationScope::class)->allowsVillage($this->user(), $villageId), 403);

        $hamletId = ! empty($validated['hamlet_id']) ? (int) $validated['hamlet_id'] : null;
        if ($hamletId !== null) {
            abort_unless(Hamlet::query()->whereKey($hamletId)->where('village_id', $villageId)->exists(), 422);
        }

        $payload = [
            'village_id' => $villageId,
            'hamlet_id' => $hamletId,
            'institution_id' => ! empty($validated['institution_id']) ? (int) $validated['institution_id'] : null,
            'name' => trim($validated['name']),
            'facility_type' => $validated['facility_type'],
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'operating_hours' => trim((string) ($validated['operating_hours'] ?? '')) ?: null,
            'has_igd' => (bool) ($validated['has_igd'] ?? false),
            'bpjs_partner' => (bool) ($validated['bpjs_partner'] ?? true),
            'ambulance_count' => max(0, (int) ($validated['ambulance_count'] ?? 0)),
            'bed_count' => max(0, (int) ($validated['bed_count'] ?? 0)),
            'doctor_count' => max(0, (int) ($validated['doctor_count'] ?? 0)),
            'midwife_count' => max(0, (int) ($validated['midwife_count'] ?? 0)),
            'nurse_count' => max(0, (int) ($validated['nurse_count'] ?? 0)),
            'has_inpatient' => (bool) ($validated['has_inpatient'] ?? false),
            'has_maternity' => (bool) ($validated['has_maternity'] ?? false),
            'has_lab' => (bool) ($validated['has_lab'] ?? false),
            'has_pharmacy' => (bool) ($validated['has_pharmacy'] ?? false),
            'available_services' => array_values(array_unique(array_filter($validated['available_services'] ?? []))),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'latitude' => number_format((float) $validated['latitude'], 7, '.', ''),
            'longitude' => number_format((float) $validated['longitude'], 7, '.', ''),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'updated_by' => $this->user()->id,
        ];

        $existing = $this->editingUid
            ? $this->scopedQuery()->where('uid', $this->editingUid)->firstOrFail()
            : null;

        if ($existing) {
            $existing->update($payload);
            $facility = $existing->fresh();
            $action = 'HEALTH_FACILITY_UPDATED';
            $message = "Titik koordinat {$facility->name} berhasil diperbarui.";
        } else {
            $facility = HealthFacility::query()->create([
                ...$payload,
                'created_by' => $this->user()->id,
            ]);
            $action = 'HEALTH_FACILITY_CREATED';
            $message = "Titik fasilitas kesehatan {$facility->name} berhasil disimpan.";
        }

        app(RecordUserActivity::class)->handle(
            $this->user(),
            $action,
            $message,
            $facility,
            after: ['facility_type' => $facility->facility_type, 'latitude' => $facility->latitude, 'longitude' => $facility->longitude],
            villageId: $villageId,
        );

        $this->notice = $message;
        $this->error = null;
        $this->flash++;
        $this->closeForm();
        $this->dispatch('health-facility-modal-closed');
    }

    public function deleteFacility(string $uid): void
    {
        $this->authorizeManage();
        $facility = $this->scopedQuery()->where('uid', $uid)->firstOrFail();
        $name = $facility->name;
        $villageId = $facility->village_id;
        $facility->delete();

        app(RecordUserActivity::class)->handle(
            $this->user(),
            'HEALTH_FACILITY_DELETED',
            "Titik fasilitas kesehatan {$name} dihapus.",
            $facility,
            villageId: $villageId,
        );

        $this->notice = "Fasilitas kesehatan {$name} berhasil dihapus.";
        $this->flash++;
    }

    public function render(): View
    {
        $facilities = $this->scopedQuery()
            ->with(['village:id,name', 'hamlet:id,name', 'institution:id,name'])
            ->orderBy('facility_type')
            ->orderBy('name')
            ->get();

        $facilitiesJson = $facilities->map(fn (HealthFacility $f): array => [
            'uid' => $f->uid,
            'village_id' => (string) $f->village_id,
            'hamlet_id' => $f->hamlet_id ? (string) $f->hamlet_id : '',
            'institution_id' => $f->institution_id ? (string) $f->institution_id : '',
            'name' => $f->name,
            'facility_type' => $f->facility_type,
            'type_label' => $f->typeLabel(),
            'village_name' => $f->village?->name ?? '-',
            'hamlet_name' => $f->hamlet?->name ?? '-',
            'institution_name' => $f->institution?->name ?? '',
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
            'available_services' => is_array($f->available_services) ? array_values($f->available_services) : [],
            'service_labels' => $f->serviceLabels(),
            'resource_summary' => $f->resourceSummary(),
            'is_active' => (bool) $f->is_active,
            'latitude' => $f->latitude !== null ? (float) $f->latitude : null,
            'longitude' => $f->longitude !== null ? (float) $f->longitude : null,
            'has_coords' => $f->hasCoordinates(),
            'notes' => $f->notes ?? '',
            'search_blob' => mb_strtolower(implode(' ', [
                $f->name, $f->typeLabel(), $f->address, $f->village?->name, $f->hamlet?->name, $f->phone, $f->resourceSummary(), implode(' ', $f->serviceLabels()),
            ])),
        ])->values()->all();

        $villages = app(AdministrationScope::class)
            ->apply($this->user(), Village::query()->where('is_active', true), 'villages.id')
            ->orderBy('name')
            ->get(['id', 'name', 'latitude', 'longitude']);

        $hamletsByVillage = Hamlet::query()
            ->whereIn('village_id', $villages->pluck('id'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'village_id', 'name'])
            ->groupBy('village_id')
            ->map(fn ($group) => $group->map(fn ($h) => ['id' => (string) $h->id, 'name' => $h->name])->values()->all())
            ->all();

        $institutions = Institution::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN name LIKE '%Puskesmas%' OR name LIKE '%Kesehatan%' OR name LIKE '%Rumah Sakit%' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $defaultVillage = $villages->firstWhere('id', (int) ($this->form['village_id'] ?? 0)) ?? $villages->first();
        $mapOptions = MapConfiguration::options($this->user(), $defaultVillage);

        return view('livewire.health-facilities-map', [
            'facilitiesJson' => $facilitiesJson,
            'facilityTypes' => HealthFacility::TYPES,
            'serviceOptions' => HealthFacility::SERVICE_OPTIONS,
            'villages' => $villages,
            'defaultVillageId' => (string) ($defaultVillage?->id ?? ''),
            'hamletsByVillage' => $hamletsByVillage,
            'institutions' => $institutions,
            'mapOptions' => $mapOptions,
            'canManage' => $this->canManage(),
            'totalFacilities' => $facilities->count(),
            'pinnedFacilities' => $facilities->filter(fn ($f) => $f->hasCoordinates())->count(),
            'igdCount' => $facilities->where('has_igd', true)->count(),
            'totalAmbulances' => (int) $facilities->sum('ambulance_count'),
            'totalBeds' => (int) $facilities->sum('bed_count'),
        ]);
    }

    private function defaultForm(): array
    {
        $defaultVillageId = $this->user()->scope_type === 'village'
            ? (string) $this->user()->scope_id
            : (string) (app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id')->value('id') ?? '');

        return [
            'village_id' => $defaultVillageId,
            'hamlet_id' => '',
            'institution_id' => '',
            'name' => '',
            'facility_type' => 'PUSKESMAS',
            'address' => '',
            'phone' => '',
            'operating_hours' => 'Senin–Sabtu 08:00–14:00',
            'has_igd' => false,
            'bpjs_partner' => true,
            'ambulance_count' => 0,
            'bed_count' => 0,
            'doctor_count' => 0,
            'midwife_count' => 0,
            'nurse_count' => 0,
            'has_inpatient' => false,
            'has_maternity' => false,
            'has_lab' => false,
            'has_pharmacy' => false,
            'available_services' => [],
            'is_active' => true,
            'latitude' => '',
            'longitude' => '',
            'notes' => '',
        ];
    }

    private function scopedQuery(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), HealthFacility::query(), 'health_facilities.village_id');
    }

    private function authorizeView(): void
    {
        $user = $this->user();
        abort_unless(
            ! $user->isCitizen() && ($user->hasPermission('kesehatan_penduduk.view') || $user->hasPermission('gis_wilayah.view')),
            403,
        );
    }

    private function canManage(): bool
    {
        $user = $this->user();

        return ! $user->isCitizen() && ($user->hasPermission('kesehatan_penduduk.manage') || $user->hasPermission('gis_wilayah.manage'));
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
