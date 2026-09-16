<?php

use App\Casts\LegacyEncryptedText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->convert(true);
    }

    public function down(): void
    {
        $this->convert(false);
    }

    private function convert(bool $encrypt): void
    {
        foreach (['resident_health_measurements' => ['notes', 'correction_reason'], 'family_socioeconomic_profiles' => ['health_notes', 'notes']] as $table => $columns) {
            DB::table($table)->orderBy('id')->chunkById(250, function ($rows) use ($table, $columns, $encrypt) {
                foreach ($rows as $row) {
                    $updates = [];
                    foreach ($columns as $column) {
                        $value = $row->$column;
                        if ($value === null) {
                            continue;
                        }
                        $encrypted = str_starts_with($value, LegacyEncryptedText::PREFIX);
                        if ($encrypt && ! $encrypted) {
                            $updates[$column] = LegacyEncryptedText::PREFIX.Crypt::encryptString($value);
                        }
                        if (! $encrypt && $encrypted) {
                            $updates[$column] = Crypt::decryptString(substr($value, strlen(LegacyEncryptedText::PREFIX)));
                        }
                    }
                    if ($updates) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                    }
                }
            });
        }
    }
};
