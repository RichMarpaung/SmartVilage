<?php

namespace App\Actions;

use App\Models\Resident;
use App\Models\ResidentHealthMeasurement;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\PopulationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordResidentHealthMeasurement
{
    public function handle(User $actor, Resident $resident, array $data, string $token, ?string $correctionUid = null): ResidentHealthMeasurement
    {
        abort_unless($actor->hasPermission('population.view') && $actor->hasPermission('kesehatan_penduduk.view')
            && $actor->hasPermission('kesehatan_penduduk.manage'), 403);

        return DB::transaction(function () use ($actor, $resident, $data, $token, $correctionUid): ResidentHealthMeasurement {
            $resident = Resident::withTrashed()->lockForUpdate()->findOrFail($resident->id);
            abort_unless(app(PopulationScope::class)->allowsResident($actor, $resident), 403);
            abort_if($resident->trashed() || $resident->life_status !== 'ALIVE', 422);
            if (! $resident->birth_date) {
                throw ValidationException::withMessages(['healthForm.measured_at' => 'Lengkapi tanggal lahir penduduk sebelum mencatat pengukuran.']);
            }
            $validated = validator(['healthForm' => $data, 'submissionToken' => $token], [
                'submissionToken' => ['required', 'uuid'],
                'healthForm.measured_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$resident->birth_date->format('Y-m-d'), 'before_or_equal:'.LocalTime::now()->toDateString()],
                'healthForm.height_cm' => ['required', 'numeric', 'decimal:0,1', 'between:20,250'],
                'healthForm.weight_kg' => ['required', 'numeric', 'decimal:0,1', 'between:0.5,500'],
                'healthForm.notes' => ['nullable', 'string', 'max:1000'],
                'healthForm.correction_reason' => [$correctionUid ? 'required' : 'nullable', 'string', 'max:1000'],
            ], [
                'healthForm.measured_at.after_or_equal' => 'Tanggal pengukuran tidak boleh sebelum tanggal lahir.',
                'healthForm.measured_at.before_or_equal' => 'Tanggal pengukuran tidak boleh melewati hari ini.',
                'healthForm.correction_reason.required' => 'Alasan koreksi wajib diisi.',
            ])->validate()['healthForm'];
            $validated['height_cm'] = number_format((float) $validated['height_cm'], 1, '.', '');
            $validated['weight_kg'] = number_format((float) $validated['weight_kg'], 1, '.', '');
            $validated['notes'] = trim($validated['notes'] ?? '') ?: null;
            $validated['correction_reason'] = $correctionUid ? (trim($validated['correction_reason'] ?? '') ?: null) : null;
            if ($correctionUid && $validated['correction_reason'] === null) {
                throw ValidationException::withMessages(['healthForm.correction_reason' => 'Alasan koreksi wajib diisi.']);
            }

            $previous = $correctionUid ? $resident->healthMeasurements()->where('uid', $correctionUid)
                ->where('access_village_id', $resident->village_id)->firstOrFail() : null;
            $existing = ResidentHealthMeasurement::where('submission_token', $token)->first();
            if ($existing) {
                $same = (int) $existing->resident_id === (int) $resident->id
                    && (int) $existing->created_by === (int) $actor->id
                    && (int) $existing->supersedes_id === (int) $previous?->id
                    && $existing->measured_at->format('Y-m-d') === $validated['measured_at']
                    && $existing->height_cm === $validated['height_cm'] && $existing->weight_kg === $validated['weight_kg']
                    && $existing->notes === $validated['notes'] && $existing->correction_reason === $validated['correction_reason'];
                if (! $same) {
                    throw ValidationException::withMessages(['healthForm.measured_at' => 'Pengiriman sudah diproses dengan data berbeda. Buka ulang form.']);
                }

                return $existing;
            }
            if ($previous?->replacement()->exists()) {
                throw ValidationException::withMessages(['healthForm.correction_reason' => 'Pengukuran sudah dikoreksi petugas lain. Muat ulang riwayat.']);
            }

            $measurement = $resident->healthMeasurements()->create([
                ...$validated,
                'created_by' => $actor->id,
                'access_village_id' => $resident->village_id,
                'submission_token' => $token,
                'supersedes_id' => $previous?->id,
            ]);
            app(RecordUserActivity::class)->handle($actor,
                $previous ? 'RESIDENT_HEALTH_MEASUREMENT_CORRECTED' : 'RESIDENT_HEALTH_MEASUREMENT_CREATED',
                $previous ? 'Versi koreksi pengukuran kesehatan disimpan.' : 'Pengukuran kesehatan dicatat.',
                $measurement, after: ['measurement_uid' => $measurement->uid, 'supersedes_uid' => $previous?->uid],
                villageId: $resident->village_id);

            return $measurement;
        });
    }
}
