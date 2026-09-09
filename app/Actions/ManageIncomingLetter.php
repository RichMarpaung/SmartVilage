<?php

namespace App\Actions;

use App\Models\DispositionEvent;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterNumberSequence;
use App\Models\User;
use App\Models\Village;
use App\Notifications\IncomingLetterDispositionNotification;
use App\Support\AdministrationScope;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageIncomingLetter
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
        private readonly ManageDigitalArchive $archives,
        private readonly ManageGeneralAdministrationRegister $registers,
    ) {}

    public function create(User $actor, array $payload): IncomingLetter
    {
        abort_unless($actor->hasPermission('surat_masuk.create'), 403);

        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        return DB::transaction(function () use ($actor, $payload, $villageId): IncomingLetter {
            $year = (int) Carbon::parse($payload['received_date'] ?? now())->format('Y');
            DB::table('letter_number_sequences')->insertOrIgnore([
                'village_id' => $villageId,
                'type' => 'INCOMING_LETTER',
                'year' => $year,
                'current_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $sequence = LetterNumberSequence::query()
                ->where('village_id', $villageId)
                ->where('type', 'INCOMING_LETTER')
                ->where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();
            $next = $sequence->current_number + 1;
            $sequence->update(['current_number' => $next]);
            $villageCode = Village::query()->whereKey($villageId)->value('code');

            $letter = IncomingLetter::query()->create([
                ...Arr::only($payload, [
                    'sender_name', 'sender_institution', 'letter_date',
                    'received_date', 'subject', 'summary', 'classification_code',
                    'security_level', 'priority',
                ]),
                'letter_number' => sprintf('SM/%s/%d/%05d', $villageCode, $year, $next),
                'village_id' => $villageId,
                'status' => 'RECEIVED',
                'created_by' => $actor->id,
            ]);

            $this->activity->handle($actor, 'INCOMING_LETTER_CREATED', 'Surat masuk dicatat.', $letter);

            return $letter;
        });
    }

    public function update(User $actor, IncomingLetter $letter, array $payload): IncomingLetter
    {
        abort_unless($actor->hasPermission('surat_masuk.update'), 403);
        $this->ensureAccess($actor, $letter);

        return DB::transaction(function () use ($actor, $letter, $payload): IncomingLetter {
            $letter = IncomingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['RECEIVED'], 'Surat yang sudah diregistrasi tidak dapat diubah sebagai draft.');
            $before = $letter->toArray();
            $letter->update(Arr::only($payload, [
                'sender_name', 'sender_institution', 'letter_date',
                'received_date', 'subject', 'summary', 'classification_code',
                'security_level', 'priority',
            ]));
            $this->activity->handle($actor, 'INCOMING_LETTER_UPDATED', 'Data surat masuk diperbarui.', $letter, $before, $letter->fresh()->toArray());

            return $letter->fresh();
        });
    }

    public function register(User $actor, IncomingLetter $letter): IncomingLetter
    {
        abort_unless($actor->hasPermission('surat_masuk.register'), 403);
        $this->ensureAccess($actor, $letter);

        return DB::transaction(function () use ($actor, $letter): IncomingLetter {
            $letter = IncomingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['RECEIVED'], 'Surat masuk ini sudah diregistrasi.');
            $year = (int) $letter->received_date->format('Y');

            DB::table('letter_number_sequences')->insertOrIgnore([
                'village_id' => $letter->village_id,
                'type' => 'INCOMING_AGENDA',
                'year' => $year,
                'current_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $sequence = LetterNumberSequence::query()
                ->where('village_id', $letter->village_id)
                ->where('type', 'INCOMING_AGENDA')
                ->where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();
            $next = $sequence->current_number + 1;
            $sequence->update(['current_number' => $next]);

            $letter->update([
                'agenda_number' => sprintf('AGD/%d/%05d', $year, $next),
                'agenda_year' => $year,
                'agenda_sequence' => $next,
                'status' => 'REGISTERED',
                'registered_by' => $actor->id,
                'registered_at' => now(),
            ]);
            $this->registers->registerIncoming($letter);
            $this->activity->handle($actor, 'INCOMING_LETTER_REGISTERED', 'Surat masuk diberi nomor agenda.', $letter);

            return $letter->fresh();
        });
    }

    public function createDisposition(User $actor, IncomingLetter $letter, User $recipient, array $payload): LetterDisposition
    {
        abort_unless($actor->hasPermission('disposisi.create'), 403);
        $this->ensureAccess($actor, $letter);
        $this->ensureRecipient($letter, $recipient, $actor);

        return DB::transaction(function () use ($actor, $letter, $recipient, $payload): LetterDisposition {
            $letter = IncomingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['REGISTERED', 'DISPOSITIONED', 'IN_PROGRESS'], 'Surat harus diregistrasi sebelum didisposisikan.');
            $disposition = LetterDisposition::query()->create([
                'incoming_letter_id' => $letter->id,
                'from_user_id' => $actor->id,
                'to_user_id' => $recipient->id,
                'instruction' => trim($payload['instruction']),
                'due_date' => $payload['due_date'] ?? null,
                'priority' => $payload['priority'] ?? 'NORMAL',
                'status' => 'PENDING',
            ]);
            $letter->update(['status' => 'DISPOSITIONED']);
            $this->event($disposition, $actor, 'CREATED', $disposition->instruction);
            $recipient->notify(new IncomingLetterDispositionNotification($letter, $disposition));
            $this->activity->handle($actor, 'DISPOSITION_CREATED', 'Disposisi surat masuk dibuat.', $disposition, villageId: $letter->village_id);

            return $disposition;
        });
    }

    public function markDispositionRead(User $actor, LetterDisposition $disposition): void
    {
        $this->ensureDispositionRecipient($actor, $disposition);

        DB::transaction(function () use ($actor, $disposition): void {
            $disposition = LetterDisposition::query()->lockForUpdate()->findOrFail($disposition->id);
            $this->ensureStatus($disposition, ['PENDING'], 'Disposisi ini sudah dibaca atau diproses.');
            $disposition->update(['status' => 'READ', 'read_at' => now()]);
            $this->event($disposition, $actor, 'READ');
        });
    }

    public function startDisposition(User $actor, LetterDisposition $disposition): void
    {
        abort_unless($actor->hasPermission('disposisi.complete'), 403);
        $this->ensureDispositionRecipient($actor, $disposition);

        DB::transaction(function () use ($actor, $disposition): void {
            $disposition = LetterDisposition::query()->lockForUpdate()->findOrFail($disposition->id);
            $this->ensureStatus($disposition, ['PENDING', 'READ'], 'Disposisi ini tidak dapat mulai diproses.');
            $disposition->update([
                'status' => 'IN_PROGRESS',
                'read_at' => $disposition->read_at ?? now(),
                'started_at' => now(),
            ]);
            $disposition->incomingLetter()->update(['status' => 'IN_PROGRESS']);
            $this->event($disposition, $actor, 'STARTED');
        });
    }

    public function completeDisposition(User $actor, LetterDisposition $disposition, string $note): void
    {
        abort_unless($actor->hasPermission('disposisi.complete'), 403);
        $this->ensureDispositionRecipient($actor, $disposition);

        DB::transaction(function () use ($actor, $disposition, $note): void {
            $disposition = LetterDisposition::query()->lockForUpdate()->findOrFail($disposition->id);
            $this->ensureStatus($disposition, ['PENDING', 'READ', 'IN_PROGRESS'], 'Disposisi ini sudah selesai atau diteruskan.');
            $disposition->update([
                'status' => 'COMPLETED',
                'read_at' => $disposition->read_at ?? now(),
                'started_at' => $disposition->started_at ?? now(),
                'completed_at' => now(),
                'completion_note' => trim($note),
            ]);
            $this->event($disposition, $actor, 'COMPLETED', trim($note));

            $letter = IncomingLetter::query()->lockForUpdate()->findOrFail($disposition->incoming_letter_id);
            $unfinished = $letter->dispositions()->whereNotIn('status', ['COMPLETED', 'FORWARDED'])->exists();
            if (! $unfinished) {
                $letter->update(['status' => 'COMPLETED', 'completed_by' => $actor->id, 'completed_at' => now()]);
            }

            $this->activity->handle($actor, 'DISPOSITION_COMPLETED', 'Disposisi surat masuk diselesaikan.', $disposition, villageId: $letter->village_id);
        });
    }

    public function forwardDisposition(User $actor, LetterDisposition $disposition, User $recipient, array $payload): LetterDisposition
    {
        abort_unless($actor->hasPermission('disposisi.forward'), 403);
        $this->ensureDispositionRecipient($actor, $disposition);
        $letter = $disposition->incomingLetter;
        $this->ensureRecipient($letter, $recipient, $actor);

        return DB::transaction(function () use ($actor, $disposition, $recipient, $payload, $letter): LetterDisposition {
            $disposition = LetterDisposition::query()->lockForUpdate()->findOrFail($disposition->id);
            $this->ensureStatus($disposition, ['PENDING', 'READ', 'IN_PROGRESS'], 'Disposisi ini tidak dapat diteruskan.');
            $disposition->update(['status' => 'FORWARDED', 'read_at' => $disposition->read_at ?? now()]);
            $child = LetterDisposition::query()->create([
                'incoming_letter_id' => $letter->id,
                'parent_id' => $disposition->id,
                'from_user_id' => $actor->id,
                'to_user_id' => $recipient->id,
                'instruction' => trim($payload['instruction']),
                'due_date' => $payload['due_date'] ?? $disposition->due_date,
                'priority' => $payload['priority'] ?? $disposition->priority,
                'status' => 'PENDING',
            ]);
            $this->event($disposition, $actor, 'FORWARDED', $child->instruction, ['child_uid' => $child->uid]);
            $this->event($child, $actor, 'CREATED', $child->instruction);
            $recipient->notify(new IncomingLetterDispositionNotification($letter, $child));
            $this->activity->handle($actor, 'DISPOSITION_FORWARDED', 'Disposisi surat masuk diteruskan.', $child, villageId: $letter->village_id);

            return $child;
        });
    }

    public function archive(User $actor, IncomingLetter $letter, ?int $folderId = null): void
    {
        abort_unless($actor->hasPermission('surat_masuk.archive'), 403);
        $this->ensureAccess($actor, $letter);

        DB::transaction(function () use ($actor, $letter, $folderId): void {
            $letter = IncomingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['COMPLETED'], 'Hanya surat yang selesai yang dapat diarsipkan.');
            $letter->update(['status' => 'ARCHIVED', 'archived_by' => $actor->id, 'archived_at' => now()]);
            $this->archives->archiveIncomingLetter($actor, $letter, $folderId);
            $this->activity->handle($actor, 'INCOMING_LETTER_ARCHIVED', 'Surat masuk diarsipkan.', $letter);
        });
    }

    private function ensureAccess(User $actor, IncomingLetter $letter): void
    {
        abort_unless($this->scope->allowsVillage($actor, $letter->village_id), 403);
    }

    private function ensureRecipient(IncomingLetter $letter, User $recipient, User $actor): void
    {
        abort_if($recipient->id === $actor->id, 422, 'Disposisi harus ditujukan kepada pengguna lain.');
        abort_unless($recipient->is_active && $recipient->scope_type === 'village' && $recipient->scope_id === $letter->village_id, 422);
    }

    private function ensureDispositionRecipient(User $actor, LetterDisposition $disposition): void
    {
        abort_unless($disposition->to_user_id === $actor->id, 403);
        $this->ensureAccess($actor, $disposition->incomingLetter);
    }

    private function ensureStatus(object $model, array $statuses, string $message): void
    {
        if (! in_array($model->status, $statuses, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    private function event(LetterDisposition $disposition, User $actor, string $type, ?string $notes = null, ?array $payload = null): void
    {
        DispositionEvent::query()->create([
            'letter_disposition_id' => $disposition->id,
            'actor_id' => $actor->id,
            'event_type' => $type,
            'notes' => $notes,
            'payload' => $payload,
            'occurred_at' => now(),
        ]);
    }
}
