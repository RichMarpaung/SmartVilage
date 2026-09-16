# Rencana Implementasi MVP Pariwisata Desa

Tanggal: 15 September 2026
Status: diimplementasikan pada 15 September 2026; verifikasi lokal tercatat pada bagian 12
Sumber: `/Users/meowair/Documents/Tanniewa/module/11. MODUL PARIWISATA DESA.docx` dan pemeriksaan kode aplikasi

## 1. Tujuan dan batas MVP

Menyediakan pendataan destinasi, atraksi, foto, dan kunjungan wisata per desa,
disertai ringkasan dan laporan yang dapat ditelusuri ke catatan sumber.

Integrasi bisnis internal pada Bab 11 dilewati. Referensi dasar wilayah,
autentikasi, permission, komponen UI, dan audit aplikasi tetap digunakan.
Tidak membuat salinan master desa, penduduk, organisasi, atau usaha.

### Masuk MVP

- Destinasi: kode, nama, kategori, deskripsi, alamat, koordinat, jam operasional,
  fasilitas, dan status operasional.
- Atraksi: kode, nama, jenis, deskripsi, dan status, masing-masing milik satu
  destinasi. Atraksi adalah aktivitas yang ditawarkan, bukan event bertanggal.
- Galeri foto destinasi dengan keterangan dan urutan tampil.
- Rekap kunjungan harian: domestik, mancanegara, belum terklasifikasi, sumber
  pencatatan, koreksi, dan pembatalan tercatat.
- Ringkasan dalam modul serta laporan PDF/CSV berdasarkan wilayah dan periode.
- Permission, pembatasan wilayah, pengarsipan, dan audit perubahan.

### Dilewati atau ditunda

- Profil desa wisata terpisah, sertifikasi desa wisata, dan organisasi Pokdarwis.
- Kalender event, peserta, izin acara, dan notifikasi jadwal.
- Homestay, kamar, pemilik, hunian, check-in/out, serta pemandu dan jadwal layanan.
- Reservasi, tiket, QR, pembayaran, pendapatan, dan pembukuan PADes/BUMDes.
- Direktori UMKM/kuliner, produk, marketplace, dan penjualan.
- Integrasi GIS, jalur wisata, dan fasilitas umum lintas modul.
- Website publik, publikasi destinasi, media sosial, video, dan newsletter.
- Rating, ulasan, akun wisatawan, dan integrasi dashboard utama.

Tidak menyediakan menu kosong untuk fitur yang ditunda. Status operasional
destinasi tidak berarti persetujuan publikasi, sertifikasi, atau status desa wisata.

## 2. Pemeriksaan redundansi dan penggunaan fondasi

| Kebutuhan | Kondisi kode yang diperiksa | Keputusan MVP |
| --- | --- | --- |
| Profil umum desa | `Village`, `VillageProfileVersion` sudah tersedia | Referensi `village_id`; tidak menyalin visi, misi, atau kontak desa |
| Event | `VillageAgenda` menyimpan jadwal, lokasi, penanggung jawab, status | Tunda event wisata; tidak membuat kalender kedua |
| Organisasi | `VillageOrganization` tersedia; tipe Pokdarwis belum tersedia | Tunda pendataan pengelola organisasi |
| UMKM wisata | `UmkmBusiness`, produk, metrik bulanan, kategori pariwisata tersedia di worktree | Tidak membuat usaha/produk wisata tandingan |
| Usaha BUMDes | `BumdesUnit` dan transaksi tersedia | Tidak membuat identitas unit usaha atau transaksi paralel |
| GIS | `AdministrativeAreaGeometry` menyimpan batas administratif | Koordinat destinasi disimpan sekali di destinasi; tidak mengubah geometri wilayah |
| Audit | `RecordUserActivity`, `user_activity_logs` | Gunakan pencatatan yang ada; tidak membuat tabel log pariwisata |
| Akses wilayah | Pola scope kabupaten/kecamatan/desa tersedia | Buat scope pariwisata mengikuti pola tersebut; tidak mewarisi izin keuangan |
| UI | Blade/Livewire dan komponen bersama tersedia | Ikuti Data Penduduk dan `AGENTS.md` |

Temuan ini berdasarkan kode, bukan audit isi database produksi. Sebelum mengedit,
periksa ulang worktree karena terdapat perubahan UMKM, Perikanan, permission,
dashboard, dan route yang harus dipertahankan.

## 3. Aturan bisnis awal

1. Satu destinasi dimiliki satu desa administratif. Desa tidak dapat diubah setelah
   destinasi dibuat melalui form edit biasa; koreksi lintas desa di luar MVP.
