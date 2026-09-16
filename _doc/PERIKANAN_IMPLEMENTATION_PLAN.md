# Rencana Implementasi Modul Perikanan

Tanggal: 13 September 2026
Sumber: `9. MODUL PERIKANAN.docx` dan audit aplikasi Smart Village
Status: rencana implementasi; dokumen sumber belum lengkap dan berhenti pada BAB 4

## 1. Tujuan dan Batas Perencanaan

Modul Perikanan akan menjadi sumber data desa untuk pelaku perikanan, kelompok,
armada, unit budidaya, produksi tangkap dan budidaya, bantuan, pemasaran, serta
monitoring berjenjang sampai kecamatan dan kabupaten.

Dokumen sumber hanya memuat latar belakang, tujuan, aktor, dan sebagian kebutuhan
dashboard. Karena itu, rencana ini membagi pekerjaan menjadi:

1. gate keputusan bisnis yang wajib diselesaikan sebelum schema dibekukan;
2. MVP pencatatan operasional dan bantuan;
3. dashboard dan laporan yang seluruh angkanya berasal dari data operasional;
4. pemasaran dan pengembangan lanjutan setelah definisi bisnis disahkan.

Asumsi dalam dokumen ini bukan pengganti persetujuan product owner. Fitur yang
belum mempunyai aturan jelas tidak dibuat sebagai menu kosong.

## 2. Kondisi Awal dan Reuse

Fondasi aplikasi yang wajib digunakan kembali:

- `residents` sebagai sumber identitas nelayan dan pembudidaya;
- `villages`, `districts`, `regencies`, `hamlets`, dan unit wilayah existing;
- `village_organizations` sebagai sumber identitas kelompok;
- `village_land_parcels` sebagai referensi opsional lokasi tambak/kolam;
- autentikasi terpadu, role aktif, permission, dan scope wilayah;
- `RecordUserActivity` dan `user_activity_logs` untuk audit teknis;
- pola workflow event seperti bantuan Pertanian untuk histori bisnis;
- `report_exports` dan pola cetak PDF existing;
- komponen UI dan pola Data Penduduk sesuai `AGENTS.md`;
- BUM Desa sebagai calon kanal pemasaran, bukan sumber produksi Perikanan.

Yang tidak boleh dilakukan:

- menyalin nama, NIK, desa, kelompok, atau jenis ikan ke banyak tabel sebagai
  sumber kebenaran baru;
- menganggap klasifikasi tanah `Peternakan/Perikanan` sebagai unit budidaya;
- menganggap produk BUM Desa sebagai catatan produksi atau hasil tangkap;
- menghitung dashboard dari angka yang diketik manual;
- menyalin implementasi Pertanian tanpa memperbaiki monitoring lintas desa,
  ekspor, label UI, dan parity constraint antar-driver database.

## 3. Gate Keputusan Bisnis Fase 0

Keputusan berikut harus tersedia sebelum migration utama dibuat:

