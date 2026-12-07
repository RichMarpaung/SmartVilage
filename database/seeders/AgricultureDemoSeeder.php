<?php

namespace Database\Seeders;

use App\Models\AgricultureAssistanceApplication;
use App\Models\AgricultureAssistanceProgram;
use App\Models\AgricultureCommodity;
use App\Models\AgricultureCultivation;
use App\Models\AgricultureFarmer;
use App\Models\AgricultureGroup;
use App\Models\AgricultureHarvest;
use App\Models\AgricultureLand;
use App\Models\AgricultureLandActor;
use App\Models\AgricultureSeason;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use Illuminate\Database\Seeder;

class AgricultureDemoSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::query()->where('is_active', true)->first();
        if (! $actor) {
            return;
        }

        $commodities = [
            'PADI' => AgricultureCommodity::query()->firstOrCreate(['code' => 'PADI'], ['name' => 'Padi Sawah', 'category' => 'FOOD', 'harvest_unit' => 'kg', 'is_active' => true]),
            'JAGUNG' => AgricultureCommodity::query()->firstOrCreate(['code' => 'JAGUNG'], ['name' => 'Jagung Hibrida', 'category' => 'FOOD', 'harvest_unit' => 'kg', 'is_active' => true]),
            'KAKAO' => AgricultureCommodity::query()->firstOrCreate(['code' => 'KAKAO'], ['name' => 'Kakao Fermentasi', 'category' => 'PLANTATION', 'harvest_unit' => 'kg', 'is_active' => true]),
            'SAWIT' => AgricultureCommodity::query()->firstOrCreate(['code' => 'SAWIT'], ['name' => 'Kelapa Sawit (TBS)', 'category' => 'PLANTATION', 'harvest_unit' => 'kg', 'is_active' => true]),
        ];

        $villageSpecs = [
            'Tobadak' => [
                'group' => ['code' => 'PKT-TBD-01', 'name' => 'Poktan Tunas Harapan Tobadak'],
                'season' => ['name' => 'Musim Tanam I 2026', 'year' => (int) now()->year],
                'lands' => [
                    ['code' => 'LHN-TBD-01', 'name' => 'Hamparan Sawah Sejati Blok A', 'area_sqm' => 24000, 'soil' => 'Aluvial', 'irrigation' => 'IRRIGATED', 'lat' => -2.1462, 'lon' => 119.3381, 'commodity' => 'PADI', 'harvest_kg' => 14800],
                    ['code' => 'LHN-TBD-02', 'name' => 'Kebun Kakao & Jagung Karya', 'area_sqm' => 18500, 'soil' => 'Latosol', 'irrigation' => 'RAINFED', 'lat' => -2.1505, 'lon' => 119.3428, 'commodity' => 'KAKAO', 'harvest_kg' => 4250],
                ],
                'program' => ['name' => 'Bantuan Benih Padi & Pupuk NPK 2026', 'type' => 'SEED', 'unit' => 'kg', 'qty' => 250],
            ],
            'Topoyo' => [
                'group' => ['code' => 'PKT-TPY-01', 'name' => 'Poktan Subur Jaya Topoyo'],
                'season' => ['name' => 'Musim Tanam I 2026', 'year' => (int) now()->year],
                'lands' => [
                    ['code' => 'LHN-TPY-01', 'name' => 'Lahan Jagung Hibrida Poros Topoyo', 'area_sqm' => 21000, 'soil' => 'Lempung Berpasir', 'irrigation' => 'PUMP', 'lat' => -2.0285, 'lon' => 119.2905, 'commodity' => 'JAGUNG', 'harvest_kg' => 11200],
                    ['code' => 'LHN-TPY-02', 'name' => 'Kebun Sawit Rakyat Dusun Timur', 'area_sqm' => 32000, 'soil' => 'Podsolik', 'irrigation' => 'RAINFED', 'lat' => -2.0342, 'lon' => 119.2948, 'commodity' => 'SAWIT', 'harvest_kg' => 19500],
                ],
                'program' => ['name' => 'Subsidi Pupuk Organik & Pompa Air 2026', 'type' => 'FERTILIZER', 'unit' => 'kg', 'qty' => 300],
            ],
        ];

        foreach ($villageSpecs as $villageName => $spec) {
            $village = Village::query()->where('name', $villageName)->first();
            if (! $village) {
                continue;
            }

            $residents = Resident::query()->where('village_id', $village->id)->limit(4)->get();
            if ($residents->count() < 2) {
                continue;
            }

            $farmers = [];
            foreach ($residents as $idx => $resident) {
                $farmers[] = AgricultureFarmer::query()->firstOrCreate(
                    ['village_id' => $village->id, 'resident_id' => $resident->id],
                    ['livelihood_type' => 'FARMER', 'experience_years' => 6 + ($idx * 3), 'is_active' => true]
                );
            }

            $org = VillageOrganization::query()->firstOrCreate(
                ['village_id' => $village->id, 'type' => 'FARMER_GROUP', 'name' => $spec['group']['name']],
                ['is_active' => true]
            );

            $group = AgricultureGroup::query()->firstOrCreate(
                ['village_id' => $village->id, 'code' => $spec['group']['code']],
                [
                    'village_organization_id' => $org->id,
                    'chair_farmer_id' => $farmers[0]->id,
                ]
            );

            $group->members()->syncWithoutDetaching(collect($farmers)->pluck('id')->all());

            $season = AgricultureSeason::query()->firstOrCreate(
                ['village_id' => $village->id, 'name' => $spec['season']['name'], 'year' => $spec['season']['year']],
                [
                    'starts_at' => now()->startOfYear()->toDateString(),
                    'ends_at' => now()->startOfYear()->addMonths(5)->toDateString(),
                    'status' => 'ACTIVE',
                ]
            );

            foreach ($spec['lands'] as $idx => $landSpec) {
                $farmer = $farmers[$idx % count($farmers)];
                $land = AgricultureLand::query()->updateOrCreate(
                    ['village_id' => $village->id, 'code' => $landSpec['code']],
                    [
                        'agriculture_group_id' => $group->id,
                        'name' => $landSpec['name'],
                        'area_sqm' => $landSpec['area_sqm'],
                        'soil_type' => $landSpec['soil'],
                        'irrigation_type' => $landSpec['irrigation'],
                        'latitude' => $landSpec['lat'],
                        'longitude' => $landSpec['lon'],
                    ]
                );

                AgricultureLandActor::query()->firstOrCreate(
                    ['agriculture_land_id' => $land->id, 'role' => 'OPERATOR', 'is_active' => true],
                    ['agriculture_farmer_id' => $farmer->id, 'valid_from' => now()->subYear()->toDateString()]
                );

                $commodity = $commodities[$landSpec['commodity']];
                $cultivation = AgricultureCultivation::query()->firstOrCreate(
                    ['agriculture_land_id' => $land->id, 'agriculture_season_id' => $season->id, 'agriculture_commodity_id' => $commodity->id],
                    [
                        'planting_date' => now()->subMonths(3)->toDateString(),
                        'planted_area_sqm' => $landSpec['area_sqm'],
                        'estimated_harvest_date' => now()->subDays(10)->toDateString(),
                        'status' => 'HARVESTED',
                        'created_by' => $actor->id,
                    ]
                );

                if ($cultivation->harvests()->count() === 0) {
                    AgricultureHarvest::query()->create([
                        'agriculture_cultivation_id' => $cultivation->id,
                        'harvested_at' => now()->subDays(7)->toDateString(),
                        'quantity' => $landSpec['harvest_kg'],
                        'unit' => $commodity->harvest_unit,
                        'quality_grade' => 'Mutu A',
                        'farmgate_price' => 6500,
                        'recorded_by' => $actor->id,
                    ]);
                }
            }

            $program = AgricultureAssistanceProgram::query()->firstOrCreate(
                ['village_id' => $village->id, 'name' => $spec['program']['name']],
                [
                    'type' => $spec['program']['type'],
                    'distribution_unit' => $spec['program']['unit'],
                    'period' => 'Semester I '.now()->year,
                    'status' => 'OPEN',
                    'opens_at' => now()->subDays(15)->toDateString(),
                    'closes_at' => now()->addDays(30)->toDateString(),
                    'eligibility_notes' => 'Petani aktif terdata di kelompok tani desa.',
                ]
            );

            AgricultureAssistanceApplication::query()->firstOrCreate(
                ['agriculture_assistance_program_id' => $program->id, 'agriculture_farmer_id' => $farmers[0]->id],
                [
                    'agriculture_group_id' => null,
                    'requested_quantity' => $spec['program']['qty'],
                    'status' => 'SUBMITTED',
                    'proposal_notes' => 'Kebutuhan tanam musim berjalan.',
                    'submitted_by' => $actor->id,
                ]
            );
        }
    }
}
