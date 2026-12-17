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
        $positions = [
            ['code' => 'kepala_desa', 'name' => 'Kepala Desa', 'parent_code' => null, 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 10],
            ['code' => 'sekretaris_desa', 'name' => 'Sekretaris Desa', 'parent_code' => 'kepala_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 20],
            ['code' => 'kaur_tata_usaha', 'name' => 'Kaur Tata Usaha dan Umum', 'parent_code' => 'sekretaris_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 30],
            ['code' => 'kaur_keuangan', 'name' => 'Kaur Keuangan', 'parent_code' => 'sekretaris_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 31],
            ['code' => 'kaur_perencanaan', 'name' => 'Kaur Perencanaan', 'parent_code' => 'sekretaris_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 32],
            ['code' => 'kasi_pemerintahan', 'name' => 'Kasi Pemerintahan', 'parent_code' => 'kepala_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 40],
            ['code' => 'kasi_kesejahteraan', 'name' => 'Kasi Kesejahteraan', 'parent_code' => 'kepala_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 41],
            ['code' => 'kasi_pelayanan', 'name' => 'Kasi Pelayanan', 'parent_code' => 'kepala_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 42],
            ['code' => 'kepala_dusun', 'name' => 'Kepala Dusun', 'parent_code' => 'kepala_desa', 'organization_group' => 'VILLAGE_GOVERNMENT', 'sort_order' => 50, 'allows_multiple_holders' => true],
            ['code' => 'ketua_bpd', 'name' => 'Ketua BPD', 'parent_code' => null, 'organization_group' => 'BPD', 'sort_order' => 60],
            ['code' => 'wakil_ketua_bpd', 'name' => 'Wakil Ketua BPD', 'parent_code' => 'ketua_bpd', 'organization_group' => 'BPD', 'sort_order' => 61],
            ['code' => 'sekretaris_bpd', 'name' => 'Sekretaris BPD', 'parent_code' => 'ketua_bpd', 'organization_group' => 'BPD', 'sort_order' => 62],
            ['code' => 'ketua_bidang_pemerintahan_bpd', 'name' => 'Ketua Bidang Pemerintahan & Pembinaan BPD', 'parent_code' => 'ketua_bpd', 'organization_group' => 'BPD', 'sort_order' => 63],
            ['code' => 'anggota_bidang_pemerintahan_bpd', 'name' => 'Anggota Bidang Pemerintahan & Pembinaan BPD', 'parent_code' => 'ketua_bidang_pemerintahan_bpd', 'organization_group' => 'BPD', 'sort_order' => 64, 'allows_multiple_holders' => true],
            ['code' => 'ketua_bidang_pembangunan_bpd', 'name' => 'Ketua Bidang Pembangunan & Pemberdayaan BPD', 'parent_code' => 'ketua_bpd', 'organization_group' => 'BPD', 'sort_order' => 65],
            ['code' => 'anggota_bidang_pembangunan_bpd', 'name' => 'Anggota Bidang Pembangunan & Pemberdayaan BPD', 'parent_code' => 'ketua_bidang_pembangunan_bpd', 'organization_group' => 'BPD', 'sort_order' => 66, 'allows_multiple_holders' => true],
            ['code' => 'anggota_bpd', 'name' => 'Anggota BPD', 'parent_code' => 'ketua_bpd', 'organization_group' => 'BPD', 'sort_order' => 67, 'allows_multiple_holders' => true],
            ['code' => 'operator_desa', 'name' => 'Operator Desa', 'parent_code' => null, 'organization_group' => 'OPERATIONAL', 'sort_order' => 90],
        ];

        foreach ($positions as $position) {
            unset($position['parent_code']);
            $position['uid'] = $this->uidFor(Position::class, 'code', $position['code']);
            Position::updateOrCreate(['code' => $position['code']], $position);
        }

        foreach ($positions as $position) {
            Position::query()->where('code', $position['code'])->update([
                'parent_id' => $position['parent_code']
                    ? Position::query()->where('code', $position['parent_code'])->value('id')
                    : null,
            ]);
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
            ['key' => 'app_name', 'value' => 'Mata KUAAT', 'description' => 'Nama aplikasi'],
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