| Topik | Keputusan yang dibutuhkan |
| --- | --- |
| Grain pelaku | Satu penduduk dapat menjadi nelayan, pembudidaya, petambak garam, atau beberapa jenis sekaligus |
| Status pelaku | Definisi aktif, berhenti, pindah, meninggal, dan perubahan jenis kegiatan |
| Kelompok | Jenis kelompok, legalitas, struktur pengurus, periode jabatan, dan cakupan akses ketua |
| Armada | Definisi kapal/perahu aktif, identitas/nomor registrasi, kepemilikan bersama, alat tangkap, dan histori pengelola |
| Budidaya | Perbedaan tambak, kolam, dan keramba; luas, kapasitas, lokasi, kepemilikan, serta siklus produksi |
| Produksi tangkap | Apakah dicatat per perjalanan, pendaratan, hari, nelayan, kelompok, atau armada |
| Produksi budidaya | Siklus tebar-pemeliharaan-panen, panen parsial, gagal produksi, dan mortalitas |
| Jenis ikan | Sumber referensi resmi, nama lokal, kategori, status aktif, dan satuan standar |
| Satuan | Satuan input yang diizinkan dan aturan konversi ke kilogram untuk agregasi |
| Dusun produksi | Mengikuti lokasi pendaratan, alamat pelaku, atau lokasi unit budidaya |
| Bantuan | Jenis program, syarat, kuota, unit distribusi, penerima, approval, penyaluran parsial, dan pembatalan |
| Pemasaran | Apakah hanya informasi harga/pasar atau transaksi penjualan aktual; hubungan dengan BUM Desa |
| Dashboard | Definisi setiap indikator, periode default, timezone, data draf vs terverifikasi, dan aturan pembulatan |
| Laporan | Template resmi, filter, penandatangan, format PDF/CSV, serta klasifikasi data pribadi |
| Scope eksternal | Scope Penyuluh, Dinas Kelautan dan Perikanan, dan Auditor |
| Portal | Nelayan/pembudidaya memakai portal masyarakat atau portal sektoral desa |
| Integrasi | Penegasan pencatatan internal atau spesifikasi sistem eksternal yang benar-benar tersedia |
| Retensi | Masa simpan produksi, bantuan, dokumen legalitas, bukti, dan audit trail |

Artefak Fase 0:

- BRD/SRS Perikanan versi lengkap;
- glosarium dan kamus data;
- matriks role-permission-scope yang disetujui;
- diagram workflow bantuan dan verifikasi produksi;
- master contoh jenis ikan, alat tangkap, jenis bantuan, dan satuan;
- contoh data satu tahun dari minimal dua desa sebagai golden dataset;
- contoh laporan dan perhitungan dashboard yang telah direkonsiliasi manual.

## 4. Struktur Menu Target

```text
Perikanan
├── Dashboard
├── Pelaku Perikanan
├── Kelompok Perikanan
├── Armada & Alat Tangkap
├── Unit Budidaya
├── Produksi Tangkap
├── Produksi Budidaya
├── Bantuan Perikanan
├── Pemasaran
└── Laporan
```

MVP pertama mengaktifkan Dashboard, Pelaku, Kelompok, Armada, Unit Budidaya,
Produksi Tangkap, Produksi Budidaya, Bantuan, dan Laporan. Pemasaran diaktifkan
setelah grain transaksi diputuskan; menu tidak ditampilkan sebelum siap.

## 5. Role, Permission, dan Scope

### Permission minimum

- `perikanan.view`;
- `perikanan.manage`;
- `perikanan.manage_group`;
- `perikanan.submit`;
- `perikanan.verify`;
- `perikanan.approve`;
- `perikanan.distribute`;
- `perikanan.audit`;
- `perikanan.export`.

Setiap permission selain `view` bergantung pada `perikanan.view`. `export` dan
`audit` tidak memberikan hak mutasi.

### Matriks awal

| Role | Hak awal | Scope |
| --- | --- | --- |
| Super Admin | Semua permission teknis | Semua wilayah |
| Admin Kabupaten | View, audit, export | Kabupaten akun; agregat dan drill-down |
| Admin Kecamatan | View, export | Kecamatan akun; agregat dan drill-down |
| Kepala Desa | View, approve, export | Satu desa |
| Sekretaris Desa | View, verify, export | Satu desa |
| Penyuluh Perikanan | View, manage, verify, export | Scope penugasan yang disahkan |
| Operator Desa | View, manage, submit, distribute, export | Satu desa |
| Ketua Kelompok Nelayan | View, manage_group, submit | Kelompok yang dipimpin |
| Ketua Pokdakan | View, manage_group, submit | Kelompok yang dipimpin |
| Nelayan | View dan submit data milik sendiri | `resident_id` akun |
| Pembudidaya Ikan | View dan submit data milik sendiri | `resident_id` akun |
| Dinas Kelautan dan Perikanan | View, audit, export | Kabupaten/penugasan |
| Auditor | View, audit, export | Scope audit yang diberikan |

