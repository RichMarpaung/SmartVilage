<?php

namespace App\Actions;

use App\Models\LetterDistribution;
use App\Models\LetterNumberSequence;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Notifications\OutgoingLetterWorkflowNotification;
use App\Support\AdministrationScope;
use App\Support\LetterWorkflow;
use App\Support\OutgoingLetterAccess;
use App\Support\SktmLetterData;
use App\Support\VillageLetterPresentation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageOutgoingLetter
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
        private readonly ManageDigitalArchive $archives,
        private readonly ManageGeneralAdministrationRegister $registers,
    ) {}

    public function create(User $actor, array $payload): OutgoingLetter
    {
        abort_unless(OutgoingLetterAccess::allows($actor, $payload['letter_type'] ?? 'GENERAL', 'create'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        validator($payload, ['letter_type' => 'sometimes|in:GENERAL,SKTM'])->validate();
        if (($payload['letter_type'] ?? 'GENERAL') === 'SKTM') {
            $payload = [...$payload, ...app(SktmLetterData::class)->prepare($villageId, $payload)];
        }
        $steps = app(LetterWorkflow::class)->definition($villageId, ($payload['letter_type'] ?? 'GENERAL') === 'SKTM' ? 'sktm' : 'outgoing');
        $payload['signer_id'] = end($steps)['user_id'];
        $signer = User::query()->whereKey($payload['signer_id'] ?? 0)
            ->where('scope_type', 'village')->where('scope_id', $villageId)
            ->where('is_active', true)->firstOrFail();

        return DB::transaction(function () use ($actor, $payload, $villageId, $signer): OutgoingLetter {
            $letter = OutgoingLetter::query()->create([
                ...Arr::only($payload, [
                    'letter_type', 'resident_id', 'sktm_details', 'recipient_name', 'recipient_institution', 'recipient_address',
                    'subject', 'body', 'classification_code', 'security_level', 'priority',
                ]),
                'village_id' => $villageId,
                'signer_id' => $signer->id,
                'status' => 'DRAFT',
                'created_by' => $actor->id,
            ]);
            $this->activity->handle($actor, 'OUTGOING_LETTER_CREATED', 'Draft surat keluar dibuat.', $letter);

            return $letter;
        });
    }

    public function update(User $actor, OutgoingLetter $letter, array $payload): OutgoingLetter
    {
        abort_unless(OutgoingLetterAccess::allows($actor, $letter->letter_type, 'update'), 403);
        $this->ensureAccess($actor, $letter);

        return DB::transaction(function () use ($actor, $letter, $payload): OutgoingLetter {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['DRAFT', 'REVISION_REQUIRED'], 'Surat yang sedang diproses tidak dapat diedit.');
            if ($letter->letter_type === 'SKTM') {
                $payload = [...$payload, ...app(SktmLetterData::class)->prepare($letter->village_id, $payload)];
            }
            $before = $letter->toArray();
            $letter->update(Arr::only($payload, [
                ...($letter->letter_type === 'SKTM' ? ['resident_id', 'sktm_details'] : []),
                'recipient_name', 'recipient_institution', 'recipient_address',
                'subject', 'body', 'classification_code', 'security_level', 'priority',
            ]));
            $this->activity->handle($actor, 'OUTGOING_LETTER_UPDATED', 'Draft surat keluar diperbarui.', $letter, $before, $letter->fresh()->toArray());

            return $letter->fresh();
        });
    }

    public function submit(User $actor, OutgoingLetter $letter): void
    {
        abort_unless(OutgoingLetterAccess::allows($actor, $letter->letter_type, 'update'), 403);
        $this->ensureAccess($actor, $letter);

        DB::transaction(function () use ($actor, $letter): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['DRAFT', 'REVISION_REQUIRED'], 'Draft surat ini sudah diajukan.');
            app(LetterWorkflow::class)->start($letter, $actor, $letter->status === 'REVISION_REQUIRED');
            $letter->update([
                'status' => 'IN_PRECHECK',
                'revision_requested_by' => null,
                'revision_requested_at' => null,
                'revision_note' => null,
            ]);
            $this->notifyCurrent($letter);
            $this->activity->handle($actor, 'OUTGOING_LETTER_SUBMITTED', 'Draft surat keluar diajukan untuk pemeriksaan awal.', $letter);
        });
    }

    public function precheck(User $actor, OutgoingLetter $letter, bool $accepted, ?string $note = null): void
    {
        abort_unless(app(LetterWorkflow::class)->canAct($actor, $letter, 'verify'), 403);
        $this->ensureAccess($actor, $letter);

        DB::transaction(function () use ($actor, $letter, $accepted, $note): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['IN_PRECHECK'], 'Surat ini tidak menunggu pemeriksaan awal.');
            if (! $accepted) {
                $this->requireRevisionNote($note);
                app(LetterWorkflow::class)->returnForCorrection($actor, $letter, $note);
                $this->requestRevision($letter, $actor, $note);
                $this->notifyCreator($letter, 'REVISION_REQUIRED', 'Pemeriksa meminta perbaikan draft surat keluar.');
            } else {
                $run = app(LetterWorkflow::class)->advance($actor, $letter, 'verify');
                $letter->update(['status' => $run->state === 'SIGNING' ? 'PENDING_APPROVAL' : 'IN_REVIEW', 'prechecked_by' => $actor->id, 'prechecked_at' => now()]);
                $this->notifyCurrent($letter);
            }
            $this->activity->handle($actor, $accepted ? 'OUTGOING_LETTER_PRECHECKED' : 'OUTGOING_LETTER_REVISION_REQUESTED', $accepted ? 'Pemeriksaan awal surat keluar selesai.' : 'Perbaikan surat keluar diminta.', $letter);
        });
    }

    public function review(User $actor, OutgoingLetter $letter, bool $accepted, ?string $note = null): void
    {
        abort_unless(app(LetterWorkflow::class)->canAct($actor, $letter, 'verify'), 403);
        $this->ensureAccess($actor, $letter);

        DB::transaction(function () use ($actor, $letter, $accepted, $note): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['IN_REVIEW'], 'Surat ini tidak menunggu verifikasi lanjutan.');
            if (! $accepted) {
                $this->requireRevisionNote($note);
                app(LetterWorkflow::class)->returnForCorrection($actor, $letter, $note);
                $this->requestRevision($letter, $actor, $note);
                $this->notifyCreator($letter, 'REVISION_REQUIRED', 'Pemeriksa meminta perbaikan draft surat keluar.');
            } else {
                $run = app(LetterWorkflow::class)->advance($actor, $letter, 'verify');
                $letter->update(['status' => $run->state === 'SIGNING' ? 'PENDING_APPROVAL' : 'IN_REVIEW', 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
                $this->notifyCurrent($letter);
            }
            $this->activity->handle($actor, $accepted ? 'OUTGOING_LETTER_REVIEWED' : 'OUTGOING_LETTER_REVISION_REQUESTED', $accepted ? 'Review surat keluar selesai.' : 'Perbaikan surat keluar diminta.', $letter);
        });
    }

    public function approve(User $actor, OutgoingLetter $letter): void
    {
        abort_unless(app(LetterWorkflow::class)->canAct($actor, $letter, 'sign'), 403);
        $this->ensureAccess($actor, $letter);
        abort_unless($letter->signer_id === $actor->id && $letter->created_by !== $actor->id, 403);

        DB::transaction(function () use ($actor, $letter): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['PENDING_APPROVAL'], 'Surat ini tidak menunggu persetujuan.');
            app(LetterWorkflow::class)->advance($actor, $letter, 'sign');
            $letter->update(['status' => 'SIGNED', 'approved_by' => $actor->id, 'approved_at' => now(), 'signed_by' => $actor->id, 'signed_at' => now()]);
            app(VillageLetterPresentation::class)->for($letter->fresh());
            $this->notifyRole($letter, 'kaur_tata_usaha', 'NUMBERING_REQUESTED', 'Surat sudah ditandatangani dan menunggu penomoran.');
            $this->activity->handle($actor, 'OUTGOING_LETTER_APPROVED', 'Surat keluar disetujui dan ditandatangani. Menunggu penomoran.', $letter);
        });
    }

    public function returnBySigner(User $actor, OutgoingLetter $letter, string $note): void
    {
        $this->ensureAccess($actor, $letter);
        DB::transaction(function () use ($actor, $letter, $note) {
            $letter = OutgoingLetter::whereKey($letter->id)->lockForUpdate()->firstOrFail();
            $this->ensureStatus($letter, ['PENDING_APPROVAL'], 'Surat tidak menunggu tanda tangan.');
            abort_unless(app(LetterWorkflow::class)->canAct($actor, $letter, 'sign'), 403);
            app(LetterWorkflow::class)->returnForCorrection($actor, $letter, $note);
            $this->requestRevision($letter, $actor, $note);
            $this->notifyCreator($letter, 'REVISION_REQUIRED', 'Penandatangan meminta perbaikan surat.');
            $this->activity->handle($actor, 'OUTGOING_LETTER_REVISION_REQUESTED', 'Penandatangan meminta perbaikan surat.', $letter);
        });
    }

    public function sign(User $actor, OutgoingLetter $letter): void
    {
        if ($letter->fresh()->status === 'SIGNED' && (int) $letter->fresh()->signed_by === $actor->id) {
            return;
        }
        abort_unless($actor->hasPermission('surat_keluar.sign'), 403);
        $this->ensureAccess($actor, $letter);
        abort_unless($letter->signer_id === $actor->id, 403);

        DB::transaction(function () use ($actor, $letter): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['APPROVED'], 'Surat harus disetujui sebelum ditandatangani.');
            $letter->update(['status' => 'SIGNED', 'signed_by' => $actor->id, 'signed_at' => now()]);
            app(VillageLetterPresentation::class)->for($letter->fresh());
            $this->notifyRole($letter, 'kaur_tata_usaha', 'NUMBERING_REQUESTED', 'Surat keluar telah ditandatangani dan menunggu penomoran.');
            $this->activity->handle($actor, 'OUTGOING_LETTER_SIGNED', 'Surat keluar ditandatangani secara manual/lokal.', $letter);
        });
    }

    public function number(User $actor, OutgoingLetter $letter): OutgoingLetter
    {
        abort_unless($actor->hasPermission('surat_keluar.number'), 403);
        $this->ensureAccess($actor, $letter);

        return DB::transaction(function () use ($actor, $letter): OutgoingLetter {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['SIGNED'], 'Surat harus ditandatangani sebelum diberi nomor.');
            $year = (int) now()->format('Y');
            DB::table('letter_number_sequences')->insertOrIgnore([
                'village_id' => $letter->village_id, 'type' => 'OUTGOING_LETTER', 'year' => $year,
                'current_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $sequence = LetterNumberSequence::query()->where('village_id', $letter->village_id)
                ->where('type', 'OUTGOING_LETTER')->where('year', $year)->lockForUpdate()->firstOrFail();
            $next = $sequence->current_number + 1;
            $sequence->update(['current_number' => $next]);
            $letter->update([
                'letter_number' => sprintf('%03d/%s/%s/%d', $next, $letter->classification_code ?: 'ADM', $letter->village->code, $year),
                'number_year' => $year,
                'number_sequence' => $next,
                'letter_date' => now()->toDateString(),
                'status' => 'NUMBERED',
                'numbered_by' => $actor->id,
                'numbered_at' => now(),
            ]);
            if ($run = app(LetterWorkflow::class)->run($letter)) {
                $history = $run->history;
                $history[] = ['event' => 'Diterbitkan / bernomor', 'actor' => $actor->name, 'at' => now()->toIso8601String()];
                $run->update(['state' => 'ISSUED', 'issued_at' => now(), 'history' => $history]);
            }
            $this->activity->handle($actor, 'OUTGOING_LETTER_NUMBERED', 'Nomor surat keluar diterbitkan.', $letter);

            return $letter->fresh();
        });
    }

    public function distribute(User $actor, OutgoingLetter $letter, array $payload): LetterDistribution
    {
        abort_unless($actor->hasPermission('surat_keluar.distribute'), 403);
        $this->ensureAccess($actor, $letter);

        return DB::transaction(function () use ($actor, $letter, $payload): LetterDistribution {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['NUMBERED', 'DISTRIBUTED'], 'Surat harus bernomor sebelum didistribusikan.');
            $distribution = LetterDistribution::query()->create([
                'outgoing_letter_id' => $letter->id,
                'channel' => $payload['channel'],
                'destination' => $payload['destination'],
                'notes' => $payload['notes'] ?? null,
                'proof_disk' => $payload['proof_disk'] ?? null,
                'proof_path' => $payload['proof_path'] ?? null,
                'distributed_by' => $actor->id,
                'distributed_at' => now(),
            ]);
            $this->registers->registerDistribution($letter, $distribution);
            $letter->update(['status' => 'DISTRIBUTED']);
            $this->activity->handle($actor, 'OUTGOING_LETTER_DISTRIBUTED', 'Distribusi surat keluar dicatat.', $letter, after: $distribution->toArray());

            return $distribution;
        });
    }

    public function archive(User $actor, OutgoingLetter $letter, ?int $folderId = null): void
    {
        abort_unless($actor->hasPermission('surat_keluar.archive'), 403);
        $this->ensureAccess($actor, $letter);

        DB::transaction(function () use ($actor, $letter, $folderId): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['DISTRIBUTED'], 'Surat harus didistribusikan sebelum diarsipkan.');
            $letter->update(['status' => 'ARCHIVED', 'archived_by' => $actor->id, 'archived_at' => now()]);
            $this->archives->archiveOutgoingLetter($actor, $letter, $folderId);
            $this->activity->handle($actor, 'OUTGOING_LETTER_ARCHIVED', 'Surat keluar diarsipkan.', $letter);
        });
    }

    private function ensureAccess(User $actor, OutgoingLetter $letter): void
    {
        abort_unless($this->scope->allowsVillage($actor, $letter->village_id), 403);
    }

    private function ensureStatus(OutgoingLetter $letter, array $statuses, string $message): void
    {
        if (! in_array($letter->status, $statuses, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    private function requestRevision(OutgoingLetter $letter, User $actor, ?string $note): void
    {
        $letter->update([
            'status' => 'REVISION_REQUIRED',
            'revision_requested_by' => $actor->id,
            'revision_requested_at' => now(),
            'revision_note' => trim((string) $note),
        ]);
    }

    private function requireRevisionNote(?string $note): void
    {
        if (blank($note)) {
            throw ValidationException::withMessages(['revision_note' => 'Catatan perbaikan wajib diisi.']);
        }
    }

    private function notifyCurrent(OutgoingLetter $letter): void
    {
        $run = app(LetterWorkflow::class)->run($letter);
        $step = $run->steps[$run->current_step] ?? null;
        if ($step) {
            User::find($step['user_id'])?->notify(new OutgoingLetterWorkflowNotification($letter, 'TASK_REQUESTED', app(LetterWorkflow::class)->description($letter)));
        }
    }

    private function notifyRole(OutgoingLetter $letter, string $roleCode, string $event, string $message): void
    {
        User::query()->where('scope_type', 'village')->where('scope_id', $letter->village_id)
            ->where('is_active', true)->whereHas('roles', fn ($query) => $query->where('code', $roleCode))
            ->each(fn (User $user) => $user->notify(new OutgoingLetterWorkflowNotification($letter, $event, $message)));
    }

    private function notifyCreator(OutgoingLetter $letter, string $event, string $message): void
    {
        $letter->creator?->notify(new OutgoingLetterWorkflowNotification($letter, $event, $message));
    }
}
