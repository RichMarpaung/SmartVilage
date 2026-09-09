<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\FamilyCardLocation;
use App\Models\User;
use App\Support\PopulationScope;
use Illuminate\Support\Facades\DB;

class RecordFamilyCardLocation
{
    public function __construct(private readonly PopulationScope $scope, private readonly RecordUserActivity $activity) {}

    public function handle(User $actor, FamilyCard $card, array $data): FamilyCardLocation
    {
        abort_unless($actor->hasPermission('gis_penduduk.manage'), 403);
        abort_unless($this->scope->allowsFamilyCard($actor, $card), 403);

        $location = DB::transaction(function () use ($actor, $card, $data): FamilyCardLocation {
            $lockedCard = FamilyCard::query()->lockForUpdate()->findOrFail($card->id);
            abort_unless($this->scope->allowsFamilyCard($actor, $lockedCard), 403);
            $lockedCard->locations()->where('is_current', true)->update(['is_current' => false]);

            return FamilyCardLocation::query()->create([
                'family_card_id' => $lockedCard->id,
                'village_id' => $lockedCard->village_id,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'accuracy_meters' => $data['accuracy_meters'] ?? null,
                'source' => 'MANUAL',
                'privacy_consent_reference' => $data['privacy_consent_reference'],
                'notes' => $data['notes'] ?? null,
                'is_current' => true,
                'recorded_by' => $actor->id,
                'recorded_at' => now(),
            ]);
        });

        $this->activity->handle($actor, 'FAMILY_CARD_LOCATION_RECORDED', 'Koordinat alamat KK dicatat secara manual.', $card, after: ['location_uid' => $location->uid, 'source' => 'MANUAL', 'consent_reference' => $location->privacy_consent_reference], villageId: $card->village_id);

        return $location;
    }
}
