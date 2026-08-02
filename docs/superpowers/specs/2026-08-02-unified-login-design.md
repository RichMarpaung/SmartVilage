# Unified Login — Design

**Tanggal:** 2 Agustus 2026
**Status:** Disetujui user (brainstorming session)

## Latar Belakang

Alur login saat ini bertingkat tiga: halaman role-picker (`/`) → halaman login per-portal (`/login/{role}`) → dashboard. Pemilihan portal di depan redundan karena role setiap akun sudah tersimpan di database, dan salah pilih portal menghasilkan error `PORTAL_ROLE_MISMATCH` yang membingungkan user sekaligus membocorkan informasi keanggotaan portal.

Data saat ini: setiap akun punya tepat satu role (11 akun demo). Tabel pivot `role_user` tetap many-to-many, jadi backend butuh aturan deterministik untuk kasus multi-role di masa depan.

## Keputusan

Login disatukan menjadi satu form di halaman `/`. User tidak pernah memilih role — akun yang menentukan portal dan dashboard tujuan.

## Alur Baru

1. User membuka `/`. Layout halaman role-picker dipertahankan: hero desa di kiri (tidak berubah), panel kanan diganti dari grid kartu role menjadi **form login terpadu**: input identitas (email/username/HP), input password, tombol Masuk.
2. Submit → `POST /login` (tanpa parameter role).
3. Backend memverifikasi kredensial, mengambil role user, memetakan role → portal, mengisi session, redirect ke dashboard.

## Perubahan Teknis

### `app/Actions/AuthenticatePortalUser.php`
- `handle()` tidak lagi menerima parameter `$portal`; hanya `$login` dan `$password`.
- Validasi `PORTAL_ROLE_MISMATCH` dihapus (tidak relevan lagi).
- Portal ditentukan dari role user via mapping kebalikan `PORTALS` (role code → portal key).
- **Aturan prioritas multi-role** (diam-diam, tanpa UI): `super-admin` > `regency` > `district` > `village` > `citizen`. Role pertama yang cocok berdasarkan urutan prioritas portal menentukan portal aktif.
- `LoginAudit.portal` diisi dari portal yang terdeteksi; untuk percobaan gagal (kredensial salah / akun nonaktif) diisi nilai netral `unified` karena portal belum bisa ditentukan.
- Return berubah menjadi `[$user, $roleCode, $portal]`.

### `routes/web.php`
- Route `GET /login/{role}` dan `POST /login/{role}` dihapus, diganti satu `POST /login` (`login.submit`).
- Definisi `$portalRoles` di routes dihapus (data label/icon kartu tidak dipakai lagi; label portal tetap ada di `AuthenticatePortalUser::PORTALS`).
- Session keys (`smart_village_role`, `smart_village_role_code`, dst.) tetap sama, diisi dari hasil deteksi otomatis.

### View
- `resources/views/livewire/role-picker.blade.php` (atau `pages/role-picker.blade.php`): panel kanan — grid kartu role + search "Cari peran" diganti form login. Gaya visual dipertahankan: kartu putih rounded, aksen hijau, ornamen daun, komponen `<x-input>`/`<x-button>` yang sudah ada.
- `resources/views/pages/login.blade.php` dan `resources/views/livewire/login-form.blade.php` dihapus beserta komponen Livewire terkait bila ada.

## Arah UI/UX (disetujui): Evolusi + Nuansa Smart Village

Layout split dipertahankan (hero desa kiri, kartu putih kanan). Nuansa "smart" dicapai lewat data yang hidup dan interaksi responsif — bukan dekorasi futuristik.

**Panel login (kanan):**
- Sapaan dinamis sesuai waktu server/klien: "Selamat pagi 👋" / "Selamat siang" / "Selamat sore" / "Selamat malam".
- Input identitas (email/username/HP) dengan ikon; input password dengan toggle lihat/sembunyi; checkbox "Ingat saya"; autofocus ke field identitas; seluruh form dapat dioperasikan keyboard.
- Tombol Masuk hijau penuh dengan status loading saat submit (spinner + "Memeriksa…").
- Pesan error validasi tampil manusiawi di dekat field, bukan banner generik.
- Jam & tanggal berjalan (real-time, kecil) di panel login.
- Di bawah tombol: sinyal kepercayaan — ikon gembok + "Koneksi aman · Data warga dilindungi".
- Chip kemampuan sistem (informatif, bukan tombol): "Surat online" · "Arsip digital" · "Data real-time".

**Hero (kiri):**
- Kartu "Sekilas Desa" dipertahankan; angka statistik dianimasikan count-up saat halaman terbuka.
- Indikator titik hijau berdenyut + "Data tersinkron · <tanggal>" menggantikan teks statis "Diperbarui".
- Overlay SVG jaringan sangat halus di atas foto desa (node di rumah/balai terhubung garis lembut, opacity 10–15%) — satu-satunya elemen dekoratif "tech".

**Micro-interactions:** input menyala lembut saat fokus, transisi halus, animasi entrance yang sudah ada dipertahankan. Ornamen daun tetap dipakai.

### Tes
- Tes yang melakukan login per-portal disesuaikan ke endpoint terpadu (termasuk helper login di `tests/TestCase.php` bila ada).
- Tes baru: login sukses mengarahkan ke dashboard dengan session role sesuai role akun; kredensial salah dan akun nonaktif tampil sebagai error validasi; audit tercatat.

## Penanganan Error

Tidak berubah dari sisi pola: kredensial salah → "Identitas atau password tidak sesuai."; akun nonaktif → "Akun tidak aktif." Keduanya sebagai pesan validasi pada form di halaman `/`. Error mismatch portal hilang sepenuhnya.

## Di Luar Lingkup

- Rename session keys `smart_village_*`.
- Perubahan dashboard/sidebar per role.
- Fitur lupa password / registrasi.
