# Dokumentasi Akun Testing Login & Alur Aplikasi Smart Village

Dokumen ini merangkum seluruh akun demo/testing yang tersedia dari seeder di proyek ini, cara login, serta skenario alur pengujian (*end-to-end*) antar peran.

---

## 1. Informasi Umum Login

- **Halaman Login**: `/login` (setelah berhasil akan diarahkan ke `/dashboard`).
- **Identitas Login**: Kolom login menerima salah satu dari **`username`**, **`email`**, atau **`phone` (No. HP)** sesuai `App\Actions\AuthenticatePortalUser::handle()`.
- **Password Default**: `password` *(kecuali akun baru yang dibuat oleh `StuntingDemoSeeder`, lihat bagian 5.3)*.
- **Rate Limiting**: Maksimal **5 kali** percobaan gagal per kombinasi identitas + IP (terkunci selama **60 detik**).
- **Urutan Prioritas Portal**: `super-admin` → `regency` (Kabupaten) → `district` (Kecamatan) → `village` (Desa) → `citizen` (Masyarakat).

### Perintah Menjalankan Seeder
Seeder demo dasar otomatis berjalan pada environment `local` atau `testing`:
```bash
php artisan db:seed
```
Untuk menjalankan seeder tambahan secara spesifik:
```bash
php artisan db:seed --class=TopoyoKasiKaurSeeder
php artisan db:seed --class=HealthProgramDemoSeeder
php artisan db:seed --class=StuntingDemoSeeder
php artisan db:seed --class=TobadakMappingDemoSeeder
```

---

## 2. Akun Dasar — Desa Jampu, Kec. Liliraja, Kab. Soppeng (`UserSeeder`)

Otomatis dibuat oleh `DatabaseSeeder` → `DemoSeeder` → `UserSeeder` di environment `local` dan `testing`.  
**Password semua akun**: `password`

| Role | Nama | Username | Email | No. HP | Scope | Portal |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `super_admin` | Super Admin | `super_admin` | `super_admin@smart-village.test` | `081234567801` | Global (`null`) | `super-admin` |
| `admin_kabupaten` | Admin Kabupaten Soppeng | `admin_kabupaten` | `admin.kabupaten@smart-village.test` | `081234567802` | Kab. Soppeng (`73.12`) | `regency` |
| `admin_kecamatan` | Admin Kecamatan Liliraja | `admin_kecamatan` | `admin.kecamatan@smart-village.test` | `081234567803` | Kec. Liliraja (`73.12.02`) | `district` |
| `kepala_desa` | Kepala Desa Jampu | `kepala_desa` | `kepala.desa@smart-village.test` | `081234567804` | Desa Jampu (`73.12.02.2005`) | `village` |
| `sekretaris_desa` | Sekretaris Desa Jampu | `sekretaris_desa` | `sekdes@smart-village.test` | `081234567805` | Desa Jampu | `village` |
| `kaur_tata_usaha` | Kaur Tata Usaha Desa Jampu | `kaur_tata_usaha` | `kaur.tata.usaha@smart-village.test` | `081234567806` | Desa Jampu | `village` |
| `operator_desa` | Operator Desa Jampu | `operator_desa` | `operator.desa@smart-village.test` | `081234567807` | Desa Jampu | `village` |
| `kasi_pemerintahan` | Kasi Pemerintahan Desa Jampu | `kasi_pemerintahan` | `kasi.pemerintahan@smart-village.test` | `081234567808` | Desa Jampu | `village` |
| `petugas_loket` | Petugas Loket Desa Jampu | `petugas_loket` | `petugas.loket@smart-village.test` | `081234567809` | Desa Jampu | `village` |
| `operator_pelayanan` | Operator Pelayanan Desa Jampu | `operator_pelayanan` | `operator.pelayanan@smart-village.test` | `081234567810` | Desa Jampu | `village` |
| `masyarakat` | Warga Desa Jampu | `masyarakat` | `masyarakat@smart-village.test` | `081234567811` | Penduduk NIK `7312020101900001` | `citizen` |