2. Satu destinasi memiliki satu kategori utama. Kategori awal berasal dari daftar
   dokumen: alam, pantai, gunung, air terjun, sungai, hutan, budaya, sejarah, religi,
   edukasi, dan buatan. Tidak memakai kategori usaha UMKM untuk klasifikasi objek.
3. Status operasional: `ACTIVE` (Aktif), `TEMPORARILY_CLOSED` (Tutup sementara),
   `INACTIVE` (Tidak aktif). Pengarsipan terpisah dari status operasional.
4. Satu atraksi pada MVP hanya terkait satu destinasi. Atraksi lintas destinasi
   atau keliling ditunda agar tidak membuat salinan data untuk memenuhi batas ini.
5. Satu catatan kunjungan mewakili satu destinasi pada satu tanggal lokal aplikasi.
   Petugas menggabungkan pencatatan beberapa pintu/shift sebelum memasukkan rekap.
6. Domestik dan mancanegara mengikuti klasifikasi WNI/WNA pada sumber rekap.
   Kunjungan yang klasifikasinya tidak tersedia masuk `unclassified_count`
   (Belum terklasifikasi). Ketiga kelompok saling lepas. Perubahan klasifikasi
   mempertahankan total; koreksi jumlah total harus disebut eksplisit dalam alasan.
7. Angka adalah jumlah kunjungan, bukan orang unik. Kunjungan berulang dan kunjungan
   ke beberapa destinasi dapat terhitung lebih dari sekali.
8. Rekap berstatus `RECORDED` dengan ketiga angka nol berarti laporan sah tanpa
   kunjungan. Tidak adanya rekap sah diberi label Tidak ada catatan. Rekap
   `CANCELLED` tetap tersimpan tetapi tidak masuk total atau jumlah hari tercatat.
9. Tanggal kunjungan tidak boleh di masa depan. Kunjungan historis boleh dicatat
   meski status operasional saat ini tutup; status kini bukan bukti status masa lalu.
10. Koreksi rekap memerlukan alasan. Tidak ada penghapusan rekap melalui UI MVP.
    Salah destinasi/tanggal menggunakan aksi Koreksi Tujuan pada bagian 3.1;
    pembatalan tidak mengubah angka sumber menjadi nol.
11. Tidak menyimpan identitas wisatawan, NIK, atau nomor paspor untuk statistik.
12. Fasilitas memakai pilihan kode tetap, jam operasional berupa keterangan.
    Jadwal terstruktur dan master fasilitas terpisah belum diperlukan.
13. `visit_date` adalah tanggal kalender lokal tanpa konversi UTC. Hari ini,
    validasi tanggal maksimum, dan periode default memakai `LocalTime::now()`
    (`app.display_timezone`), bukan tanggal UTC dari `now()` biasa. Timestamp
    audit tetap mengikuti penyimpanan UTC dan ditampilkan melalui `LocalTime`.
14. MVP tidak menghitung kepatuhan pelaporan karena periode wajib lapor dan
    riwayat buka/tutup belum tersedia. Label Tidak ada catatan tidak menyatakan
    petugas terlambat, destinasi tutup, atau jumlah kunjungan nol.
15. Filter kategori laporan menggunakan kategori destinasi saat laporan dibuat,
    termasuk untuk kunjungan lama. Label ini wajib tampil pada layar/PDF/CSV.
    Riwayat kategori bertanggal berlaku dan reproduksi kategori historis ditunda.

### 3.1. Koreksi dan pembatalan rekap

- Status rekap hanya `RECORDED` dan `CANCELLED`. Pembatalan memerlukan alasan,
  `cancelled_by`, dan `cancelled_at`; angka lama dipertahankan untuk penelusuran.
- Koreksi angka pada rekap sah memerlukan versi form terkini serta alasan.
- Koreksi Tujuan hanya menerima sumber `RECORDED`, membatalkan sumber dan mencatat tujuan dalam satu transaksi,
  dengan pengecekan permission/scope kedua destinasi dan versi kedua record.
  Tujuan harus berbeda dari pasangan destinasi/tanggal sumber.
- Jika tujuan belum ada, buat rekap baru dengan angka sumber. Jika tujuan berstatus
  batal, tampilkan data lamanya dan minta konfirmasi pengaktifan kembali dengan
  angka sumber; riwayat lama tetap ada pada audit. Bersihkan metadata pembatalan
  pada baris aktif setelah snapshot lama direkam dalam audit.
- Jika tujuan sudah memiliki rekap sah, tolak koreksi tujuan: jangan otomatis
  menambah atau menimpa. Petugas memeriksa sumber rekap; bila sumber ternyata
  duplikat, batalkan sumber melalui aksi pembatalan biasa.
