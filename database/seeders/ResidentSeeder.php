<?php

namespace Database\Seeders;

use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ResidentSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::where('code', '73.12.02.2005')->firstOrFail();
        $hamlet = Hamlet::where('village_id', $village->id)->where('name', 'Dusun Jampu')->firstOrFail();
        $neighborhoodUnit = NeighborhoodUnit::where('hamlet_id', $hamlet->id)->firstOrFail();

        $resident = Resident::withTrashed()->updateOrCreate(
            ['nik' => '7312020101900001'],
            [
                'uid' => Resident::where('nik', '7312020101900001')->value('uid') ?? (string) Str::ulid(),
                'family_card_number' => '7312020101900000',
                'full_name' => 'Penduduk Contoh Jampu',
                'photo_path' => null,
                'gender' => 'MALE',
                'blood_type' => 'O',
                'birth_place' => 'Soppeng',
                'birth_date' => '1990-01-01',
                'religion' => 'ISLAM',
                'citizenship' => 'INDONESIAN_CITIZEN',
                'marital_status' => 'MARRIED',
                'family_relationship' => 'HEAD',
                'occupation' => 'Wiraswasta',
                'education' => 'SENIOR_HIGH',
                'has_disability' => false,
                'current_address' => 'Dusun Jampu',
                'village_id' => $village->id,
                'hamlet_id' => $hamlet->id,
                'neighborhood_unit_id' => $neighborhoodUnit->id,
                'resident_status' => 'PERMANENT',
                'life_status' => 'ALIVE',
                'father_name' => 'Bapak Contoh',
                'mother_name' => 'Ibu Contoh',
                'verification_status' => 'VERIFIED',
                'verified_at' => now(),
                'source_type' => 'MANUAL',
                'archived_by' => null,
            ],
        );

        if ($resident->trashed()) {
            $resident->restore();
        }

        FamilyCard::ensureForResident($resident);
    }
}
