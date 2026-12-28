# Dokumen Modul Utama Aplikasi Mata KUAAT (Smart Village)

| Keterangan | Isi |
| --- | --- |
| Nama aplikasi | Mata KUAAT (Smart Village / DesaHub) |
| Platform | Aplikasi web Laravel + Livewire |
| Cakupan wilayah | Provinsi → Kabupaten → Kecamatan → Desa → Dusun → RW → RT |
| Tanggal dokumen | 17 Desember 2026 |
| Sumber | Struktur menu (`app/Livewire/Dashboard.php`), katalog hak akses (`app/Support/PermissionCatalog.php`), registri halaman (`app/Support/PortalPages.php`), dan route (`routes/web.php`) |

---

## 1. Gambaran Umum

Mata KUAAT adalah aplikasi tata kelola desa terpadu yang menghubungkan data kependudukan, pelayanan publik, administrasi pemerintahan desa, keuangan, ekonomi desa, kesehatan, serta pengaduan masyarakat dalam satu sistem. Setiap pengguna masuk melalui satu halaman login, lalu diarahkan ke portal sesuai **role** dan **cakupan wilayahnya**. Seluruh query dan perubahan data dibatasi di sisi server berdasarkan hak akses dan wilayah pengguna.

### Ringkasan Kelompok Modul

| No | Kelompok | Modul |
| --- | --- | --- |
| 1 | Dasbor & Eksekutif | Dashboard per role, Ringkasan Eksekutif |
| 2 | Kependudukan | Data Penduduk, Kartu Keluarga, Dokumen, Inbox Verifikasi, Peristiwa Penduduk, Data Khusus, DPT, Statistik, Rekonsiliasi, Laporan, Buku Administrasi Penduduk |
| 3 | Pelayanan Publik | Permohonan surat warga (± 30 jenis surat), verifikasi, persetujuan, penomoran, alur surat, verifikasi QR |
| 4 | Pemerintahan & Administrasi Desa | Profil Desa, Pemerintah Desa, Lembaga Desa, Wilayah Administrasi, Peraturan, Keputusan Kades, Pertanahan/Persil, Pajak & Retribusi, Laporan, Audit |
| 5 | Persuratan & Kearsipan | Surat Masuk & Disposisi, Surat Keluar, Arsip Digital, Agenda, Pengumuman |
| 6 | Buku Desa | Buku Administrasi Umum, Keuangan, Pembangunan, BPD, Register Pelayanan (Permendagri 47/2016) |
| 7 | Keuangan Desa | APBDes, Penerimaan, Pengeluaran, Buku Kas Umum, Laporan, Aset, Inventaris & Kekayaan Desa, Tanah Kas Desa |
| 8 | Ekonomi Desa | BUM Desa, UMKM, Pertanian, Perikanan, Pariwisata |
| 9 | Sosial & Kesehatan | Bantuan Sosial, Kesehatan, Stunting, Anak Tidak Sekolah |
| 10 | Pengaduan Masyarakat | Pengaduan, routing ke instansi, tindak lanjut, laporan |
| 11 | GIS & Pemetaan | WebGIS terpadu, lokasi KK, fasilitas kesehatan, peta wilayah, Master GIS |
| 12 | Portal Warga | Layanan mandiri warga |
| 13 | Master Data, Pengguna & Pengaturan | Master wilayah, referensi, akun, role, permission, audit login, pengaturan surat & logo |

```mermaid
flowchart LR
    W["Portal Warga"] --> PL["Pelayanan Publik"]
    W --> PG["Pengaduan"]
    W --> BS["Bantuan Sosial"]
    KP["Kependudukan"] --> PL
    KP --> BS
    KP --> KS["Kesehatan & Stunting"]
    KP --> ATS["Anak Tidak Sekolah"]
    PL --> SK["Persuratan & Kearsipan"]
    ADM["Administrasi Desa"] --> SK
    ADM --> PJ["Pajak & Retribusi"]
    PJ --> KEU["Keuangan Desa"]
    KEU --> AST["Aset, Inventaris & Tanah Kas"]
    EKO["BUMDes / UMKM / Pertanian / Perikanan / Pariwisata"] --> EKS["Ringkasan Eksekutif"]
    KEU --> EKS
    KP --> EKS
    MD["Master Data & Pengguna"] -.-> KP
    MD -.-> ADM
    GIS["GIS & Pemetaan"] -.-> KP
    GIS -.-> ADM
```

