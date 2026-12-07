<?php

namespace App\Livewire;

use App\Models\HealthFacility;
use App\Models\HealthProgram;
use App\Models\HealthProgramRegistration;
use App\Models\PuskesmasVisit;
use App\Models\Resident;
use App\Models\ResidentHealthMeasurement;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\MapConfiguration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Component;

class CitizenHealthPortal extends Component
{
    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isCitizen(), 403);
    }

    public function register(string $programUid, int $residentId, ?string $notes = null): void
    {
        $user = $this->user();
        $familyMembers = $this->familyMembers($user);
        $resident = $familyMembers->firstWhere('id', $residentId);
        abort_unless($resident instanceof Resident, 403);

        $program = $this->availableProgramsQuery($user)
            ->where('uid', $programUid)
            ->whereIn('status', ['OPEN', 'ONGOING'])
            ->firstOrFail();

        $existing = HealthProgramRegistration::query()
            ->where('health_program_id', $program->id)
            ->where('resident_id', $resident->id)
            ->first();

        if ($existing && $existing->status !== 'CANCELLED') {
            $this->error = "{$resident->full_name} sudah terdaftar pada kegiatan ini (Antrean #{$existing->queue_number} · {$existing->ticket_code}).";
            $this->notice = null;
            $this->flash++;

            return;
        }

        if ($program->quota !== null && $program->activeRegistrations()->count() >= $program->quota) {
            $this->error = 'Mohon maaf, kuota peserta untuk kegiatan ini sudah penuh.';
            $this->notice = null;
            $this->flash++;

            return;
        }

        if ($existing) {
            $existing->update([
                'status' => 'REGISTERED',
                'citizen_notes' => filled($notes) ? trim((string) $notes) : null,
                'cancelled_at' => null,
                'registered_by_user_id' => $user->id,
            ]);
            $registration = $existing;
        } else {
            $nextQueue = ((int) HealthProgramRegistration::query()->where('health_program_id', $program->id)->max('queue_number')) + 1;
            $registration = HealthProgramRegistration::query()->create([
                'health_program_id' => $program->id,
                'resident_id' => $resident->id,
                'registered_by_user_id' => $user->id,
                'queue_number' => $nextQueue,
                'ticket_code' => 'KES-'.strtoupper(Str::random(6)).'-'.str_pad((string) $nextQueue, 3, '0', STR_PAD_LEFT),
                'status' => 'REGISTERED',
                'citizen_notes' => filled($notes) ? trim((string) $notes) : null,
            ]);
        }

        $this->notice = "Pendaftaran berhasil! {$resident->full_name} mendapat Nomor Antrean #{$registration->queue_number} (Kode Tiket: {$registration->ticket_code}).";
        $this->error = null;
        $this->flash++;
        $this->dispatch('citizen-health-modal-closed');
    }

    public function cancelRegistration(string $registrationUid): void
    {
        $user = $this->user();
        $memberIds = $this->familyMembers($user)->pluck('id')->all();

        $registration = HealthProgramRegistration::query()
            ->with(['program', 'resident'])
            ->where('uid', $registrationUid)
            ->whereIn('resident_id', $memberIds ?: [0])
            ->firstOrFail();

        if ($registration->status !== 'REGISTERED') {
            $this->error = 'Pendaftaran yang sudah diproses tidak dapat dibatalkan.';
            $this->flash++;

            return;
        }

        $registration->update([
            'status' => 'CANCELLED',
            'cancelled_at' => now(),
        ]);

        $this->notice = "Pendaftaran {$registration->resident?->full_name} untuk \"{$registration->program?->title}\" dibatalkan.";
        $this->error = null;
        $this->flash++;
    }

    public function markNotificationsRead(): void
    {
        $this->user()
            ->unreadNotifications()
            ->where('type', \App\Notifications\HealthProgramPublishedNotification::class)
            ->update(['read_at' => now()]);

        $this->notice = 'Semua pengumuman kesehatan ditandai sudah dibaca.';
        $this->flash++;
    }

    public function render(): View
    {
        $user = $this->user();
        $resident = $user->resident?->loadMissing(['village.district', 'hamlet']);
        $familyMembers = $this->familyMembers($user);
        $memberIds = $familyMembers->pluck('id')->all();

        $programModels = $this->availableProgramsQuery($user)
            ->with([
                'village:id,name',
                'hamlet:id,name',
                'healthFacility:id,name,facility_type,address,latitude,longitude,phone',
                'activeRegistrations:id,health_program_id,resident_id,queue_number,ticket_code,status',
            ])
            ->whereIn('status', ['OPEN', 'ONGOING', 'COMPLETED'])
            ->orderByRaw("CASE WHEN status IN ('OPEN','ONGOING') AND event_date >= ? THEN 0 WHEN status IN ('OPEN','ONGOING') THEN 1 ELSE 2 END", [LocalTime::now()->toDateString()])
            ->orderBy('event_date')
            ->limit(60)
            ->get();

        $programs = $programModels->map(function (HealthProgram $p) use ($memberIds): array {
            $activeCount = $p->activeRegistrations->count();
            $familyBookedIds = $p->activeRegistrations
                ->whereIn('resident_id', $memberIds)
                ->pluck('resident_id')
                ->values()
                ->all();

            $remaining = $p->quota !== null ? max(0, $p->quota - $activeCount) : null;

            return [
                'uid' => $p->uid,
                'title' => $p->title,
                'category' => $p->category,
                'category_label' => $p->categoryLabel(),
                'target_group' => $p->target_group,
                'target_group_label' => $p->targetGroupLabel(),
                'vaccine_or_service' => $p->vaccine_or_service ?? '',
                'location_name' => $p->location_name,
                'location_address' => $p->location_address ?? '',
                'latitude' => $p->healthFacility?->latitude !== null ? (float) $p->healthFacility->latitude : null,
                'longitude' => $p->healthFacility?->longitude !== null ? (float) $p->healthFacility->longitude : null,
                'village_name' => $p->village?->name ?? 'Seluruh Kecamatan',
                'hamlet_name' => $p->hamlet?->name ?? 'Semua Dusun',
                'event_date' => $p->event_date?->format('Y-m-d') ?? '',
                'event_date_fmt' => $p->event_date?->translatedFormat('l, d M Y') ?? '-',
                'start_time' => $p->start_time,
                'end_time' => $p->end_time,
                'quota' => $p->quota,
                'registered_count' => $activeCount,
                'remaining_quota' => $remaining,
                'is_full' => $p->quota !== null && $activeCount >= $p->quota,
                'requirements' => $p->requirements ?? '',
                'description' => $p->description ?? '',
                'officer_in_charge' => $p->officer_in_charge ?? '',
                'contact_phone' => $p->contact_phone ?? '',
                'status' => $p->status,
                'status_label' => $p->statusLabel(),
                'can_register' => in_array($p->status, ['OPEN', 'ONGOING'], true),
                'family_booked_ids' => $familyBookedIds,
            ];
        })->values()->all();

        $myRegistrations = HealthProgramRegistration::query()
            ->with(['program.healthFacility', 'resident:id,full_name,birth_date,gender'])
            ->whereIn('resident_id', $memberIds ?: [0])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (HealthProgramRegistration $r): array => [
                'uid' => $r->uid,
                'queue_number' => $r->queue_number,
                'ticket_code' => $r->ticket_code,
                'status' => $r->status,
                'status_label' => $r->statusLabel(),
                'resident_name' => $r->resident?->full_name ?? '-',
                'program_title' => $r->program?->title ?? '-',
                'program_category' => $r->program?->categoryLabel() ?? '-',
                'event_date_fmt' => $r->program?->event_date?->translatedFormat('d M Y') ?? '-',
                'time_range' => trim(($r->program?->start_time ?? '').'–'.($r->program?->end_time ?? '')),
                'location_name' => $r->program?->location_name ?? '-',
                'location_address' => $r->program?->location_address ?? '',
                'citizen_notes' => $r->citizen_notes ?? '',
                'officer_notes' => $r->officer_notes ?? '',
                'can_cancel' => $r->status === 'REGISTERED',
            ])->values()->all();

        $facilities = $this->nearbyFacilitiesQuery($user)
            ->with('village:id,name')
            ->orderByRaw("CASE WHEN has_igd = 1 THEN 0 WHEN facility_type = 'PUSKESMAS' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get()
            ->map(fn (HealthFacility $f): array => [
                'uid' => $f->uid,
                'name' => $f->name,
                'facility_type' => $f->facility_type,
                'type_label' => HealthFacility::TYPES[$f->facility_type] ?? $f->facility_type,
                'village_name' => $f->village?->name ?? '-',
                'address' => $f->address ?? '-',
                'phone' => $f->phone ?? '',
                'operating_hours' => $f->operating_hours ?? 'Sesuai jam kerja',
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
                'latitude' => $f->latitude !== null ? (float) $f->latitude : null,
                'longitude' => $f->longitude !== null ? (float) $f->longitude : null,
                'has_coords' => $f->hasCoordinates(),
            ])->values()->all();

        $familyVisits = PuskesmasVisit::query()
            ->with(['resident:id,full_name', 'institution:id,name'])
            ->whereIn('resident_id', $memberIds ?: [0])
            ->orderByDesc('visit_date')
            ->limit(25)
            ->get()
            ->map(fn (PuskesmasVisit $v): array => [
                'uid' => $v->uid,
                'resident_name' => $v->resident?->full_name ?? '-',
                'visit_date_fmt' => $v->visit_date?->translatedFormat('d M Y') ?? '-',
                'facility' => $v->resolvedFacilityName(),
                'service_unit' => PuskesmasVisit::SERVICE_UNITS[$v->service_unit] ?? $v->service_unit,
                'diagnosis' => $v->diagnosis ?: ($v->complaint ?: '-'),
                'treatment' => $v->treatment ?: '-',
                'referral' => PuskesmasVisit::REFERRAL_STATUSES[$v->referral_status] ?? $v->referral_status,
            ])->values()->all();

        $familyMeasurements = ResidentHealthMeasurement::query()
            ->with('resident:id,full_name')
            ->whereIn('resident_id', $memberIds ?: [0])
            ->whereDoesntHave('replacement')
            ->orderByDesc('measured_at')
            ->limit(25)
            ->get()
            ->map(fn (ResidentHealthMeasurement $m): array => [
                'uid' => $m->uid,
                'resident_name' => $m->resident?->full_name ?? '-',
                'measured_at_fmt' => $m->measured_at?->translatedFormat('d M Y') ?? '-',
                'height_cm' => (string) $m->height_cm,
                'weight_kg' => (string) $m->weight_kg,
                'bmi' => $m->bmi() !== null ? (string) $m->bmi() : '-',
                'notes' => $m->notes ?: '-',
            ])->values()->all();

        $unreadNotifications = $user->unreadNotifications()
            ->where('type', \App\Notifications\HealthProgramPublishedNotification::class)
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($n): array => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Info Kesehatan',
                'message' => $n->data['message'] ?? '',
                'created_at' => $n->created_at?->diffForHumans() ?? '',
            ])->values()->all();

        $familyMembersData = $familyMembers->map(fn (Resident $m): array => [
            'id' => $m->id,
            'full_name' => $m->full_name,
            'age_label' => $m->birth_date ? $m->birth_date->age.' tahun' : '-',
            'relationship' => $m->family_relationship ?? '-',
        ])->values()->all();

        return view('livewire.citizen-health-portal', [
            'resident' => $resident,
            'programsJson' => $programs,
            'registrationsJson' => $myRegistrations,
            'facilitiesJson' => $facilities,
            'familyMembersJson' => $familyMembersData,
            'familyVisits' => $familyVisits,
            'familyMeasurements' => $familyMeasurements,
            'unreadNotifications' => $unreadNotifications,
            'programCategories' => HealthProgram::CATEGORIES,
            'mapConfig' => MapConfiguration::options($user, $resident?->village),
        ]);
    }

    private function familyMembers(User $user): Collection
    {
        $resident = $user->resident;
        if (! $resident) {
            return collect();
        }

        return Resident::query()
            ->where('life_status', 'ALIVE')
            ->where(function (Builder $q) use ($resident): void {
                if ($resident->family_card_number) {
                    $q->where('family_card_number', $resident->family_card_number);
                } elseif ($resident->family_card_id) {
                    $q->where('family_card_id', $resident->family_card_id);
                } else {
                    $q->whereKey($resident->id);
                }
            })
            ->orderByRaw("CASE WHEN family_relationship = 'HEAD' THEN 0 ELSE 1 END")
            ->orderBy('birth_date')
            ->get(['id', 'full_name', 'birth_date', 'gender', 'family_relationship', 'village_id', 'hamlet_id']);
    }

    private function availableProgramsQuery(User $user): Builder
    {
        $resident = $user->resident?->loadMissing('village');
        if (! $resident?->village_id) {
            return HealthProgram::query()->whereRaw('1 = 0');
        }

        $villageId = $resident->village_id;
        $districtId = $resident->village?->district_id;
        $hamletId = $resident->hamlet_id;

        return HealthProgram::query()->where(function (Builder $q) use ($villageId, $districtId, $hamletId): void {
            $q->where(function (Builder $v) use ($villageId, $hamletId): void {
                $v->where('village_id', $villageId)
                    ->where(fn (Builder $h) => $h->whereNull('hamlet_id')->when($hamletId, fn (Builder $inner) => $inner->orWhere('hamlet_id', $hamletId)));
            })->when($districtId, fn (Builder $d) => $d->orWhere(fn (Builder $inner) => $inner->whereNull('village_id')->where('district_id', $districtId)));
        });
    }

    private function nearbyFacilitiesQuery(User $user): Builder
    {
        $resident = $user->resident?->loadMissing('village');
        if (! $resident?->village_id) {
            return HealthFacility::query()->whereRaw('1 = 0');
        }

        $districtId = $resident->village?->district_id;

        return HealthFacility::query()
            ->where('is_active', true)
            ->where(function (Builder $q) use ($resident, $districtId): void {
                $q->where('village_id', $resident->village_id)
                    ->when($districtId, fn (Builder $d) => $d->orWhereHas('village', fn (Builder $v) => $v->where('district_id', $districtId)));
            });
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isCitizen(), 403);

        return $user;
    }
}
