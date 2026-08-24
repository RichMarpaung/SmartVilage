<?php

use App\Models\Resident;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Resident::withTrashed()->whereNotNull('photo_path')->select(['id', 'photo_path'])->chunkById(100, function ($residents): void {
            foreach ($residents as $resident) {
                $path = $resident->photo_path;

                if (! Storage::disk('local')->exists($path) && Storage::disk('public')->exists($path)) {
                    Storage::disk('local')->put($path, Storage::disk('public')->get($path));
                    Storage::disk('public')->delete($path);
                }
            }
        });
    }

    public function down(): void
    {
        // Foto kependudukan sengaja tetap privat ketika rollback.
    }
};