Keputusan implementasi:

- role teknis baru ditambahkan ke `RolePermissionSeeder` dan portal login;
- menu selalu disaring dengan permission server-side;
- query dan mutation sama-sama diperiksa dengan `FisheryScope`;
- ketua kelompok tidak boleh melihat kelompok lain dalam desa;
- pelaku individu hanya boleh melihat/mengajukan untuk `resident_id` sendiri;
- admin kecamatan/kabupaten memperoleh dashboard agregat, bukan dipaksa memilih
  satu desa sebelum melihat data;
- pembuat pengajuan tidak boleh menyetujui pengajuannya sendiri;
- role aktif, scope, dan identitas pejabat/delegasi dicatat dalam audit.

## 6. Model Data Target

Semua tabel operasional memakai `id`, `uid`, timestamp, foreign key yang jelas,
dan index berdasarkan pola query. Data historis memakai periode berlaku atau
event append-only, bukan ditimpa.

### Pelaku dan kelompok

- `fishery_actors`: `village_id`, `resident_id`, nomor registrasi lokal opsional,
  pengalaman, status aktif, catatan; unik `(village_id, resident_id)`;
- `fishery_actor_activities`: `fishery_actor_id`, jenis kegiatan
  `CAPTURE_FISHER`/`AQUACULTURE_OPERATOR`, tanggal mulai/selesai, status;
- perluas `VillageOrganization::TYPES` dengan `FISHER_GROUP` dan
  `AQUACULTURE_GROUP`;
- `fishery_groups`: `village_id`, `village_organization_id`, kode kelompok;
- `fishery_group_memberships`: actor, peran, tanggal bergabung/berakhir, status;
- `fishery_group_leaderships`: ketua/pengurus dan periode jabatan jika keputusan
  Fase 0 membutuhkan histori pengurus terpisah.

### Referensi

- `fish_species`: kode, nama Indonesia, nama lokal opsional, kategori
  tangkap/budidaya, satuan produksi standar, status aktif;
- `fishery_gear_types`: referensi jenis alat tangkap;
- enumerasi kecil tetap menggunakan konstanta model dan `x-select`;
- daftar besar/searchable memakai tabel referensi dan `x-searchable-select`.

### Armada dan alat tangkap

- `fishery_vessels`: desa, kode internal, nomor registrasi opsional, nama,
  jenis, kapasitas/gross tonnage, bahan, status;
- `fishery_vessel_assignments`: vessel, actor/kelompok, peran owner/operator,
  tanggal berlaku, status aktif;
- `fishery_vessel_gears`: vessel, jenis alat tangkap, jumlah, satuan, periode
  aktif.

Satu kapal hanya boleh mempunyai satu operator aktif pada tanggal yang sama.
Perubahan pemilik/operator menutup assignment lama dan membuat record baru.

### Unit budidaya

- `fishery_facilities`: desa, kode, tipe `POND`/`TANK`/`CAGE`, nama/lokasi,
  `hamlet_id`, `village_land_parcel_id` opsional, luas m², kapasitas, koordinat,
  status;
- `fishery_facility_assignments`: facility, actor/kelompok, peran owner/operator,
  periode berlaku;
- keramba dihitung per unit aktif; luas tambak/kolam hanya menjumlah fasilitas
  aktif dengan luas valid dan tidak tumpang tindih secara administrasi.

### Produksi tangkap

- `fishery_capture_trips`: desa, actor/kelompok, vessel opsional, tanggal
  berangkat/tiba, lokasi pendaratan/`hamlet_id`, status, pencatat;
- `fishery_capture_records`: trip, species, jumlah, satuan input, jumlah standar
  kilogram, mutu, harga tingkat produsen opsional, catatan;
- satu trip dapat memiliki banyak jenis ikan dan koreksi dilakukan melalui
  revisi/event, bukan hard delete setelah diverifikasi.

