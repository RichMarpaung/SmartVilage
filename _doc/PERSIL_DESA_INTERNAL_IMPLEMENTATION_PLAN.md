# Rencana Implementasi Modul Persil Desa Internal

Dokumen ini merupakan rencana implementasi teknis berdasarkan BRD Modul Persil
Desa dan audit aplikasi Smart Village per 18 September 2026.

## 1. Keputusan Utama

Modul Persil tidak dibuat sebagai modul dan sumber data baru. Implementasi
memperluas `VillageLandParcel` dan menu Buku Tanah di Desa yang sudah ada.

Keputusan batas sistem:

- hanya menggunakan data dan layanan internal Smart Village;
- tidak ada API atau sinkronisasi ATR/BPN;
- tidak ada klaim bahwa data persil merupakan pendaftaran atau bukti hak resmi;
- tidak ada tabel antrean sinkronisasi eksternal;
- peta dasar eksternal bukan persyaratan bisnis; sistem tetap dapat menampilkan
  data polygon tanpa layanan eksternal;
- semua dokumen, identitas, dan data spasial tunduk pada permission serta scope
  wilayah di server;
- data lama tetap dapat dibaca selama migrasi bertahap.

Label yang ditampilkan kepada pengguna:

> Data persil merupakan inventaris administrasi internal desa dan bukan
> pengganti data atau keputusan resmi instansi pertanahan.

## 2. Hasil Audit Kondisi Sekarang

### 2.1 Fondasi yang dipertahankan

- `village_land_parcels` sebagai identitas bidang canonical;
- `village_land_right_allocations` untuk komposisi hak;
- `village_land_use_allocations` untuk komposisi penggunaan;
- relasi satu-satu Tanah Kas Desa melalui `village_land_parcel_id`;
- relasi opsional Pertanian dan fasilitas Perikanan ke persil;
- tabel link objek Pajak ke persil;
- `Resident` sebagai sumber identitas pemilik perorangan;
- `DigitalArchive` sebagai penyimpanan dokumen privat dan berversi;
- `AdministrativeAreaGeometry` sebagai batas desa/dusun/RW/RT;
- pola `AdministrationScope`, activity log, serta komponen UI yang sudah ada.

### 2.2 Masalah yang harus ditutup sebelum ekspansi

1. Validasi total luas hak dan penggunaan masih dominan di Livewire dan harus
   dipindahkan ke action/service.
2. Hak dan penggunaan saat edit dihapus lalu dibuat ulang sehingga histori
   rinci hilang.
3. Pemilik masih berada langsung pada record persil dan belum mendukung
   kepemilikan bersama, periode berlaku, atau riwayat penguasaan.
4. Belum ada nomor persil, nomor bidang, NOP terstruktur, lokasi administratif,
   status, workflow, version, dan optimistic locking.
5. Belum ada polygon, pengukuran, survei, dokumen legalitas, sengketa, media,
   dan event domain persil.
6. Aset Desa kategori KIB-A belum mempunyai relasi langsung ke persil.
7. Lahan Pertanian, fasilitas Perikanan, objek Pajak, dan Tanah Kas Desa dapat
   menyimpan luas/lokasi sendiri tanpa aturan sumber data yang eksplisit.
8. Permission Persil masih hanya `view` dan `manage`.

## 3. Kepemilikan Data dan Anti-Duplikasi

| Data | Sumber canonical | Modul lain hanya menyimpan |
|---|---|---|
| Identitas bidang dan nomor persil | Persil | `village_land_parcel_id` |
| Polygon dan hasil pengukuran bidang | Persil | referensi atau snapshot berversi |
| Pemilik perorangan | Penduduk | `resident_id` dan snapshot histori |
| Informasi keluarga | KK/DDK | dibaca sesuai permission, tidak disalin |
| Riwayat pemilik/penguasaan | Persil | tidak ditimpa oleh modul lain |
| Dokumen legalitas | Arsip Digital + metadata Persil | `digital_archive_link_id` |
| NOP dan status objek pajak | Pajak | link ke persil |
| Inventaris/nilai tanah desa | Aset Desa | link ke persil |
| Asal/perolehan Tanah Kas Desa | Tanah Kas Desa | link satu-satu ke persil |
| Penggarap, musim, dan komoditas | Pertanian | link ke persil/subarea |
| Operator dan kapasitas tambak/kolam | Perikanan | link ke persil/subarea |
| Batas administrasi | GIS Wilayah | digunakan untuk validasi polygon |

