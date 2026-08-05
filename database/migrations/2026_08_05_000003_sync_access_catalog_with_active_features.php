<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = PermissionCatalog::definitions();

        foreach ($definitions as $code => $definition) {
            DB::table('permissions')->where('code', $code)->update([
                'name' => $definition['name'],
                'module' => $definition['module'],
                'action' => $definition['action'],
                'updated_at' => now(),
            ]);
        }

        DB::table('permissions')
            ->whereIn('module', ['master_data', 'masyarakat', 'population', 'pelayanan_publik', 'administrasi_desa', 'laporan', 'pengaturan'])
            ->whereNotIn('code', $definitions->keys()->all())
            ->delete();

        foreach ($this->roleDescriptions() as $code => $description) {
            DB::table('roles')->where('code', $code)->update([
                'description' => $description,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // The removed permissions did not correspond to implemented actions.
        // Recreating them on rollback would expose misleading access options.
    }

    private function roleDescriptions(): array
    {
        return [
            'super_admin' => 'Mengelola seluruh sistem, wilayah, akun, role, dan hak akses.',
            'admin_kabupaten' => 'Memantau data, layanan, administrasi, dan laporan dalam cakupan kabupaten.',
            'admin_kecamatan' => 'Memantau data, layanan, administrasi, dan laporan dalam cakupan kecamatan.',
            'kepala_desa' => 'Memberi persetujuan akhir layanan, surat, dan data khusus serta memantau laporan desa.',
            'sekretaris_desa' => 'Mereview administrasi, mengelola arsip dan OCR, agenda, pengumuman, serta laporan desa.',
            'kaur_tata_usaha' => 'Petugas utama surat, disposisi, arsip digital, konfirmasi OCR, retensi, agenda, dan laporan administrasi.',
            'kasi_pemerintahan' => 'Memverifikasi perubahan data penduduk, kartu keluarga, data khusus, dan layanan kependudukan.',
            'operator_desa' => 'Mencatat dan memperbarui data penduduk, KK, data dasar keluarga, kesehatan, layanan, serta administrasi harian.',
            'petugas_loket' => 'Menerima pengajuan dan melakukan pemeriksaan awal layanan masyarakat.',
            'operator_pelayanan' => 'Memproses, memperbarui, dan memverifikasi pengajuan pelayanan publik.',
            'masyarakat' => 'Mengakses portal warga dan membuat pengajuan pelayanan publik.',
        ];
    }
};
