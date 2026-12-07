<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;

class MarkResidentDeceased
{
    public function handle(User $actor, Resident $resident, ?string $sourceReference = null, ?string $description = null): Resident
    {
        $locked = Resident::withTrashed()->lockForUpdate()->findOrFail($resident->id);
        $wasAlive = $locked->life_status !== 'DECEASED';

        $updates = [
            'life_status' => 'DECEASED',
            'source_updated_at' => now(),
        ];

        if ($sourceReference && blank($locked->source_reference)) {
            $updates['source_reference'] = $sourceReference;
        }

        if ($wasAlive || isset($updates['source_reference'])) {
            $locked->update($updates);
        }

        if ($locked->user) {
            if ($locked->user->is_active) {
                $locked->user->update(['is_active' => false]);
            }
            app(RevokeUserSessions::class)->handle($locked->user);
        }

        if ($locked->family_card_number) {
            FamilyCard::reconcileHead($locked->family_card_number);
        }

        if ($wasAlive) {
            app(RecordUserActivity::class)->handle(
                $actor,
                'RESIDENT_MARKED_DECEASED',
                $description ?: "Status penduduk {$locked->full_name} diperbarui menjadi Meninggal Dunia.",
                $locked,
                before: ['life_status' => 'ALIVE'],
                after: ['life_status' => 'DECEASED', 'source_reference' => $sourceReference],
                villageId: $locked->village_id,
            );
        }

        return $locked->fresh();
    }
}