### Produksi budidaya

- `fishery_culture_cycles`: facility, actor/kelompok pengelola, species, nomor
  siklus, tanggal mulai, jumlah tebar, target panen, status;
- `fishery_culture_harvests`: cycle, tanggal panen, jumlah input, satuan, jumlah
  standar kilogram, mutu, harga tingkat produsen opsional, pencatat;
- mendukung panen parsial; status siklus baru `HARVESTED` setelah ditutup;
- mortalitas, pakan, kualitas air, dan obat ditunda kecuali diwajibkan Fase 0.

### Bantuan

- `fishery_assistance_programs`: desa/scope program, jenis, periode, unit,
  kuota, jadwal pengajuan, kriteria, status;
- `fishery_assistance_applications`: program, tepat satu penerima actor/kelompok,
  jumlah diminta, status dan pencatat;
- `fishery_assistance_distributions`: application, tanggal, jumlah, bukti/link
  arsip opsional, penyalur;
- `fishery_assistance_events`: histori status append-only dengan aktor dan alasan.

### Pemasaran fase lanjutan

- `fishery_market_prices`: species, wilayah, tanggal/periode, harga, unit, sumber;
- transaksi pemasaran hanya dibuat setelah diputuskan apakah canonical source
  berada di Perikanan atau BUM Desa;
- integrasi BUM Desa menggunakan foreign key/link eksplisit dan idempotency,
  tidak menggandakan stok, penjualan, atau jurnal.

Tidak dibuat tabel dashboard atau tabel laporan. Semua indikator berasal dari
query terhadap sumber data di atas.

## 7. Invarian dan Integritas Data

1. `resident_id`, kelompok, facility, vessel, hamlet, dan penerima bantuan harus
   berada dalam scope desa yang konsisten.
2. Actor dapat mempunyai beberapa kegiatan, tetapi kombinasi aktivitas aktif
   yang sama tidak boleh ganda.
3. Hanya satu assignment aktif untuk peran tunggal pada vessel/facility dalam
   periode yang sama.
4. Produksi tidak boleh nol atau negatif.
5. Jumlah standar kilogram hanya dihitung dari konversi yang disetujui; pengguna
   tidak mengisi angka konversi bebas.
6. Tanggal pulang tidak mendahului tanggal berangkat; tanggal panen tidak
   mendahului awal siklus.
7. Hasil budidaya wajib berasal dari facility dan cycle yang sama desanya.
8. Hasil tangkap wajib berasal dari actor/kelompok dan trip yang konsisten.
9. Pengajuan bantuan mempunyai tepat satu penerima dan tidak boleh menduplikasi
   pengajuan aktif untuk program yang sama.
10. Total distribusi tidak boleh melebihi jumlah yang disetujui atau kuota.
11. Data terverifikasi, bantuan disetujui, dan distribusi tidak dapat dihapus.
12. Semua perubahan status memakai transaction, row lock, dan event history.
13. Constraint lintas desa dan unique-active harus berlaku pada setiap database
    yang didukung, bukan hanya SQLite.
14. Test dijalankan pada SQLite dan driver deployment; cabang migration per
    driver wajib mempunyai parity test.
15. Dashboard hanya memasukkan record berstatus yang disepakati Fase 0.

## 8. Workflow

### Verifikasi produksi

Workflow awal, menunggu persetujuan Fase 0:

```text
DRAFT -> SUBMITTED -> VERIFIED
                  \-> REVISION_REQUIRED -> DRAFT
```

Operator/pelaku membuat draf dan mengajukan. Penyuluh atau Sekretaris yang diberi
permission memverifikasi. Record `VERIFIED` dikoreksi dengan revision record atau
event koreksi, bukan ditimpa tanpa histori.

### Bantuan

```text
DRAFT -> SUBMITTED -> VERIFIED -> APPROVED -> PARTIALLY_DISTRIBUTED -> DISTRIBUTED
                  \-> REVISION_REQUIRED
                              \-> REJECTED
```

