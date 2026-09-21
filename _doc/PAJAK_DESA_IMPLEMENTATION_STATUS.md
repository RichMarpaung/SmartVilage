# Status Implementasi Modul Pajak Desa Internal

Tanggal pemeriksaan: 18 September 2026.

## Status saat ini

Fondasi dan alur operasional internal telah diterapkan tanpa integrasi eksternal
Bapenda, DJP, bank, atau payment gateway. Modul membedakan pajak daerah sebagai
referensi dari retribusi yang memang berwenang dipungut desa.

Sudah tersedia:

- hardening tagihan, pembayaran, bukti privat berversi, checksum, verifikasi,
  void, masking identitas, audit, dan scope server-side;
- master serta setting jenis pungutan per desa berikut dasar hukum;
- wajib pajak canonical, objek, riwayat kepemilikan, survei, foto privat, dan
  event perubahan;
- workspace internal untuk wajib pajak, objek, survei, serta kewajiban dan
  pembayaran;
- endpoint GIS detail berbasis bounding box dan agregat untuk role regional;
- laporan wajib pajak/objek dengan masking dan proteksi CSV injection;
- relasi eksplisit dan berscope ke tanah, aset, UMKM, serta BUMDes;
- mapping akun penerimaan APBDes dengan pemisahan pengusul dan penyetuju;
- draft penerimaan Keuangan Desa yang idempoten dan hanya menerima
  `VILLAGE_LEVY` terverifikasi;
- perbaikan scope desa untuk Kaur Keuangan, Petugas Pendataan Pajak, dan
  Auditor Pajak.

## Batas kesiapan

Core operasional internal dan relasi datanya telah lulus regression suite.
Fitur berikut masih merupakan backlog lanjutan dan belum boleh dianggap selesai:

- portal warga untuk melihat kewajiban sendiri;
- UI pengelolaan penugasan petugas dan unggah foto objek (action serta skema
  sudah tersedia);
- layar peta interaktif dengan clustering/layer/overlay; endpoint aman sudah
  tersedia;
- scheduler pengingat, konten edukasi, dan tautan pengumuman;
- paket laporan survei, potensi, tunggakan, kepatuhan, rekonsiliasi, dan cetak;
- pembuktian seluruh 66 skenario acceptance secara satu-per-satu, termasuk
  upgrade schema lama dan constraint pada driver database produksi.

## Quality gate terakhir

- `php artisan view:cache`: lulus;
- `git diff --check`: lulus;
- test Pajak/Keuangan terfokus: 24 test, 99 assertion, lulus;
- regression suite: 353 test, 2.186 assertion, lulus.

Dokumen rencana normatif tetap berada di
`_doc/PAJAK_DESA_INTERNAL_IMPLEMENTATION_PLAN.md`.
