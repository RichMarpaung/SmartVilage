<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UmkmMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['FOOD', 'Makanan dan Minuman'], ['TRADE', 'Perdagangan'], ['HANDICRAFT', 'Kerajinan'],
            ['AGRICULTURE', 'Pengolahan Hasil Pertanian'], ['FISHERY', 'Pengolahan Hasil Perikanan'],
            ['FASHION', 'Fashion'], ['SERVICE', 'Jasa'], ['TOURISM', 'Ekonomi Kreatif dan Pariwisata'],
            ['OTHER', 'Lainnya'],
        ] as [$code, $name]) {
            BusinessCategory::query()->updateOrCreate(['code' => $code], [
                'uid' => BusinessCategory::query()->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                'name' => $name, 'is_active' => true,
            ]);
        }

        foreach ([
            ['FOOD', 'Makanan'], ['BEVERAGE', 'Minuman'], ['HANDICRAFT', 'Kerajinan'], ['FASHION', 'Fashion'],
            ['AGRICULTURE_PRODUCT', 'Produk Olahan Pertanian'], ['FISHERY_PRODUCT', 'Produk Olahan Perikanan'],
            ['HOUSEHOLD', 'Kebutuhan Rumah Tangga'], ['SERVICE', 'Jasa'], ['OTHER', 'Lainnya'],
        ] as [$code, $name]) {
            ProductCategory::query()->updateOrCreate(['code' => $code], [
                'uid' => ProductCategory::query()->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                'name' => $name, 'is_active' => true,
            ]);
        }
    }
}