Aturan penting:

- satu persil tidak dibuat ulang hanya karena digunakan beberapa modul;
- modul sektoral tidak boleh mengubah pemilik, legalitas, atau polygon persil;
- perubahan relasi dicatat sebagai histori dengan `ended_at`, bukan hard delete;
- snapshot nama pemilik hanya untuk histori dan bukan sumber identitas utama;
- lokasi KK tidak pernah otomatis dijadikan lokasi persil;
- NOP bukan nomor persil dan tidak menjadi primary identity bidang;
- satu NOP dapat ditautkan sesuai kebutuhan bisnis, tetapi tidak mengubah data
  hak atau kepemilikan persil;
- ketika data sektoral merupakan subarea, luasnya tidak dianggap otomatis sama
  dengan luas seluruh persil.

## 4. Posisi Menu dan UI

Menu tetap berada di:

`Administrasi Desa → Persil & Buku Tanah`

Submenu/tab:

1. Ringkasan;
2. Daftar Persil;
3. Kepemilikan & Penguasaan;
4. Survei & Pengukuran;
5. Legalitas & Dokumen;
6. Peta Persil;
7. Masalah/Sengketa;
8. Riwayat & Audit;
9. Laporan.

UI wajib mengikuti pola Data Penduduk:

- satu card `overflow-hidden` untuk heading, filter, tabel, dan pagination;
- ringkasan hasil menggunakan `x-filter.bar` dan `x-filter.summary`;
- modal terpisah untuk detail serta create/edit;
- `x-searchable-select` untuk penduduk, KK, lembaga, aset, dan referensi besar;
- `x-select` untuk enum;
- empty state berikon dan aksi utama;
- footer `Halaman X dari Y`;
- filter selalu mengembalikan halaman ke halaman pertama;
- seluruh teks dan pesan validasi berbahasa Indonesia.

## 5. Role dan Permission

Role yang digunakan:

- Super Admin: administrasi sistem;
- Admin Kabupaten/Kecamatan: monitoring agregat sesuai scope;
- Kepala Desa: persetujuan/verifikasi;
- Sekretaris Desa: review, audit, dan konfigurasi;
- Operator Persil: input dan pengajuan;
- Petugas Survei Persil: mengerjakan penugasan aktif;
- BPD: monitoring read-only sesuai keputusan akses;
- Auditor Persil: audit read-only;
- Masyarakat: hanya melihat ringkasan persil yang kepemilikannya dapat
  diturunkan secara aman dari `User.resident_id`.

Permission granular:

- `tanah_di_desa.view`;
- `tanah_di_desa.view_identity`;
- `tanah_di_desa.view_map_detail`;
- `tanah_di_desa.manage`;
- `tanah_di_desa.submit`;
- `tanah_di_desa.verify`;
- `tanah_di_desa.assign_survey`;
- `tanah_di_desa.survey`;
- `tanah_di_desa.manage_ownership`;
- `tanah_di_desa.manage_legality`;
- `tanah_di_desa.download`;
- `tanah_di_desa.link_asset`;
- `tanah_di_desa.link_sector`;
- `tanah_di_desa.manage_dispute`;
- `tanah_di_desa.audit`;
- `tanah_di_desa.export`;
- `tanah_di_desa.configure`.

Seluruh permission turunan bergantung pada `tanah_di_desa.view`. Akses data
modul lain membutuhkan permission kedua modul, bukan permission Persil saja.

## 6. Model Data

### 6.1 Perluasan `village_land_parcels`

Tambahkan:

