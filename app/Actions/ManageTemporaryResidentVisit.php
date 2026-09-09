<?php

namespace App\Actions;

use App\Models\Institution;
use App\Models\PopulationBookSequence;
use App\Models\Resident;
use App\Models\TemporaryResidentVisit;
use App\Models\User;
use App\Support\PopulationAdministrationBookData;
use App\Support\PopulationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageTemporaryResidentVisit
{
    public function create(User $actor, array $payload): TemporaryResidentVisit
    {
        $this->authorize($actor, (int) $payload['village_id']);

        return DB::transaction(function () use ($actor, $payload): TemporaryResidentVisit {
            $payload = $this->resolveReferences($payload);
            $year = (int) date('Y', strtotime($payload['arrived_on']));
            $visit = TemporaryResidentVisit::query()->create([
                ...$payload, 'year' => $year, 'sequence' => $this->nextSequence((int) $payload['village_id'], $year),
                'status' => 'ACTIVE', 'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $this->audit($actor, 'TEMPORARY_RESIDENT_VISIT_CREATED', 'Kunjungan penduduk sementara dicatat.', $visit);

            return $visit;
        });
    }

    public function update(User $actor, TemporaryResidentVisit $visit, array $payload): TemporaryResidentVisit
    {
        $this->authorize($actor, (int) $visit->village_id);
        if ($visit->status !== 'ACTIVE') {
            throw ValidationException::withMessages(['visitForm' => 'Hanya kunjungan aktif yang dapat diperbarui.']);
        }
        if ((int) $payload['village_id'] !== (int) $visit->village_id || (int) date('Y', strtotime($payload['arrived_on'])) !== (int) $visit->year) {
            throw ValidationException::withMessages(['visitForm.arrived_on' => 'Desa dan tahun register tidak dapat diubah setelah nomor urut diberikan.']);
        }
        $before = $visit->toArray();
        $visit->update([...$this->resolveReferences($payload), 'updated_by' => $actor->id]);
        $this->audit($actor, 'TEMPORARY_RESIDENT_VISIT_UPDATED', 'Kunjungan penduduk sementara diperbarui.', $visit, $before);

        return $visit->fresh();
    }

    public function depart(User $actor, TemporaryResidentVisit $visit, string $date): void
    {
        $this->authorize($actor, (int) $visit->village_id);
        if ($visit->status !== 'ACTIVE' || $date < $visit->arrived_on->toDateString()) {
            throw ValidationException::withMessages(['departureDate' => 'Tanggal pergi harus sama atau setelah tanggal datang.']);
        }
        $visit->update(['departed_on' => $date, 'status' => 'DEPARTED', 'updated_by' => $actor->id]);
        $this->audit($actor, 'TEMPORARY_RESIDENT_VISIT_DEPARTED', 'Kepulangan penduduk sementara dicatat.', $visit);
    }

    public function cancel(User $actor, TemporaryResidentVisit $visit, string $reason): void
    {
        $this->authorize($actor, (int) $visit->village_id);
        if ($visit->status !== 'ACTIVE' || blank($reason)) {
            throw ValidationException::withMessages(['cancellationReason' => 'Alasan pembatalan wajib diisi untuk kunjungan aktif.']);
        }
        $visit->update(['status' => 'CANCELLED', 'cancellation_reason' => trim($reason), 'cancelled_by' => $actor->id, 'cancelled_at' => now(), 'updated_by' => $actor->id]);
        $this->audit($actor, 'TEMPORARY_RESIDENT_VISIT_CANCELLED', 'Kunjungan penduduk sementara dibatalkan.', $visit);
    }

    private function resolveReferences(array $payload): array
    {
        $villageId = (int) $payload['village_id'];
        if ($payload['resident_id'] ?? null) {
            $resident = Resident::query()->whereKey($payload['resident_id'])->where('village_id', $villageId)
                ->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->firstOrFail();
            $payload = [...$payload, 'full_name' => $resident->full_name, 'gender' => $resident->gender,
                'identity_type' => 'KTP', 'identity_number' => $resident->nik, 'birth_place' => $resident->birth_place,
                'birth_date' => $resident->birth_date?->toDateString(), 'occupation' => $resident->occupation,
                'citizenship' => $resident->citizenship];
        }
        if (($payload['destination_type'] ?? null) === 'RESIDENT') {
            $visited = Resident::query()->whereKey($payload['visited_resident_id'])->where('village_id', $villageId)
                ->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->firstOrFail();
            $payload['institution_id'] = null;
            $payload['visited_name'] = $visited->full_name;
            $payload['visited_address'] = $visited->current_address;
        } elseif (($payload['destination_type'] ?? null) === 'INSTITUTION') {
            $institution = Institution::query()->where('is_active', true)->findOrFail($payload['institution_id']);
            $payload['visited_resident_id'] = null;
            $payload['visited_name'] = $institution->name;
        } else {
            $payload['visited_resident_id'] = null;
            $payload['institution_id'] = null;
        }

        return $payload;
    }

    private function nextSequence(int $villageId, int $year): int
    {
        $keys = ['village_id' => $villageId, 'book_type' => 'TEMPORARY', 'year' => $year, 'month' => 0];
        DB::table('population_book_sequences')->insertOrIgnore([...$keys, 'current_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $sequence = PopulationBookSequence::query()->where($keys)->lockForUpdate()->firstOrFail();
        $next = (int) $sequence->current_number + 1;
        $sequence->update(['current_number' => $next]);

        return $next;
    }

    private function authorize(User $actor, int $villageId): void
    {
        abort_unless(
            PopulationAdministrationBookData::supportsVillageWideAccess($actor)
            && $actor->hasPermission('administrasi_penduduk.manage')
            && app(PopulationScope::class)->allowsVillage($actor, $villageId),
            403,
        );
    }

    private function audit(User $actor, string $action, string $description, TemporaryResidentVisit $visit, ?array $before = null): void
    {
        app(RecordUserActivity::class)->handle($actor, $action, $description, $visit, $before, $visit->only(['sequence', 'status', 'arrived_on', 'departed_on']), (int) $visit->village_id);
    }
}
