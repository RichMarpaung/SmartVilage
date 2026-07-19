# Akun Awal Smart Village

Data akun awal menggunakan cakupan wilayah berikut:

- Provinsi: Sulawesi Selatan
- Kabupaten: Soppeng
- Kecamatan: Liliraja
- Desa: Jampu

Semua akun awal memakai password:

```text
password
```

| Portal Login         | Nama                           | Role                 | Cakupan            | Email                                   | Username             | Password   |
| -------------------- | ------------------------------ | -------------------- | ------------------ | --------------------------------------- | -------------------- | ---------- |
| `/login/super-admin` | Super Admin                    | `super_admin`        | Seluruh wilayah    | `super_admin@smart-village.test`        | `super_admin`        | `password` |
| `/login/regency`     | Admin Kabupaten Soppeng        | `admin_kabupaten`    | Kabupaten Soppeng  | `admin.kabupaten@smart-village.test`    | `admin_kabupaten`    | `password` |
| `/login/district`    | Admin Kecamatan Liliraja       | `admin_kecamatan`    | Kecamatan Liliraja | `admin.kecamatan@smart-village.test`    | `admin_kecamatan`    | `password` |
| `/login/village`     | Kepala Desa Jampu              | `kepala_desa`        | Desa Jampu         | `kepala.desa@smart-village.test`        | `kepala_desa`        | `password` |
| `/login/village`     | Sekretaris Desa Jampu          | `sekretaris_desa`    | Desa Jampu         | `sekdes@smart-village.test`             | `sekretaris_desa`    | `password` |
| `/login/village`     | Kaur Tata Usaha Desa Jampu     | `kaur_tata_usaha`    | Desa Jampu         | `kaur.tata.usaha@smart-village.test`    | `kaur_tata_usaha`    | `password` |
| `/login/village`     | Operator Desa Jampu            | `operator_desa`      | Desa Jampu         | `operator.desa@smart-village.test`      | `operator_desa`      | `password` |
| `/login/village`     | Kasi Pemerintahan Desa Jampu   | `kasi_pemerintahan`  | Desa Jampu         | `kasi.pemerintahan@smart-village.test`  | `kasi_pemerintahan`  | `password` |
| `/login/village`     | Petugas Loket Desa Jampu       | `petugas_loket`      | Desa Jampu         | `petugas.loket@smart-village.test`      | `petugas_loket`      | `password` |
| `/login/village`     | Operator Pelayanan Desa Jampu  | `operator_pelayanan` | Desa Jampu         | `operator.pelayanan@smart-village.test` | `operator_pelayanan` | `password` |

Catatan:

- Login menerima email, username, atau nomor HP.
- Portal login harus sesuai role. Contoh: akun `operator_desa` masuk melalui portal Desa.
- Seed standar tidak membuat akun `masyarakat`. Akun masyarakat dibuat melalui proses pendaftaran atau pengelolaan pengguna setelah data penduduk tersedia.
- Role dan portal masyarakat tetap tersedia; hanya akun demonya yang tidak dibuat otomatis.