- Unique `(tourism_destination_id, visit_date)` berlaku pada semua status.
  Form tambah tidak menimpa baris batal; pengaktifan kembali adalah aksi eksplisit
  dengan alasan, versi, dan audit. Tidak ada dua baris untuk pasangan yang sama.
- Gunakan ID operasi koreksi bersama pada payload audit sumber dan tujuan,
  termasuk ID kedua record dan alasan. Audit dan kedua perubahan wajib commit
  bersama; kegagalan salah satunya membatalkan keseluruhan operasi.
- Record batal tidak dapat dikoreksi angkanya sebelum diaktifkan kembali.

### 3.2. Arsip dan pemulihan

- Arsip/Pulihkan destinasi, atraksi, dan foto memerlukan `pariwisata.manage`,
  scope yang benar, alasan, dan audit before/after.
- Pengarsipan destinasi hanya mengubah induk. Tidak melakukan cascade soft-delete
  anak; tampilan operasional menyembunyikan anak melalui status arsip induk.
- Pemulihan destinasi tidak mengubah `deleted_at` anak. Atraksi/foto yang diarsipkan
  terpisah tetap diarsipkan. Status operasional destinasi juga tidak otomatis aktif.
- Sediakan filter arsip dan tombol Pulihkan pada modal detail. Anak yang diarsipkan
  hanya dapat dipulihkan saat induk tidak diarsipkan; pemulihan foto mengecek kuota.
- Semua mutasi anak, termasuk koreksi/pembatalan rekap, memerlukan induk tidak
  diarsipkan. Kunci induk dan periksa kembali statusnya dalam transaksi agar
  arsip bersamaan dengan pembuatan anak tidak meloloskan penulisan baru.
- Laporan historis dan audit memasukkan induk arsip secara eksplisit tanpa
  menonaktifkan pembatasan wilayah. FK tetap menolak penghapusan permanen induk.

## 4. Rancangan data

Lima tabel baru. Semua memakai primary key, UID mengikuti pola proyek, dan timestamps.
Definisi final tipe kolom mengikuti driver database aplikasi saat implementasi.

| Tabel | Kolom domain utama | Relasi dan constraint |
| --- | --- | --- |
| `tourism_categories` | `code`, `name`, `is_active` | `code` unik; referensi tidak dihapus jika dipakai |
| `tourism_destinations` | `village_id`, `tourism_category_id`, `code`, `name`, `description`, `address`, `latitude`, `longitude`, `operating_hours`, `facilities`, `operational_status`, `created_by`, `deleted_at` | FK ke desa, kategori, pengguna; unik `(village_id, code)` termasuk arsip |
| `tourism_attractions` | `tourism_destination_id`, `code`, `name`, `type`, `description`, `is_active`, `created_by`, `deleted_at` | FK destinasi/pengguna; unik `(tourism_destination_id, code)` |
| `tourism_destination_media` | `tourism_destination_id`, `disk`, `path`, `mime_type`, `size_bytes`, `caption`, `sort_order`, `created_by`, `deleted_at` | FK destinasi/pengguna; lokasi berkas unik pada disk |
| `tourism_daily_visits` | `tourism_destination_id`, `visit_date`, `domestic_count`, `international_count`, `unclassified_count`, `status`, `source_type`, `source_note`, `notes`, `recorded_by`, `updated_by`, `lock_version`, `cancellation_reason`, `cancelled_by`, `cancelled_at` | FK destinasi/pengguna; unik `(tourism_destination_id, visit_date)` termasuk baris batal |

Ketentuan:

- Tabel anak tidak menyimpan `village_id`; wilayah diturunkan dari destinasi.
- Tidak menyimpan nama desa, kategori, atau total kunjungan sebagai salinan kolom.
- Total = domestik + mancanegara + belum terklasifikasi, hanya dari rekap `RECORDED`.
  Agregasi membaca `tourism_daily_visits` langsung, tanpa join foto/atraksi yang
  dapat menggandakan jumlah baris.
- `lock_version` integer positif, default 1. Semua koreksi, pembatalan, dan
  pengaktifan kembali menaikkan versi melalui conditional update.
- Status default `RECORDED`; ketiga metadata pembatalan wajib terisi hanya saat
  `CANCELLED`, dan null saat `RECORDED`. Terapkan constraint konsistensinya.
- `recorded_by` tidak berubah saat koreksi/pengaktifan kembali; `updated_by`
  menyimpan pelaku perubahan terakhir. Detail tiap operasi tersimpan di audit.
