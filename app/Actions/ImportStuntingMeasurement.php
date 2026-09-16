<?php

namespace App\Actions;

use App\Models\ResidentHealthMeasurement;
use App\Models\StuntingEnrollment;
use App\Models\StuntingRecord;
use App\Models\User;
use App\Support\StuntingScope;
use Illuminate\Support\Facades\DB;

class ImportStuntingMeasurement
{
    public function handle(User $actor, string $enrollmentUid, string $legacyUid, string $method, bool $oedema, string $token): StuntingRecord
    {
        abort_unless($actor->hasPermission('kesehatan_penduduk.view'), 403);

        return DB::transaction(function () use ($actor, $enrollmentUid, $legacyUid, $method, $oedema, $token) {
            $e = app(StuntingScope::class)->apply($actor, StuntingEnrollment::query())->where('uid', $enrollmentUid)->lockForUpdate()->firstOrFail();
            app(StuntingScope::class)->authorize($actor, 'input', $e->village_id, $e->posyandu_id);
            abort_unless($e->subject->resident_id, 422);
            $legacy = ResidentHealthMeasurement::where('resident_id', $e->subject->resident_id)->where('access_village_id', $e->village_id)->whereDoesntHave('replacement')->where('uid', $legacyUid)->firstOrFail();
            $existing = StuntingRecord::where('legacy_measurement_id', $legacy->id)->first();
            if ($existing) {
                abort_unless($existing->enrollment_id === $e->id, 409);

                return $existing;
            }
            $record = app(RecordStuntingService::class)->handle($actor, $e->uid, [
                'kind' => 'MEASUREMENT', 'recorded_at' => $legacy->measured_at->toDateString(),
                'payload' => ['weight_kg' => $legacy->weight_kg, 'height_cm' => $legacy->height_cm, 'method' => $method,
                    'oedema' => $oedema, 'source' => 'LEGACY', 'notes' => $legacy->notes,
                    'repeat_reason' => 'Impor referensi pengukuran umum; asal pelayanan historis tidak diketahui.',
                    'legacy_uid' => $legacy->uid],
            ], $token);
            // One immutable linkage; measurement values remain an assessment snapshot.
            DB::table('stunting_records')->where('id', $record->id)->update(['legacy_measurement_id' => $legacy->id]);
            app(RecordUserActivity::class)->handle($actor, 'STUNTING_LEGACY_IMPORTED', 'Pengukuran lama ditautkan sebagai draf; bukan validasi klinis.', $record, after: ['uid' => $record->uid, 'legacy_uid' => $legacy->uid], villageId: $e->village_id);

            return $record->fresh();
        });
    }
}
