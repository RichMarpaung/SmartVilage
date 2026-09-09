<?php

use App\Actions\RecordPopulationRegisterEvent;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $fallback = User::query()->whereHas('roles', fn ($query) => $query->where('code', 'super_admin'))->first();
        foreach ([BirthRegistration::class, DeathRegistration::class, MovementRegistration::class] as $model) {
            $model::query()->where('status', 'APPROVED')->orderBy('id')->each(function ($record) use ($fallback): void {
                if (! $record->approved_at) {
                    $record->updateQuietly([
                        'approved_by' => $record->reviewed_by ?: $record->verified_by ?: $record->submitted_by,
                        'approved_at' => $record->reviewed_at ?: $record->verified_at ?: $record->updated_at,
                    ]);
                }
                $actor = User::query()->find($record->approved_by) ?: $fallback;
                if ($actor) {
                    app(RecordPopulationRegisterEvent::class)->handle($actor, $record->fresh(), true);
                }
            });
        }
    }

    public function down(): void
    {
        // Register hasil backfill tidak dihapus agar nomor dan jejak administrasi tidak berubah.
    }
};