---

## 2. Dasbor & Ringkasan Eksekutif

| Fitur | Keterangan |
| --- | --- |
| Dashboard per role | Isi menu dan kartu statistik menyesuaikan role (Super Admin, perangkat desa, petugas sektoral, masyarakat). |
| Statistik administrasi | Surat masuk bulan ini, disposisi aktif, draf surat keluar, arsip, review OCR, retensi jatuh tempo, agenda, pengumuman, SLA disposisi, tagihan belum lunas. |
| Ringkasan Eksekutif | Rangkuman lintas modul untuk pimpinan, dapat dicetak (`/eksekutif/laporan/cetak`). |
| Ticker pengaduan darurat | Notifikasi pengaduan prioritas tinggi. |

Komponen: `Dashboard`, `ExecutiveSummary`, `EmergencyComplaintTicker`.

---

## 3. Modul Kependudukan

Mengelola seluruh data penduduk dan keluarga sebagai sumber data utama bagi modul lain.

| Sub-modul | URL | Fungsi |
| --- | --- | --- |
| Inbox Verifikasi | `/kependudukan/inbox-verifikasi` | Antrean usulan perubahan data yang menunggu verifikasi/persetujuan. |
| Data Penduduk | `/kependudukan/penduduk` | Pengelolaan biodata penduduk, foto, status, dan riwayat. |
| Kartu Keluarga | `/kependudukan/kartu-keluarga` | Data KK, anggota, dokumen KK, data sosial ekonomi, desil, KB, ketahanan keluarga, impor template, cetak profil keluarga. |
| Dokumen Penduduk | `/kependudukan/dokumen` | Pengajuan manual, pemrosesan Dukcapil, versi dokumen resmi, unduhan privat. |
| Kelahiran | `/kependudukan/kelahiran` | Pencatatan dan surat kelahiran. |
| Kematian | `/kependudukan/kematian` | Pencatatan dan surat kematian. |
| Pindah Datang/Keluar | `/kependudukan/pindah-datang` | Mutasi penduduk dan surat pindah. |
| Data Khusus | `/kependudukan/data-khusus` | Kelompok penduduk khusus (disabilitas, rentan, dll). |
| Data Pemilih (DPT) | `/kependudukan/data-pemilih` | Daftar pemilih, cetak dan unduh. |
| Statistik | `/kependudukan/statistik` | Statistik demografi. |
| Lokasi KK (GIS Privat) | `/kependudukan/lokasi-kk` | Koordinat tingkat KK, hanya untuk petugas berizin. |
| Rekonsiliasi Dukcapil | `/kependudukan/rekonsiliasi` | Pencocokan data desa dengan data resmi. |
| Laporan Kependudukan | `/kependudukan/laporan` | Laporan penduduk, cetak dan unduh. |
| Buku Administrasi Penduduk | `/kependudukan/buku-administrasi` | Lima buku administrasi penduduk, register tamu, rekap bulanan (Permendagri 47/2016). |

Hak akses: `population.*`, `dokumen_penduduk.*`, `administrasi_penduduk.*`, `gis_penduduk.*`, `kesehatan_penduduk.*`, `laporan.*`.

---

## 4. Modul Pelayanan Publik

Memproses permohonan surat dari warga maupun loket desa dengan alur **pengajuan → verifikasi → persetujuan → penomoran → tanda tangan → terbit** dan verifikasi keaslian melalui QR (`/layanan/verifikasi/{uid}`).

**Halaman pengelolaan:** Dashboard, Permohonan, Verifikasi, Persetujuan, Dokumen, Penomoran Surat, Alur Surat.

**Jenis layanan surat:**

| Kategori | Jenis Surat |
| --- | --- |
| Peristiwa kependudukan | Kelahiran, Kematian, Pindah, Pindah Domisili |
| Surat keterangan | SKTM, Domisili, Usaha (SKU), Ahli Waris, Penghasilan, Belum Menikah, Keterangan Kematian, Kehilangan, Tanah, Pengantar SKCK |
| Surat pengantar | Pengantar KTP, Pengantar KK, Pengantar Nikah |
| Surat pernyataan | Domisili, Belum Menikah, Tidak Mampu, Ahli Waris, Tanggung Jawab, Kesanggupan |
| Surat kuasa | Kuasa Jual Tanah, Kuasa Ahli Waris, Kuasa Pengambilan Dokumen |

