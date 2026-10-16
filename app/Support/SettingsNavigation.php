<?php

namespace App\Support;

use App\Models\User;

class SettingsNavigation
{
    public static function items(?User $actor): array
    {
        if (! $actor || ! $actor->is_active || $actor->isCitizen()) {
            return [];
        }
        $items = [];
        if ($actor->hasPermission('profil_desa.manage') || $actor->hasPermission('profil_desa.approve')) {
            if ($actor->hasPermission('profil_desa.manage') && $actor->hasPermission('profil_desa.view')) {
                $items[] = ['key' => 'settings_profile', 'label' => 'Profil & Logo Desa', 'icon' => 'building', 'description' => 'Logo, identitas desa, alamat kantor, kontak, visi, dan misi.'];
            }
            if ($actor->hasPermission('profil_desa.view')) {
                $items[] = ['key' => 'settings_letters', 'label' => 'Template & Tanda Tangan', 'icon' => 'file', 'description' => 'Template kop, logo, teks surat, tata letak, dan QR tanda tangan pejabat.'];
            }
            $items[] = ['key' => 'public_service_numbers', 'label' => 'Nomor Surat', 'icon' => 'file', 'description' => 'Kode klasifikasi, format nomor, dan nomor urut setiap tahun.'];
            $items[] = ['key' => 'public_service_workflows', 'label' => 'Alur Surat', 'icon' => 'check', 'description' => 'Jabatan pemeriksa, penandatangan, dan pengalihan tugas surat.'];
        }
        if ($actor->hasPermission('pengaduan.configure') && $actor->hasPermission('pengaduan.view')) {
            $items[] = ['key' => 'complaint_settings', 'label' => 'Tujuan & SLA Pengaduan', 'icon' => 'bell', 'description' => 'Tujuan pengaduan dan batas waktu penanganan.'];
        }
        if ($actor->hasPermission('master_data.view')) {
            $items[] = ['key' => 'master_references', 'label' => 'Referensi Sistem', 'icon' => 'folder', 'description' => 'Pilihan referensi yang digunakan dalam formulir aplikasi.'];
        }
        if ($actor->hasPermission('pajak_retribusi.view') && $actor->hasPermission('pajak_retribusi.configure')) {
            $items[] = ['key' => 'master_revenue_types', 'label' => 'Jenis Pungutan', 'icon' => 'chart', 'description' => 'Jenis pungutan, tarif, dan pemetaan keuangan desa.'];
        }
        if ($actor->activeRoleCode() === 'super_admin') {
            $items[] = ['key' => 'settings_regional_logos', 'label' => 'Logo Provinsi & Kabupaten/Kota', 'icon' => 'building', 'description' => 'Logo resmi wilayah untuk kop surat desa, dikelola oleh superadmin.'];
            $items[] = ['key' => 'user_roles', 'label' => 'Role & Hak Akses', 'icon' => 'shield', 'description' => 'Role pengguna dan izin untuk setiap fitur.'];
            $items[] = ['key' => 'user_permissions', 'label' => 'Permission', 'icon' => 'lock', 'description' => 'Daftar izin akses yang tersedia dalam sistem.'];
        }

        return $items;
    }
}
