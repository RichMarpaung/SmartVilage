<?php

namespace Database\Seeders;

use App\Models\Hamlet;
use App\Models\FamilyCard;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ResidentSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::where('code', '73.06.01.2018')->firstOrFail();
        $hamlet = Hamlet::where('village_id', $village->id)->firstOrFail();
        $neighborhoodUnit = NeighborhoodUnit::where('hamlet_id', $hamlet->id)->firstOrFail();

        $resident = Resident::updateOrCreate(
            ['nik' => '7306010101900001'],
            [
                'uid' => Resident::where('nik', '7306010101900001')->value('uid') ?? (string) Str::ulid(),
                'family_card_number' => '7306010101900000',
                'full_name' => 'Warga Desa',
                'photo_path' => null,
                'gender' => 'MALE',
                'blood_type' => 'O',
                'birth_place' => 'Gowa',
                'birth_date' => '1990-01-01',
                'religion' => 'ISLAM',
                'citizenship' => 'INDONESIAN_CITIZEN',
                'marital_status' => 'MARRIED',
                'family_relationship' => 'HEAD',
                'occupation' => 'Wiraswasta',
                'education' => 'SENIOR_HIGH',
                'has_disability' => false,
                'current_address' => 'Jl. Poros Katangka',
                'village_id' => $village->id,
                'hamlet_id' => $hamlet->id,
                'neighborhood_unit_id' => $neighborhoodUnit->id,
                'resident_status' => 'PERMANENT',
                'life_status' => 'ALIVE',
                'father_name' => 'Bapak Warga',
                'mother_name' => 'Ibu Warga',
                'verification_status' => 'VERIFIED',
                'verified_at' => now(),
                'source_type' => 'MANUAL',
            ],
        );

        FamilyCard::ensureForResident($resident);
    }
}
