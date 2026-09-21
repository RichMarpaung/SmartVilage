# Status Implementasi Persil Desa Internal

Pemeriksaan terakhir: 19 September 2026.

## Status

Implementasi rencana Persil Desa internal selesai dan siap dipakai tanpa
integrasi layanan pertanahan eksternal. Data diberi label sebagai inventaris
dan verifikasi internal desa, bukan bukti atau keputusan hak resmi.

## Fitur yang Selesai

- register Persil menjadi sumber identitas bidang tunggal untuk Buku Tanah dan
  Tanah Kas Desa;
- nomor Persil server-side, identifier terenkripsi/hash, serta histori nomor;
- ownership canonical dan penguasaan terpisah, berporsi, dan berversi;
- workflow `DRAFT → SUBMITTED → VERIFIED` dengan maker-checker, revisi, dan
  penolakan;
- histori hak, penggunaan, ownership, penguasaan, polygon, legalitas, link
  aset, serta domain event tanpa hard delete;
- assignment surveyor, survei/pengukuran, review internal, media privat,
  checksum, audit download, dan pencegahan orphan file;
- Polygon/MultiPolygon berversi, luas server-side, bounding box, centroid,
  penandaan overlap, dan alasan pengecualian batas;
- metadata legalitas terenkripsi, hash pencarian, link Arsip Digital internal,
  review internal, serta pengakhiran historis;
- catatan masalah/sengketa administratif dan penutupan tindak lanjut tanpa
  klaim keputusan hukum;
- link historis Aset Desa KIB-A dengan validasi kategori, desa, permission
  kedua modul, dan satu link aktif per aset;
- referral Pengaduan → Persil eksplisit yang tidak otomatis mengubah pemilik
  atau membuka sengketa;
- relasi existing Pajak, Pertanian, Perikanan, Tanah Kas, Penduduk/KK, GIS,
  Arsip, dan Aset tetap mempertahankan kepemilikan data masing-masing;
- GIS detail berbasis bounding box, agregat regional tanpa identitas, peta
  lokal tanpa tile eksternal default, statistik operasional, CSV aman dari
  formula injection, dan portal warga berbasis ownership canonical;
- role Petugas Survei dan Auditor Persil, permission granular, scope desa/
  kecamatan/kabupaten, masking identitas, serta state Livewire terkunci;
- UI mengikuti pola Data Penduduk: satu card, filter summary, tabel, empty
  state, pagination eksplisit, detail modal, dan form modal terpisah.

## Batas yang Disengaja

- tidak ada sinkronisasi BPN/ATR, API pajak pemerintah, geocoding, atau layanan
  eksternal lain;
- tile map hanya digunakan bila operator aplikasi memasangnya sendiri melalui
  konfigurasi; nilai default tetap kosong;
- pemecahan/penggabungan bidang tidak diaktifkan karena pada rencana memang
  bersyarat pada persetujuan kebutuhan lanjutan;
- nomor NOP tetap dimiliki modul Pajak Desa dan hanya direlasikan, tidak
  diduplikasi sebagai sumber kebenaran Persil.

## Quality Gate

- tes fokus Persil, Tanah Kas, dan Pengaduan: 28 tes, 141 assertion, lulus;
- regression suite penuh: 366 tes, 2.241 assertion, lulus;
- build frontend Vite: lulus;
- Blade compilation: lulus;
- formatter Pint dan `git diff --check`: lulus;
- fresh migration SQLite dijalankan berulang oleh seluruh feature test dan
  lulus;
- audit kode Persil tidak menemukan HTTP client, URL, atau API eksternal baru.

Rencana lengkap: `_doc/PERSIL_DESA_INTERNAL_IMPLEMENTATION_PLAN.md`.
