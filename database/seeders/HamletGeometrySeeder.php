<?php

namespace Database\Seeders;

use App\Models\AdministrativeAreaGeometry;
use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HamletGeometrySeeder extends Seeder
{
    private int $userId;

    public function run(): void
    {
        $this->userId = User::query()->where('username', 'kades_topoyo')->value('id')
            ?? User::query()->where('username', 'super_admin')->value('id')
            ?? User::query()->first()?->id
            ?? 1;

        $this->seedTopoyo();
        $this->seedTobadak();
        $this->seedBudongBudong();
        $this->seedPangale();
        $this->seedKarossa();
        $this->seedMahahe();
        $this->seedBabana();
    }

    private function seedTopoyo(): void
    {
        $village = Village::query()->where('code', '76.06.04.2002')->first();
        if (! $village) {
            return;
        }

        // 1. Batas Induk Desa Topoyo
        $this->saveGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coordinates: [
                [119.283358, -2.052000],
                [119.284345, -2.052214],
                [119.286190, -2.056289],
                [119.289237, -2.056717],
                [119.296016, -2.053458],
                [119.291125, -2.041835],
                [119.286018, -2.042135],
                [119.276493, -2.050070],
                [119.279925, -2.053930],
                [119.283358, -2.052000],
            ],
            notes: 'Batas Wilayah Induk Desa Topoyo (Pusat Ibukota Mamuju Tengah)'
        );

        // 2. Dusun-dusun di Desa Topoyo
        $dusunTopoyo = Hamlet::query()->where('village_id', $village->id)->where('name', 'Dusun Topoyo')->first();
        $dusunTabolang = Hamlet::query()->where('village_id', $village->id)->where('name', 'Dusun Tabolang')->first();
        $dusunBambamanurung = Hamlet::query()->where('village_id', $village->id)->where('name', 'Dusun Bambamanurung')->first();

        // Dusun Topoyo (Pusat Pemerintahan, Kantor Desa, Sentra Niaga)
        if ($dusunTopoyo) {
            $this->saveGeometry(
                villageId: $village->id,
                areaLevel: 'HAMLET',
                coordinates: [
                    [119.282500, -2.047500],
                    [119.288500, -2.047500],
                    [119.289237, -2.056717],
                    [119.286190, -2.056289],
                    [119.284345, -2.052214],
                    [119.281000, -2.053000],
                    [119.282500, -2.047500],
                ],
                hamletId: $dusunTopoyo->id,
                notes: 'Batas Dusun Topoyo (Kawasan Pusat Pemerintahan & Pasar)'
            );

            // RW 001 Dusun Topoyo
            $rwTopoyo = CommunityUnit::query()->where('hamlet_id', $dusunTopoyo->id)->first();
            if ($rwTopoyo) {
                $this->saveGeometry(
                    villageId: $village->id,
                    areaLevel: 'COMMUNITY',
                    coordinates: [
                        [119.282500, -2.047500],
                        [119.288500, -2.047500],
                        [119.289237, -2.056717],
                        [119.286190, -2.056289],
                        [119.281000, -2.053000],
                        [119.282500, -2.047500],
                    ],
                    hamletId: $dusunTopoyo->id,
                    communityUnitId: $rwTopoyo->id,
                    notes: 'Batas RW 001 Dusun Topoyo'
                );

                // RT 001 & RT 002
                $rts = NeighborhoodUnit::query()->where('community_unit_id', $rwTopoyo->id)->get();
                $rt01 = $rts->firstWhere('rt', '001') ?? $rts->first();
                $rt02 = $rts->firstWhere('rt', '002') ?? $rts->skip(1)->first();

                if ($rt01) {
                    $this->saveGeometry(
                        villageId: $village->id,
                        areaLevel: 'NEIGHBORHOOD',
                        coordinates: [
                            [119.282500, -2.047500],
                            [119.285500, -2.047500],
                            [119.285500, -2.053000],
                            [119.281000, -2.053000],
                            [119.282500, -2.047500],
                        ],
                        hamletId: $dusunTopoyo->id,
                        communityUnitId: $rwTopoyo->id,
                        neighborhoodUnitId: $rt01->id,
                        notes: 'Batas RT 001 Dusun Topoyo (Kawasan Kantor Desa)'
                    );
                }

                if ($rt02) {
                    $this->saveGeometry(
                        villageId: $village->id,
                        areaLevel: 'NEIGHBORHOOD',
                        coordinates: [
                            [119.285500, -2.047500],
                            [119.288500, -2.047500],
                            [119.289237, -2.056717],
                            [119.286190, -2.056289],
                            [119.285500, -2.053000],
                            [119.285500, -2.047500],
                        ],
                        hamletId: $dusunTopoyo->id,
                        communityUnitId: $rwTopoyo->id,
                        neighborhoodUnitId: $rt02->id,
                        notes: 'Batas RT 002 Dusun Topoyo (Kawasan Sentra Niaga & Pasar)'
                    );
                }
            }
        }

        // Dusun Tabolang (Sektor Barat & Barat Laut)
        if ($dusunTabolang) {
            $this->saveGeometry(
                villageId: $village->id,
                areaLevel: 'HAMLET',
                coordinates: [
                    [119.276493, -2.050070],
                    [119.286018, -2.042135],
                    [119.286500, -2.047500],
                    [119.282500, -2.047500],
                    [119.281000, -2.053000],
                    [119.279925, -2.053930],
                    [119.276493, -2.050070],
                ],
                hamletId: $dusunTabolang->id,
                notes: 'Batas Dusun Tabolang (Sektor Barat)'
            );

            $rwTabolang = CommunityUnit::query()->where('hamlet_id', $dusunTabolang->id)->first();
            if ($rwTabolang) {
                $this->saveGeometry(
                    villageId: $village->id,
                    areaLevel: 'COMMUNITY',
                    coordinates: [
                        [119.276493, -2.050070],
                        [119.286018, -2.042135],
                        [119.286500, -2.047500],
                        [119.281000, -2.053000],
                        [119.276493, -2.050070],
                    ],
                    hamletId: $dusunTabolang->id,
                    communityUnitId: $rwTabolang->id,
                    notes: 'Batas RW 001 Dusun Tabolang'
                );

                $rts = NeighborhoodUnit::query()->where('community_unit_id', $rwTabolang->id)->get();
                $rt01 = $rts->firstWhere('rt', '001') ?? $rts->first();
                $rt02 = $rts->firstWhere('rt', '002') ?? $rts->skip(1)->first();

                if ($rt01) {
                    $this->saveGeometry(
                        villageId: $village->id,
                        areaLevel: 'NEIGHBORHOOD',
                        coordinates: [
                            [119.276493, -2.050070],
                            [119.286018, -2.042135],
                            [119.284000, -2.047500],
                            [119.278000, -2.050100],
                            [119.276493, -2.050070],
                        ],
                        hamletId: $dusunTabolang->id,
                        communityUnitId: $rwTabolang->id,
                        neighborhoodUnitId: $rt01->id,
                        notes: 'Batas RT 001 Dusun Tabolang'
                    );
                }

                if ($rt02) {
                    $this->saveGeometry(
                        villageId: $village->id,
                        areaLevel: 'NEIGHBORHOOD',
                        coordinates: [
                            [119.278000, -2.050100],
                            [119.284000, -2.047500],
                            [119.286500, -2.047500],
                            [119.282500, -2.047500],
                            [119.281000, -2.053000],
                            [119.279925, -2.053930],
                            [119.278000, -2.050100],
                        ],
                        hamletId: $dusunTabolang->id,
                        communityUnitId: $rwTabolang->id,
                        neighborhoodUnitId: $rt02->id,
                        notes: 'Batas RT 002 Dusun Tabolang'
                    );
                }
            }
        }

        // Dusun Bambamanurung (Sektor Timur & Timur Laut)
        if ($dusunBambamanurung) {
            $this->saveGeometry(
                villageId: $village->id,
                areaLevel: 'HAMLET',
                coordinates: [
                    [119.286018, -2.042135],
                    [119.291125, -2.041835],
                    [119.296016, -2.053458],
                    [119.289237, -2.056717],
                    [119.288500, -2.047500],
                    [119.286500, -2.047500],
                    [119.286018, -2.042135],
                ],
                hamletId: $dusunBambamanurung->id,
                notes: 'Batas Dusun Bambamanurung (Sektor Timur)'
            );

            $rwBambamanurung = CommunityUnit::query()->where('hamlet_id', $dusunBambamanurung->id)->first();
            if ($rwBambamanurung) {
                $this->saveGeometry(
                    villageId: $village->id,
                    areaLevel: 'COMMUNITY',
                    coordinates: [
                        [119.286018, -2.042135],
                        [119.296016, -2.053458],
                        [119.289237, -2.056717],
                        [119.286500, -2.047500],
                        [119.286018, -2.042135],
                    ],
                    hamletId: $dusunBambamanurung->id,
                    communityUnitId: $rwBambamanurung->id,
                    notes: 'Batas RW 001 Dusun Bambamanurung'
                );

                $rts = NeighborhoodUnit::query()->where('community_unit_id', $rwBambamanurung->id)->get();
                $rt01 = $rts->firstWhere('rt', '001') ?? $rts->first();
                $rt02 = $rts->firstWhere('rt', '002') ?? $rts->skip(1)->first();

                if ($rt01) {
                    $this->saveGeometry(
                        villageId: $village->id,
                        areaLevel: 'NEIGHBORHOOD',
                        coordinates: [
                            [119.286018, -2.042135],
                            [119.289500, -2.042000],
                            [119.289500, -2.052000],
                            [119.288500, -2.047500],
                            [119.286500, -2.047500],
                            [119.286018, -2.042135],
                        ],
                        hamletId: $dusunBambamanurung->id,
                        communityUnitId: $rwBambamanurung->id,
                        neighborhoodUnitId: $rt01->id,
                        notes: 'Batas RT 001 Dusun Bambamanurung (Bambamanurung Barat)'
                    );
                }

                if ($rt02) {
                    $this->saveGeometry(
                        villageId: $village->id,
                        areaLevel: 'NEIGHBORHOOD',
                        coordinates: [
                            [119.289500, -2.042000],
                            [119.291125, -2.041835],
                            [119.296016, -2.053458],
                            [119.289237, -2.056717],
                            [119.289500, -2.052000],
                            [119.289500, -2.042000],
                        ],
                        hamletId: $dusunBambamanurung->id,
                        communityUnitId: $rwBambamanurung->id,
                        neighborhoodUnitId: $rt02->id,
                        notes: 'Batas RT 002 Dusun Bambamanurung (Bambamanurung Timur)'
                    );
                }
            }
        }
    }

    private function seedTobadak(): void
    {
        $village = Village::query()->where('code', '76.06.01.2003')->first();
        if (! $village) {
            return;
        }

        // Batas Desa Tobadak
        $this->saveGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coordinates: [
                [119.325000, -2.135000],
                [119.355000, -2.135000],
                [119.358000, -2.160000],
                [119.328000, -2.162000],
                [119.325000, -2.135000],
            ],
            notes: 'Batas Wilayah Induk Desa Tobadak'
        );

        $this->seedGenericVillageHamlets($village, 119.340000, -2.148100);
    }

    private function seedBudongBudong(): void
    {
        $village = Village::query()->where('code', '76.06.04.2001')->first();
        if (! $village) {
            return;
        }

        $this->saveGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coordinates: [
                [119.220000, -2.080000],
                [119.248000, -2.080000],
                [119.250000, -2.105000],
                [119.218000, -2.102000],
                [119.220000, -2.080000],
            ],
            notes: 'Batas Wilayah Induk Desa Budong-Budong'
        );

        $this->seedGenericVillageHamlets($village, 119.233300, -2.091700);
    }

    private function seedPangale(): void
    {
        $village = Village::query()->where('code', '76.06.02.2002')->first();
        if (! $village) {
            return;
        }

        $this->saveGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coordinates: [
                [119.185000, -2.220000],
                [119.215000, -2.220000],
                [119.218000, -2.245000],
                [119.182000, -2.242000],
                [119.185000, -2.220000],
            ],
            notes: 'Batas Wilayah Induk Desa Pangale'
        );

        $this->seedGenericVillageHamlets($village, 119.200000, -2.233300);
    }

    private function seedKarossa(): void
    {
        $village = Village::query()->where('code', '76.06.05.2001')->first();
        if (! $village) {
            return;
        }

        $this->saveGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coordinates: [
                [119.400000, -1.802000],
                [119.432000, -1.802000],
                [119.435000, -1.830000],
                [119.398000, -1.828000],
                [119.400000, -1.802000],
            ],
            notes: 'Batas Wilayah Induk Desa Karossa'
        );

        $this->seedGenericVillageHamlets($village, 119.416700, -1.816700);
    }

    private function seedMahahe(): void
    {
        $village = Village::query()->where('code', '76.06.01.2001')->first();
        if (! $village) {
            return;
        }

        $this->saveGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coordinates: [
                [119.300000, -2.112000],
                [119.328000, -2.112000],
                [119.330000, -2.138000],
                [119.298000, -2.135000],
                [119.300000, -2.112000],
            ],
            notes: 'Batas Wilayah Induk Desa Mahahe'
        );

        $this->seedGenericVillageHamlets($village, 119.315000, -2.125000);
    }

    private function seedBabana(): void
    {
        $village = Village::query()->where('code', '76.06.03.2001')->first();
        if (! $village) {
            return;
        }

        $this->saveGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coordinates: [
                [119.200000, -2.052000],
                [119.228000, -2.052000],
                [119.230000, -2.078000],
                [119.198000, -2.075000],
                [119.200000, -2.052000],
            ],
            notes: 'Batas Wilayah Induk Desa Babana'
        );

        $this->seedGenericVillageHamlets($village, 119.215000, -2.065000);
    }

    /**
     * Seeds 3 contiguous, realistic hamlet boundaries for a village based on its center point.
     */
    private function seedGenericVillageHamlets(Village $village, float $centerLng, float $centerLat): void
    {
        $hamlets = Hamlet::query()->where('village_id', $village->id)->get();
        if ($hamlets->isEmpty()) {
            return;
        }

        $dx = 0.012;
        $dy = 0.010;

        // Dusun 1: Sektor Barat/Induk
        $h1 = $hamlets->firstWhere(fn ($h) => str_contains($h->name, 'Induk')) ?? $hamlets->get(0);
        if ($h1) {
            $this->saveGeometry(
                villageId: $village->id,
                areaLevel: 'HAMLET',
                coordinates: [
                    [$centerLng - $dx, $centerLat - $dy],
                    [$centerLng, $centerLat - $dy],
                    [$centerLng, $centerLat + $dy],
                    [$centerLng - $dx, $centerLat + $dy],
                    [$centerLng - $dx, $centerLat - $dy],
                ],
                hamletId: $h1->id,
                notes: 'Batas '.$h1->name
            );
        }

        // Dusun 2: Sektor Timur
        $h2 = $hamlets->firstWhere(fn ($h) => str_contains($h->name, 'Timur')) ?? $hamlets->get(1);
        if ($h2) {
            $this->saveGeometry(
                villageId: $village->id,
                areaLevel: 'HAMLET',
                coordinates: [
                    [$centerLng, $centerLat],
                    [$centerLng + $dx, $centerLat],
                    [$centerLng + $dx, $centerLat + $dy],
                    [$centerLng, $centerLat + $dy],
                    [$centerLng, $centerLat],
                ],
                hamletId: $h2->id,
                notes: 'Batas '.$h2->name
            );
        }

        // Dusun 3: Sektor Selatan/Sejahtera
        $h3 = $hamlets->firstWhere(fn ($h) => str_contains($h->name, 'Sejahtera')) ?? $hamlets->get(2);
        if ($h3) {
            $this->saveGeometry(
                villageId: $village->id,
                areaLevel: 'HAMLET',
                coordinates: [
                    [$centerLng, $centerLat - $dy],
                    [$centerLng + $dx, $centerLat - $dy],
                    [$centerLng + $dx, $centerLat],
                    [$centerLng, $centerLat],
                    [$centerLng, $centerLat - $dy],
                ],
                hamletId: $h3->id,
                notes: 'Batas '.$h3->name
            );
        }
    }

    private function saveGeometry(
        int $villageId,
        string $areaLevel,
        array $coordinates,
        ?int $hamletId = null,
        ?int $communityUnitId = null,
        ?int $neighborhoodUnitId = null,
        ?string $notes = null
    ): AdministrativeAreaGeometry {
        $geometry = [
            'type' => 'Polygon',
            'coordinates' => [$coordinates],
        ];

        $points = collect($coordinates);
        $lngs = $points->pluck(0);
        $lats = $points->pluck(1);

        $bounds = [
            'south' => round((float) $lats->min(), 7),
            'west' => round((float) $lngs->min(), 7),
            'north' => round((float) $lats->max(), 7),
            'east' => round((float) $lngs->max(), 7),
        ];

        $centerLat = round((float) $lats->average(), 7);
        $centerLng = round((float) $lngs->average(), 7);

        $existing = AdministrativeAreaGeometry::query()
            ->where('village_id', $villageId)
            ->where('area_level', $areaLevel)
            ->where('hamlet_id', $hamletId)
            ->where('community_unit_id', $communityUnitId)
            ->where('neighborhood_unit_id', $neighborhoodUnitId)
            ->where('is_current', true)
            ->first();

        if ($existing) {
            $existing->update([
                'geojson' => $geometry,
                'center_latitude' => $centerLat,
                'center_longitude' => $centerLng,
                'bounds' => $bounds,
                'source' => 'SEEDED',
                'notes' => $notes ?? $existing->notes,
                'created_by' => $this->userId,
            ]);

            return $existing;
        }

        $maxVersion = (int) AdministrativeAreaGeometry::query()
            ->where('village_id', $villageId)
            ->where('hamlet_id', $hamletId)
            ->where('neighborhood_unit_id', $neighborhoodUnitId)
            ->max('version');

        return AdministrativeAreaGeometry::query()->create([
            'uid' => (string) Str::ulid(),
            'village_id' => $villageId,
            'hamlet_id' => $hamletId,
            'community_unit_id' => $communityUnitId,
            'neighborhood_unit_id' => $neighborhoodUnitId,
            'area_level' => $areaLevel,
            'geojson' => $geometry,
            'center_latitude' => $centerLat,
            'center_longitude' => $centerLng,
            'bounds' => $bounds,
            'version' => $maxVersion + 1,
            'is_current' => true,
            'source' => 'SEEDED',
            'notes' => $notes,
            'created_by' => $this->userId,
        ]);
    }
}