- `parcel_number` dan `field_number`;
- `village_id`, `hamlet_id`, `community_unit_id`, `neighborhood_unit_id`;
- `location_text`;
- `status`: `DRAFT`, `SUBMITTED`, `VERIFIED`, `REVISION_REQUIRED`,
  `REJECTED`, `INACTIVE`;
- `certification_status`: `CERTIFIED`, `UNREGISTERED`, `UNKNOWN`;
- `issue_status`: `CLEAR`, `NEEDS_REVIEW`, `DISPUTED`;
- `current_geometry_id` nullable;
- `current_ownership_id` nullable;
- `version`;
- workflow actor dan timestamp;
- `created_by`, `updated_by` tetap dipertahankan.

Constraint:

- `parcel_number` unik per desa;
- referensi dusun/RW/RT harus berada pada desa yang sama;
- record yang telah diverifikasi tidak diubah langsung; perubahan membuat
  revisi/event baru;
- status dan kolom workflow tidak boleh diterima langsung dari payload UI.

Kolom pemilik lama dipertahankan sementara sebagai compatibility snapshot dan
dibuat read-only setelah migrasi ownership selesai.

### 6.2 `village_land_parcel_identifiers`

Menyimpan identifier tambahan:

- `parcel_id`;
- `type`: `PARCEL_NUMBER`, `FIELD_NUMBER`, `LETTER_C`, `NOP`, `OTHER`;
- `value_encrypted` bila sensitif;
- `normalized_hash` untuk pencarian/keunikan;
- `source`, `is_current`, `valid_from`, `valid_until`;
- alasan fallback manual;
- actor dan timestamp.

Nomor dokumen legalitas tidak digabungkan dengan NOP atau nomor persil.

### 6.3 `village_land_parcel_ownerships`

- `parcel_id`;
- `owner_type`: `RESIDENT`, `FAMILY`, `INSTITUTION`,
  `VILLAGE_GOVERNMENT`, `STATE`, `EXTERNAL`;
- tepat satu canonical FK sesuai tipe;
- snapshot nama untuk histori;
- `share_numerator` dan `share_denominator` atau persentase presisi;
- `role`: `OWNER`, `CO_OWNER`, `HEIR`, `RESPONSIBLE_PARTY`;
- `valid_from`, `valid_until`, `is_current`;
- dasar perubahan dan link arsip;
- actor dan timestamp.

Total porsi kepemilikan aktif tidak boleh melebihi 100%. Riwayat lama tidak
dihapus saat pemilik berubah.

### 6.4 `village_land_parcel_occupancies`

Memisahkan pemilik dari penguasa/penggarap:

- pihak canonical atau fallback manual beralasan;
- tipe penguasaan: milik, sewa, pinjam pakai, garap, kelola, lainnya;
- periode berlaku;
- dokumen dasar opsional;
- status aktif dan histori.

### 6.5 `village_land_parcel_geometries`

- `parcel_id` dan `village_id`;
- GeoJSON polygon/multipolygon yang dinormalisasi;
- centroid dan bounding box;
- `calculated_area_sqm`;
- `declared_area_sqm` dan selisih;
- sumber internal: input operator atau survei;
- akurasi/metode pengukuran;
- version, `is_current`, actor, timestamp;
- status validasi batas dan overlap;
- alasan pengecualian yang disetujui.

Validasi minimal:

- geometry bertipe polygon atau multipolygon yang valid;
- koordinat berada dalam rentang bumi;
- ring tertutup dan mempunyai minimal tiga titik unik;
- polygon berada dalam batas desa atau mempunyai alasan pengecualian;
- overlap menghasilkan `NEEDS_REVIEW`, bukan langsung mengubah data lain;
- luas dihitung server-side dari geometry;
- versi lama immutable.

Untuk SQLite gunakan validasi aplikasi. Untuk database produksi tambahkan
constraint/spatial index sesuai driver dan uji parity behavior.

### 6.6 `village_land_parcel_surveys`

- nomor survei;
- `parcel_id`, assignment, petugas;
- waktu mulai/selesai;
- koordinat/polygon hasil;
- luas ukur;
- metode dan akurasi;
- catatan lapangan;
- status dan workflow review;
- revision reason;
- actor dan timestamp.

