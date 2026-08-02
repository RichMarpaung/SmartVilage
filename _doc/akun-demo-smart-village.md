# Akun Demo Smart Village

Dokumen ini mengikuti akun yang dibuat oleh `DatabaseSeeder` dan hak akses pada
`RolePermissionSeeder`.

Data akun awal menggunakan cakupan wilayah berikut:

- Provinsi: Sulawesi Selatan
- Kabupaten: Soppeng
- Kecamatan: Liliraja
- Desa: Jampu

Semua akun awal memakai password:

```text
password
```

Semua akun masuk melalui **satu halaman login di `/`** — tidak ada lagi pemilihan
portal. Sistem otomatis mengenali role akun dan mengarahkan ke dashboard yang
sesuai (kolom "Dashboard Tujuan" di bawah).

| Dashboard Tujuan      | Nama                          | Role                 | Cakupan            | Email                                   | Username             |
| --------------------- | ----------------------------- | -------------------- | ------------------ | --------------------------------------- | -------------------- |
| Super Admin           | Super Admin                   | `super_admin`        | Seluruh wilayah    | `super_admin@smart-village.test`        | `super_admin`        |
| Monitoring Kabupaten  | Admin Kabupaten Soppeng       | `admin_kabupaten`    | Kabupaten Soppeng  | `admin.kabupaten@smart-village.test`    | `admin_kabupaten`    |
| Dashboard Kecamatan   | Admin Kecamatan Liliraja      | `admin_kecamatan`    | Kecamatan Liliraja | `admin.kecamatan@smart-village.test`    | `admin_kecamatan`    |
| Dashboard Desa        | Kepala Desa Jampu             | `kepala_desa`        | Desa Jampu         | `kepala.desa@smart-village.test`        | `kepala_desa`        |
| Dashboard Desa        | Sekretaris Desa Jampu         | `sekretaris_desa`    | Desa Jampu         | `sekdes@smart-village.test`             | `sekretaris_desa`    |
| Dashboard Desa        | Kaur Tata Usaha Desa Jampu    | `kaur_tata_usaha`    | Desa Jampu         | `kaur.tata.usaha@smart-village.test`    | `kaur_tata_usaha`    |
| Dashboard Desa        | Operator Desa Jampu           | `operator_desa`      | Desa Jampu         | `operator.desa@smart-village.test`      | `operator_desa`      |
| Dashboard Desa        | Kasi Pemerintahan Desa Jampu  | `kasi_pemerintahan`  | Desa Jampu         | `kasi.pemerintahan@smart-village.test`  | `kasi_pemerintahan`  |
| Dashboard Desa        | Petugas Loket Desa Jampu      | `petugas_loket`      | Desa Jampu         | `petugas.loket@smart-village.test`      | `petugas_loket`      |
| Dashboard Desa        | Operator Pelayanan Desa Jampu | `operator_pelayanan` | Desa Jampu         | `operator.pelayanan@smart-village.test` | `operator_pelayanan` |
| Portal Warga          | Warga Desa Jampu              | `masyarakat`         | Desa Jampu         | `masyarakat@smart-village.test`         | `masyarakat`         |

## Skenario Demo Pelayanan Publik

Modul Pelayanan Publik menyatukan permohonan Surat Kelahiran, Surat Kematian,
dan Pindah Datang/Keluar. Gunakan akun berikut untuk mencoba alurnya:

| Tahap | Akun | Akses utama |
| ----- | ---- | ----------- |
| Monitoring seluruh wilayah | `super_admin`, `admin_kabupaten`, atau `admin_kecamatan` | Dashboard, semua permohonan, dan dokumen terbit sesuai cakupan akun |
| Input melalui loket | `petugas_loket` | Membuat permohonan untuk masyarakat dan memverifikasi berkas |
| Operasional pelayanan | `operator_pelayanan` | Dashboard Pelayanan, semua permohonan, verifikasi berkas, perbaikan data, dan dokumen terbit |
| Verifikasi sekretariat | `sekretaris_desa` | Memeriksa dan memverifikasi permohonan pelayanan Desa Jampu |
| Persetujuan akhir | `kepala_desa` | Meninjau antrean Menunggu Persetujuan dan memberikan keputusan akhir |

Status yang digunakan pada implementasi saat ini:

```text
PENDING  -> Menunggu Verifikasi
VERIFIED -> Menunggu Persetujuan Kepala Desa
APPROVED -> Dokumen Terbit
REJECTED -> Perlu Perbaikan
```

Persetujuan Kepala Desa bersifat opsional. Operator atau pejabat yang memiliki
kewenangan dapat menerbitkan surat setelah verifikasi, atau meneruskannya kepada
Kepala Desa jika persetujuan akhir diperlukan.

## Akun Masyarakat

Akun `masyarakat` dibuat oleh seed standar dan terhubung ke Data Penduduk Desa
Jampu dengan NIK `7312020101900001`. Akun ini dapat digunakan untuk mengajukan
Surat Kelahiran, Surat Kematian, dan Surat Pindah Keluar melalui portal warga.

Catatan:

- Login menerima email, username, atau nomor HP.
- Tidak perlu memilih portal — sistem menentukan dashboard dari role akun. Jika sebuah akun memiliki lebih dari satu role, prioritasnya: Super Admin > Kabupaten > Kecamatan > Desa > Masyarakat.
- Centang "Ingat saya" agar sesi dipulihkan otomatis saat kembali membuka `/`.
- Untuk data produksi, akun masyarakat tetap sebaiknya dibuat melalui proses pendaftaran atau pengelolaan pengguna setelah Data Penduduk tersedia.
- Daftar layanan demo dibatasi pada tiga layanan yang disebutkan dalam dokumentasi sistem; layanan lain belum ditetapkan.
