<?php

namespace Database\Seeders;

use App\Models\FisheryActor;
use App\Models\FisheryActorActivity;
use App\Models\FisheryAssistanceApplication;
use App\Models\FisheryAssistanceProgram;
use App\Models\FisheryCaptureRecord;
use App\Models\FisheryCaptureTrip;
use App\Models\FisheryCultureCycle;
use App\Models\FisheryCultureHarvest;
use App\Models\FisheryFacility;
use App\Models\FisheryFacilityAssignment;
use App\Models\FisheryGearType;
use App\Models\FisheryGroup;
use App\Models\FisheryGroupMembership;
use App\Models\FisheryUnit;
use App\Models\FisheryVessel;
use App\Models\FisheryVesselAssignment;
use App\Models\FishSpecies;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use Illuminate\Database\Seeder;

class FisheryDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FisheryMasterDataSeeder::class);

        $actorUser = User::query()->where('is_active', true)->first();
        if (! $actorUser) {
            return;
        }

        $unitKg = FisheryUnit::query()->where('code', 'KG')->first() ?? FisheryUnit::query()->first();
        $gear = FisheryGearType::query()->first();

        $speciesMap = [
            'CAKALANG' => FishSpecies::query()->firstOrCreate(['code' => 'CAKALANG'], ['name' => 'Ikan Cakalang', 'category' => 'MARINE', 'is_active' => true]),
            'NILA' => FishSpecies::query()->firstOrCreate(['code' => 'NILA'], ['name' => 'Ikan Nila', 'category' => 'FRESHWATER', 'is_active' => true]),
            'UDANG' => FishSpecies::query()->firstOrCreate(['code' => 'UDANG'], ['name' => 'Udang Vaname', 'category' => 'BRACKISH', 'is_active' => true]),
        ];

        $villageSpecs = [
            'Tobadak' => [
                'group' => ['code' => 'PKD-TBD-01', 'name' => 'Pokdakan Mina Sejahtera Tobadak', 'type' => 'AQUACULTURE_GROUP'],
                'vessel' => ['code' => 'ARM-TBD-01', 'name' => 'Perahu Motor Tobadak 01', 'reg' => 'MT-TBD-001', 'type' => 'MOTOR_BOAT'],
                'facilities' => [
                    ['code' => 'BDY-TBD-01', 'name' => 'Kolam Nila Bioflok Sejati', 'type' => 'TANK', 'area' => 650, 'cap' => 1200, 'lat' => -2.1492, 'lon' => 119.3352, 'species' => 'NILA', 'harvest_kg' => 840],
                    ['code' => 'BDY-TBD-02', 'name' => 'Tambak Udang Karya Tobadak', 'type' => 'POND', 'area' => 4200, 'cap' => 2500, 'lat' => -2.1535, 'lon' => 119.3412, 'species' => 'UDANG', 'harvest_kg' => 1350],
                ],
                'capture_kg' => 420,
                'program' => ['name' => 'Bantuan Pakan & Benih Nila 2026', 'type' => 'FEED', 'unit' => 'kg', 'qty' => 200],
            ],
            'Topoyo' => [
                'group' => ['code' => 'KUB-TPY-01', 'name' => 'KUB Nelayan Bahari Topoyo', 'type' => 'FISHER_GROUP'],
                'vessel' => ['code' => 'ARM-TPY-01', 'name' => 'KM Sinar Bahari Topoyo', 'reg' => 'MT-TPY-002', 'type' => 'MOTOR_BOAT'],
                'facilities' => [
                    ['code' => 'BDY-TPY-01', 'name' => 'Tambak Bandeng & Udang Muara', 'type' => 'POND', 'area' => 5800, 'cap' => 3200, 'lat' => -2.0278, 'lon' => 119.2844, 'species' => 'UDANG', 'harvest_kg' => 1820],
                    ['code' => 'BDY-TPY-02', 'name' => 'Keramba Jaring Apung Sungai Topoyo', 'type' => 'CAGE', 'area' => 320, 'cap' => 950, 'lat' => -2.0315, 'lon' => 119.2876, 'species' => 'NILA', 'harvest_kg' => 690],
                ],
                'capture_kg' => 960,
                'program' => ['name' => 'Bantuan Jaring & Pelampung Nelayan 2026', 'type' => 'GEAR', 'unit' => 'unit', 'qty' => 15],
            ],
        ];

        foreach ($villageSpecs as $villageName => $spec) {
            $village = Village::query()->where('name', $villageName)->first();
            if (! $village) {
                continue;
            }

            $residents = Resident::query()->where('village_id', $village->id)->limit(3)->get();
            if ($residents->count() < 2) {
                continue;
            }

            $actors = [];
            foreach ($residents as $idx => $resident) {
                $fa = FisheryActor::query()->firstOrCreate(
                    ['village_id' => $village->id, 'resident_id' => $resident->id],
                    ['experience_years' => 5 + ($idx * 4), 'is_active' => true]
                );
                FisheryActorActivity::query()->firstOrCreate(
                    ['fishery_actor_id' => $fa->id, 'type' => $idx === 0 ? 'CAPTURE_FISHER' : 'AQUACULTURE_OPERATOR'],
                    ['is_active' => true]
                );
                $actors[] = $fa;
            }

            $org = VillageOrganization::query()->firstOrCreate(
                ['village_id' => $village->id, 'type' => $spec['group']['type'], 'name' => $spec['group']['name']],
                ['is_active' => true]
            );

            $group = FisheryGroup::query()->firstOrCreate(
                ['village_id' => $village->id, 'code' => $spec['group']['code']],
                [
                    'village_organization_id' => $org->id,
                ]
            );
            foreach ($actors as $idx => $fa) {
                FisheryGroupMembership::query()->firstOrCreate(
                    ['fishery_group_id' => $group->id, 'fishery_actor_id' => $fa->id],
                    ['role' => $idx === 0 ? 'CHAIR' : 'MEMBER', 'is_active' => true]
                );
            }

            $vessel = FisheryVessel::query()->firstOrCreate(
                ['village_id' => $village->id, 'code' => $spec['vessel']['code']],
                [
                    'name' => $spec['vessel']['name'],
                    'registration_number' => $spec['vessel']['reg'],
                    'type' => $spec['vessel']['type'],
                    'gross_tonnage' => 4.5,
                    'material' => 'Kayu & Fiber',
                    'status' => 'ACTIVE',
                ]
            );
            FisheryVesselAssignment::query()->firstOrCreate(
                ['fishery_vessel_id' => $vessel->id, 'role' => 'OPERATOR', 'is_active' => true],
                ['fishery_actor_id' => $actors[0]->id, 'valid_from' => now()->subYear()->toDateString()]
            );
            if ($gear) {
                $vessel->gears()->firstOrCreate(['fishery_gear_type_id' => $gear->id]);
            }

            if ($unitKg && FisheryCaptureTrip::query()->where('village_id', $village->id)->count() === 0) {
                $trip = FisheryCaptureTrip::query()->create([
                    'village_id' => $village->id,
                    'fishery_actor_id' => $actors[0]->id,
                    'fishery_group_id' => null,
                    'fishery_vessel_id' => $vessel->id,
                    'departed_at' => now()->subDays(3)->setTime(4, 30),
                    'arrived_at' => now()->subDays(3)->setTime(14, 15),
                    'status' => 'VERIFIED',
                    'verified_by' => $actorUser->id,
                    'verified_at' => now()->subDays(2),
                    'created_by' => $actorUser->id,
                ]);
                FisheryCaptureRecord::query()->create([
                    'fishery_capture_trip_id' => $trip->id,
                    'fish_species_id' => $speciesMap['CAKALANG']->id,
                    'fishery_unit_id' => $unitKg->id,
                    'quantity' => $spec['capture_kg'],
                    'quantity_kg' => $spec['capture_kg'],
                    'farmgate_price' => 28000,
                ]);
            }

            foreach ($spec['facilities'] as $idx => $facSpec) {
                $fac = FisheryFacility::query()->updateOrCreate(
                    ['village_id' => $village->id, 'code' => $facSpec['code']],
                    [
                        'name' => $facSpec['name'],
                        'type' => $facSpec['type'],
                        'area_sqm' => $facSpec['area'],
                        'capacity' => $facSpec['cap'],
                        'latitude' => $facSpec['lat'],
                        'longitude' => $facSpec['lon'],
                        'status' => 'ACTIVE',
                    ]
                );

                $opActor = $actors[$idx % count($actors)];
                FisheryFacilityAssignment::query()->firstOrCreate(
                    ['fishery_facility_id' => $fac->id, 'role' => 'OPERATOR', 'is_active' => true],
                    ['fishery_actor_id' => $opActor->id, 'valid_from' => now()->subYear()->toDateString()]
                );

                if ($unitKg && FisheryCultureCycle::query()->where('fishery_facility_id', $fac->id)->count() === 0) {
                    $cycle = FisheryCultureCycle::query()->create([
                        'village_id' => $village->id,
                        'fishery_facility_id' => $fac->id,
                        'fishery_actor_id' => $opActor->id,
                        'fish_species_id' => $speciesMap[$facSpec['species']]->id,
                        'cycle_number' => 1,
                        'started_at' => now()->subMonths(3)->toDateString(),
                        'stocked_quantity' => 5000,
                        'status' => 'HARVESTED',
                        'created_by' => $actorUser->id,
                    ]);
                    FisheryCultureHarvest::query()->create([
                        'fishery_culture_cycle_id' => $cycle->id,
                        'harvested_at' => now()->subDays(5)->toDateString(),
                        'fishery_unit_id' => $unitKg->id,
                        'quantity' => $facSpec['harvest_kg'],
                        'quantity_kg' => $facSpec['harvest_kg'],
                        'farmgate_price' => 35000,
                        'status' => 'VERIFIED',
                        'recorded_by' => $actorUser->id,
                        'verified_by' => $actorUser->id,
                        'verified_at' => now()->subDays(4),
                    ]);
                }
            }

            $program = FisheryAssistanceProgram::query()->firstOrCreate(
                ['village_id' => $village->id, 'name' => $spec['program']['name']],
                [
                    'type' => $spec['program']['type'],
                    'distribution_unit' => $spec['program']['unit'],
                    'period' => 'Tahun '.now()->year,
                    'quota' => 50,
                    'status' => 'OPEN',
                    'opens_at' => now()->subDays(10)->toDateString(),
                    'closes_at' => now()->addDays(45)->toDateString(),
                    'eligibility_notes' => 'Nelayan/pembudidaya aktif terdata.',
                ]
            );

            FisheryAssistanceApplication::query()->firstOrCreate(
                ['fishery_assistance_program_id' => $program->id, 'fishery_actor_id' => $actors[0]->id],
                [
                    'fishery_group_id' => null,
                    'requested_quantity' => $spec['program']['qty'],
                    'status' => 'SUBMITTED',
                    'proposal_notes' => 'Pengajuan sarana produksi perikanan desa.',
                    'submitted_by' => $actorUser->id,
                ]
            );
        }
    }
}