- Koordinat menggunakan decimal dengan presisi sesuai pola proyek; latitude
  -90 sampai 90 dan longitude -180 sampai 180, keduanya wajib.
- Rentang koordinat tidak membuktikan titik berada di batas desa. Pemeriksaan
  polygon GIS ditunda dan tidak diklaim sudah dilakukan.
- Ketiga jumlah kunjungan wajib integer nonnegatif, validasi batas atas sesuai
  kapasitas kolom; perhitungan total memakai kapasitas yang tidak overflow.
- Gunakan FK dengan pembatasan penghapusan induk untuk mempertahankan riwayat.
- Gunakan constraint database untuk keunikan, referensi, dan nilai nonnegatif;
  jangan hanya mengandalkan validasi Livewire. Verifikasi dukungan driver aktual.
- Indeks pencarian/filter mencakup desa dan status pada destinasi serta tanggal
  pada kunjungan. Nama bukan unique key: objek berbeda bisa memiliki nama sama.
- Normalisasi kode dengan trim dan huruf kapital sebelum validasi/persistensi.
- Beri peringatan kandidat duplikat berdasarkan nama yang dinormalisasi dan lokasi
  dalam desa yang sama. Simpan alasan jika petugas melanjutkan kandidat duplikat.
  Ambang kedekatan awal 50 meter adalah heuristik, bukan bukti objek yang sama.
- Kategori dikelola lewat seeder idempotent pada MVP, belum memerlukan menu master.

## 5. Hak akses dan keamanan relasi

Permission yang diusulkan: `pariwisata.view`, `pariwisata.manage`,
`pariwisata.export`, dan `pariwisata.audit`. Izin selain view membutuhkan view.

| Peran | Akses awal |
| --- | --- |
| Super admin | Mengelola dan memantau seluruh cakupan yang diizinkan fondasi aplikasi |
| Operator desa | Melihat, mengelola, dan ekspor desa sendiri |
| Kepala desa | Melihat, ekspor, dan audit desa sendiri |
| Admin kecamatan/kabupaten | Monitoring dan ekspor wilayah masing-masing |
| Auditor, jika tersedia | Melihat dan audit pada scope yang diberikan; tanpa perubahan |
| Pengelola wisata, Pokdarwis, homestay, pemandu, wisatawan | Tidak membuat role/portal baru pada MVP |

Nama/kode role dipetakan ke katalog aktual; tidak memberikan izin ke seluruh role
desa secara otomatis. Scope tak dikenal atau tanpa wilayah harus menolak akses.

Implementasi wajib:

- Periksa permission dan scope di server pada halaman, action, detail, pencarian
  referensi, unduh foto, audit, dan ekspor. UID bukan pengganti otorisasi.
- Untuk tabel anak, muat record melalui destinasi yang dapat diakses pengguna.
  Jangan mempercayai hidden input `village_id` atau ID destinasi dari browser.
- FK memastikan induk ada; scope server memastikan pengguna berhak atas induk.
- Tujuan induk pada record anak tidak dapat dipindah melalui update biasa.
- Data destinasi arsip tetap tersedia bagi laporan historis yang berwenang,
  tetapi tidak menerima mutasi anak sebelum dipulihkan sesuai bagian 3.2.
- Simpan perubahan domain dan `RecordUserActivity` dalam transaksi database sama;
  kirim `villageId` secara eksplisit untuk tabel anak yang tidak memiliki kolom desa.
- Rekap diperbarui dengan kondisi `id` dan `lock_version` dari form, lalu versi
  dinaikkan atomik. Nol baris berubah berarti form usang; rollback dan minta muat
  ulang. Timestamp tidak digunakan sebagai token versi.
- Kunci induk yang terlibat dalam urutan ID tetap sebelum record rekap. Dua input
  bersamaan ditahan unique constraint. Terapkan penanganan konflik sesuai driver,
  termasuk SQLite; jangan mengandalkan `lockForUpdate` saja. Retry terbatas untuk
  konflik database harus mengulang transaksi utuh, bukan menimpa versi baru.
- Audit memuat sebelum/sesudah dan alasan koreksi, tanpa konten biner foto.
- Tambahkan tab Riwayat pada modal detail destinasi, terlihat hanya dengan
  `pariwisata.audit`. Tab mencakup destinasi dan anaknya, termasuk arsip/batal.
  Server membatasi village, allowlist action pariwisata, dan subject destinasi/anak
  yang dimaksud. Jangan hanya menyaring berdasarkan desa atau memberi akses
  `audit_administrasi.view` sebagai pengganti permission pariwisata.