- operator, ketua kelompok, atau pelaku mengajukan sesuai scope;
- verifikator memeriksa identitas, kelompok, produksi, sarana, dan kriteria;
- Kepala Desa menyetujui/menolak dengan alasan;
- operator mencatat satu atau beberapa penyaluran;
- distribusi terakhir mengubah status menjadi `DISTRIBUTED`;
- keputusan dan penyaluran selalu masuk event bisnis dan audit teknis.

## 9. Dashboard dan Laporan

### Mode dashboard

- desa: ringkasan satu desa;
- kecamatan: agregat seluruh desa dalam kecamatan dan tabel per desa;
- kabupaten/Dinas: agregat seluruh desa dalam kabupaten dan drill-down;
- super admin: agregat wilayah dengan filter kabupaten/kecamatan/desa;
- ketua kelompok/pelaku: hanya data kelompok atau data sendiri.

Filter minimum: periode tanggal, tahun, desa, dusun, jenis kegiatan, kelompok,
jenis ikan, status verifikasi, dan jenis fasilitas.

### Definisi indikator awal

| Indikator | Sumber |
| --- | --- |
| Nelayan | Actor aktif dengan aktivitas `CAPTURE_FISHER` aktif |
| Pembudidaya | Actor aktif dengan aktivitas `AQUACULTURE_OPERATOR` aktif |
| Kelompok Nelayan | Organisasi `FISHER_GROUP` aktif |
| Pokdakan | Organisasi `AQUACULTURE_GROUP` aktif |
| Produksi Tangkap | Jumlah standar kg dari capture record yang memenuhi status dashboard |
| Produksi Budidaya | Jumlah standar kg dari harvest budidaya yang memenuhi status dashboard |
| Luas Tambak/Kolam | Total m² facility aktif per tipe |
| Jumlah Keramba | Jumlah facility `CAGE` aktif |
| Armada | Jumlah vessel aktif |
| Bantuan | Definisi program/penerima/distribusi ditetapkan Fase 0; tampilkan label eksplisit |

Grafik produksi dibuat dari query yang sama untuk breakdown jenis ikan, dusun,
bulan, dan tahun. Setiap angka harus dapat di-drill-down ke record sumber.

Laporan MVP:

- register pelaku dan kelompok;
- register armada dan alat tangkap;
- register unit budidaya;
- rekap produksi tangkap;
- rekap produksi budidaya;
- register pengajuan dan penyaluran bantuan;
- rekap statistik per desa/dusun/jenis ikan/periode.

PDF dan CSV/XLSX harus menerapkan permission, scope, filter, masking, waktu
pembuatan, dan identitas desa. Ekspor besar memakai `report_exports`/queue.

## 10. Rencana UI

Setiap layar manajemen mengikuti `population-residents.blade.php`:

- satu card `overflow-hidden` berisi heading, summary, filter, tabel, dan footer;
- `x-filter.summary` di atas search/filter;
- tabel penuh dengan header halus, baris bergaris, alternating background, hover,
  dan kolom `Aksi` rata kanan;
- empty state berisi ikon, judul, penjelasan, dan primary action bila diizinkan;
- footer `Halaman X dari Y`, `Sebelumnya`, dan `Berikutnya`;
- seluruh filter mengembalikan halaman ke 1;
- detail read-only memakai modal;
- create/edit memakai modal scrollable dengan header/footer tetap;
- relasi penduduk, kelompok, desa, facility, vessel, dan species yang besar
  memakai `x-searchable-select`;
- enumerasi terbatas memakai `x-select`;
- seluruh label, enum, status, validation message, dan detail menggunakan Bahasa
  Indonesia, bukan nama kolom database mentah;
- NIK dimasking pada daftar dan hanya ditampilkan sesuai permission pada detail.

Pemilih desa tingkat kecamatan/kabupaten menggunakan searchable select, bukan
daftar tombol seluruh desa.

