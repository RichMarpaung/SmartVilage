<?php

namespace App\Actions;

use App\Models\PopulationExternalVerification;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordPopulationExternalVerification
{
    public function handle(User $actor, Resident $resident, array $payload): PopulationExternalVerification
    {
        abort_unless($actor->hasPermission('population.verify'), 403);
        validator($payload, [
            'status' => ['required', Rule::in(['MATCHED', 'NOT_MATCHED', 'PENDING'])],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'evidence_path' => ['nullable', 'string', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        if (blank($payload['external_reference'] ?? null) && blank($payload['evidence_path'] ?? null)) {
            throw ValidationException::withMessages(['externalVerificationReference' => 'Nomor referensi atau bukti Dukcapil wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $resident, $payload): PopulationExternalVerification {
            $resident = Resident::withTrashed()->lockForUpdate()->findOrFail($resident->id);
            $verification = $resident->externalVerifications()->create([
                'verification_type' => 'IDENTITY',
                'provider' => 'DUKCAPIL_MANUAL',
                'status' => $payload['status'],
                'external_reference' => filled($payload['external_reference'] ?? null) ? trim($payload['external_reference']) : null,
                'evidence_disk' => filled($payload['evidence_path'] ?? null) ? 'local' : null,
                'evidence_path' => $payload['evidence_path'] ?? null,
                'snapshot' => $resident->only(['nik', 'family_card_number', 'full_name', 'birth_place', 'birth_date', 'gender', 'village_id', 'verification_status', 'source_type']),
                'notes' => filled($payload['notes'] ?? null) ? trim($payload['notes']) : null,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            app(RecordUserActivity::class)->handle(
                $actor,
                'population.external_verification.record',
                'Mencatat hasil verifikasi identitas eksternal secara manual.',
                $resident,
                null,
                ['status' => $verification->status, 'provider' => $verification->provider, 'reference' => $verification->external_reference],
                $resident->village_id,
            );

            return $verification;
        });
    }
}
