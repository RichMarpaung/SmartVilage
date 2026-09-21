<?php

namespace App\Actions;

use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceDistribution;
use App\Models\User;
use App\Support\SocialAssistanceCatalog;
use App\Support\SocialAssistanceScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecordSocialAssistanceDistribution
{
    public function __construct(private readonly SocialAssistanceScope $scope, private readonly RecordUserActivity $activity) {}

    public function record(User $actor, SocialAssistanceApplication $application, array $payload, UploadedFile $evidence): SocialAssistanceDistribution
    {
        abort_unless($actor->hasPermission('bansos.distribute'), 403);
        $data = validator($payload + ['evidence' => $evidence], [
            'scheduled_for' => ['nullable', 'date'], 'distributed_at' => ['required', 'date', 'before_or_equal:today'],
            'value' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'method' => ['required', Rule::in(array_keys(SocialAssistanceCatalog::DISTRIBUTION_METHODS))],
            'location' => ['nullable', 'string', 'max:255'], 'received_by_resident_id' => ['required', 'integer', 'exists:residents,id'],
            'receipt_number' => ['required', 'string', 'max:100'], 'notes' => ['nullable', 'string', 'max:5000'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ])->validate();

        $stored = null;
        try {
            $distribution = DB::transaction(function () use ($actor, $application, $data, $evidence, &$stored): SocialAssistanceDistribution {
                $record = SocialAssistanceApplication::query()->with('program')->lockForUpdate()->findOrFail($application->id);
                abort_unless($this->scope->allowsVillage($actor, (int) $record->program->village_id), 403);
                if (! in_array($record->status, ['APPROVED', 'PARTIALLY_DISTRIBUTED'], true)) {
                    throw ValidationException::withMessages(['status' => 'Bantuan hanya dapat disalurkan kepada penerima yang disetujui.']);
                }
                if (! $record->familyCard->members()->whereKey($data['received_by_resident_id'])->where('life_status', 'ALIVE')->where('verification_status', 'VERIFIED')->exists()) {
                    throw ValidationException::withMessages(['distribution.received_by_resident_id' => 'Penerima bukti serah harus anggota keluarga aktif dan terverifikasi.']);
                }
                $distributed = (float) $record->activeDistributions()->sum('value');
                if ($distributed + (float) $data['value'] > (float) $record->approved_value) {
                    throw ValidationException::withMessages(['distribution.value' => 'Nilai penyaluran melebihi sisa bantuan.']);
                }

                $name = (string) Str::ulid().'.'.$evidence->extension();
                $stored = $evidence->storeAs('social-assistance/'.$record->program->village_id.'/'.$record->uid.'/distributions', $name, 'local');
                $sequence = ((int) $record->distributions()->max('sequence_number')) + 1;
                $created = $record->distributions()->create($data + [
                    'sequence_number' => $sequence, 'evidence_disk' => 'local', 'evidence_path' => $stored,
                    'evidence_original_name' => $evidence->getClientOriginalName(), 'evidence_mime' => $evidence->getMimeType(),
                    'evidence_size' => $evidence->getSize(), 'evidence_checksum' => hash_file('sha256', $evidence->getRealPath()),
                    'distributed_by' => $actor->id,
                ]);
                $total = $distributed + (float) $data['value'];
                $from = $record->status;
                $target = $total >= (float) $record->approved_value ? 'DISTRIBUTED' : 'PARTIALLY_DISTRIBUTED';
                $record->update(['status' => $target, 'updated_by' => $actor->id]);
                $record->events()->create(['actor_id' => $actor->id, 'from_status' => $from, 'to_status' => $target, 'action' => 'DISTRIBUTED', 'metadata' => ['distribution_uid' => $created->uid, 'value' => $data['value']], 'occurred_at' => now()]);

                return $created->fresh(['application.program', 'receiver']);
            });
        } catch (Throwable $exception) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $exception;
        }

        $this->activity->handle($actor, 'SOCIAL_ASSISTANCE_DISTRIBUTED', 'Penyaluran bantuan sosial dicatat.', $distribution, null, ['value' => $distribution->value, 'receipt_number' => $distribution->receipt_number], $distribution->application->program->village_id);

        return $distribution;
    }

    public function void(User $actor, SocialAssistanceDistribution $distribution, string $reason): SocialAssistanceDistribution
    {
        abort_unless($actor->hasPermission('bansos.approve'), 403);
        validator(['reason' => $reason], ['reason' => ['required', 'string', 'max:2000']])->validate();

        $updated = DB::transaction(function () use ($actor, $distribution, $reason): SocialAssistanceDistribution {
            $item = SocialAssistanceDistribution::query()->with('application.program')->lockForUpdate()->findOrFail($distribution->id);
            abort_unless($this->scope->allowsVillage($actor, (int) $item->application->program->village_id), 403);
            if ($item->voided_at) {
                throw ValidationException::withMessages(['status' => 'Penyaluran sudah dibatalkan.']);
            }
            $item->update(['voided_at' => now(), 'voided_by' => $actor->id, 'void_reason' => $reason]);
            $application = SocialAssistanceApplication::query()->lockForUpdate()->find($item->social_assistance_application_id);
            $total = (float) $application->activeDistributions()->sum('value');
            $from = $application->status;
            $target = $total <= 0 ? 'APPROVED' : ($total >= (float) $application->approved_value ? 'DISTRIBUTED' : 'PARTIALLY_DISTRIBUTED');
            $application->update(['status' => $target, 'updated_by' => $actor->id]);
            $application->events()->create(['actor_id' => $actor->id, 'from_status' => $from, 'to_status' => $target, 'action' => 'DISTRIBUTION_VOIDED', 'notes' => $reason, 'metadata' => ['distribution_uid' => $item->uid], 'occurred_at' => now()]);

            return $item->fresh('application.program');
        });
        $this->activity->handle($actor, 'SOCIAL_ASSISTANCE_DISTRIBUTION_VOIDED', 'Penyaluran bantuan sosial dibatalkan tanpa menghapus bukti.', $updated, null, ['reason' => $reason], $updated->application->program->village_id);

        return $updated;
    }
}
