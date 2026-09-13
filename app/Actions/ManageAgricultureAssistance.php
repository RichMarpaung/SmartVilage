<?php

namespace App\Actions;

use App\Models\AgricultureAssistanceApplication;
use App\Models\User;
use App\Support\AgricultureScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageAgricultureAssistance
{
    public function __construct(private readonly AgricultureScope $scope, private readonly RecordUserActivity $activity) {}

    public function transition(User $actor, AgricultureAssistanceApplication $application, string $target, ?string $notes = null, ?float $quantity = null, ?string $date = null): AgricultureAssistanceApplication
    {
        $application->loadMissing('program');
        abort_unless($this->scope->allowsVillage($actor, (int) $application->program->village_id), 403);
        $permission = match ($target) {
            'VERIFIED' => 'pertanian.verify', 'APPROVED', 'REJECTED' => 'pertanian.approve', 'DISTRIBUTED' => 'pertanian.distribute', default => null
        };
        abort_unless($permission && $actor->hasPermission($permission), 403);
        if ($target === 'REJECTED' && blank($notes)) {
            throw ValidationException::withMessages(['decisionNotes' => 'Alasan penolakan wajib diisi.']);
        }
        if ($target === 'DISTRIBUTED') {
            Validator::make(['quantity' => $quantity, 'date' => $date], [
                'quantity' => ['required', 'numeric', 'gt:0'], 'date' => ['required', 'date'],
            ], ['quantity.required' => 'Jumlah penyaluran wajib diisi.', 'quantity.gt' => 'Jumlah penyaluran harus lebih besar dari nol.', 'date.required' => 'Tanggal penyaluran wajib diisi.'])->validate();
        }

        $before = $application->toArray();
        $updated = DB::transaction(function () use ($actor, $application, $target, $notes, $quantity, $date) {
            $record = AgricultureAssistanceApplication::query()->with('program')->lockForUpdate()->findOrFail($application->id);
            $allowed = ['SUBMITTED' => ['VERIFIED'], 'VERIFIED' => ['APPROVED', 'REJECTED'], 'APPROVED' => ['DISTRIBUTED']];
            throw_unless(in_array($target, $allowed[$record->status] ?? [], true), ValidationException::withMessages(['status' => 'Perubahan status bantuan tidak sesuai alur.']));
            $fromStatus = $record->status;
            $resolvedTarget = $target;
            $values = ['status' => $resolvedTarget];
            if ($target === 'VERIFIED') {
                $values += ['verified_by' => $actor->id, 'verified_at' => now()];
            }
            if (in_array($target, ['APPROVED', 'REJECTED'], true)) {
                $values += ['decided_by' => $actor->id, 'decided_at' => now(), 'decision_notes' => $notes];
            }
            if ($target === 'DISTRIBUTED') {
                $remaining = (float) $record->requested_quantity - $record->distributedQuantity();
                if ($quantity > $remaining) {
                    throw ValidationException::withMessages(['distribution' => 'Jumlah penyaluran tidak boleh melebihi sisa yang disetujui.']);
                }
                $record->distributions()->create(['distributed_at' => $date, 'quantity' => $quantity, 'distributed_by' => $actor->id, 'notes' => $notes]);
                $resolvedTarget = $record->distributedQuantity() >= (float) $record->requested_quantity ? 'DISTRIBUTED' : 'APPROVED';
                $values['status'] = $resolvedTarget;
            }
            $record->update($values);
            $record->events()->create(['actor_id' => $actor->id, 'from_status' => $fromStatus, 'to_status' => $resolvedTarget, 'notes' => $notes, 'occurred_at' => now()]);

            return $record->fresh();
        });
        $this->activity->handle($actor, 'AGRICULTURE_ASSISTANCE_'.$target, 'Pencatatan bantuan pertanian diperbarui dengan status '.str($updated->status)->headline().'.', $updated, $before, $updated->toArray(), (int) $updated->program->village_id);

        return $updated;
    }
}