> **Catatan**: `TestCitizenSeeder` juga memperbarui akun `masyarakat@smart-village.test` dengan data yang sama (No. HP `081234567899`).

---

## 3. Akun Kabupaten Mamuju Tengah (`DemoSeeder` di env `local`)

Otomatis dibuat saat `APP_ENV=local` melalui `MamujuTengahOpdSeeder` dan `MamujuTengahVillageAccountSeeder`.  
**Password semua akun**: `password`

### 3.1 Akun Utama Kabupaten & Desa Topoyo (`MamujuTengahOpdSeeder`)

| Role | Nama | Username | Email | No. HP | Scope |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `admin_kabupaten` | Admin Kabupaten Mamuju Tengah | `admin_mamuju_tengah` | `admin.kabupaten@mamujutengah.test` | `082195000001` | Kab. Mamuju Tengah (`76.06`) |
| `sekretaris_desa` | Sekretaris Desa Topoyo | `sekdes_topoyo` | `sekdes.topoyo@mamujutengah.test` | `082195000002` | Desa Topoyo (`76.06.04.2002`) |
| `operator_desa` | Operator Desa Topoyo | `operator_topoyo` | `operator.topoyo@mamujutengah.test` | `082195000003` | Desa Topoyo |
| `masyarakat` | Warga Desa Topoyo | `warga_topoyo` | `warga.topoyo@mamujutengah.test` | `082195000004` | Penduduk Desa Topoyo |

### 3.2 Akun Admin Kecamatan (5 Kecamatan) (`MamujuTengahVillageAccountSeeder`)

Role: `admin_kecamatan` | Portal: `district` | Password: `password`

| Kecamatan | Username | Email |
| :--- | :--- | :--- |
| Tobadak (`76.06.01`) | `admin_kec_tobadak` | `admin.kec.tobadak@mamujutengah.test` |
| Pangale (`76.06.02`) | `admin_kec_pangale` | `admin.kec.pangale@mamujutengah.test` |
| Budong-Budong (`76.06.03`) | `admin_kec_budong_budong` | `admin.kec.budong_budong@mamujutengah.test` |
| Topoyo (`76.06.04`) | `admin_kec_topoyo` | `admin.kec.topoyo@mamujutengah.test` |
| Karossa (`76.06.05`) | `admin_kec_karossa` | `admin.kec.karossa@mamujutengah.test` |

### 3.3 Akun Perangkat Desa — 54 Desa (`MamujuTengahVillageAccountSeeder`)

Untuk setiap desa di Kabupaten Mamuju Tengah, dibuat **9 akun** dengan pola:
- **Username**: `<prefix>_<slug_desa>` (contoh untuk Desa Topoyo: `kades_topoyo`, untuk Polo Pangale: `kades_polo_pangale`)
- **Email**: `<prefix>.<slug_desa>@mamujutengah.test` (contoh: `kades.topoyo@mamujutengah.test`)
- **Password**: `password`

Daftar `<prefix>` dan Role:

| Prefix | Role | Jabatan |
| :--- | :--- | :--- |
| `operator` | `operator_desa` | Operator Desa |
| `kades` | `kepala_desa` | Kepala Desa |
| `sekdes` | `sekretaris_desa` | Sekretaris Desa |
| `kasipem` | `kasi_pemerintahan` | Kasi Pemerintahan |
| `kasikesra` | `kasi_kesejahteraan` | Kasi Kesejahteraan |
| `kasipel` | `kasi_pelayanan` | Kasi Pelayanan |
| `kaurtu` | `kaur_tata_usaha` | Kaur Tata Usaha |
| `kaurkeu` | `kaur_keuangan` | Kaur Keuangan |
| `kaurren` | `kaur_perencanaan` | Kaur Perencanaan |

### 3.4 Akun OPD Kabupaten Mamuju Tengah (`MamujuTengahOpdSeeder`)

Setiap OPD memiliki 1 akun **Operator OPD** (`operator_dinas`) dan beberapa akun **Petugas Bidang** (`petugas_dinas`) yang login ke portal `regency`.  
- **Operator OPD**: username `operator_<short>`, email `operator.<short>@mamujutengah.test`
- **Petugas Bidang**: username `bidang_<short>_<kode_bidang>`, email `bidang.<short>.<kode_bidang>@mamujutengah.test`
- **Password**: `password`