Hak akses: `pelayanan_publik.*`. Pengaturan: `LetterNumberSettings`, `LetterWorkflowSettings`.

---

## 5. Modul Pemerintahan & Administrasi Desa

| Sub-modul | Fungsi |
| --- | --- |
| Profil Desa | Profil resmi desa dengan alur draf → pengajuan → persetujuan Kepala Desa, versi profil, cetak, impor template. Termasuk bagian Prodeskel (perkebunan, peternakan, kehutanan, lingkungan, transportasi, energi & air, sarana publik, pendidikan, ketertiban, politik & adat). |
| Pemerintah Desa | Struktur organisasi, aparat desa, BPD, riwayat jabatan, dokumen SK, foto, buku aparat (cetak). |
| Lembaga & Unit Desa | LPM, PKK, Karang Taruna, Linmas, Posyandu, BUMDes, akta lembaga. |
| Wilayah Administrasi | Dusun, RW, RT, area alamat, batas wilayah, polygon GIS, cetak, impor template. |
| Peraturan Desa | Buku Perdes, Peraturan Bersama Kades, Peraturan Kades. |
| Keputusan Kepala Desa | Buku register Keputusan Kades. |
| Pertanahan Desa / Buku Tanah (Persil) | Register bidang tanah, pemegang hak, survei & penugasan petugas, legalitas, sengketa, peta persil, laporan, keterkaitan dengan aset. |
| Pajak & Retribusi | Wajib pajak, objek pajak, survei, kewajiban/tagihan, pembayaran & bukti, pembatalan, peta, laporan, integrasi ke penerimaan keuangan desa. |
| Laporan Administrasi | Rekap administrasi desa, cetak dan unduh. |
| Audit Trail | Riwayat aktivitas dan perubahan administrasi desa. |

Hak akses: `profil_desa.*`, `pemerintah_desa.*`, `lembaga_desa.*`, `wilayah_administrasi.*`, `peraturan_desa.*`, `keputusan_kepala_desa.*`, `tanah_di_desa.*`, `pajak_retribusi.*`, `laporan_administrasi.*`, `audit_administrasi.*`.

---

## 6. Modul Persuratan & Kearsipan

| Sub-modul | Fungsi |
| --- | --- |
| Surat Masuk & Disposisi | Pencatatan, registrasi, lampiran, disposisi berjenjang (buat, teruskan, selesaikan), SLA disposisi. |
| Surat Keluar | Draf → pemeriksaan awal → review → persetujuan → tanda tangan → penomoran → distribusi → arsip; versi dokumen, cetak berkop dan QR. |
| Arsip Digital & Dokumen | Folder arsip, versi dokumen, OCR otomatis, unduhan, keputusan retensi. |
| Agenda Desa | Agenda desa serta agenda kecamatan/kabupaten yang diturunkan, pengingat. |
| Pengumuman | Pembuatan, review, dan penerbitan pengumuman dengan periode tayang. |

Hak akses: `surat_masuk.*`, `disposisi.*`, `surat_keluar.*`, `arsip_digital.*`, `agenda_desa.*`, `pengumuman.*`.

---

## 7. Modul Buku Desa (Permendagri 47 Tahun 2016)

| Kelompok | Buku |
| --- | --- |
| A. Administrasi Umum | Buku Agenda, Buku Ekspedisi, Lembaran Desa & Berita Desa, Peraturan, Keputusan Kades, Aparat, Inventaris, Tanah Kas Desa, Tanah di Desa |
| B. Administrasi Penduduk | Buku Induk, Mutasi, Rekapitulasi, Penduduk Sementara, KTP & KK (dikelola di modul Kependudukan) |
| C. Administrasi Keuangan (tambahan) | RAB (C2), Kas Pembantu Kegiatan (C3), Kas Panjar (C7), Kartu Inventaris Ruangan (C9), Pemeliharaan & Penghapusan (C10) |
| D. Administrasi Pembangunan | RKPDes (D1), Kegiatan Pembangunan (D2), Inventaris Hasil Pembangunan (D3), Kader Pemberdayaan (D4), RPJMDes (D5), Monev (D6), Usulan Musrenbang (D7) |
| E. Administrasi BPD | Surat Masuk/Keluar, Ekspedisi, Kegiatan, Aspirasi, Daftar Hadir, Notulen, Perdes, Keputusan, Musdes, Keuangan, Inventaris, Buku Tamu, Berita Acara (E01–E15) |
| F. Register Pelayanan Umum | Buku Tamu, Notulen Rapat, Daftar Hadir, Dokumentasi Kegiatan, Izin Keramaian, Perjalanan Dinas, Piket & Absensi |
| G. Register Tambahan | Register NTCR (Nikah, Talak, Cerai, Rujuk) |

