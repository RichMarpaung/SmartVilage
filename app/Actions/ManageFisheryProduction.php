<?php

namespace App\Actions;

use App\Models\FisheryCaptureTrip;
use App\Models\User;
use App\Support\FisheryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageFisheryProduction
{
    public function __construct(private readonly FisheryScope $scope, private readonly RecordUserActivity $activity) {}

    public function transition(User $actor, Model $production, string $target, ?string $notes = null): Model
    {
        $villageId = $production instanceof FisheryCaptureTrip ? (int) $production->village_id : (int) $production->cycle()->value('village_id');
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $permission = $target === 'SUBMITTED' ? 'perikanan.submit' : 'perikanan.verify';
        abort_unless($actor->hasPermission($permission), 403);
        if ($target === 'REVISION_REQUIRED' && blank($notes)) {
            throw ValidationException::withMessages(['decisionNotes' => 'Alasan perbaikan wajib diisi.']);
        }

        $updated = DB::transaction(function () use ($actor, $production, $target): Model {
            $record = $production->newQuery()->lockForUpdate()->findOrFail($production->getKey());
            $allowed = ['DRAFT' => ['SUBMITTED'], 'REVISION_REQUIRED' => ['SUBMITTED'], 'SUBMITTED' => ['VERIFIED', 'REVISION_REQUIRED']];
            if (! in_array($target, $allowed[$record->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status produksi tidak sesuai alur.']);
            }
            $recorderId = $record instanceof FisheryCaptureTrip ? $record->created_by : $record->recorded_by;
            if ($target === 'VERIFIED' && (int) $recorderId === (int) $actor->id) {
                throw ValidationException::withMessages(['status' => 'Pencatat tidak boleh memverifikasi datanya sendiri.']);
            }
            $record->update(['status' => $target, 'verified_by' => $target === 'VERIFIED' ? $actor->id : null, 'verified_at' => $target === 'VERIFIED' ? now() : null]);

            return $record->fresh();
        });
        $this->activity->handle($actor, 'FISHERY_PRODUCTION_'.$target, 'Status produksi perikanan diperbarui menjadi '.str($target)->headline().'.', $updated, null, $updated->toArray(), $villageId);

        return $updated;
    }
}