| Instansi OPD | `<short>` | Username Operator | Kode Bidang (`<kode_bidang>`) |
| :--- | :--- | :--- | :--- |
| Dinas Pekerjaan Umum dan Penataan Ruang | `pupr` | `operator_pupr` | `bina_marga`, `cipta_karya`, `sumber_daya_air` |
| Dinas Kesehatan | `dinkes` | `operator_dinkes` | `pelayanan_kesehatan`, `kesmas_gizi`, `p2p` |
| Dinas Pendidikan dan Kebudayaan | `disdikbud` | `operator_disdikbud` | `paud_dikdas`, `kebudayaan_ketenagaan` |
| Dinas Ketahanan Pangan dan Pertanian | `dkpp` | `operator_dkpp` | `tanaman_perkebunan`, `pangan_peternakan` |
| Dinas Penanaman Modal & PTSP | `dpmptsp` | `operator_dpmptsp` | `perizinan_berusaha`, `penanaman_modal` |
| Dinas Pemberdayaan Masyarakat dan Desa | `pmd` | `operator_pmd` | `pemerintahan_desa`, `pemberdayaan_masyarakat` |
| Dinas Sosial | `dinsos` | `operator_dinsos` | `linjamsos`, `rehsos` |
| Dinas Lingkungan Hidup | `dlh` | `operator_dlh` | `persampahan_limbah`, `tata_lingkungan` |
| Dinas Perkimtan | `perkimtan` | `operator_perkimtan` | `perumahan_permukiman`, `pertanahan_psu` |
| Dinas Kepemudaan, Olahraga & Pariwisata | `dispora` | `operator_dispora` | `kepemudaan_olahraga`, `pariwisata_ekraf` |
| Dinas Perhubungan | `dishub` | `operator_dishub` | `lalu_lintas`, `keselamatan_perlengkapan` |
| Dinas Perikanan | `perikanan` | `operator_perikanan` | `perikanan_tangkap`, `perikanan_budidaya` |
| Dinas Dukcapil | `dukcapil` | `operator_dukcapil` | `pendaftaran_penduduk`, `pencatatan_sipil` |
| Dinas Kominfopers | `kominfo` | `operator_kominfo` | `egov_telekomunikasi`, `ikp_statistik` |
| Dinas P3AP2KB | `p3ap2kb` | `operator_p3ap2kb` | `ppa`, `dalduk_kb` |
| Dinas Perpustakaan dan Kearsipan | `perpustakaan` | `operator_perpustakaan` | `perpustakaan_literasi`, `kearsipan` |
| Dinas Transmigrasi dan Tenaga Kerja | `transnaker` | `operator_transnaker` | `tenaga_kerja`, `transmigrasi` |

---

## 4. Akun Demo Routing Pengaduan — Desa Jampu (`ComplaintRoutingDemoSeeder`)

Otomatis dibuat di env `local`. Role: `petugas_pengaduan_demo` | Portal: `village` | Password: `password`

| Instansi Tujuan | Username | Email |
| :--- | :--- | :--- |
| Dinas PUPR | `demo_pengaduan_pupr_jampu` | `demo.pengaduan.pupr.jampu@smart-village.test` |
| Dinas Perhubungan | `demo_pengaduan_dishub_jampu` | `demo.pengaduan.dishub.jampu@smart-village.test` |
| Puskesmas | `demo_pengaduan_puskesmas_jampu` | `demo.pengaduan.puskesmas.jampu@smart-village.test` |
| Dinas Damkar | `demo_pengaduan_damkar_jampu` | `demo.pengaduan.damkar.jampu@smart-village.test` |
| BPBD | `demo_pengaduan_bpbd_jampu` | `demo.pengaduan.bpbd.jampu@smart-village.test` |

---

## 5. Akun dari Seeder Tambahan (Manual)

Seeder berikut tidak dipanggil otomatis oleh `DemoSeeder`, jalankan manual bila ingin menguji modul terkait.

