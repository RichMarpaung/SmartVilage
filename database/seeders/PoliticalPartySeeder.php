<?php

namespace Database\Seeders;

use App\Models\PoliticalParty;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

class PoliticalPartySeeder extends Seeder
{
    /**
     * Daftar 18 Partai Politik Nasional peserta Pemilu di Indonesia (KPU RI).
     *
     * @return array<int, array{name: string, abbreviation: string, registration_number: string}>
     */
    public static function nationalParties(): array
    {
        return [
            ['name' => 'Partai Kebangkitan Bangsa', 'abbreviation' => 'PKB', 'registration_number' => 'KPU-RI/01'],
            ['name' => 'Partai Gerakan Indonesia Raya', 'abbreviation' => 'Gerindra', 'registration_number' => 'KPU-RI/02'],
            ['name' => 'Partai Demokrasi Indonesia Perjuangan', 'abbreviation' => 'PDI-P', 'registration_number' => 'KPU-RI/03'],
            ['name' => 'Partai Golongan Karya', 'abbreviation' => 'Golkar', 'registration_number' => 'KPU-RI/04'],
            ['name' => 'Partai NasDem', 'abbreviation' => 'NasDem', 'registration_number' => 'KPU-RI/05'],
            ['name' => 'Partai Buruh', 'abbreviation' => 'Buruh', 'registration_number' => 'KPU-RI/06'],
            ['name' => 'Partai Gelombang Rakyat Indonesia', 'abbreviation' => 'Gelora', 'registration_number' => 'KPU-RI/07'],
            ['name' => 'Partai Keadilan Sejahtera', 'abbreviation' => 'PKS', 'registration_number' => 'KPU-RI/08'],
            ['name' => 'Partai Kebangkitan Nusantara', 'abbreviation' => 'PKN', 'registration_number' => 'KPU-RI/09'],
            ['name' => 'Partai Hati Nurani Rakyat', 'abbreviation' => 'Hanura', 'registration_number' => 'KPU-RI/10'],
            ['name' => 'Partai Garda Perubahan Indonesia', 'abbreviation' => 'Garuda', 'registration_number' => 'KPU-RI/11'],
            ['name' => 'Partai Amanat Nasional', 'abbreviation' => 'PAN', 'registration_number' => 'KPU-RI/12'],
            ['name' => 'Partai Bulan Bintang', 'abbreviation' => 'PBB', 'registration_number' => 'KPU-RI/13'],
            ['name' => 'Partai Demokrat', 'abbreviation' => 'Demokrat', 'registration_number' => 'KPU-RI/14'],
            ['name' => 'Partai Solidaritas Indonesia', 'abbreviation' => 'PSI', 'registration_number' => 'KPU-RI/15'],
            ['name' => 'Partai Persatuan Indonesia', 'abbreviation' => 'Perindo', 'registration_number' => 'KPU-RI/16'],
            ['name' => 'Partai Persatuan Pembangunan', 'abbreviation' => 'PPP', 'registration_number' => 'KPU-RI/17'],
            ['name' => 'Partai Ummat', 'abbreviation' => 'Ummat', 'registration_number' => 'KPU-RI/24'],
        ];
    }

    public function run(): void
    {
        $villageIds = Resident::query()
            ->whereNotNull('village_id')
            ->distinct()
            ->pluck('village_id')
            ->merge(
                User::query()
                    ->where('scope_type', 'village')
                    ->whereNotNull('scope_id')
                    ->distinct()
                    ->pluck('scope_id')
            )
            ->unique()
            ->filter()
            ->values();

        if ($villageIds->isEmpty()) {
            $villageIds = Village::query()->orderBy('id')->limit(10)->pluck('id');
        }

        foreach ($villageIds as $villageId) {
            foreach (self::nationalParties() as $party) {
                PoliticalParty::withTrashed()->updateOrCreate(
                    [
                        'village_id' => $villageId,
                        'name' => $party['name'],
                    ],
                    [
                        'abbreviation' => $party['abbreviation'],
                        'registration_number' => $party['registration_number'],
                        'status' => 'ACTIVE',
                        'deleted_at' => null,
                    ]
                );
            }
        }
    }
}
