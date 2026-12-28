<?php

namespace App\Actions;

use App\Models\LetterNumberSequence;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LetterNumberFormat;
use App\Support\LetterWorkflow;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IssueLetterNumber
{
    public function handle(User $actor, Model $source): Model
    {
        return DB::transaction(function () use ($actor, $source): Model {
            $source = $source->newQuery()->whereKey($source->id)->lockForUpdate()->firstOrFail();
            $villageId = app(LetterWorkflow::class)->villageId($source);
            abort_unless($actor->is_active && ! $actor->isCitizen() && app(AdministrationScope::class)->allowsVillage($actor, $villageId), 403);
            $outgoing = $source instanceof OutgoingLetter;
            $isPopulation = in_array($source->letter_type, \App\Support\PublicServiceCatalog::codes(), true)
                || in_array($source->letter_type, ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], true);
            $allowed = $outgoing
                ? $actor->hasPermission('surat_keluar.number') || ($isPopulation && (int) $source->signed_by === $actor->id)
                : (int) $source->approved_by === $actor->id && ($actor->hasPermission('population.view') || $actor->hasPermission('pelayanan_publik.view'));
            abort_unless($allowed, 403);
            if ($source->letter_number) {
                return $source;
            }
            if ($source->status !== ($outgoing ? 'SIGNED' : 'APPROVED')) {
                throw ValidationException::withMessages(['number' => 'Surat harus ditandatangani sebelum diberi nomor.']);
            }
            $village = Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
            $date = LocalTime::now();
            $year = $date->year;
            $keys = ['village_id' => $villageId, 'type' => 'OUTGOING_LETTER', 'year' => $year];
            DB::table('letter_number_sequences')->insertOrIgnore([...$keys, 'current_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $counter = LetterNumberSequence::where($keys)->lockForUpdate()->firstOrFail();
            $next = (int) $counter->current_number + 1;
            $type = app(LetterWorkflow::class)->type($source);
            $settings = $type === 'outgoing'
                ? [
                    'classification_code' => $source->classification_code ?: \App\Support\PublicServiceCatalog::classificationFor((string) $source->letter_type),
                    'number_format' => '{kode}/{nomor}/{kode_desa}/{tahun}',
                    'sequence_digits' => 3,
                ]
                : LetterNumberFormat::settings($villageId, $type);
            $number = LetterNumberFormat::render($settings, $village, $next, $date);
            if (mb_strlen($number) > 255) {
                throw ValidationException::withMessages(['number_format' => 'Nomor hasil format terlalu panjang. Perpendek format nomor surat.']);
            }
            $counter->update(['current_number' => $next]);
            $source->update(['letter_number' => $number, 'number_year' => $year, 'number_sequence' => $next,
                ...($outgoing ? ['classification_code' => $settings['classification_code'], 'letter_date' => $date->toDateString(), 'status' => 'NUMBERED', 'numbered_by' => $actor->id, 'numbered_at' => now()] : []),
            ]);
            if (! $outgoing) {
                app(RecordUserActivity::class)->handle($actor, 'PUBLIC_SERVICE_LETTER_NUMBERED', 'Nomor surat pelayanan publik diterbitkan.', $source, after: ['letter_number' => $number, 'number_sequence' => $next, 'number_year' => $year], villageId: $villageId);
            }

            return $source;
        });
    }
}