- Query audit memeriksa permission pada tiap request. Audit modul lain tidak boleh
  muncul meskipun berada di desa yang sama; referensi subject arsip tetap terbaca.

## 6. Media

- Foto JPEG/PNG/WebP, maksimum 5 MB per berkas dan 10 foto aktif per destinasi
  sebagai batas awal MVP; validasi MIME dan kemampuan membaca gambar.
- Batasi dimensi tiap sisi maksimal 6.000 piksel dan total maksimal 12 megapiksel
  sebelum decode penuh. Re-encode dan validasi hasil; berkas asli tidak dipertahankan.
- Kuota permanen per destinasi: maksimal 50 berkas dan 100 MB, termasuk arsip,
  berdasarkan `size_bytes` hasil pemrosesan. Gunakan satuan MB = 1.048.576 byte.
  Jika kuota penuh, tolak unggahan baru dengan pesan yang menjelaskan batas;
  pengarsipan tidak membebaskan kuota. Pembersihan permanen di luar MVP.
- Unggahan paralel harus mengunci induk dan memeriksa ulang kuota aktif, jumlah
  total, dan byte dalam transaksi. Simpan hasil olahan dari temporary storage ke
  lokasi privat sebelum commit; rollback membersihkan berkas baru operasi itu.
  Jangan menyalin pola hitung-kuota di luar transaksi lalu insert tanpa pemeriksaan.
- Simpan di storage privat dengan nama buatan server. Hapus metadata EXIF saat
  memproses gambar, memakai fasilitas image processing yang tersedia.
- Unduh/tampilkan melalui route terotorisasi; jangan memakai path dari browser.
- Urutan foto aktif pertama menjadi sampul, diurutkan `sort_order`, lalu ID sebagai
  pembeda yang tetap; foto arsip tidak dipilih sebagai sampul.
- Penghapusan UI mengarsipkan metadata dan mempertahankan berkas pada MVP.
  Kebijakan pembersihan fisik/retensi merupakan pekerjaan lanjutan.
- Jika penulisan database gagal sesudah unggah, bersihkan hanya berkas baru milik
  operasi tersebut. Storage dan transaksi database perlu kompensasi eksplisit.

## 7. UI dan laporan

```text
Pariwisata Desa
├── Destinasi (termasuk galeri pada detail)
├── Atraksi
├── Kunjungan
└── Laporan (termasuk ringkasan statistik)
```

- Inspeksi ulang `resources/views/livewire/population-residents.blade.php` sebelum
  membuat UI. Gunakan satu card untuk heading, summary, filter, tabel, dan footer.
- Detail di modal; create/edit di modal scrollable dengan header/footer tetap.
- Gunakan komponen bersama, label Indonesia, empty state, kolom Aksi kanan,
  serta footer `Halaman X dari Y`, `Sebelumnya`, dan `Berikutnya`.
- Filter desa sesuai scope, kategori, status, destinasi, dan rentang tanggal sesuai
  halaman. Reset pagination saat filter berubah.
- Gunakan `x-searchable-select` untuk desa/destinasi dan `x-select` untuk kategori,
  jenis atraksi, status, serta sumber pencatatan.
- Sumber rekap: buku kunjungan, penghitung manual, atau lainnya. Pilihan lainnya
  mewajibkan penjelasan; semua sumber memerlukan keterangan rujukan pencatatan.
- Laporan default awal bulan sampai hari ini melalui `LocalTime::now()`.
  `visit_date` dibandingkan sebagai tanggal lokal. Semua format memakai query
  dan definisi agregasi yang sama.
- Statistik destinasi aktif dilabeli sebagai kondisi saat laporan dibuat;
  kunjungan mengikuti rentang tanggal pilihan, termasuk destinasi arsip.
- Tampilkan jumlah hari dengan rekap sah dan tanggal Tidak ada catatan pada detail
  periode sampai maksimum hari ini. Jangan menganggapnya tunggakan pelaporan atau
  nol kunjungan, termasuk tanggal sebelum destinasi mulai beroperasi. Status
  rekap batal tersedia di detail/riwayat tetapi tidak dihitung sebagai hari tercatat.
- Filter kategori berlabel Kategori destinasi saat ini. Tampilkan waktu pembuatan
  laporan; perubahan kategori dapat mengubah pengelompokan periode lampau.
- Ranking menggunakan total kunjungan pada periode; tidak diberi label rating.
- CSV mengikuti `SafeCsv` untuk mencegah formula spreadsheet; PDF mengikuti pola
  controller/template laporan yang ada. Batasi rentang ekspor maksimal 366 hari.
  PDF dibatasi 1.000 baris isi (ringkasan per destinasi atau detail harian sesuai
  jenis laporan); periksa jumlah sebelum render dan tolak dengan pesan mempersempit
  filter atau memakai CSV. Jangan memotong hasil diam-diam.
