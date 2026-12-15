<?php

namespace Database\Seeders;

use App\Models\Hamlet;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageLandLegality;
use App\Models\VillageLandParcel;
use App\Models\VillageLandParcelGeometry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TobadakLandSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::query()->where('code', '76.06.01.2003')->first();
        if (! $village) {
            return;
        }

        $actor = User::query()->where('username', 'operator_desa')->first()
            ?? User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->first()
            ?? User::query()->first();

        if (! $actor) {
            return;
        }

        $hamlets = Hamlet::query()->where('village_id', $village->id)->orderBy('id')->get();
        $hamletInduk = $hamlets->first();
        $hamletTimur = $hamlets->skip(1)->first() ?? $hamletInduk;

        $residents = Resident::query()->where('village_id', $village->id)->where('life_status', 'ALIVE')->orderBy('id')->limit(5)->get();

        // 1. Bidang Tanah Milik Pemerintah Desa Tobadak (+ Tanah Kas Desa + Poligon GIS)
        $govSpecs = [
            [
                'number' => 'TBD-PEM-001',
                'doc_number' => 'TKD-TBD-001/2026',
                'location' => 'Kompleks Kantor Desa Tobadak, Jl. Poros Tobadak',
                'area_sqm' => 2400.00,
                'right_type' => 'HP',
                'use_type' => 'OFFICE',
                'cash_use' => 'OFFICE',
                'origin_type' => 'ORIGINAL',
                'dry_land_sqm' => 2400.00,
                'rice_field_sqm' => 0.00,
                'hamlet_id' => $hamletInduk?->id,
                'coords' => [[119.3388, -2.1432], [119.3396, -2.1432], [119.3396, -2.1440], [119.3388, -2.1440], [119.3388, -2.1432]],
                'clat' => -2.14360,
                'clon' => 119.33920,
            ],
            [
                'number' => 'TBD-PEM-002',
                'doc_number' => 'TKD-TBD-002/2026',
                'location' => 'Lapangan & Fasilitas Umum Desa Tobadak',
                'area_sqm' => 6500.00,
                'right_type' => 'HP',
                'use_type' => 'PUBLIC_FACILITY',
                'cash_use' => 'PUBLIC_FACILITY',
                'origin_type' => 'GOVERNMENT_AID',
                'dry_land_sqm' => 6500.00,
                'rice_field_sqm' => 0.00,
                'hamlet_id' => $hamletInduk?->id,
                'coords' => [[119.3418, -2.1435], [119.3432, -2.1435], [119.3432, -2.1448], [119.3418, -2.1448], [119.3418, -2.1435]],
                'clat' => -2.14415,
                'clon' => 119.34250,
            ],
            [
                'number' => 'TBD-PEM-003',
                'doc_number' => 'TKD-TBD-003/2026',
                'location' => 'Lahan Sawah Kas Desa, Dusun Tobadak Timur',
                'area_sqm' => 8200.00,
                'right_type' => 'HP',
                'use_type' => 'RICE_FIELD',
                'cash_use' => 'AGRICULTURE',
                'origin_type' => 'PURCHASE',
                'dry_land_sqm' => 0.00,
                'rice_field_sqm' => 8200.00,
                'hamlet_id' => $hamletTimur?->id,
                'coords' => [[119.3442, -2.1465], [119.3462, -2.1465], [119.3462, -2.1482], [119.3442, -2.1482], [119.3442, -2.1465]],
                'clat' => -2.14735,
                'clon' => 119.34520,
            ],
        ];

        foreach ($govSpecs as $spec) {
            $parcel = VillageLandParcel::query()->updateOrCreate(
                ['village_id' => $village->id, 'parcel_number' => $spec['number']],
                [
                    'uid' => VillageLandParcel::query()->where('village_id', $village->id)->where('parcel_number', $spec['number'])->value('uid') ?? (string) Str::ulid(),
                    'owner_type' => 'VILLAGE_GOVERNMENT',
                    'owner_name' => 'Pemerintah Desa '.$village->name,
                    'hamlet_id' => $spec['hamlet_id'],
                    'location_text' => $spec['location'],
                    'total_area_sqm' => $spec['area_sqm'],
                    'status' => 'VERIFIED',
                    'version' => 1,
                    'certification_status' => 'CERTIFIED',
                    'issue_status' => 'NONE',
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ],
            );

            $this->syncRightAndUse($parcel, $village->id, $spec['right_type'], $spec['use_type'], $spec['area_sqm'], $actor->id);
            $this->upsertGeometry($parcel, $village->id, $spec['coords'], $spec['clat'], $spec['clon'], $spec['area_sqm'], $actor->id);

            VillageCashLand::query()->updateOrCreate(
                ['village_id' => $village->id, 'document_type' => 'CERTIFICATE', 'document_number' => $spec['doc_number']],
                [
                    'uid' => VillageCashLand::query()->where('village_id', $village->id)->where('document_number', $spec['doc_number'])->value('uid') ?? (string) Str::ulid(),
                    'village_land_parcel_id' => $parcel->id,
                    'origin_type' => $spec['origin_type'],
                    'area_sqm' => $spec['area_sqm'],
                    'land_class' => 'I',
                    'land_right_type' => $spec['right_type'],
                    'village_purchase_sqm' => $spec['origin_type'] === 'GOVERNMENT_AID' ? 0 : $spec['area_sqm'],
                    'government_aid_sqm' => $spec['origin_type'] === 'GOVERNMENT_AID' ? $spec['area_sqm'] : 0,
                    'province_aid_sqm' => 0,
                    'regency_aid_sqm' => 0,
                    'other_acquisition_sqm' => 0,
                    'acquired_at' => '2024-01-15',
                    'rice_field_sqm' => $spec['rice_field_sqm'],
                    'dry_field_sqm' => 0,
                    'garden_sqm' => 0,
                    'pond_sqm' => 0,
                    'dry_land_sqm' => $spec['dry_land_sqm'],
                    'boundary_marked_sqm' => $spec['area_sqm'],
                    'boundary_unmarked_sqm' => 0,
                    'name_board_present_sqm' => $spec['area_sqm'],
                    'name_board_absent_sqm' => 0,
                    'hamlet_id' => $spec['hamlet_id'],
                    'location_detail' => $spec['location'],
                    'land_use' => $spec['cash_use'],
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ],
            );
        }

        // 2. Bidang Tanah Tambahan Milik Warga & Pemilik Luar Desa
        $residentOwner = $residents->skip(1)->first() ?? $residents->first();
        $privateSpecs = [
            [
                'number' => 'TBD-005',
                'owner_type' => 'INDIVIDUAL',
                'resident_id' => $residentOwner?->id,
                'owner_name' => $residentOwner?->full_name ?? 'Nasrullah Syarif',
                'external_reason' => null,
                'location' => 'Jl. Trans Sulawesi, Dusun Tobadak Induk',
                'area_sqm' => 1850.00,
                'right_type' => 'HM',
                'use_type' => 'HOUSING',
                'doc_type' => 'SHM',
                'doc_number' => 'SHM-24.06.01.2003.0051',
                'hamlet_id' => $hamletInduk?->id,
                'coords' => [[119.3360, -2.1450], [119.3371, -2.1450], [119.3371, -2.1460], [119.3360, -2.1460], [119.3360, -2.1450]],
                'clat' => -2.14550,
                'clon' => 119.33655,
            ],
            [
                'number' => 'TBD-LUAR-001',
                'owner_type' => 'EXTERNAL',
                'resident_id' => null,
                'owner_name' => 'H. Mansur Rahman (Warga Kec. Topoyo)',
                'external_reason' => 'Pemilik berdomisili di luar Desa Tobadak (Kecamatan Topoyo)',
                'location' => 'Kebun Kakao & Sawit, Dusun Tobadak Timur',
                'area_sqm' => 3600.00,
                'right_type' => 'HM',
                'use_type' => 'PLANTATION',
                'doc_type' => 'AJB',
                'doc_number' => 'AJB-112/PPAT-MT/2023',
                'hamlet_id' => $hamletTimur?->id,
                'coords' => [[119.3472, -2.1470], [119.3488, -2.1470], [119.3488, -2.1486], [119.3472, -2.1486], [119.3472, -2.1470]],
                'clat' => -2.14780,
                'clon' => 119.34800,
            ],
        ];

        foreach ($privateSpecs as $spec) {
            if ($spec['owner_type'] === 'INDIVIDUAL' && ! $spec['resident_id']) {
                $spec['owner_type'] = 'EXTERNAL';
                $spec['external_reason'] = 'Data pemilik penduduk tidak ditemukan';
            }

            $parcel = VillageLandParcel::query()->updateOrCreate(
                ['village_id' => $village->id, 'parcel_number' => $spec['number']],
                [
                    'uid' => VillageLandParcel::query()->where('village_id', $village->id)->where('parcel_number', $spec['number'])->value('uid') ?? (string) Str::ulid(),
                    'owner_type' => $spec['owner_type'],
                    'resident_id' => $spec['resident_id'],
                    'owner_name' => $spec['owner_name'],
                    'external_owner_reason' => $spec['external_reason'],
                    'hamlet_id' => $spec['hamlet_id'],
                    'location_text' => $spec['location'],
                    'total_area_sqm' => $spec['area_sqm'],
                    'status' => 'VERIFIED',
                    'version' => 1,
                    'certification_status' => 'CERTIFIED',
                    'issue_status' => 'NONE',
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ],
            );

            $this->syncRightAndUse($parcel, $village->id, $spec['right_type'], $spec['use_type'], $spec['area_sqm'], $actor->id);
            $this->upsertGeometry($parcel, $village->id, $spec['coords'], $spec['clat'], $spec['clon'], $spec['area_sqm'], $actor->id);

            $hash = hash('sha256', Str::lower($spec['doc_number']));
            if (! VillageLandLegality::query()->where('village_land_parcel_id', $parcel->id)->where('normalized_number_hash', $hash)->exists()) {
                $parcel->legalities()->create([
                    'uid' => (string) Str::ulid(),
                    'village_id' => $village->id,
                    'right_type' => $spec['right_type'],
                    'document_type' => $spec['doc_type'],
                    'document_number' => $spec['doc_number'],
                    'normalized_number_hash' => $hash,
                    'status' => 'VERIFIED_INTERNAL',
                    'current_key' => 'CURRENT',
                    'created_by' => $actor->id,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ]);
            }
        }
    }

    private function syncRightAndUse(VillageLandParcel $parcel, int $villageId, string $rightType, string $useType, float $areaSqm, int $actorId): void
    {
        if (! $parcel->rights()->exists()) {
            $parcel->rightHistory()->create([
                'right_type' => $rightType,
                'area_sqm' => $areaSqm,
                'current_key' => 'CURRENT',
                'valid_from' => now(),
                'created_by' => $actorId,
            ]);
        }

        if (! $parcel->uses()->exists()) {
            $parcel->useHistory()->create([
                'use_type' => $useType,
                'area_sqm' => $areaSqm,
                'current_key' => 'CURRENT',
                'valid_from' => now(),
                'created_by' => $actorId,
            ]);
        }
    }

    /**
     * @param  array<int, array<int, float>>  $coords
     */
    private function upsertGeometry(VillageLandParcel $parcel, int $villageId, array $coords, float $clat, float $clon, float $areaSqm, int $actorId): void
    {
        $geojson = ['type' => 'Polygon', 'coordinates' => [$coords]];
        $bounds = [
            'south' => min(array_column($coords, 1)),
            'north' => max(array_column($coords, 1)),
            'west' => min(array_column($coords, 0)),
            'east' => max(array_column($coords, 0)),
        ];

        $geom = VillageLandParcelGeometry::query()
            ->where('village_land_parcel_id', $parcel->id)
            ->where('is_current', true)
            ->first();

        if ($geom) {
            $geom->update([
                'geojson' => $geojson,
                'centroid_latitude' => $clat,
                'centroid_longitude' => $clon,
                'bounds' => $bounds,
                'calculated_area_sqm' => $areaSqm,
            ]);
        } else {
            VillageLandParcelGeometry::query()->create([
                'uid' => (string) Str::ulid(),
                'village_land_parcel_id' => $parcel->id,
                'village_id' => $villageId,
                'geojson' => $geojson,
                'centroid_latitude' => $clat,
                'centroid_longitude' => $clon,
                'bounds' => $bounds,
                'calculated_area_sqm' => $areaSqm,
                'declared_area_sqm' => $areaSqm,
                'method' => 'GPS_SURVEY',
                'accuracy_meters' => 3.5,
                'boundary_status' => 'VERIFIED',
                'overlap_status' => 'NONE',
                'version' => 1,
                'is_current' => true,
                'created_by' => $actorId,
                'verified_at' => now(),
            ]);
        }
    }
}
