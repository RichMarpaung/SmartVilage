<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\Position;
use App\Models\SystemReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'kepala_desa', 'name' => 'Kepala Desa'],
            ['code' => 'sekretaris_desa', 'name' => 'Sekretaris Desa'],
            ['code' => 'kaur_tata_usaha', 'name' => 'Kaur Tata Usaha'],
            ['code' => 'kasi_pemerintahan', 'name' => 'Kasi Pemerintahan'],
            ['code' => 'operator_desa', 'name' => 'Operator Desa'],
        ] as $position) {
            $position['uid'] = $this->uidFor(Position::class, 'code', $position['code']);
            Position::updateOrCreate(['code' => $position['code']], $position);
        }

        foreach ([
            ['code' => 'kantor_desa', 'name' => 'Kantor Desa', 'type' => 'desa'],
            ['code' => 'kecamatan', 'name' => 'Kantor Kecamatan', 'type' => 'kecamatan'],
            ['code' => 'kabupaten', 'name' => 'Pemerintah Kabupaten', 'type' => 'kabupaten'],
        ] as $institution) {
            $institution['uid'] = $this->uidFor(Institution::class, 'code', $institution['code']);
            Institution::updateOrCreate(['code' => $institution['code']], $institution);
        }

        foreach ([
            ['key' => 'app_name', 'value' => 'Smart Village', 'description' => 'Nama aplikasi'],
            ['key' => 'default_timezone', 'value' => 'Asia/Makassar', 'description' => 'Zona waktu default'],
        ] as $reference) {
            $reference['uid'] = $this->uidFor(SystemReference::class, 'key', $reference['key']);
            SystemReference::updateOrCreate(['key' => $reference['key']], $reference);
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function uidFor(string $model, string $column, string $value): string
    {
        return $model::query()->where($column, $value)->value('uid') ?? (string) Str::ulid();
    }
}