- CSV memakai `lazyById`/`chunkById` atau cursor yang sesuai query dengan batch
  maksimal 500 baris; jangan `get()` seluruh dataset sebelum `streamDownload`.
  Jika memakai agregasi, gunakan pagination dengan urutan key yang stabil.
  Ringkasan dihitung SQL; tidak mengumpulkan seluruh koleksi untuk dijumlahkan.
- Dalam satu ekspor, ringkasan dan detail membaca snapshot database yang konsisten.
  Pilih transaksi read snapshot sesuai driver saat implementasi. Pengujian harus
  membuktikan koreksi bersamaan tidak menghasilkan campuran angka lama dan baru.
- Tidak menampilkan indikator pendapatan, hunian, wisatawan unik, atau jumlah desa
  wisata tersertifikasi karena MVP tidak memiliki sumber datanya.

## 8. Urutan pengerjaan

### Tahap 1 — Konfirmasi kondisi kode dan fondasi

- Catat git status, baca instruksi lokal, dan periksa perubahan terkait dari pekerjaan lain.
- Inspeksi komponen UI, katalog permission/role, menu dashboard, scope, audit,
  laporan, driver database, dan fasilitas pemrosesan gambar aktual.
- Pastikan belum ada implementasi pariwisata baru sejak audit ini.
- Petakan role aktual ke matriks akses di atas tanpa memperluas kewenangan bisnis.

Hasil: daftar titik perubahan yang aman dan parameter teknis aktual.

### Tahap 2 — Migration, model, kategori, dan scope

- Tambah satu migration lima tabel beserta FK, unique constraint, dan indeks.
- Tambah model dan relasi, seeder kategori idempotent, permission dan scope wisata.
- Sertakan status pembatalan, tiga kelompok kunjungan, metadata pembatalan,
  `lock_version`, serta constraint konsistensi status dan nilai.
- Uji migration pada database pengujian serta perilaku constraint driver aktual.

Hasil: struktur data siap, relasi invalid dan kode/rekap ganda ditolak.

### Tahap 3 — Action pengelolaan dan audit

- Buat action destinasi, atraksi, media, serta rekap kunjungan mengikuti pola proyek.
- Terapkan validasi, scope, transaksi, Arsip/Pulihkan, koreksi angka, Koreksi Tujuan,
  pembatalan/pengaktifan kembali, alasan, dan conditional update `lock_version`.
- Terapkan pencarian kandidat duplikat dan audit keputusan melanjutkan.
- Tambah controller foto privat, batas piksel/kuota termasuk arsip, pemeriksaan
  unggahan bersamaan, pemrosesan EXIF, dan kompensasi unggah gagal.

Hasil: operasi domain bisa diuji terpisah dari UI dan tidak dapat melewati otorisasi.

### Tahap 4 — Workspace dan navigasi

- Tambahkan halaman/tab Destinasi, Atraksi, Kunjungan, dan Laporan pada pola
  navigasi aktual, termasuk visibilitas menu berdasarkan permission.
- Buat tabel, filter, modal detail/form, foto, empty state, dan pagination standar.
- Tambahkan filter arsip, aksi Pulihkan, indikator batal/belum terklasifikasi,
  konfirmasi koreksi tujuan, dan tab Riwayat dengan permission audit tersendiri.
- Tampilkan pesan koreksi, kandidat duplikat, dan konflik penyimpanan dalam Indonesia.

Hasil: operator dapat menjalankan alur pendataan sampai rekap dari antarmuka.

### Tahap 5 — Ringkasan dan ekspor

- Buat query bersama untuk layar, PDF, dan CSV; filter scope sebelum agregasi.
- Terapkan pemisahan nol sah/tidak ada catatan/batal, tiga kelompok kunjungan,
  `LocalTime`, kategori saat ini, dan pelestarian kunjungan destinasi arsip.
- Pastikan foto/atraksi tidak menyebabkan penghitungan kunjungan berulang.
- Terapkan batas 1.000 baris PDF, pembacaan CSV bertahap, dan snapshot ekspor.

Hasil: angka layar, PDF, dan CSV konsisten untuk filter yang sama.

### Tahap 6 — Verifikasi dan serah terima

- Jalankan feature test terfokus dan regresi permission/menu/audit yang terdampak.
- Format PHP menggunakan Pint hanya pada file yang diubah untuk pekerjaan ini;
  periksa tampilan dan build aset jika perubahan membutuhkan build.