### 5.1 Kasi & Kaur Desa Topoyo Lengkap dengan SK Jabatan (`TopoyoKasiKaurSeeder`)
Membuat/memperbarui 6 akun Kasi & Kaur Desa Topoyo sekaligus menghubungkannya ke `VillageOfficialAssignment` dan `OfficialAccessGrant`.  
**Password**: `password`

- `kaurtu_topoyo` (`kaurtu.topoyo@mamujutengah.test`, HP `082195000005`) — Kaur Tata Usaha dan Umum
- `kaurkeu_topoyo` (`kaurkeu.topoyo@mamujutengah.test`, HP `082195000006`) — Kaur Keuangan
- `kaurren_topoyo` (`kaurren.topoyo@mamujutengah.test`, HP `082195000007`) — Kaur Perencanaan
- `kasipem_topoyo` (`kasipem.topoyo@mamujutengah.test`, HP `082195000008`) — Kasi Pemerintahan
- `kasikesra_topoyo` (`kasikesra.topoyo@mamujutengah.test`, HP `082195000009`) — Kasi Kesejahteraan
- `kasipel_topoyo` (`kasipel.topoyo@mamujutengah.test`, HP `082195000010`) — Kasi Pelayanan

### 5.2 Program Kesehatan Desa Topoyo (`HealthProgramDemoSeeder`)
**Password**: `password`

| Role | Username | Email | No. HP | Portal |
| :--- | :--- | :--- | :--- | :--- |
| `operator_puskesmas` | `operator_puskesmas_topoyo` | `operator.puskesmas.topoyo@mamujutengah.test` | `082295900001` | `district` |
| `bidan` | `bidan_topoyo` | `bidan.topoyo@mamujutengah.test` | `082295900002` | `village` |
| `kader_posyandu` | `kader_posyandu_topoyo` | `kader.posyandu.topoyo@mamujutengah.test` | `082295900003` | `village` |

### 5.3 Modul Stunting — Topoyo & Tobadak (`StuntingDemoSeeder`)
> **Perhatian Password**: `StuntingDemoSeeder` menggunakan `firstOrCreate` dengan password **`Password123!`** (bukan `password`) jika username tersebut belum ada di database.

| Desa | Role | Username | Email | Password (jika dibuat baru) |
| :--- | :--- | :--- | :--- | :--- |
| Topoyo | `kader_posyandu` | `kader_topoyo` | `kader_topoyo@smartvillage.local` | `Password123!` |
| Topoyo | `bidan` | `bidan_topoyo` | `bidan_topoyo@smartvillage.local` | `Password123!` |
| Topoyo | `petugas_gizi` | `gizi_topoyo` | `gizi_topoyo@smartvillage.local` | `Password123!` |
| Tobadak | `kader_posyandu` | `kader_tobadak` | `kader_tobadak@smartvillage.local` | `Password123!` |
| Tobadak | `bidan` | `bidan_tobadak` | `bidan_tobadak@smartvillage.local` | `Password123!` |
| Tobadak | `petugas_gizi` | `gizi_tobadak` | `gizi_tobadak@smartvillage.local` | `Password123!` |

*(Catatan: Jika `HealthProgramDemoSeeder` dijalankan terlebih dahulu, `bidan_topoyo` sudah ada dengan email `bidan.topoyo@mamujutengah.test` dan password `password`.)*

### 5.4 Pemetaan & Spasial Desa Tobadak (`TobadakMappingDemoSeeder`)
**Password**: `password`

| Role | Username | Email | No. HP | Portal |
| :--- | :--- | :--- | :--- | :--- |
| `operator_desa` | `operator_tobadak` | `operator.tobadak@mamujutengah.test` | `082395880001` | `village` |
| `kepala_desa` | `kades_tobadak` | `kades.tobadak@mamujutengah.test` | `082395880002` | `village` |
| `kasi_kesejahteraan` | `kasikesra_tobadak` | `kasikesra.tobadak@mamujutengah.test` | `082395880003` | `village` |
| `operator_puskesmas` | `operator_puskesmas_tobadak` | `operator.puskesmas.tobadak@mamujutengah.test` | `082395880004` | `district` |
| `masyarakat` | `warga_tobadak` | `warga.tobadak@mamujutengah.test` | `082395880099` | `citizen` |

