<?php

namespace App\Actions;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\PopulationBookSequence;
use App\Models\PopulationRegisterEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPopulationRegisterEvent
{
    public function handle(User $actor, Model $source, bool $backfilled = false): PopulationRegisterEvent
    {
        if (! $source instanceof BirthRegistration && ! $source instanceof DeathRegistration && ! $source instanceof MovementRegistration) {
            throw new \InvalidArgumentException('Sumber register penduduk tidak didukung.');
        }
        if ($source->status !== 'APPROVED') {
            throw ValidationException::withMessages(['register' => 'Hanya peristiwa yang disetujui yang dapat masuk register.']);
        }

        return DB::transaction(function () use ($actor, $source, $backfilled): PopulationRegisterEvent {
            $existing = PopulationRegisterEvent::query()
                ->where('source_type', $source->getMorphClass())->where('source_id', $source->getKey())
                ->first();
            if ($existing) {
                return $existing;
            }

            $payload = $this->payload($source);
            $date = Carbon::parse($payload['event_date']);
            $sequence = $payload['event_type'] === 'BIRTH'
                ? null
                : $this->nextSequence((int) $payload['village_id'], $date);

            $event = PopulationRegisterEvent::query()->create([
                ...$payload,
                'source_type' => $source->getMorphClass(),
                'source_id' => $source->getKey(),
                'year' => (int) $date->format('Y'),
                'month' => (int) $date->format('n'),
                'mutation_sequence' => $sequence,
                'is_backfilled' => $backfilled,
                'registered_by' => $actor->id,
                'registered_at' => $source->approved_at ?? $source->reviewed_at ?? now(),
            ]);

            app(RecordUserActivity::class)->handle(
                $actor,
                'POPULATION_REGISTER_EVENT_RECORDED',
                'Peristiwa kependudukan dicatat ke Buku Administrasi Penduduk.',
                $event,
                after: ['event_type' => $event->event_type, 'event_date' => $event->event_date?->toDateString(), 'source_uid' => $source->uid],
                villageId: (int) $event->village_id,
            );

            return $event;
        });
    }

    private function payload(Model $source): array
    {
        if ($source instanceof BirthRegistration) {
            $source->loadMissing(['familyCard', 'child']);
            $card = $source->familyCard;

            return [
                'village_id' => $card->village_id, 'hamlet_id' => $card->hamlet_id,
                'neighborhood_unit_id' => $card->neighborhood_unit_id,
                'resident_id' => $source->child_resident_id, 'family_card_id' => $source->family_card_id,
                'event_type' => 'BIRTH', 'event_date' => $source->birth_date,
                'nik' => $source->child_nik, 'family_card_number' => $card->number,
                'full_name' => $source->child_name, 'nickname' => null, 'gender' => $source->gender,
                'citizenship' => $source->citizenship ?: 'INDONESIAN_CITIZEN',
                'family_relationship' => 'CHILD', 'birth_place' => $source->birth_place,
                'birth_date' => $source->birth_date, 'origin_address' => null,
                'destination_address' => $card->address, 'death_place' => null, 'notes' => null,
            ];
        }

        if ($source instanceof DeathRegistration) {
            $source->loadMissing(['resident', 'familyCard']);
            $resident = $source->resident;

            return [
                'village_id' => $resident->village_id, 'hamlet_id' => $resident->hamlet_id,
                'neighborhood_unit_id' => $resident->neighborhood_unit_id,
                'resident_id' => $resident->id, 'family_card_id' => $source->family_card_id ?: $resident->family_card_id,
                'event_type' => 'DEATH', 'event_date' => $source->death_date,
                'nik' => $resident->nik, 'family_card_number' => $resident->family_card_number,
                'full_name' => $resident->full_name, 'nickname' => $resident->nickname,
                'gender' => $resident->gender, 'citizenship' => $resident->citizenship,
                'family_relationship' => $resident->family_relationship, 'birth_place' => $resident->birth_place,
                'birth_date' => $resident->birth_date, 'origin_address' => $resident->current_address,
                'destination_address' => null, 'death_place' => $source->death_place,
                'notes' => $source->death_cause,
            ];
        }

        $source->loadMissing('resident');
        $resident = $source->resident;
        $villageId = $source->movement_type === 'ARRIVAL' ? $source->destination_village_id : $source->origin_village_id;

        return [
            'village_id' => $villageId,
            'hamlet_id' => $source->local_hamlet_id ?: $resident?->hamlet_id,
            'neighborhood_unit_id' => $source->local_neighborhood_unit_id ?: $resident?->neighborhood_unit_id,
            'resident_id' => $source->resident_id, 'family_card_id' => $resident?->family_card_id,
            'event_type' => $source->movement_type, 'event_date' => $source->movement_date,
            'nik' => $source->nik, 'family_card_number' => $source->family_card_number,
            'full_name' => $source->full_name, 'nickname' => $source->nickname ?: $resident?->nickname,
            'gender' => $source->gender, 'citizenship' => $source->citizenship ?: $resident?->citizenship ?: 'INDONESIAN_CITIZEN',
            'family_relationship' => $source->family_relationship ?: $resident?->family_relationship,
            'birth_place' => $source->birth_place, 'birth_date' => $source->birth_date,
            'origin_address' => $source->origin_address, 'destination_address' => $source->destination_address,
            'death_place' => null, 'notes' => $source->movement_reason,
        ];
    }

    private function nextSequence(int $villageId, Carbon $date): int
    {
        $keys = ['village_id' => $villageId, 'book_type' => 'MUTATION', 'year' => (int) $date->format('Y'), 'month' => (int) $date->format('n')];
        DB::table('population_book_sequences')->insertOrIgnore([...$keys, 'current_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $sequence = PopulationBookSequence::query()->where($keys)->lockForUpdate()->firstOrFail();
        $next = (int) $sequence->current_number + 1;
        $sequence->update(['current_number' => $next]);

        return $next;
    }
}