- Review diff untuk memastikan pekerjaan lain tidak tertimpa.
- Laporkan fitur selesai, hasil tes, keterbatasan, dan cara menggunakan modul.
- Migration pada database operasional bukan bagian otomatis dari penyusunan plan;
  pelaksanaan nantinya mengikuti workflow lingkungan aplikasi.

## 9. Skenario uji wajib

| Area | Bukti kelulusan |
| --- | --- |
| Scope | Operator desa A tidak dapat membaca/mengubah record desa B lewat UI, action, URL, opsi relasi, foto, atau ekspor |
| Monitoring | Kecamatan/kabupaten hanya melihat wilayah turunannya; scope kosong ditolak |
| Permission | Pengguna read-only tidak dapat membuat, mengoreksi, mengarsipkan, atau mengunggah melalui request langsung |
| Relasi | FK induk tak valid ditolak; parent anak dan desa destinasi tidak dapat diganti melalui payload update |
| Duplikat | Kode ganda dalam desa ditolak; kode sama di desa berbeda diperbolehkan; nama/lokasi mirip memicu peringatan |
| Rekap | Destinasi/tanggal ganda, jumlah negatif, pecahan, overflow, dan tanggal masa depan ditolak |
| Konflik | Dua create serentak tidak membuat rekap ganda; dua koreksi dalam detik yang sama dengan versi lama ditolak; versi bertambah pada setiap mutasi |
| Audit | Before/after dan alasan koreksi tersimpan; kegagalan audit membatalkan perubahan domain |
| Arsip | Riwayat tetap di laporan; hard-delete induk ditolak; mutasi anak pada arsip ditolak; Pulihkan tidak memulihkan anak arsip terpisah atau mengubah status operasional; arsip/create bersamaan aman |
| Foto | MIME/byte/piksel invalid ditolak; kuota mencakup arsip; dua unggahan tidak melewati kuota; pemulihan foto mengecek batas aktif; scope unduh diperiksa; gagal simpan membersihkan berkas baru |
| Statistik | Foto/atraksi tidak melipatgandakan kunjungan; total mencakup belum terklasifikasi; nol sah berbeda dari batal/tidak ada catatan |
| Ekspor | Layar/PDF/CSV sesuai dataset dan scope; CSV aman dari formula dan dibaca bertahap; PDF di atas 1.000 baris ditolak; koreksi serentak tidak mencampur snapshot |
| Koreksi tujuan | Pembatalan sumber dan pencatatan tujuan atomik; tujuan sah ditolak; tujuan batal perlu pengaktifan eksplisit; audit menghubungkan kedua ID; kegagalan tujuan/audit memulihkan sumber |
| Pembatalan | Angka lama dipertahankan; batal tidak masuk total/hari tercatat; metadata status konsisten; pasangan unik tetap berlaku saat pengaktifan kembali |
| Klasifikasi | 100 kunjungan tanpa klasifikasi tetap masuk total; pemindahan ke domestik/mancanegara tidak mengubah total; koreksi total memerlukan alasan |
| Waktu | Input 00.30 WITA diterima pada tanggal lokal yang benar; default periode benar saat pergantian bulan/tahun; tanggal kalender tidak bergeser akibat UTC |
| Kelengkapan | Tanggal masa depan tidak ditampilkan sebagai kekurangan; tanggal tanpa rekap sebelum destinasi beroperasi berlabel netral; tidak ada persentase kepatuhan tanpa periode kewajiban |
| Kategori historis | Perubahan kategori mengubah filter sesuai kategori kini; label tampil konsisten di layar/PDF/CSV; total lintas kategori tetap sama |
| Akses audit | Tanpa permission audit tab/request ditolak; log modul lain/desa lain tidak muncul; subject arsip/batal dapat ditelusuri |
| UI | Modal, filter, reset halaman, empty state, dan menu sesuai pola serta permission |

Contoh rekonsiliasi: destinasi A pada 1 September berisi 10 domestik, 2 mancanegara,
dan 3 belum terklasifikasi; pada 2 September terdapat rekap sah 0 + 0 + 0; tanggal 3
tidak ada catatan. Total 15 kunjungan dengan 2 hari tercatat. Dua skenario terpisah
berangkat dari data awal tersebut:

- Pembatalan rekap 1 September mempertahankan angka sumber tetapi menghasilkan
  total 0 dan 1 hari tercatat.
- Koreksi Tujuan dari 1 September ke tanggal 3 yang kosong dilakukan atomik dan
  menghasilkan total 15 serta 2 hari tercatat (tanggal 2 dan 3). Audit menautkan
  sumber dan tujuan; sumber tanggal 1 berstatus batal.

