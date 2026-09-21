<?php

namespace App\Actions;

use App\Models\SocialAssistanceApplication;
use App\Models\User;
use App\Support\SocialAssistanceScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TransitionSocialAssistanceApplication
{
    public function __construct(private readonly SocialAssistanceScope $scope, private readonly RecordUserActivity $activity) {}

    public function handle(User $actor, SocialAssistanceApplication $application, string $action, array $payload = [], ?UploadedFile $document = null): SocialAssistanceApplication
    {
        $permission = in_array($action, ['VERIFY', 'REVISION'], true) ? 'bansos.verify' : 'bansos.approve';
        abort_unless($actor->hasPermission($permission), 403);

        $rules = ['notes' => ['nullable', 'string', 'max:5000']];
        if ($action === 'APPROVE') {
            $rules += [
                'approved_value' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
                'decision_method' => ['required', Rule::in(['MUSDES', 'DECREE', 'OTHER'])],
                'decision_reference' => ['nullable', 'string', 'max:255'],
                'decision_date' => ['required', 'date'],
            ];
        }
        $data = validator($payload, $rules)->validate();
        if (in_array($action, ['REVISION', 'REJECT'], true) && blank($data['notes'] ?? null)) {
            throw ValidationException::withMessages(['review.notes' => 'Alasan wajib diisi.']);
        }
        if ($document) {
            validator(['document' => $document], ['document' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']])->validate();
        }

        $stored = null;
        try {
            $updated = DB::transaction(function () use ($actor, $application, $action, $data, $document, &$stored): SocialAssistanceApplication {
                $record = SocialAssistanceApplication::query()->with(['program', 'familyCard.head', 'resident'])->lockForUpdate()->findOrFail($application->id);
                abort_unless($this->scope->allowsVillage($actor, (int) $record->program->village_id), 403);
                if ($record->submitted_by === $actor->id && in_array($action, ['VERIFY', 'APPROVE'], true)) {
                    throw ValidationException::withMessages(['status' => 'Pengaju tidak boleh memverifikasi atau menyetujui pengajuannya sendiri.']);
                }
                if ($action === 'APPROVE' && $record->verified_by === $actor->id) {
                    throw ValidationException::withMessages(['status' => 'Verifikator tidak boleh menjadi penyetuju pengajuan yang sama.']);
                }

                $allowed = [
                    'REVISION' => ['SUBMITTED'], 'VERIFY' => ['SUBMITTED'],
                    'APPROVE' => ['VERIFIED'], 'REJECT' => ['VERIFIED'],
                ];
                if (! in_array($record->status, $allowed[$action] ?? [], true)) {
                    throw ValidationException::withMessages(['status' => 'Tindakan tidak sesuai tahap pengajuan.']);
                }

                $from = $record->status;
                $target = ['REVISION' => 'REVISION_REQUIRED', 'VERIFY' => 'VERIFIED', 'APPROVE' => 'APPROVED', 'REJECT' => 'REJECTED'][$action];
                $changes = ['status' => $target, 'updated_by' => $actor->id];
                if ($action === 'VERIFY') {
                    $changes += ['verified_by' => $actor->id, 'verified_at' => now(), 'verification_notes' => $data['notes'] ?? null];
                } elseif ($action === 'REVISION') {
                    $changes += ['verification_notes' => $data['notes'], 'verified_by' => $actor->id, 'verified_at' => now()];
                } else {
                    $changes += ['decided_by' => $actor->id, 'decided_at' => now(), 'decision_notes' => $data['notes'] ?? null];
                }

                if ($action === 'APPROVE') {
                    if ((float) $data['approved_value'] > (float) $record->requested_value) {
                        throw ValidationException::withMessages(['review.approved_value' => 'Nilai persetujuan tidak boleh melebihi nilai pengajuan.']);
                    }
                    if ($record->program->requires_musdes && (($data['decision_method'] ?? null) !== 'MUSDES' || blank($data['decision_reference'] ?? null) || ! $document)) {
                        throw ValidationException::withMessages(['review.decision_reference' => 'Program ini mewajibkan Musdes, nomor berita acara, dan dokumen keputusan.']);
                    }
                    if ($record->program->recipient_quota) {
                        $record->program()->lockForUpdate()->first();
                        $approved = $record->program->applications()->whereIn('status', ['APPROVED', 'PARTIALLY_DISTRIBUTED', 'DISTRIBUTED'])->whereKeyNot($record->id)->count();
                        if ($approved >= $record->program->recipient_quota) {
                            throw ValidationException::withMessages(['status' => 'Kuota penerima program sudah penuh.']);
                        }
                    }
                    $changes += [
                        'approved_value' => $data['approved_value'], 'decision_method' => $data['decision_method'],
                        'decision_reference' => $data['decision_reference'] ?? null, 'decision_date' => $data['decision_date'],
                        'identity_snapshot' => [
                            'family_card_number' => $record->familyCard->number,
                            'family_head' => $record->familyCard->head?->full_name,
                            'recipient_nik' => $record->resident?->nik,
                            'recipient_name' => $record->resident?->full_name,
                            'address' => $record->familyCard->address,
                        ],
                    ];
                    if ($document) {
                        $name = (string) Str::ulid().'.'.$document->extension();
                        $stored = $document->storeAs('social-assistance/'.$record->program->village_id.'/'.$record->uid.'/decisions', $name, 'local');
                        $changes += [
                            'decision_document_disk' => 'local', 'decision_document_path' => $stored,
                            'decision_document_original_name' => $document->getClientOriginalName(),
                            'decision_document_mime' => $document->getMimeType(), 'decision_document_size' => $document->getSize(),
                            'decision_document_checksum' => hash_file('sha256', $document->getRealPath()),
                        ];
                    }
                } elseif ($action === 'REJECT') {
                    $changes['active_recipient_key'] = null;
                }

                $record->update($changes);
                $record->events()->create([
                    'actor_id' => $actor->id, 'from_status' => $from, 'to_status' => $target,
                    'action' => $action, 'notes' => $data['notes'] ?? null, 'occurred_at' => now(),
                ]);

                return $record->fresh(['program', 'familyCard.head', 'resident']);
            });
        } catch (Throwable $exception) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $exception;
        }

        $this->activity->handle($actor, 'SOCIAL_ASSISTANCE_'.$action, 'Tahap pengajuan bantuan sosial diperbarui.', $updated, ['status' => $application->status], ['status' => $updated->status], $updated->program->village_id);

        return $updated;
    }
}
