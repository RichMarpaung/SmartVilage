<?php

namespace Database\Seeders;

use App\Models\Village;
use App\Models\VillageRevenueType;
use App\Models\VillageRevenueTypeSetting;
use App\Models\VillageTaxObjectClassification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VillageRevenueTypeSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['LAND_BUILDING', 'Tanah dan Bangunan', 'LAND_BUILDING'],
            ['BUSINESS', 'Tempat Usaha', 'BUSINESS'],
            ['ADVERTISEMENT', 'Reklame', 'ADVERTISEMENT'],
            ['PARKING', 'Area Parkir', 'PARKING'],
            ['WATER', 'Pemanfaatan Air', 'WATER'],
            ['MARKET', 'Kios atau Lapak Pasar', 'MARKET'],
            ['SERVICE', 'Objek Layanan Desa', 'SERVICE'],
            ['OTHER', 'Objek Lainnya', 'OTHER'],
        ] as [$code, $name, $kind]) {
            VillageTaxObjectClassification::query()->firstOrCreate(
                ['village_id' => null, 'code' => $code],
                ['uid' => (string) Str::ulid(), 'name' => $name, 'object_kind' => $kind, 'is_active' => true],
            );
        }

        Village::query()->whereHas('hamlets')->select('id')->each(function (Village $village): void {
            VillageRevenueType::query()
                ->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $village->id))
                ->each(function (VillageRevenueType $type) use ($village): void {
                    $regional = $type->authority_type === 'REGIONAL_TAX_REFERENCE';
                    $pbbDesa = $type->code === 'PBB_DESA';
                    VillageRevenueTypeSetting::query()->firstOrCreate(
                        ['village_id' => $village->id, 'revenue_type_id' => $type->id],
                        [
                            'uid' => (string) Str::ulid(),
                            'legal_basis_source' => ($regional || $pbbDesa) ? 'MANUAL_REFERENCE' : null,
                            'legal_basis_reference' => $pbbDesa ? 'Pungutan PBB Desa' : ($regional ? 'Referensi internal pajak daerah' : null),
                            'manual_reference_reason' => $pbbDesa ? 'Pencatatan dan penerimaan PBB Desa.' : ($regional ? 'Pemantauan internal; bukan dasar pemungutan oleh desa.' : null),
                            'is_enabled' => $regional || $pbbDesa,
                            'is_payable_in_village' => $pbbDesa,
                            'review_status' => ($regional || $pbbDesa) ? 'APPROVED' : 'NEEDS_REVIEW',
                        ],
                    );
                });
        });
    }
}