Seluruh buku dapat dicetak sesuai format register resmi.

---

## 8. Modul Keuangan Desa

| Sub-modul | Fungsi |
| --- | --- |
| APBDes & Ringkasan | Tahun anggaran, kode rekening, anggaran pendapatan & belanja, alur pengajuan dan persetujuan, ringkasan realisasi. |
| Penerimaan | Pencatatan dan posting penerimaan kas desa (termasuk dari pajak & retribusi). |
| Pengeluaran | Pencatatan, persetujuan, posting pengeluaran, dokumen SPJ. |
| Buku Kas Umum | Terbentuk otomatis dari transaksi yang sudah diposting. |
| Laporan Keuangan | Laporan APBDes, realisasi, penerimaan, pengeluaran, BKU (cetak/unduh). |
| Register Aset Desa | Nomor inventaris, lokasi, kondisi, nilai, penanggung jawab, riwayat, label aset. |
| Inventaris & Kekayaan Desa | Buku inventaris barang dan bangunan milik desa. |
| Tanah Kas Desa | Buku register tanah kas dan kekayaan tanah desa. |

Hak akses: `keuangan_desa.view`, `apbdes.*`, `pendapatan_keuangan.*`, `pengeluaran_keuangan.*`, `kas_desa.*`, `laporan_keuangan.*`, `aset_desa.*`, `inventaris_desa.*`, `tanah_kas_desa.*`.

---

## 9. Modul Ekonomi Desa

### 9.1 BUM Desa
Dashboard, Profil & Unit Usaha, Pelanggan & Supplier, Produk & Jasa, Persediaan, Penjualan, Pembelian, Kas & Bank, Aset BUM Desa, Laporan (jurnal & keuangan), Audit Trail. Etalase publik: `/etalase-bumdes`.
Role: Direktur, Sekretaris, Bendahara, Manajer Unit, Kasir, Pengawas BUM Desa.

### 9.2 UMKM
Dashboard, Data Usaha, Legalitas Usaha, Produk & Jasa, Perkembangan Bulanan, Pembinaan & Pelatihan, Laporan, Audit Trail. Etalase publik: `/etalase-umkm`.
Role: Pendamping UMKM, Pelaku UMKM, Dinas Koperasi & UMKM, Auditor UMKM.

### 9.3 Pertanian
Dashboard, Data Petani, Kelompok Tani, Lahan Pertanian, Musim Tanam, Tanam & Panen, Bantuan Pertanian (pengajuan → verifikasi → persetujuan → penyaluran), Laporan.
Role: Penyuluh Pertanian Lapangan, Ketua Kelompok Tani.

### 9.4 Perikanan
Dashboard, Pelaku Perikanan, Kelompok Perikanan, Armada & Alat Tangkap, Unit Budidaya, Produksi Tangkap, Produksi Budidaya, Bantuan Perikanan, Laporan.
Role: Penyuluh Perikanan, Ketua Kelompok Nelayan, Ketua Pokdakan, Nelayan, Pembudidaya Ikan, Auditor Perikanan.

### 9.5 Pariwisata Desa
Dashboard, Destinasi, Atraksi, Galeri foto, Kunjungan harian, Laporan, Audit Trail. Etalase publik: `/wisata-desa`.

---

## 10. Modul Sosial & Kesehatan

### 10.1 Bantuan Sosial
Program bantuan, calon & penerima, verifikasi, keputusan, penyaluran dengan bukti, laporan (cetak/CSV), audit. Hak akses: `bansos.*`.

### 10.2 Kesehatan
Ringkasan Kesehatan, Kegiatan & Layanan (imunisasi/program), Penyakit Masyarakat, Kunjungan Puskesmas, Pengukuran Kesehatan Penduduk, peta fasilitas kesehatan.

