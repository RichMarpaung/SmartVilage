<?php

namespace App\Actions;

use App\Models\StuntingEnrollment;
use App\Models\StuntingHistoryTransfer;
use App\Models\StuntingRecord;
use App\Models\User;
use App\Support\StuntingScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ManageStuntingTransfer
{
    public function visible(User $actor): Builder
    {
        abort_unless($actor->hasPermission('stunting.transfer'), 403);
        $ids = app(StuntingScope::class)->apply($actor, StuntingEnrollment::query())->select('id');

        return StuntingHistoryTransfer::where(fn ($q) => $q->whereIn('source_enrollment_id', $ids)->orWhereIn('destination_enrollment_id', $ids));
    }

    public function request(User $actor, array $data): StuntingHistoryTransfer
    {
        $d = validator($data, ['enrollment_id' => 'required|integer', 'source_enrollment_id' => 'required|integer|different:enrollment_id', 'consent_reference' => 'required|string|max:2000'])->validate();

        return DB::transaction(function () use ($actor, $d) {
            $scope = app(StuntingScope::class);
            $destination = $scope->apply($actor, StuntingEnrollment::query())->lockForUpdate()->findOrFail($d['enrollment_id']);
            $scope->authorize($actor, 'transfer', $destination->village_id, $destination->posyandu_id);
            $source = StuntingEnrollment::where('subject_id', $destination->subject_id)->findOrFail($d['source_enrollment_id']);
            abort_unless($source->ends_at && $source->ends_at->lt($destination->starts_at), 422, 'Tutup kepesertaan lama sebelum meminta transfer riwayat.');
            $transfer = StuntingHistoryTransfer::firstOrCreate(['source_enrollment_id' => $source->id, 'destination_enrollment_id' => $destination->id],
                ['village_id' => $source->village_id, 'consent_reference' => $d['consent_reference'], 'created_by' => $actor->id]);
            if ($transfer->wasRecentlyCreated) {
                $this->audit($actor, 'REQUESTED', $transfer, $destination->village_id);
            }

            return $transfer;
        });
    }

    public function decide(User $actor, string $uid, string $decision, string $reason): void
    {
        validator(['reason' => $reason, 'decision' => $decision], ['reason' => 'required|string|max:2000', 'decision' => 'required|in:APPROVED,REJECTED,REVOKED'])->validate();
        DB::transaction(function () use ($actor, $uid, $decision, $reason) {
            $t = $this->visible($actor)->where('uid', $uid)->lockForUpdate()->firstOrFail();
            $scope = app(StuntingScope::class);
            if ($decision !== 'REVOKED') {
                $scope->authorize($actor, 'transfer', $t->source->village_id, $t->source->posyandu_id);
                abort_unless($t->status === 'REQUESTED' && $t->created_by !== $actor->id, 422);
            } else {
                abort_unless($t->status === 'APPROVED', 422);
            }
            $t->update(['status' => $decision, 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $reason]);
            $this->audit($actor, $decision, $t, $t->village_id);
        });
    }

    public function sharedRecords(User $actor, StuntingEnrollment $destination): Builder
    {
        abort_unless(app(StuntingScope::class)->apply($actor, StuntingEnrollment::query())->whereKey($destination->id)->exists(), 403);
        $sources = StuntingHistoryTransfer::where('destination_enrollment_id', $destination->id)->where('status', 'APPROVED')->select('source_enrollment_id');

        return StuntingRecord::whereIn('enrollment_id', $sources)->where('status', 'VALIDATED')->whereDoesntHave('replacement')->orderBy('recorded_at');
    }

    private function audit(User $actor, string $action, StuntingHistoryTransfer $t, int $village): void
    {
        app(RecordUserActivity::class)->handle($actor, 'STUNTING_TRANSFER_'.$action, 'Permohonan akses riwayat lintas kepesertaan diperbarui.', $t, after: ['uid' => $t->uid, 'status' => $t->status], villageId: $village);
    }
}
