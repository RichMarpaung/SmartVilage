<?php

namespace App\Actions;

use App\Models\FisheryAssistanceApplication;
use App\Models\User;
use App\Support\AssistanceWorkflow;
use App\Support\FisheryScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageFisheryAssistance
{
    public function __construct(private readonly FisheryScope $scope, private readonly AssistanceWorkflow $workflow, private readonly RecordUserActivity $activity) {}

    public function transition(User $actor, FisheryAssistanceApplication $application, string $target, ?string $notes = null, ?float $quantity = null, ?string $date = null, ?float $approved = null): FisheryAssistanceApplication
    {
        $application->loadMissing('program');
        $villageId = (int) $application->program->village_id;
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $permission = match ($target) {
            'VERIFIED','REVISION_REQUIRED' => 'perikanan.verify', 'APPROVED','REJECTED' => 'perikanan.approve', 'DISTRIBUTED' => 'perikanan.distribute', default => null
        };
        abort_unless($permission && $actor->hasPermission($permission), 403);
        if (in_array($target, ['REJECTED', 'REVISION_REQUIRED'], true) && blank($notes)) {
            throw ValidationException::withMessages(['decisionNotes' => 'Alasan wajib diisi.']);
        }
        if ($target === 'DISTRIBUTED') {
            Validator::make(compact('quantity', 'date'), ['quantity' => ['required', 'numeric', 'gt:0'], 'date' => ['required', 'date']])->validate();
        }

        $updated = DB::transaction(function () use ($actor, $application, $target, $notes, $quantity, $date, $approved): FisheryAssistanceApplication {
            $record = FisheryAssistanceApplication::query()->with('program')->lockForUpdate()->findOrFail($application->id);
            $from = $record->status;
            $workflowTarget = $target === 'DISTRIBUTED' ? $this->workflow->distributionStatus($record->distributedQuantity() + (float) $quantity, (float) ($record->approved_quantity ?: $record->requested_quantity)) : $target;
            $this->workflow->ensureAllowed($from, $workflowTarget);
            $values = ['status' => $workflowTarget];
            if ($target === 'VERIFIED') {
                $values += ['verified_by' => $actor->id, 'verified_at' => now()];
            }
            if (in_array($target, ['APPROVED', 'REJECTED'], true)) {
                if ((int) $record->submitted_by === (int) $actor->id) {
                    throw ValidationException::withMessages(['status' => 'Pengaju tidak boleh menyetujui pengajuannya sendiri.']);
                }
                $approvedQuantity = $target === 'APPROVED' ? ($approved ?: (float) $record->requested_quantity) : null;
                if ($approvedQuantity !== null && ($approvedQuantity <= 0 || $approvedQuantity > (float) $record->requested_quantity)) {
                    throw ValidationException::withMessages(['approvedQuantity' => 'Jumlah disetujui tidak valid.']);
                }
                if ($approvedQuantity !== null && $record->program->quota !== null) {
                    $committed = (float) FisheryAssistanceApplication::query()->where('fishery_assistance_program_id', $record->program->id)->whereKeyNot($record->id)->whereIn('status', ['APPROVED', 'PARTIALLY_DISTRIBUTED', 'DISTRIBUTED'])->sum('approved_quantity');
                    if ($committed + $approvedQuantity > (float) $record->program->quota) {
                        throw ValidationException::withMessages(['approvedQuantity' => 'Persetujuan melebihi sisa kuota program.']);
                    }
                }
                $values += ['approved_quantity' => $approvedQuantity, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_notes' => $notes];
            }
            if ($target === 'DISTRIBUTED') {
                $limit = (float) $record->approved_quantity;
                if ($record->distributedQuantity() + (float) $quantity > $limit) {
                    throw ValidationException::withMessages(['distribution' => 'Jumlah penyaluran melebihi jumlah disetujui.']);
                }
                $record->distributions()->create(['distributed_at' => $date, 'quantity' => $quantity, 'notes' => $notes, 'distributed_by' => $actor->id]);
            }
            $record->update($values);
            $record->events()->create(['actor_id' => $actor->id, 'from_status' => $from, 'to_status' => $workflowTarget, 'notes' => $notes, 'occurred_at' => now()]);

            return $record->fresh('program');
        });
        $this->activity->handle($actor, 'FISHERY_ASSISTANCE_'.$target, 'Status bantuan perikanan diperbarui menjadi '.str($updated->status)->headline().'.', $updated, null, $updated->toArray(), $villageId);

        return $updated;
    }
}