---

## 6. Skenario Alur Testing (*End-to-End*)

### Alur 1: Pengajuan Pelayanan Publik & Surat (Desa Jampu)
1. **Warga (`masyarakat`)**: Login ke portal warga → buat permohonan layanan/surat publik.
2. **Loket / Pelayanan (`petugas_loket` / `operator_pelayanan`)**: Login ke portal desa → terima dan periksa kelengkapan berkas pengajuan.
3. **Verifikasi Teknis (`sekretaris_desa` / `kaur_tata_usaha`)**: Review draf surat/dokumen.
4. **Persetujuan Akhir (`kepala_desa`)**: Setujui dan tanda tangani/sahkan pengajuan.
5. **Warga (`masyarakat`)**: Cek status pengajuan berubah menjadi selesai dan unduh hasil dokumen.

### Alur 2: Pengaduan Masyarakat & Eskalasi ke OPD (Desa Topoyo / Mamuju Tengah)
1. **Warga (`warga_topoyo`)**: Login → kirim pengaduan baru (misal kategori *Infrastruktur* atau *Perumahan & Permukiman*).
2. **Desa (`operator_topoyo` / `sekdes_topoyo`)**: Login → verifikasi pengaduan dan teruskan (*route*) ke OPD terkait sesuai aturan routing.
3. **Operator OPD (`operator_pupr`)**: Login ke portal kabupaten → terima pengaduan masuk dan disposisikan ke bidang teknis.
4. **Petugas Bidang (`bidang_pupr_bina_marga`)**: Login → tindak lanjuti pengaduan hingga status selesai (*resolved*).
5. **Monitoring (`admin_kec_topoyo` / `admin_mamuju_tengah`)**: Pantau SLA dan rekap pengaduan di tingkat kecamatan/kabupaten.

### Alur 3: Administrasi Kependudukan & Keuangan Desa (Topoyo / Jampu)
1. **Operator Desa (`operator_topoyo` / `operator_desa`)**: Tambah atau ubah data penduduk, kartu keluarga, dan mutasi.
2. **Kasi Pemerintahan (`kasipem_topoyo` / `kasi_pemerintahan`)**: Verifikasi perubahan data penduduk.
3. **Kaur Keuangan (`kaurkeu_topoyo`)**: Kelola APBDes, transaksi kas, dan buku inventaris & kekayaan desa (*Keuangan Desa → Inventaris & Kekayaan Desa*).
4. **Sekdes & Kades (`sekdes_topoyo`, `kades_topoyo`)**: Review dan setujui laporan administrasi/keuangan desa.

### Alur 4: Kesehatan & Penanganan Stunting (Desa Topoyo)
*(Pastikan `HealthProgramDemoSeeder` dan/atau `StuntingDemoSeeder` sudah dijalankan)*
1. **Kader Posyandu (`kader_posyandu_topoyo` / `kader_topoyo`)**: Catat sesi posyandu dan pengukuran balita/ibu hamil.
2. **Bidan / Petugas Gizi (`bidan_topoyo` / `gizi_topoyo`)**: Validasi klinis pengukuran dan tentukan intervensi/tindak lanjut.
3. **Operator Puskesmas (`operator_puskesmas_topoyo`)**: Pantau cakupan program kesehatan tingkat kecamatan.
4. **Kepala Desa (`kades_topoyo`)**: Pantau dashboard ringkasan stunting desa.

### Alur 5: Pendaftaran Mandiri Warga (*Self-Registration*)
1. Buka `/login` → klik pendaftaran masyarakat → unggah foto KTP, isi NIK, No. KK, email, dan password.
2. Sistem membuat akun berstatus tidak aktif (`is_active = false`) dan mengarahkan ke halaman status pendaftaran.
3. **Operator Desa (`operator_desa` / `operator_topoyo`)**: Login → verifikasi dan setujui pendaftaran warga.
4. Warga kini dapat login menggunakan email/username dan password yang didaftarkan.