### 6.7 `village_land_survey_assignments`

- petugas, desa, cakupan dusun opsional;
- periode aktif;
- pemberi tugas;
- status;
- alasan penghentian;
- audit.

Petugas Survei hanya dapat melihat dan mengubah survei dalam assignment aktif.

### 6.8 `village_land_legalities`

- `parcel_id`;
- jenis hak dan jenis dokumen;
- nomor dokumen terenkripsi/hash pencarian;
- tanggal terbit/berakhir bila relevan;
- penerbit dalam bentuk teks internal;
- `digital_archive_link_id`;
- status verifikasi internal;
- `valid_from`, `valid_until`, `is_current`;
- catatan dan actor.

Status verifikasi harus selalu dilabeli “verifikasi internal desa”.

### 6.9 `village_land_parcel_events`

Event immutable untuk:

- dibuat, diajukan, diverifikasi, diminta revisi, ditolak;
- pemilik/penguasaan berubah;
- geometry/pengukuran berubah;
- legalitas ditambah/diganti;
- relasi sektoral ditambah/diakhiri;
- sengketa dibuka/ditutup;
- persil dinonaktifkan atau digabung/dipecah.

Payload event tidak boleh menyimpan NIK, nomor dokumen utuh, isi dokumen, atau
geometry lengkap bila tidak diperlukan.

### 6.10 `village_land_disputes`

- `parcel_id`;
- tipe masalah;
- ringkasan terenkripsi;
- tanggal mulai dan status;
- pihak terkait melalui relasi canonical;
- `complaint_referral_id` opsional;
- hasil internal dan tanggal penutupan;
- actor dan histori.

Modul ini hanya merekam masalah administrasi dan tindak lanjut desa, bukan
menetapkan keputusan hukum kepemilikan.

### 6.11 Relasi Aset Desa

Tambahkan tabel link berversi atau FK unik yang aman antara Persil dan Aset
Desa kategori KIB-A:

- kedua record wajib satu desa;
- kategori aset wajib tanah;
- satu aset tanah aktif tidak boleh menunjuk dua persil;
- perubahan link diakhiri dengan alasan, bukan dihapus;
- Persil menyimpan bidang/geometry;
- Aset menyimpan nomor inventaris, nilai, kondisi, dan status aset.

## 7. Workflow

### 7.1 Pendataan persil

`DRAFT → SUBMITTED → VERIFIED`

Cabang review:

- `SUBMITTED → REVISION_REQUIRED → DRAFT`;
- `SUBMITTED → REJECTED`.

Aturan:

- pengaju tidak boleh memverifikasi record yang sama;
- revisi/penolakan membutuhkan alasan;
- persil yang diwajibkan memiliki survei/polygon tidak dapat diverifikasi
  sebelum persyaratan terpenuhi;
- nomor persil diterbitkan server-side atau divalidasi unik per desa.

### 7.2 Perubahan pemilik

1. Buat usulan perubahan;
2. pilih pemilik canonical dan porsi;
3. tautkan dokumen dasar bila tersedia;
4. review oleh aktor berbeda;
5. tutup ownership lama;
6. aktifkan ownership baru dalam satu transaksi;
7. buat event immutable.

### 7.3 Perubahan polygon

Polygon terverifikasi tidak ditimpa. Survei/perubahan membuat versi geometry
baru, menjalankan validasi batas/overlap, lalu mengaktifkannya setelah review.

### 7.4 Pemecahan dan penggabungan

Implementasi fase lanjutan:

- persil asal dinonaktifkan dengan alasan `SPLIT` atau `MERGED`;
- record turunan/hasil mempunyai link lineage;
- total luas dibandingkan dan selisih memerlukan penjelasan;
- ownership dan relasi sektoral tidak disalin otomatis tanpa review.

## 8. Relasi Aman Antar Modul

### Penduduk, KK, dan DDK

- pilih pemilik melalui searchable select;
- simpan ID canonical;
- mask NIK kecuali mempunyai `view_identity`;
- pencarian NIK penuh diblokir tanpa permission;
- DDK hanya dapat dibaca jika aktor juga mempunyai permission DDK.

