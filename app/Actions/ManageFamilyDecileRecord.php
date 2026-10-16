<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\FamilyDecileRecord;
use App\Models\User;
use App\Support\PopulationScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageFamilyDecileRecord
{
    public function __construct(private readonly PopulationScope $scope, private readonly RecordUserActivity $activity) {}

    public function create(User $actor, FamilyCard $card, array $payload, ?UploadedFile $evidence = null): FamilyDecileRecord
    {
        abort_unless($actor->hasPermission('population.update'), 403);
        abort_unless($this->scope->allowsFamilyCard($actor, $card), 403);

        $data = validator(['decileForm' => $payload], [
            'decileForm.value_type' => ['required', Rule::in(['DECILE', 'OUT_OF_SCOPE'])],
            'decileForm.decile' => ['nullable', 'integer', 'between:1,10'],
            'decileForm.source_type' => ['required', Rule::in(['DTSEN', 'OFFICIAL_DOCUMENT'])],
            'decileForm.source_name' => ['required', 'string', 'max:150'],
            'decileForm.source_period' => ['required', 'string', 'max:64'],
            'decileForm.reference_number' => ['required', 'string', 'max:150'],
            'decileForm.source_date' => ['required', 'date', 'before_or_equal:today'],
            'decileForm.notes' => ['nullable', 'string', 'max:2000'],
        ])->validate()['decileForm'];
        validator(['decileEvidence' => $evidence], ['decileEvidence' => ['required', 'file', 'mimes:pdf', 'max:5120']], [
            'decileEvidence.required' => 'Unggah bukti sumber dalam format PDF sebelum menyimpan catatan.',
            'decileEvidence.file' => 'Bukti sumber harus berupa berkas yang berhasil diunggah.',
            'decileEvidence.mimes' => 'Bukti sumber harus berformat PDF.',
            'decileEvidence.max' => 'Ukuran bukti sumber maksimal 5 MB.',
        ])->validate();

        if (($data['value_type'] === 'DECILE' && empty($data['decile']))
            || ($data['value_type'] === 'OUT_OF_SCOPE' && ($data['decile'] ?? null) !== null && ($data['decile'] ?? '') !== '')) {
            throw ValidationException::withMessages(['decileForm.decile' => 'Pilih desil 1–10 atau tandai di luar cakupan tanpa angka desil.']);
        }

        $path = $evidence->store('family-decile-evidence', 'local');
        try {
            $record = DB::transaction(function () use ($actor, $card, $data, $evidence, $path): FamilyDecileRecord {
                $lockedCard = FamilyCard::query()->lockForUpdate()->findOrFail($card->id);
                abort_unless($this->scope->allowsFamilyCard($actor, $lockedCard), 403);

                return $lockedCard->decileRecords()->create([
                    ...$data,
                    'decile' => $data['value_type'] === 'DECILE' ? (int) $data['decile'] : null,
                    'notes' => $data['notes'] ?? null,
                    'status' => 'PENDING',
                    'recorded_by' => $actor->id,
                    'evidence_path' => $path,
                    'evidence_original_name' => $evidence->getClientOriginalName(),
                    'evidence_mime' => $evidence->getMimeType() ?: 'application/pdf',
                    'evidence_size' => $evidence->getSize(),
                    'evidence_checksum' => hash_file('sha256', $evidence->getRealPath()),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        $this->activity->handle($actor, 'FAMILY_DECILE_RECORDED', 'Catatan desil keluarga diajukan untuk verifikasi.', $record, after: ['value_type' => $record->value_type, 'decile' => $record->decile, 'source_date' => $record->source_date?->toDateString()], villageId: $card->village_id);

        return $record;
    }

    public function review(User $actor, FamilyDecileRecord $record, string $action, ?string $note = null): FamilyDecileRecord
    {
        abort_unless($actor->hasPermission('population.verify'), 403);
        abort_unless(in_array($action, ['VERIFY', 'REJECT', 'VOID'], true), 422);
        abort_unless($this->scope->allowsFamilyCard($actor, $record->familyCard), 403);

        $updated = DB::transaction(function () use ($actor, $record, $action, $note): FamilyDecileRecord {
            $locked = FamilyDecileRecord::query()->with('familyCard')->lockForUpdate()->findOrFail($record->id);
            abort_unless($this->scope->allowsFamilyCard($actor, $locked->familyCard), 403);
            abort_if((int) $locked->recorded_by === (int) $actor->id, 403);
            if (($action === 'VOID' && $locked->status !== 'VERIFIED')
                || ($action !== 'VOID' && $locked->status !== 'PENDING')) {
                throw ValidationException::withMessages(['decileReviewNote' => 'Status catatan tidak sesuai untuk tindakan ini.']);
            }
            if (in_array($action, ['REJECT', 'VOID'], true) && blank($note)) {
                throw ValidationException::withMessages(['decileReviewNote' => 'Alasan wajib diisi.']);
            }

            $locked->update($action === 'VOID'
                ? ['status' => 'VOID', 'voided_by' => $actor->id, 'voided_at' => now(), 'void_reason' => $note]
                : [
                    'status' => $action === 'VERIFY' ? 'VERIFIED' : 'REJECTED',
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                    'review_note' => $note,
                ]);

            return $locked;
        });

        $this->activity->handle($actor, 'FAMILY_DECILE_'.$action, 'Status catatan desil keluarga diperbarui.', $updated, after: ['status' => $updated->status, 'reason' => $note], villageId: $updated->familyCard->village_id);

        return $updated;
    }
}
