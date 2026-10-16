<?php

namespace App\Actions;

use App\Models\LetterNumberSequence;
use App\Models\LetterNumberSetting;
use App\Models\User;
use App\Models\Village;
use App\Support\LetterNumberFormat;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageLetterNumberSettings
{
    public function authorize(User $actor, int $villageId): void
    {
        abort_unless($actor->is_active && ! $actor->isCitizen(), 403);
        app(ManageLetterWorkflowSettings::class)->authorize($actor, $villageId);
    }

    public function save(User $actor, int $villageId, string $type, array $input): void
    {
        $this->authorize($actor, $villageId);
        abort_unless(isset(LetterNumberFormat::TYPES[$type]), 422);
        $data = LetterNumberFormat::validate($input);
        DB::transaction(function () use ($actor, $villageId, $type, $data): void {
            $village = Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
            if (mb_strlen(LetterNumberFormat::render($data, $village, 999999999, LocalTime::now())) > 255) {
                throw ValidationException::withMessages(['number_format' => 'Nomor hasil format terlalu panjang. Perpendek format nomor surat.']);
            }
            $setting = LetterNumberSetting::firstOrNew(['village_id' => $villageId, 'letter_type' => $type]);
            $before = $setting->toArray();
            $setting->fill([...$data, 'updated_by' => $actor->id])->save();
            app(RecordUserActivity::class)->handle($actor, 'LETTER_NUMBER_CONFIGURED', 'Format nomor surat diperbarui untuk penerbitan berikutnya.', $setting, $before, $setting->toArray(), $villageId);
        });
    }

    public function setNext(User $actor, int $villageId, array $input): void
    {
        $this->authorize($actor, $villageId);
        $data = validator($input, ['year' => ['required', 'integer', 'between:2000,2100'], 'next_number' => ['required', 'integer', 'between:1,999999999']])->validate();
        DB::transaction(function () use ($actor, $villageId, $data): void {
            Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
            $keys = ['village_id' => $villageId, 'type' => 'OUTGOING_LETTER', 'year' => $data['year']];
            DB::table('letter_number_sequences')->insertOrIgnore([...$keys, 'current_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $counter = LetterNumberSequence::where($keys)->lockForUpdate()->firstOrFail();
            if ((int) $data['next_number'] <= (int) $counter->current_number) {
                throw ValidationException::withMessages(['next_number' => 'Nomor berikutnya harus lebih besar dari nomor terakhir agar nomor tidak digunakan ulang.']);
            }
            $before = $counter->toArray();
            $counter->update(['current_number' => (int) $data['next_number'] - 1]);
            app(RecordUserActivity::class)->handle($actor, 'LETTER_SEQUENCE_CONFIGURED', 'Nomor urut berikutnya diperbarui.', $counter, $before, $counter->toArray(), $villageId);
        });
    }
}