### GIS Wilayah

- gunakan polygon wilayah untuk validasi containment;
- tidak mengubah polygon wilayah dari modul Persil;
- detail persil hanya untuk `view_map_detail`;
- role regional menerima agregat, bukan titik/polygon individual.

### Tanah Kas Desa

- relasi satu-satu yang ada dipertahankan;
- edit data persil tidak boleh mengubah nilai/perolehan Tanah Kas Desa;
- edit data khusus Tanah Kas Desa tidak boleh menghapus histori persil;
- migrasi memastikan semua Tanah Kas Desa memiliki satu persil.

### Aset Desa

- link membutuhkan permission Persil dan Aset;
- data target tidak diubah oleh action Persil;
- penghapusan/nonaktif aset tidak menghapus persil.

### Pajak Desa

- gunakan tabel link yang sudah ada;
- NOP dikelola sebagai identifier/objek pajak, bukan nomor persil;
- objek pajak tidak dapat mengubah legalitas atau kepemilikan;
- geometry pajak yang tertaut menjadi snapshot/reference dengan versi sumber;
- PBB tetap referensi dan bukan penerimaan desa.

### Pertanian dan Perikanan

- relasi many-to-one terhadap persil diperbolehkan;
- koordinat dan luas operasional tetap menjadi data sektoral;
- jumlah subarea tidak dianggap otomatis sama dengan persil;
- bila melebihi luas persil, butuh peringatan dan alasan review;
- penghapusan persil aktif ditolak ketika masih mempunyai relasi.

### Arsip Digital

- file legalitas tidak disimpan ulang pada tabel Persil;
- akses membutuhkan `tanah_di_desa.download` dan `ArchiveAccess`;
- checksum, MIME, ukuran, scope, audit unduhan, dan header privat wajib;
- penggantian dokumen membuat versi baru.

### Pengaduan

- tambahkan target referral `PERSIL` bila fitur sengketa dijalankan;
- referral membutuhkan permission kedua modul dan desa yang sama;
- pengaduan tidak otomatis menetapkan status sengketa atau pemilik;
- hasil referral hanya memperbarui workflow melalui action Persil.

## 9. Privasi dan Keamanan

- semua query dan mutasi memakai permission dan scope server-side;
- semua UID/state sensitif Livewire dikunci dan di-resolve ulang;
- nomor identitas, nomor dokumen, dan uraian sengketa dienkripsi sesuai
  kebutuhan serta tidak masuk log mentah;
- file berada pada private disk;
- gambar survei di-decode dan re-encode;
- PDF diverifikasi signature/MIME;
- checksum diperiksa setiap download;
- nama file unduhan disanitasi;
- respons file memakai `private, no-store` dan `nosniff`;
- tidak ada hard delete untuk ownership, geometry, legalitas, survei, sengketa,
  atau event yang sudah diajukan/diverifikasi;
- mutation penting memakai transaction, row lock, dan version check.

## 10. Dashboard, GIS, dan Laporan

Dashboard berasal dari query operasional yang sama dan menampilkan:

- jumlah serta luas persil terverifikasi;
- sertifikasi internal diketahui/belum diketahui;
- penggunaan lahan;
- tanah desa/KIB-A;
- survei dan verifikasi tertunda;
- persil bermasalah/sengketa;
- ketidaksesuaian luas deklarasi dan hasil ukur.

Endpoint GIS:

- wajib bounding box dan batas jumlah feature;
- clustering dilakukan di klien atau agregasi server;
- filter penggunaan, hak, verifikasi, sertifikasi, dan sengketa;
- payload tidak berisi NIK, nomor dokumen, kontak, atau nama pemilik untuk role
  yang tidak berizin;
- role regional memperoleh agregat per desa/dusun.

Laporan:

- daftar persil;
- persil per dusun/pemilik/penggunaan/hak;
- bersertifikat/belum tercatat sertifikat;
- Tanah Kas Desa dan aset KIB-A;
- survei/pengukuran/verifikasi;
- perbedaan luas;
- persil bermasalah/sengketa;
- peta tematik tanpa identitas sensitif.

