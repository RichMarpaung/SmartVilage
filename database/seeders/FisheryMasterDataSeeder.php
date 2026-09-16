<?php

namespace Database\Seeders;

use App\Models\FisheryGearType;
use App\Models\FisheryUnit;
use App\Models\FishSpecies;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FisheryMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['KG', 'Kilogram', 1], ['TON', 'Ton', 1000], ['GRAM', 'Gram', 0.001]] as [$code,$name,$factor]) {
            FisheryUnit::updateOrCreate(['code' => $code], ['name' => $name, 'factor_to_kg' => $factor, 'is_active' => true]);
        }
        foreach ([['TUNA', 'Tuna', 'CAPTURE'], ['CAKALANG', 'Cakalang', 'CAPTURE'], ['BANDENG', 'Bandeng', 'BOTH'], ['NILA', 'Nila', 'AQUACULTURE'], ['LELE', 'Lele', 'AQUACULTURE'], ['UDANG', 'Udang', 'BOTH']] as [$code,$name,$category]) {
            FishSpecies::updateOrCreate(['code' => $code], ['uid' => FishSpecies::where('code', $code)->value('uid') ?: (string) Str::ulid(), 'name' => $name, 'category' => $category, 'is_active' => true]);
        }
        foreach ([['JARING_INSANG', 'Jaring Insang'], ['PANCING', 'Pancing'], ['BUBU', 'Bubu'], ['PUKAT_CINCIN', 'Pukat Cincin']] as [$code,$name]) {
            FisheryGearType::updateOrCreate(['code' => $code], ['uid' => FisheryGearType::where('code', $code)->value('uid') ?: (string) Str::ulid(), 'name' => $name, 'is_active' => true]);
        }
    }
}
