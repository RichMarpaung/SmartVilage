<?php

namespace Database\Seeders;

use App\Models\TourismCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TourismMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['NATURE' => 'Alam', 'BEACH' => 'Pantai', 'MOUNTAIN' => 'Gunung', 'WATERFALL' => 'Air Terjun', 'RIVER' => 'Sungai', 'FOREST' => 'Hutan', 'CULTURE' => 'Budaya', 'HISTORY' => 'Sejarah', 'RELIGION' => 'Religi', 'EDUCATION' => 'Edukasi', 'ARTIFICIAL' => 'Buatan'] as $code => $name) {
            $category = TourismCategory::query()->firstOrNew(['code' => $code]);
            $category->fill(['uid' => $category->uid ?? (string) Str::ulid(), 'name' => $name, 'is_active' => true])->save();
        }
    }
}