CSV wajib mencegah formula injection dan menerapkan masking yang sama dengan
UI. Cetak dan ekspor harus diaudit.

## 11. Strategi Migrasi Data Lama

1. Tambahkan schema baru tanpa menghapus kolom lama.
2. Buat nomor internal sementara yang deterministik untuk record lama yang
   belum mempunyai nomor persil; beri status `REVISION_REQUIRED`.
3. Backfill ownership dari `resident_id`, `institution_id`, dan owner lama.
4. Backfill hak/penggunaan sebagai versi awal tanpa menghapus allocation lama.
5. Tandai record Tanah Kas Desa dan hubungkan dengan persil yang sudah dibuat
   migrasi sebelumnya.
6. Jangan membuat polygon, NOP, sertifikat, atau status legalitas palsu.
7. Buat exception report untuk duplikasi dan data yang tidak dapat dipetakan.
8. Setelah rekonsiliasi, jadikan kolom pemilik lama compatibility read-only.
9. Migrasi harus idempoten dan dapat dijalankan pada data upgrade.

## 12. Tahapan Implementasi

### Fase 0 — Hardening Buku Tanah Lama

- pindahkan seluruh validasi ke action;
- kunci state Livewire;
- tambahkan permission granular dan scope role baru;
- cegah delete/replace histori tanpa event;
- tambah version/optimistic locking;
- perbaiki masking dan pencarian identitas;
- audit constraint lintas desa serta relasi yang sudah ada.

### Fase 1 — Identitas Persil dan Ownership

- perluasan persil;
- identifier;
- ownership/penguasaan berversi;
- workflow dan event;
- migrasi data lama;
- UI daftar, detail, create/edit, submit, dan review.

### Fase 2 — Legalitas dan Arsip

- metadata legalitas;
- integrasi Arsip Digital internal;
- versioning dokumen;
- download privat;
- review legalitas internal.

### Fase 3 — Survei dan Geometry

- assignment petugas;
- survei/pengukuran;
- polygon berversi dan luas otomatis;
- validasi batas serta overlap;
- media survei privat;
- inbox verifikasi.

### Fase 4 — Relasi Modul Internal

- hardening Tanah Kas Desa;
- link Aset KIB-A;
- rekonsiliasi link Pajak;
- validasi subarea Pertanian dan Perikanan;
- referral Pengaduan untuk kasus persil;
- laporan exception relasi.

### Fase 5 — GIS dan Dashboard

- endpoint bounding box;
- map, clustering, layer, dan agregasi regional;
- dashboard operasional;
- peta tematik tanpa identitas.

### Fase 6 — Laporan dan Portal Terbatas

- laporan dan cetak;
- ekspor bermasking;
- portal warga hanya berdasarkan ownership canonical;
- pemecahan/penggabungan bila kebutuhan telah disetujui.

## 13. Tes Wajib

### Akses dan scope

1. Menu/route ditolak tanpa permission.
2. Operator desa tidak dapat membaca atau mengubah desa lain.
3. Admin kecamatan/kabupaten terbatas pada wilayahnya.
4. Petugas survei hanya mengakses assignment aktif.
5. Masyarakat hanya melihat persil dengan ownership canonical miliknya.
6. Aktor tanpa identity permission menerima data termasking.
7. Aktor regional hanya mendapat agregat GIS.
8. Tampering village ID, UID, status, version, dan form type ditolak.

### Data persil dan ownership

9. Nomor persil unik per desa.
10. Dusun/RW/RT lintas desa ditolak.
11. Pemilik penduduk/KK lintas desa ditolak.
12. External owner membutuhkan alasan.
13. Tepat satu sumber canonical sesuai owner type.
14. Total porsi pemilik aktif tidak melebihi 100%.
15. Perubahan pemilik menutup histori lama tanpa menghapusnya.
16. Pemilik dan penguasa dapat berbeda.
17. Submit tanpa data minimum ditolak.
18. Pengaju tidak dapat memverifikasi sendiri.
19. Revisi/penolakan tanpa alasan ditolak.

