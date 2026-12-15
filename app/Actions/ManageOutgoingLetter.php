<?php

namespace App\Actions;

use App\Models\LetterDistribution;
use App\Models\OutgoingLetter;
use App\Models\Resident;
use App\Models\User;
use App\Notifications\OutgoingLetterWorkflowNotification;
use App\Support\AdministrationScope;
use App\Support\LetterWorkflow;
use App\Support\OutgoingLetterAccess;
use App\Support\PopulationLetterData;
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
        $validTypes = array_unique(array_merge(['GENERAL', 'SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], \App\Support\PublicServiceCatalog::codes()));
        validator($payload, ['letter_type' => ['sometimes', 'string', \Illuminate\Validation\Rule::in($validTypes)]])->validate();
        $letterType = $payload['letter_type'] ?? 'GENERAL';
        if ($letterType === 'SKTM') {
            $payload = [...$payload, ...app(SktmLetterData::class)->prepare($villageId, $payload)];
        } elseif (in_array($letterType, \App\Support\PublicServiceCatalog::codes(), true) || in_array($letterType, ['DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], true)) {
            $payload = [...$payload, ...app(PopulationLetterData::class)->prepare($villageId, $payload)];
        }
        $workflowType = match ($letterType) {
            'SKTM' => 'sktm',
            'DOMICILE' => 'domicile',
            'KTP_REQUEST' => 'ktp_request',
            'KK_REQUEST' => 'kk_request',
            'BUSINESS' => 'business',
            'HEIR' => 'heir',
            'MARRIAGE_INTRO' => 'marriage_intro',
            default => 'outgoing',
        };
        $steps = app(LetterWorkflow::class)->definition($villageId, $workflowType);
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
            $isPopulation = in_array($letter->letter_type, \App\Support\PublicServiceCatalog::codes(), true)
                || in_array($letter->letter_type, ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], true);
            if ($letter->letter_type === 'SKTM') {
                $payload = [...$payload, ...app(SktmLetterData::class)->prepare($letter->village_id, $payload)];
            } elseif ($isPopulation) {
                $payload = [...$payload, ...app(PopulationLetterData::class)->prepare($letter->village_id, [...$payload, 'letter_type' => $letter->letter_type])];
            }
            $before = $letter->toArray();
            $letter->update(Arr::only($payload, [
                ...($isPopulation ? ['resident_id', 'sktm_details'] : []),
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
        abort_unless($actor->hasActiveRole('super_admin') || ($letter->signer_id === $actor->id && $letter->created_by !== $actor->id), 403);

        DB::transaction(function () use ($actor, $letter): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['PENDING_APPROVAL'], 'Surat ini tidak menunggu persetujuan.');
            app(LetterWorkflow::class)->advance($actor, $letter, 'sign');
            $letter->update(['status' => 'SIGNED', 'approved_by' => $actor->id, 'approved_at' => now(), 'signed_by' => $actor->id, 'signed_at' => now()]);
            app(VillageLetterPresentation::class)->for($letter->fresh());
            $this->activity->handle($actor, 'OUTGOING_LETTER_APPROVED', 'Surat keluar disetujui dan ditandatangani.', $letter);
            $this->finishSigning($actor, $letter);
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
        abort_unless($actor->hasPermission('surat_keluar.sign'), 403);
        $this->ensureAccess($actor, $letter);
        abort_unless($actor->hasActiveRole('super_admin') || $letter->signer_id === $actor->id, 403);

        DB::transaction(function () use ($actor, $letter): void {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            if (in_array($letter->status, ['SIGNED', 'NUMBERED', 'DISTRIBUTED', 'ARCHIVED'], true) && (int) $letter->signed_by === $actor->id) {
                return;
            }
            $this->ensureStatus($letter, ['APPROVED'], 'Surat harus disetujui sebelum ditandatangani.');
            $letter->update(['status' => 'SIGNED', 'signed_by' => $actor->id, 'signed_at' => now()]);
            app(VillageLetterPresentation::class)->for($letter->fresh());
            $this->activity->handle($actor, 'OUTGOING_LETTER_SIGNED', 'Surat keluar ditandatangani secara manual/lokal.', $letter);
            $this->finishSigning($actor, $letter);
        });
    }

    public function number(User $actor, OutgoingLetter $letter): OutgoingLetter
    {
        abort_unless($actor->hasPermission('surat_keluar.number'), 403);
        $this->ensureAccess($actor, $letter);

        return DB::transaction(function () use ($actor, $letter): OutgoingLetter {
            $letter = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $this->ensureStatus($letter, ['SIGNED'], 'Surat harus ditandatangani sebelum diberi nomor.');

            return $this->issueNumber($actor, $letter);
        });
    }

    private function finishSigning(User $actor, OutgoingLetter $letter): void
    {
        if (in_array($letter->letter_type, \App\Support\PublicServiceCatalog::codes(), true) || in_array($letter->letter_type, ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], true)) {
            $issued = $this->issueNumber($actor, $letter);
            if ($issued->letter_type === 'DEATH_CERT' && $issued->resident_id) {
                $resident = Resident::query()->find($issued->resident_id);
                if ($resident) {
                    app(MarkResidentDeceased::class)->handle(
                        $actor,
                        $resident,
                        $issued->letter_number ?: $issued->uid,
                        'Status penduduk otomatis diperbarui menjadi Meninggal Dunia setelah Surat Keterangan Kematian disetujui & ditandatangani.',
                    );
                }
            }
            $this->notifyCreator($letter, 'ISSUED', 'Surat pelayanan publik telah ditandatangani dan bernomor. Surat siap dicetak.');
        } else {
            $this->notifyRole($letter, 'kaur_tata_usaha', 'NUMBERING_REQUESTED', 'Surat sudah ditandatangani dan menunggu penomoran.');
        }
    }

    // Called only after authorization, inside a transaction with the letter locked.
    private function issueNumber(User $actor, OutgoingLetter $letter): OutgoingLetter
    {
        app(IssueLetterNumber::class)->handle($actor, $letter);
        $letter->refresh();
        if ($run = app(LetterWorkflow::class)->run($letter)) {
            $history = $run->history;
            $history[] = ['event' => 'Diterbitkan / bernomor', 'actor' => $actor->name, 'at' => now()->toIso8601String()];
            $run->update(['state' => 'ISSUED', 'issued_at' => now(), 'history' => $history]);
        }
        $this->activity->handle($actor, 'OUTGOING_LETTER_NUMBERED', 'Nomor surat keluar diterbitkan.', $letter);

        return $letter->fresh();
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