### 10.3 Stunting
Dashboard, Sasaran Balita, Ibu Hamil, Sesi Posyandu, Pelayanan & Pengukuran (antropometri), Validasi Data, Keluarga & Risiko, Intervensi & Monitoring, Jadwal & Kunjungan, Edukasi, Peta & Konvergensi, Laporan, Penugasan Petugas, Audit Trail, Transfer Riwayat. Hak akses: `stunting.*`.

### 10.4 Anak Tidak Sekolah (ATS)
Dashboard, Data ATS, Anak Bersekolah Kembali, Tindak Lanjut.

---

## 11. Modul Pengaduan Masyarakat

| Fitur | Keterangan |
| --- | --- |
| Dashboard & Daftar | Pantauan pengaduan masuk, status, prioritas. |
| Alur | Penerimaan → verifikasi → penugasan → tindak lanjut → referral sektoral → penyelesaian → penutupan → penilaian warga. |
| Routing | Aturan pengalihan otomatis ke instansi/OPD berdasarkan kategori. |
| Lampiran & identitas | Lampiran privat; identitas pelapor hanya untuk pengguna berizin. |
| Laporan | Cetak dan unduh CSV. |

Hak akses: `pengaduan.*`.

---

## 12. Modul GIS & Pemetaan

WebGIS terpadu (`/pemetaan/webgis`), peta lokasi KK (privat), peta fasilitas kesehatan, peta wilayah desa/dusun/RT-RW, Master GIS, peta persil, peta objek pajak. Berbasis Leaflet. Hak akses: `gis_wilayah.*`, `gis_penduduk.*`.

---

## 13. Portal Warga (Role Masyarakat)

| Menu | Fungsi |
| --- | --- |
| Beranda | Ringkasan pengajuan aktif, surat selesai, perlu perbaikan, anggota keluarga. |
| Pelayanan Publik | Mengajukan dan memantau status seluruh jenis surat. |
| Kesehatan & Imunisasi | Informasi layanan kesehatan keluarga. |
| Bantuan Sosial | Status bantuan sosial keluarga. |
| Pertanahan Desa | Informasi persil milik warga. |
| Pengaduan | Buat pengaduan baru dan pantau pengaduan saya. |
| Profil & Bantuan | Profil akun dan panduan. |

Pendaftaran akun warga melalui **Registrasi Masyarakat** dengan review petugas dan halaman cek status berbasis token.

---

## 14. Master Data, Pengguna & Pengaturan

| Kelompok | Fitur |
| --- | --- |
| Master Wilayah | Provinsi, Kabupaten/Kota, Kecamatan, Desa/Kelurahan |
| Master Referensi | Jabatan, Instansi, Referensi Sistem, Jenis Pungutan |
| Pengguna | Akun, Role, Permission, Audit Login, Log Aktivitas, delegasi & hak akses pejabat |
| Pengaturan | Profil akun, pengaturan surat (penomoran, alur, kop & tanda tangan), logo wilayah |

---

## 15. Role Pengguna Utama

| Kategori | Role |
| --- | --- |
| Sistem & wilayah atas | Super Admin, Admin Kabupaten, Admin Kecamatan, Inspektorat Kabupaten |
| Pemerintah desa | Kepala Desa, Sekretaris Desa, Kaur Tata Usaha, Kaur Keuangan, Kaur Perencanaan, Kasi Pemerintahan, Kasi Kesejahteraan, Kasi Pelayanan, Kepala Dusun, Operator Desa |
| Pelayanan | Petugas Loket, Operator Pelayanan |
| Lingkungan | Ketua RW, Ketua RT |
| Pertanahan & pajak | Petugas Survei Persil, Auditor Persil, Petugas Pendataan Pajak |
| BUM Desa | Direktur, Sekretaris, Bendahara, Manajer Unit, Kasir, Pengawas |
| Sektoral | Penyuluh Pertanian, Ketua Kelompok Tani, Penyuluh Perikanan, Ketua Kelompok Nelayan, Ketua Pokdakan, Nelayan, Pembudidaya Ikan, Auditor Perikanan, Pendamping UMKM, Pelaku UMKM, Dinas Koperasi & UMKM, Auditor UMKM, Operator Kesehatan |
| Warga | Masyarakat |

> Catatan: Hak akses tiap role diatur per aksi (lihat, tambah, ubah, verifikasi, setujui, ekspor, audit, dll.) melalui menu **Pengguna → Role & Permission**, dan selalu dibatasi sesuai cakupan wilayah pengguna.