### Luas, geometry, dan survei

20. Total alokasi hak/penggunaan wajib konsisten di action langsung.
21. Koordinat dan GeoJSON invalid ditolak.
22. Polygon di luar desa membutuhkan alasan/review.
23. Overlap ditandai untuk review.
24. Luas dihitung server-side.
25. Perubahan polygon membuat versi baru.
26. Geometry lama immutable.
27. Survei tanpa assignment aktif ditolak untuk petugas lapangan.
28. Foto/PDF invalid ditolak dan tidak meninggalkan orphan file.

### Dokumen dan privasi

29. Dokumen desa lain tidak dapat ditautkan.
30. Download tanpa permission/scope ditolak.
31. Checksum rusak menggagalkan download.
32. Download sah diaudit dan memakai header privat.
33. Nomor dokumen sensitif tidak masuk activity log mentah.
34. Versi dokumen lama tetap tersedia sesuai hak akses.

### Relasi internal

35. Tanah Kas Desa tetap terhubung satu-satu.
36. Persil tidak dapat mengubah nilai/perolehan Tanah Kas Desa.
37. Aset non-KIB-A ditolak saat ditautkan sebagai tanah.
38. Aset/persil lintas desa ditolak.
39. Link Pajak membutuhkan permission kedua modul.
40. Pajak tidak mengubah ownership/legalitas Persil.
41. Pertanian/Perikanan lintas desa ditolak.
42. Relasi sektor tidak mengubah record Persil.
43. Persil aktif yang digunakan tidak dapat dihapus.
44. Lokasi KK tidak disalin sebagai lokasi persil.
45. DDK tidak dapat dibaca hanya dengan permission Persil.
46. Pengaduan tidak otomatis menetapkan sengketa/pemilik.

### Migrasi, laporan, dan regresi

47. Backfill idempoten.
48. Data lama tetap dapat dibaca.
49. Backfill tidak membuat polygon/NOP/legalitas palsu.
50. Semua Tanah Kas Desa mempunyai link persil tunggal.
51. Ekspor tanpa permission ditolak.
52. CSV masking dan formula-injection protection berjalan.
53. Angka dashboard dapat direkonsiliasi ke data operasional.
54. Payload GIS agregat tidak mengandung identitas.
55. Fresh migration dan upgrade migration sama-sama berhasil.
56. Constraint lintas desa lulus pada SQLite dan database produksi.
57. Seluruh regression test modul lama tetap lulus.

## 14. Definition of Done

Modul dinyatakan siap ketika:

- `VillageLandParcel` menjadi satu-satunya sumber identitas bidang;
- tidak ada integrasi atau klaim data resmi eksternal;
- semua query dan mutasi berscope serta berpermission di server;
- histori ownership, penguasaan, hak, penggunaan, geometry, dan legalitas tidak
  hilang akibat edit;
- Tanah Kas Desa, Aset, Pajak, Pertanian, Perikanan, Penduduk/KK, GIS, Arsip,
  dan Pengaduan memiliki batas kepemilikan data yang jelas;
- dokumen serta data spasial memenuhi persyaratan keamanan;
- data lama berhasil direkonsiliasi tanpa data buatan;
- seluruh 57 skenario wajib dan regression suite lulus;
- UI mengikuti pola Data Penduduk;
- formatter, Blade compilation, migration fresh/upgrade, dan
  `git diff --check` bersih.

## 15. Urutan Eksekusi yang Direkomendasikan

1. Fase 0 untuk menutup risiko implementasi lama;
2. Fase 1 untuk membentuk sumber data canonical dan histori;
3. Fase 2 untuk legalitas dan keamanan dokumen;
4. Fase 3 setelah ownership dan workflow stabil;
5. Fase 4 setelah identitas persil tidak berubah lagi;
6. Fase 5 setelah data polygon cukup dan tervalidasi;
7. Fase 6 setelah seluruh agregat dapat direkonsiliasi.

Fase 0 wajib selesai sebelum fitur Persil baru dibuka untuk penggunaan luas.
