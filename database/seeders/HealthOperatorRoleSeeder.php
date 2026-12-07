<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HealthOperatorRoleSeeder extends Seeder
{
    public function run(): void
    {
        $healthView = Permission::query()->firstOrCreate(
            ['code' => 'kesehatan_penduduk.view'],
            [
                'uid' => (string) Str::ulid(),
                'module' => 'kesehatan_penduduk',
                'action' => 'view',
                'name' => 'Lihat Kesehatan Penduduk & Layanan Puskesmas',
            ],
        );

        $healthManage = Permission::query()->firstOrCreate(
            ['code' => 'kesehatan_penduduk.manage'],
            [
                'uid' => (string) Str::ulid(),
                'module' => 'kesehatan_penduduk',
                'action' => 'manage',
                'name' => 'Kelola Kesehatan Penduduk, Puskesmas & Jadwal Imunisasi',
            ],
        );

        // Role khusus Operator Puskesmas (penanggung jawab puskesmas & kesehatan wilayah kerja)
        $puskesmasRole = Role::query()->firstOrNew(['code' => 'operator_puskesmas']);
        $puskesmasRole->fill([
            'uid' => $puskesmasRole->uid ?: (string) Str::ulid(),
            'name' => 'Operator Puskesmas',
            'description' => 'Bertanggung jawab mengelola layanan Puskesmas, penyakit masyarakat, jadwal imunisasi/kegiatan kesehatan, stunting, peta faskes, serta menindaklanjuti pengaduan kesehatan di wilayah kerja Puskesmas.',
            'is_system' => true,
        ]);
        $puskesmasRole->save();

        $puskesmasPermCodes = [
            'kesehatan_penduduk.view',
            'kesehatan_penduduk.manage',
            'gis_wilayah.view',
            'gis_wilayah.manage',
            'pengaduan.view',
            'pengaduan.follow_up',
            'pengaduan.resolve',
            'pengaduan.download',
            'stunting.view',
            'stunting.individual',
            'stunting.register',
            'stunting.input',
            'stunting.submit',
            'stunting.validate',
            'stunting.correct',
            'stunting.intervene',
            'stunting.schedule',
            'stunting.educate',
            'stunting.publish',
            'stunting.export',
            'stunting.map_individual',
            'stunting.transfer',
        ];
        $puskesmasPermIds = Permission::query()->whereIn('code', $puskesmasPermCodes)->pluck('id')->all();
        $puskesmasRole->permissions()->syncWithoutDetaching($puskesmasPermIds);

        // Pastikan tenaga kesehatan lapangan (Bidan, Petugas Gizi, Kader Posyandu) bisa mengelola modul Kesehatan & Imunisasi
        foreach (['bidan', 'petugas_gizi', 'kader_posyandu'] as $code) {
            $role = Role::query()->where('code', $code)->first();
            if ($role) {
                $role->permissions()->syncWithoutDetaching([$healthView->id, $healthManage->id]);
            }
        }

        // Pastikan Operator Desa, Kasi Kesejahteraan, dan Super Admin tetap memiliki hak akses penuh Kesehatan
        foreach (['super_admin', 'operator_desa', 'kasi_kesejahteraan'] as $code) {
            $role = Role::query()->where('code', $code)->first();
            if ($role) {
                $role->permissions()->syncWithoutDetaching([$healthView->id, $healthManage->id]);
            }
        }

        // Lengkapi Kasi Kesejahteraan agar juga dapat melihat & memantau tab Stunting & Posyandu
        $kasiKesra = Role::query()->where('code', 'kasi_kesejahteraan')->first();
        if ($kasiKesra) {
            $stuntingIds = Permission::query()
                ->whereIn('code', ['stunting.view', 'stunting.individual', 'stunting.register', 'stunting.schedule', 'stunting.intervene', 'stunting.export'])
                ->pluck('id')
                ->all();
            if ($stuntingIds !== []) {
                $kasiKesra->permissions()->syncWithoutDetaching($stuntingIds);
            }
        }

        // Kepala Desa, Admin Kecamatan, Admin Kabupaten dapat memantau (read-only) kesehatan di wilayahnya
        foreach (['kepala_desa', 'admin_kecamatan', 'admin_kabupaten'] as $code) {
            $role = Role::query()->where('code', $code)->first();
            if ($role) {
                $role->permissions()->syncWithoutDetaching([$healthView->id]);
            }
        }
    }
}