Tambahan foto/atraksi tidak mengubah total; desa lain tidak masuk scope operator.

## 10. Kriteria selesai

- Operator dapat membuat destinasi, atraksi, foto, dan rekap; melakukan koreksi
  angka/tujuan dan pembatalan tercatat, memulihkan arsip, membaca audit sesuai izin,
  serta mencetak/mengunduh laporan dengan scope yang benar.
- Lima tabel baru mempunyai constraint dan riwayat tidak terputus saat pengarsipan.
- Tidak ada master profil desa, organisasi, UMKM, kalender, pembayaran, atau audit
  tandingan; tidak ada sinkronisasi lintas modul bisnis yang ditunda.
- Tes keamanan relasi dan perhitungan lulus, formatting selesai, dan perubahan
  worktree yang tidak terkait tetap terpelihara.
- Hasil pemeriksaan disebut sesuai bukti: lulus tes pada lingkungan yang dijalankan,
  bukan klaim bahwa seluruh database produksi sudah diaudit.

## 11. Penyelesaian temuan audit dalam rancangan

Status berikut berarti plan sudah diperbarui; kelulusan implementasi tetap harus
dibuktikan melalui skenario pada bagian 9.

| Temuan | Keputusan revisi | Bagian |
| --- | --- | --- |
| 1. Menolkan rekap salah merusak makna data | Status batal, metadata, koreksi tujuan atomik, kebijakan tujuan sudah terisi | 3.1, 4 |
| 2. Kunjungan tanpa klasifikasi hilang | `unclassified_count` dan total tiga kelompok | 3, 4, 7 |
| 3. Timezone ambigu | Tanggal lokal memakai `LocalTime`, audit timestamp UTC | 3, 7 |
| 4. Timestamp tidak cukup untuk konflik edit | `lock_version` dan conditional update | 4, 5 |
| 5. Permission audit tanpa tampilan | Tab Riwayat terotorisasi dengan filter modul, subject, dan wilayah | 5, 8 |
| 6. Arsip foto tidak membatasi storage | Kuota total berkas/byte termasuk arsip, batas piksel, pemeriksaan paralel | 6 |
| 7. Pemulihan arsip belum dirancang | Aksi Pulihkan, tanpa cascade restore anak, audit dan cek kuota | 3.2 |
| 8. Periode kewajiban pelaporan tidak tersedia | Label netral Tidak ada catatan sampai hari ini, tanpa klaim kepatuhan | 3, 7 |
| 9. Kategori mengubah laporan historis | Filter dan label kategori saat ini; histori kategori ditunda | 3, 7 |
| 10. Ekspor besar belum dibatasi | PDF maksimal 1.000 baris, CSV batch 500, snapshot konsisten | 7, 8 |

## 12. Hasil implementasi dan verifikasi

Implementasi mencakup lima tabel, model dan scope pariwisata, action domain,
permission dan pemetaan role existing, workspace Livewire, galeri privat, laporan
PDF/CSV, navigasi dashboard, kategori awal, serta feature test terfokus.

Audit kode setelah implementasi juga memastikan record arsip harus dipulihkan
sebelum diedit, mutasi anak mengunci dan memeriksa ulang induk, ukuran unggahan
diperiksa pada action, dan identitas destinasi/tanggal rekap tidak dapat diubah
melalui koreksi angka.

Verifikasi lokal:

- `TourismMvpTest`: 11 tes, 32 assertion lulus;
- `DashboardMenuAuthorizationTest`: 3 tes, 24 assertion lulus;
- regresi UMKM dan Perikanan: 11 tes, 48 assertion lulus;
- `SmartVillageAppTest`: 22 tes, 142 assertion lulus;
- `SecurityHardeningTest` dan `UserManagementTest`: 21 tes, 88 assertion lulus;
- reusable components dan queued report exports: 5 tes, 21 assertion lulus;
- Blade view cache, daftar route pariwisata, Pint untuk file modul, pemeriksaan
  whitespace diff, dan build Vite berhasil.
- Migrasi `2026_09_15_000003_create_tourism_mvp` telah diterapkan pada database
  lokal; empat permission dan sebelas kategori pariwisata telah disinkronkan.

Suite penuh dalam satu proses mencapai batas memori PHP 512 MB ketika menjalankan
tes PDF lama. Tidak ada assertion gagal sebelum proses berhenti; kelompok tes yang
relevan dijalankan ulang dalam proses terpisah dan lulus sebagaimana daftar di atas.
