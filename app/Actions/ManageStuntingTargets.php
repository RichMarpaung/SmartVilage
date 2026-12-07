<?php

namespace App\Actions;

use App\Models\BirthRegistration;
use App\Models\Resident;
use App\Models\StuntingEnrollment;
use App\Models\StuntingSession;
use App\Models\StuntingStaffAssignment;
use App\Models\StuntingSubject;
use App\Models\User;
use App\Models\VillageOrganization;
use App\Support\LocalTime;
use App\Support\StuntingScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageStuntingTargets
{
    public function register(User $actor, array $data): StuntingEnrollment
    {
        $d = validator($data, [
            'kind' => ['required', Rule::in(['CHILD', 'PREGNANCY'])],
            'resident_id' => ['nullable', 'integer', 'required_without:birth_registration_id'],
            'birth_registration_id' => ['nullable', 'integer', 'prohibits:resident_id'],
            'posyandu_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.LocalTime::now()->toDateString()],
            'expected_delivery_at' => ['required_if:kind,PREGNANCY', 'nullable', 'date_format:Y-m-d', 'after:starts_at'],
            'mother_id' => ['nullable', 'integer', 'different:father_id'], 'father_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $d) {
            $birth = ! empty($d['birth_registration_id']) ? BirthRegistration::lockForUpdate()->findOrFail($d['birth_registration_id']) : null;
            $residentId = $d['resident_id'] ?? $birth?->child_resident_id;
            $resident = $residentId ? Resident::lockForUpdate()->findOrFail($residentId) : null;
            $card = $resident?->familyCard ?? $birth?->familyCard;
            abort_unless($card && (! $resident || $resident->village_id === $card->village_id), 422, 'Lengkapi KK satu desa terlebih dahulu.');
            app(StuntingScope::class)->authorize($actor, 'register', $card->village_id, (int) $d['posyandu_id']);
            $this->posyandu($card->village_id, (int) $d['posyandu_id']);
            abort_if($birth && ! in_array($birth->status, ['VERIFIED', 'APPROVED'], true), 422, 'Pengajuan kelahiran harus terverifikasi terlebih dahulu.');
            abort_if($resident && $resident->life_status !== 'ALIVE', 422);
            $dob = $resident?->birth_date ?? $birth?->birth_date;
            $start = CarbonImmutable::parse($d['starts_at']);
            if (! $dob || $start->lt($dob) || ($d['kind'] === 'CHILD' && $start->gte($dob->copy()->addYears(5)))) {
                throw ValidationException::withMessages(['starts_at' => 'Sasaran balita harus berusia kurang dari 5 tahun pada awal kepesertaan.']);
            }
            abort_if($d['kind'] === 'PREGNANCY' && (! $resident || $resident->gender !== 'FEMALE'), 422);
            $d['mother_id'] = $d['mother_id'] ?? $birth?->mother_resident_id;
            $d['father_id'] = $d['father_id'] ?? $birth?->father_resident_id;
            foreach (['mother_id', 'father_id'] as $parent) {
                if (! empty($d[$parent])) {
                    $p = Resident::where('village_id', $card->village_id)->findOrFail($d[$parent]);
                    abort_unless($p->id !== $resident?->id && $p->birth_date && $p->birth_date->lt($dob), 422);
                }
            }
            $subject = StuntingSubject::query()->where(function ($q) use ($residentId, $birth) {
                $q->whereRaw('1 = 0');
                if ($residentId) {
                    $q->orWhere('resident_id', $residentId);
                }
                if ($birth) {
                    $q->orWhere('birth_registration_id', $birth->id);
                }
            })->lockForUpdate()->first();
            if (! $subject) {
                $subject = StuntingSubject::create([
                    'kind' => $d['kind'], 'resident_id' => $residentId, 'birth_registration_id' => $birth?->id,
                    'mother_id' => $d['mother_id'] ?? $birth?->mother_resident_id,
                    'father_id' => $d['father_id'] ?? $birth?->father_resident_id, 'created_by' => $actor->id,
                ]);
            }
            abort_unless($subject->kind === $d['kind'], 422);
            if ($subject->enrollments()->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $start))->exists()) {
                throw ValidationException::withMessages(['resident_id' => 'Sasaran sudah terdaftar atau periode bertumpang tindih. Tutup kepesertaan sebelumnya terlebih dahulu.']);
            }
            $enrollment = $subject->enrollments()->create([
                'village_id' => $card->village_id, 'family_card_id' => $card->id, 'posyandu_id' => $d['posyandu_id'],
                'birth_date_snapshot' => $dob, 'gender_snapshot' => $resident?->gender ?? $birth->gender,
                'hamlet_id' => $resident?->hamlet_id ?? $card->hamlet_id,
                'starts_at' => $d['starts_at'], 'expected_delivery_at' => $d['expected_delivery_at'] ?? null,
                'notes' => $d['notes'] ?? null, 'created_by' => $actor->id,
            ]);
            $this->audit($actor, 'REGISTERED', $enrollment);

            return $enrollment;
        });
    }

    public function close(User $actor, string $uid, array $data): void
    {
        DB::transaction(function () use ($actor, $uid, $data) {
            $e = app(StuntingScope::class)->apply($actor, StuntingEnrollment::query())->where('uid', $uid)->lockForUpdate()->firstOrFail();
            app(StuntingScope::class)->authorize($actor, 'register', $e->village_id, $e->posyandu_id);
            abort_if($e->ends_at !== null, 422);
            $d = validator($data, [
                'ends_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$e->starts_at->toDateString(), 'before_or_equal:'.LocalTime::now()->toDateString()],
                'closure_reason' => ['required', Rule::in(['AGE_LIMIT', 'MOVED', 'DECEASED', 'DELIVERED', 'PREGNANCY_ENDED'])],
            ])->validate();
            abort_if($e->records()->whereDate('recorded_at', '>', $d['ends_at'])->exists(), 422, 'Tanggal penutupan mendahului pelayanan.');
            abort_if(in_array($d['closure_reason'], ['DELIVERED', 'PREGNANCY_ENDED'], true) && $e->subject->kind !== 'PREGNANCY', 422);
            if ($d['closure_reason'] === 'AGE_LIMIT') {
                abort_unless($e->subject->kind === 'CHILD' && $e->birth_date_snapshot->copy()->addYears(5)->lte($d['ends_at']), 422, 'Sasaran belum mencapai batas usia.');
            }
            $e->update($d);
            $this->audit($actor, 'CLOSED', $e);
        });
    }

    public function session(User $actor, array $data): StuntingSession
    {
        $d = validator($data, ['posyandu_id' => ['required', 'integer'], 'service_date' => ['required', 'date_format:Y-m-d']])->validate();
        $p = VillageOrganization::findOrFail($d['posyandu_id']);
        app(StuntingScope::class)->authorize($actor, 'input', $p->village_id, $p->id);
        $this->posyandu($p->village_id, $p->id);

        return DB::transaction(function () use ($actor, $d, $p) {
            $existing = StuntingSession::query()
                ->where('posyandu_id', $d['posyandu_id'])
                ->whereDate('service_date', $d['service_date'])
                ->first();

            if ($existing) {
                return $existing;
            }

            $s = StuntingSession::create([
                ...$d,
                'village_id' => $p->village_id,
                'created_by' => $actor->id,
            ]);
            $this->audit($actor, 'SESSION_CREATED', $s);

            return $s;
        });
    }

    public function assign(User $actor, array $data): StuntingStaffAssignment
    {
        $d = validator($data, [
            'user_id' => ['required', 'integer'], 'village_id' => ['required', 'integer'], 'posyandu_id' => ['nullable', 'integer'],
            'role_code' => ['required', Rule::in(StuntingScope::STAFF_ROLES)],
            'starts_at' => ['required', 'date_format:Y-m-d'], 'ends_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_at'],
            'reference' => ['required', 'string', 'max:255'],
        ])->validate();
        app(StuntingScope::class)->authorize($actor, 'assign', $d['village_id']);
        $user = User::findOrFail($d['user_id']);
        abort_unless($user->is_active && $user->hasRole($d['role_code']), 422, 'Pengguna harus aktif dan memiliki peran yang dipilih.');
        if (! empty($d['posyandu_id'])) {
            $this->posyandu($d['village_id'], $d['posyandu_id']);
        }

        return DB::transaction(function () use ($actor, $d) {
            $assignment = StuntingStaffAssignment::create([...$d, 'created_by' => $actor->id]);
            $this->audit($actor, 'STAFF_ASSIGNED', $assignment);

            return $assignment;
        });
    }

    public function revokeAssignment(User $actor, string $uid): void
    {
        DB::transaction(function () use ($actor, $uid) {
            $assignment = StuntingStaffAssignment::where('uid', $uid)->lockForUpdate()->firstOrFail();
            app(StuntingScope::class)->authorize($actor, 'assign', $assignment->village_id);
            $assignment->update(['ends_at' => LocalTime::now()->subDay()->toDateString()]);
            $this->audit($actor, 'STAFF_REVOKED', $assignment);
        });
    }

    public function closeSession(User $actor, string $uid): void
    {
        DB::transaction(function () use ($actor, $uid) {
            $s = app(StuntingScope::class)->apply($actor, StuntingSession::query())->where('uid', $uid)->lockForUpdate()->firstOrFail();
            app(StuntingScope::class)->authorize($actor, 'input', $s->village_id, $s->posyandu_id);
            abort_unless($s->status === 'OPEN' && $s->service_date->lte(LocalTime::now()), 422);
            $s->update(['status' => 'CLOSED']);
            $this->audit($actor, 'SESSION_CLOSED', $s);
        });
    }

    private function posyandu(int $villageId, int $id): void
    {
        VillageOrganization::where('village_id', $villageId)->where('type', 'POSYANDU')->where('is_active', true)->findOrFail($id);
    }

    private function audit(User $actor, string $action, Model $model): void
    {
        app(RecordUserActivity::class)->handle($actor, 'STUNTING_'.$action, 'Administrasi stunting diperbarui.', $model,
            after: ['uid' => $model->uid], villageId: $model->village_id);
    }
}
