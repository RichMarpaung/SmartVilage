# Implementasi Modul Kependudukan

Dokumen ini memetakan implementasi `smart-village` terhadap referensi utama
`_doc/Kependudukan.jpeg`. `sikad_app` hanya digunakan sebagai referensi field dan
alur operasional manual.

## Submodul

- Data Penduduk
- Kartu Keluarga
- Kelahiran
- Kematian
- Pindah Datang
- Mutasi Penduduk
- Data Khusus: Penduduk Miskin, Disabilitas, dan Lansia
- Data Pemilih
- Statistik Kependudukan
- Laporan Kependudukan

## Data Khusus

Data khusus disimpan pada `special_population_records` dan tetap terhubung ke
master penduduk atau kartu keluarga.

- Penduduk miskin ditetapkan pada tingkat kartu keluarga dan memiliki periode
  berlaku.
- Disabilitas ditetapkan per penduduk dan mendukung lebih dari satu jenis.
- Lansia ditentukan otomatis dari tanggal lahir. Batas umur dikonfigurasi melalui
  `POPULATION_ELDERLY_MINIMUM_AGE`; profil pelayanan lansia disimpan sebagai data
  khusus.

Workflow data khusus:

1. Operator Desa mengajukan pendataan.
2. Kasi Pemerintahan memverifikasi atau menolak.
3. Kepala Desa menetapkan atau menolak.
4. Identitas aktor dan waktu setiap tahap tersimpan pada record.

## Statistik dan Laporan

Statistik hanya menghitung penduduk hidup dan terverifikasi. Data khusus hanya
dihitung ketika sudah ditetapkan dan masih berlaku. Rekap tersedia per dusun dan
RT/RW.

Laporan terpadu mencakup penduduk, kartu keluarga, kelahiran, kematian,
pindah-datang, penduduk miskin, disabilitas, lansia, pemilih, perubahan data, dan
rekap wilayah. Cetak dan CSV memerlukan permission `laporan.export`.

## Di Luar Scope

Sinkronisasi API Dukcapil serta import data Dukcapil/CSV belum diimplementasikan
dan tidak boleh ditampilkan sebagai integrasi yang tersedia.
