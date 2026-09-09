<?php

namespace App\Actions;

use App\Models\AdministrationBookSequence;
use App\Models\ExpeditionRegisterEntry;
use App\Models\GeneralAgendaEntry;
use App\Models\IncomingLetter;
use App\Models\LetterDistribution;
use App\Models\OutgoingLetter;
use App\Models\PromulgationRegisterEntry;
use App\Models\VillageRegulation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageGeneralAdministrationRegister
{
    public function registerIncoming(IncomingLetter $letter): GeneralAgendaEntry
    {
        $existing = GeneralAgendaEntry::query()->where('incoming_letter_id', $letter->id)->first();
        if ($existing) {
            return $existing;
        }

        return GeneralAgendaEntry::query()->create($this->entryNumber(
            (int) $letter->village_id,
            'GENERAL_AGENDA',
            $letter->received_date,
        )->merge([
            'village_id' => $letter->village_id,
            'direction' => 'INCOMING',
            'incoming_letter_id' => $letter->id,
            'outgoing_letter_id' => null,
            'event_date' => $letter->received_date,
        ])->all());
    }

    /** Register one expedition row and, on first delivery, one outgoing agenda row. */
    public function registerDistribution(OutgoingLetter $letter, LetterDistribution $distribution): void
    {
        abort_unless((int) $distribution->outgoing_letter_id === (int) $letter->id, 422);

        if (! ExpeditionRegisterEntry::query()->where('letter_distribution_id', $distribution->id)->exists()) {
            ExpeditionRegisterEntry::query()->create($this->entryNumber(
                (int) $letter->village_id,
                'EXPEDITION',
                $distribution->distributed_at,
            )->merge([
                'village_id' => $letter->village_id,
                'letter_distribution_id' => $distribution->id,
            ])->all());
        }

        if (! GeneralAgendaEntry::query()->where('outgoing_letter_id', $letter->id)->exists()) {
            GeneralAgendaEntry::query()->create($this->entryNumber(
                (int) $letter->village_id,
                'GENERAL_AGENDA',
                $distribution->distributed_at,
            )->merge([
                'village_id' => $letter->village_id,
                'direction' => 'OUTGOING',
                'incoming_letter_id' => null,
                'outgoing_letter_id' => $letter->id,
                'event_date' => $distribution->distributed_at,
            ])->all());
        }
    }

    public function syncPromulgations(VillageRegulation $regulation): void
    {
        foreach ([
            'GAZETTE' => ['village_gazette_number', 'village_gazette_promulgated_at'],
            'NEWS' => ['village_news_number', 'village_news_promulgated_at'],
        ] as $type => [$numberField, $dateField]) {
            $entry = PromulgationRegisterEntry::query()
                ->where('village_regulation_id', $regulation->id)
                ->where('publication_type', $type)
                ->first();
            $number = $regulation->{$numberField};
            $date = $regulation->{$dateField};

            if (! $number || ! $date) {
                if ($entry) {
                    throw ValidationException::withMessages([
                        $numberField => 'Catatan yang sudah masuk buku pengundangan tidak dapat dikosongkan.',
                    ]);
                }

                continue;
            }

            $year = (int) Carbon::parse($date)->format('Y');
            if ($entry) {
                if ((int) $entry->year !== $year) {
                    throw ValidationException::withMessages([
                        $dateField => 'Tahun pengundangan tidak dapat diubah setelah memperoleh nomor urut register.',
                    ]);
                }
                $entry->update(['promulgated_at' => $date]);

                continue;
            }

            PromulgationRegisterEntry::query()->create($this->entryNumber(
                (int) $regulation->village_id,
                'PROMULGATION',
                $date,
            )->merge([
                'village_id' => $regulation->village_id,
                'village_regulation_id' => $regulation->id,
                'publication_type' => $type,
                'promulgated_at' => $date,
            ])->all());
        }
    }

    private function entryNumber(int $villageId, string $bookType, mixed $date): Collection
    {
        $year = (int) Carbon::parse($date)->format('Y');
        DB::table('administration_book_sequences')->insertOrIgnore([
            'village_id' => $villageId,
            'book_type' => $bookType,
            'year' => $year,
            'current_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sequence = AdministrationBookSequence::query()
            ->where('village_id', $villageId)
            ->where('book_type', $bookType)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();
        $next = (int) $sequence->current_number + 1;
        $sequence->update(['current_number' => $next]);

        return collect(['year' => $year, 'sequence' => $next]);
    }
}