## 11. Urutan Implementasi

### Tahap 0 — Konfirmasi dan baseline

- sahkan keputusan Fase 0 dan golden dataset;
- pastikan worktree bersih dan migration repository sinkron;
- catat driver database deployment dan jalankan baseline full test;
- tindak lanjuti kegagalan full suite akibat batas memori sebelum menambah suite
  Perikanan yang besar.

### Tahap 1 — Fondasi akses dan referensi

- tambah permission dan dependency `perikanan.*`;
- tambah role, portal mapping, dan seeder idempotent;
- buat `FisheryScope` untuk agregat wilayah, desa, kelompok, dan actor sendiri;
- tambah tipe organisasi kelompok perikanan;
- buat master species dan alat tangkap;
- test menu authorization dan seluruh kombinasi scope.

### Tahap 2 — Pelaku dan kelompok

- migration actor, aktivitas, kelompok, membership, dan leadership;
- model dan relasi tanpa duplikasi identitas;
- layar pelaku dan kelompok sesuai pola Data Penduduk;
- histori perubahan keanggotaan/pengurus;
- test duplikasi, penduduk meninggal, lintas desa, dan akses ketua kelompok.

### Tahap 3 — Armada dan unit budidaya

- migration vessel, gear, facility, dan assignment history;
- hubungan opsional facility ke Buku Tanah Desa;
- layar armada dan unit budidaya;
- constraint satu assignment aktif dan konsistensi desa;
- test pergantian owner/operator serta parity antar-driver.

### Tahap 4 — Produksi

- migration trip/capture dan cycle/harvest;
- action untuk submit, verifikasi, revisi, dan koreksi;
- layar produksi tangkap dan budidaya;
- normalisasi satuan yang deterministik;
- test panen parsial, tanggal, unit, koreksi, status, dan konkurensi.

### Tahap 5 — Bantuan

- migration program, application, distribution, dan event;
- action workflow dengan transaction dan row lock;
- larangan self-approval dan over-distribution;
- layar pengajuan, verifikasi, approval, penyaluran parsial, dan histori;
- test setiap transisi, permission, kuota, duplikasi, dan lintas desa.

### Tahap 6 — Dashboard dan laporan

- query service tunggal untuk kartu, grafik, tabel, dan ekspor;
- agregat kecamatan/kabupaten serta drill-down desa;
- filter dan definisi indikator yang konsisten;
- PDF dan queued export;
- golden dataset test yang merekonsiliasi dashboard sampai record sumber.

### Tahap 7 — Hardening dan UAT

- audit payload, masking, private response, dan authorization endpoint;
- cek index/query plan dan pagination pada volume representatif;
- migration fresh serta rollback pada setiap driver yang didukung;
- test fitur terfokus, full suite, Laravel Pint, dan build frontend;
- UAT per role menggunakan minimal dua desa dan data lintas tahun;
- dokumentasi operasi, backup/restore, serta panduan pengguna.

### Tahap 8 — Pemasaran

- aktif hanya setelah keputusan canonical transaction source;
- master harga/pasar atau transaksi penjualan sesuai hasil Fase 0;
- adapter BUM Desa bila diperlukan;
- test idempotency dan rekonsiliasi agar stok/penjualan tidak tercatat ganda.

## 12. Strategi Migration dan Deployment

- migration schema dipisahkan dari backfill besar;
- seeder role/permission tetap menjadi canonical untuk instalasi baru;
- perubahan access yang dibutuhkan deployment existing memakai migration
  idempotent tanpa menghapus permission di luar modul;
- backfill menghasilkan laporan anomali sebelum constraint diperketat;
- foreign key historis memakai `restrictOnDelete` atau `nullOnDelete` hanya bila
  identitas historis tetap dapat dijelaskan;
- tidak melakukan cascade delete pada produksi, bantuan, distribusi, atau event;
- index minimum mengikuti `village_id`, tanggal/periode, status, species,
  hamlet, actor/group, facility, dan vessel;
