# Audit dan Implementasi MVP Modul UMKM

Sumber kebutuhan: `10. MODUL USAHA MIKRO.docx`.

## Keputusan ruang lingkup

MVP mencakup registrasi usaha, pemilik berbasis Data Penduduk, kategori usaha, lokasi, legalitas manual, produk/jasa, riwayat skala, perkembangan bulanan, dashboard, laporan PDF/CSV, alur verifikasi, pembatasan wilayah, dan audit trail.

Fitur bantuan dan pendampingan belum dibuat pada modul UMKM. Pola serupa sudah ada pada Pertanian dan Perikanan, sehingga implementasi ketiga yang berdiri sendiri akan menambah redundansi. Tahap berikutnya sebaiknya mengekstrak bantuan lintas sektor menjadi layanan generik sebelum UMKM menggunakannya.

Integrasi eksternal tidak termasuk MVP. Pemeriksaan NIB/OSS, sertifikasi halal, PIRT/BPOM, merek, NPWP, marketplace, pembayaran, dan kanal penjualan dicatat atau diverifikasi manual. Sistem menyimpan metode verifikasi `MANUAL`, petugas, waktu, catatan, dan referensi Arsip Digital bila tersedia.

## Pencegahan redundansi

| Kebutuhan UMKM | Keputusan implementasi |
| --- | --- |
| Identitas pelaku/pemilik | Relasi `owner_resident_id` ke Data Penduduk; tidak membuat tabel pelaku UMKM terpisah. |
| Akun pelaku | Relasi akun pengguna ke penduduk tetap satu-ke-satu; peran `pelaku_umkm` ditambahkan pada akun yang sama. |
| Dokumen legalitas | Metadata UMKM menyimpan jenis/status/nomor terenkripsi; berkas memakai Arsip Digital melalui `digital_archive_id`. |
| Produk UMKM | Entitas UMKM tersendiri, tidak digabung dengan produk/unit BUM Desa karena kepemilikan dan tata kelolanya berbeda. |
| Lokasi | Memakai referensi desa, dusun, dan RT/RW yang sudah ada. |
| Audit | Memakai `user_activity_logs` dan pola `RecordUserActivity` yang sudah ada. |
| Ekspor CSV | Memakai `SafeCsv`; laporan PDF memakai infrastruktur DomPDF yang sudah tersedia. |
| Cakupan wilayah | Memakai `FinanceScope` untuk pemilihan desa dan `UmkmScope` untuk pembatasan record/pemilik. |
| Bantuan/pendampingan | Ditunda sampai ada model bantuan generik lintas sektor. |

## Relasi inti

- Satu penduduk dapat memiliki beberapa usaha UMKM.
- Satu usaha berada pada satu desa dan memiliki satu pemilik, satu kategori utama, serta lokasi administratif opsional.
- Satu usaha memiliki banyak legalitas, produk/jasa, catatan perkembangan bulanan, riwayat skala, dan kejadian workflow.
- Satu periode bulanan hanya boleh memiliki satu catatan perkembangan per usaha.
- Kode usaha unik per desa; kode produk unik per usaha; nomor legalitas dinormalisasi dan dicegah duplikasinya berdasarkan jenis.
- Arsip legalitas harus berasal dari desa yang sama dengan usaha.

## Kontrol MVP

- Alur usaha: `DRAFT → SUBMITTED → VERIFIED → APPROVED`, dengan jalur revisi atau penolakan.
- Pengaju tidak boleh memverifikasi atau menyetujui pengajuannya sendiri.
- Perubahan profil yang telah disetujui mengembalikan data ke draf untuk ditinjau ulang.
- Pelaku UMKM hanya dapat melihat dan mengubah usaha milik penduduk yang terhubung dengan akunnya.
- Semua query dan mutasi dibatasi cakupan desa/kecamatan/kabupaten pada server.
- Nomor legalitas dienkripsi dan dimasking dalam audit trail.
- Total penjualan online dan offline tidak boleh melebihi omzet bulanan.

## Ditunda setelah MVP

- Integrasi OSS, BPJPH/halal, BPOM/PIRT, DJP, marketplace, payment gateway, perbankan, dan geocoding.
- Katalog publik, pemesanan, pembayaran, pengiriman, stok, dan akuntansi rinci.
- Pengajuan bantuan dan jadwal pendampingan sampai layanan lintas sektor tersedia.
- Integrasi formal produk UMKM ke unit usaha BUM Desa; bila diperlukan kelak harus berupa relasi eksplisit, bukan penyatuan data.