- deployment menjalankan backup, migration, seeder, smoke test, dan verifikasi
  jumlah record sebelum/selepas;
- rollback tidak boleh menghapus data produksi yang telah dipakai laporan.

## 13. Pengujian Wajib

1. Menu tidak terlihat tanpa `perikanan.view`.
2. Mutation ditolak tanpa permission meskipun method Livewire dipanggil langsung.
3. Admin hanya melihat desa dalam kabupaten/kecamatannya.
4. Ketua kelompok hanya melihat kelompok yang dipimpin.
5. Pelaku hanya melihat dan mengajukan data sendiri.
6. Seluruh relasi lintas desa ditolak pada service dan database.
7. Actor ganda dan activity aktif ganda ditolak.
8. Assignment vessel/facility yang tumpang tindih ditolak.
9. Tanggal dan jumlah produksi tidak valid ditolak.
10. Konversi unit dan agregat dashboard cocok dengan golden dataset.
11. Produksi draf tidak masuk dashboard bila kebijakan hanya memakai data
    terverifikasi.
12. Alur bantuan, penolakan beralasan, distribusi parsial, kuota, dan locking
    berjalan benar.
13. Pembuat tidak dapat menyetujui pengajuan sendiri.
14. Audit mencatat before/after, aktor, role aktif, scope, correlation ID, dan
    alasan tanpa membocorkan data sensitif.
15. PDF/export menerapkan scope dan filter yang sama dengan layar.
16. Filter selalu mengembalikan pagination ke halaman 1.
17. Empty state, detail modal, dan form modal sesuai komponen canonical.
18. SQLite dan driver deployment menolak pelanggaran integritas yang sama.
19. Query dashboard lintas desa tetap terukur pada data volume target.
20. Focused test, full suite, formatting, dan frontend build lulus.

## 14. Acceptance Criteria MVP

- pelaku selalu menunjuk data penduduk existing;
- seorang penduduk dapat mempunyai lebih dari satu jenis aktivitas tanpa record
  identitas ganda;
- kelompok dan anggota mempunyai histori yang dapat ditelusuri;
- armada dan unit budidaya mempunyai pemilik/pengelola aktif yang konsisten;
- produksi tangkap dan budidaya tercatat terpisah tetapi memakai species dan
  satuan canonical yang sama;
- panen parsial tidak menghilangkan histori;
- bantuan mengikuti submit, verify, approve/reject, dan distribusi parsial;
- tidak ada akses atau relasi data lintas scope yang tidak sah;
- dashboard desa, kecamatan, dan kabupaten dapat direkonsiliasi sampai record
  sumber;
- setiap indikator mempunyai definisi eksplisit dan filter periode;
- laporan PDF dan export mengikuti permission serta scope;
- semua mutation penting tercatat pada event bisnis dan `user_activity_logs`;
- UI konsisten dengan Data Penduduk dan seluruh teks pengguna berbahasa Indonesia;
- tidak ada menu placeholder untuk fitur yang ditunda;
- migration dan constraint konsisten pada database yang didukung;
- focused test, full test suite, Pint, dan build lulus sebelum release.

## 15. Ditunda Sampai Spesifikasi Disahkan

- integrasi KUSUKA, Satu Data, atau sistem Dinas;
- GPS tracking armada dan data cuaca/gelombang;
- perizinan kapal dan sertifikasi eksternal;
- log pakan, obat, kualitas air, penyakit, dan mortalitas terperinci;
- traceability rantai dingin dan pengolahan hasil;
- marketplace publik, pembayaran, dan logistik;
- prediksi produksi/harga;
- aplikasi mobile/offline khusus nelayan;
- notifikasi eksternal WhatsApp/SMS;
- tanda tangan elektronik dan pertukaran data lintas instansi.

Fitur tersebut hanya boleh diaktifkan setelah sumber data, kewenangan, keamanan,
rekonsiliasi, dan UAT integrasinya tersedia.
