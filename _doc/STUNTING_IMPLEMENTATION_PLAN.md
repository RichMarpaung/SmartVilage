# Rencana Implementasi Modul Stunting

Tanggal: 16 September 2026
Status: implementasi lintas paket P1–P7 tersedia di workspace; verifikasi dan kesiapan operasional dirinci pada `STUNTING_DELIVERY.md`
Sumber: `/Users/meowair/Documents/Tanniewa/module/13. MODUL STUNTING.docx`

Pembaruan keputusan: pengguna menyetujui bayi tanpa NIK melalui referensi pengajuan
kelahiran dan meminta seluruh plan dikerjakan tanpa berhenti per tahap. Implementasi
terbaru menggunakan riwayat pelayanan bertipe dan terenkripsi bersama, bukan satu
tabel terpisah untuk setiap jenis pemeriksaan. Baca laporan delivery untuk status
terkini; bagian audit/perencanaan berikut dipertahankan sebagai riwayat keputusan.

Audit kesiapan teknis selesai pada 16 September 2026. Lihat
[STUNTING_READINESS_AUDIT.md](STUNTING_READINESS_AUDIT.md) untuk bukti dan
prasyarat revisi. P0 belum selesai: keputusan klinis dan cakupan masih diperlukan.
Rancangan awal `resident_id` wajib telah direvisi: identitas dapat menunjuk pengajuan
kelahiran terverifikasi/disetujui lalu ditautkan setelah rekonsiliasi. Kontrak akses lama/baru,
perlindungan audit, dan aturan versi/cohort laporan mengikuti tindak lanjut
STN-A01–STN-A10 sebelum paket terkait diimplementasikan.

Audit putaran kedua mengonfirmasi relasi KK lintas desa setelah rekonsiliasi
pindah (STN-A11), perpindahan akses riwayat pengukuran tanpa asal pelayanan
historis (STN-A12), serta akses ekspor/pengingat setelah scope berubah (penguatan
STN-A09/A08). Jadikan integritas KK sebagai prasyarat P1/P2, provenance legacy
dan kebijakan transfer sebelum P3/P4, pencabutan unduhan pada rilis 1, serta
pemeriksaan ulang penerima pengingat sebelum rilis 2. Lihat rincian dan kriteria
verifikasinya pada bagian Putaran Kedua dokumen audit.

## 1. Hasil yang dituju

Menyediakan alur pendataan sasaran, pengukuran, validasi status gizi, penilaian
risiko keluarga, intervensi, monitoring, dan pelaporan lintas wilayah.
Pelaksanaan dibagi menjadi tiga rilis. Rilis pertama berfokus pada balita;
seluruh kebutuhan dokumen tetap dipetakan dalam rilis berikutnya.

Rencana berdasarkan pemeriksaan kode workspace, bukan audit database produksi.
Estimasi tabel dan functional requirement dalam BRD bukan target jumlah yang
harus dipenuhi. Gunakan struktur yang dibutuhkan oleh alur nyata.

## 2. Fondasi yang digunakan

| Fondasi saat ini | Rencana penggunaan |
| --- | --- |
| `Resident`, `FamilyCard` | Identitas sasaran, tanggal lahir, jenis kelamin, KK, wilayah |
| Nama/NIK orang tua pada penduduk | Bahan pencocokan; tambahkan relasi orang tua yang terverifikasi, jangan menganggap nama sama sebagai orang yang sama |
| `FamilySocioeconomicProfile` | Profil hunian, air minum, sanitasi, pendapatan; penilaian risiko menunjuk versi profil yang digunakan |
| `ResidentHealthMeasurement` | Sumber riwayat tinggi/berat yang sudah ada; perpanjang secara kompatibel untuk pencatatan baru |
| `VillageOrganization` tipe `POSYANDU` | Referensi Posyandu, tanpa master organisasi duplikat |
| `FamilyCardLocation`, geometri wilayah | Lokasi keluarga dan batas wilayah untuk pemetaan rilis 3 |
| `VillageAgenda`, pengingat agenda | Fondasi jadwal dan pengingat; tinjau akses penerima sebelum dipakai untuk data kesehatan |
| `RecordUserActivity` | Audit aktivitas; isi audit kesehatan perlu disaring agar tidak membocorkan data sensitif |
| Permission, scope, Blade/Livewire | Ikuti pola aplikasi, perluasan hak akses dan cakupan khusus kesehatan |
| Keuangan desa | Hubungan program/intervensi dengan anggaran dan realisasi pada rilis 3 |

Belum tersedia: modul pelayanan Posyandu, kalkulasi status gizi balita, kehamilan,
intervensi stunting, dashboard konvergensi, dan bansos umum terstruktur.

## 3. Pembagian rilis

### Rilis 1 — Sasaran balita dan pengukuran tervalidasi

- Hak akses kesehatan dan penugasan petugas dalam wilayah yang diizinkan.
- Registrasi balita dari penduduk, hubungan keluarga/orang tua dan Posyandu.
- Riwayat sasaran: aktif, selesai karena usia, pindah, meninggal; tanggal efektif
  disimpan sehingga perubahan saat ini tidak mengubah jumlah historis.
- Sesi pelayanan Posyandu dan pengukuran individu.
- Berat, panjang/tinggi, metode pengukuran, lingkar kepala/lengan, tanggal,
  petugas, sumber data, serta catatan.
- Kalkulasi indikator gizi dan grafik pertumbuhan setelah referensi disahkan.
- Alur pengajuan, validasi, pengembalian, dan koreksi pengukuran.
- Dashboard per periode, daftar belum diukur, laporan PDF/CSV.
- Audit serta pengamanan data dan ekspor.

Kriteria selesai: petugas bisa mendaftarkan balita, mencatat pengukuran,
mengajukan validasi; validator menilai data; hasil sah masuk grafik, dashboard,
dan laporan dengan angka konsisten serta akses antarwilayah teruji.

### Rilis 2 — Risiko keluarga dan intervensi

- Penilaian risiko mengacu pada versi DDK dan pengukuran yang digunakan.
- Aturan risiko terversi; pisahkan risiko keluarga dari klasifikasi antropometri.
- Rencana intervensi spesifik/sensitif, sasaran, penanggung jawab, target waktu.
- Pencatatan pelaksanaan PMT, vitamin, konseling, edukasi, pemeriksaan, rujukan,
  dan dukungan sanitasi sesuai kewenangan petugas.
- Jadwal kunjungan rumah, hasil kunjungan, pengingat, tindak lanjut terlambat.
- Monitoring bulanan/triwulan/tahunan dan evaluasi intervensi.
- Materi edukasi berkategori, sumber, peninjau, dan status publikasi.

Kriteria selesai: satu keluarga berisiko dapat ditelusuri dari indikator sumber
sampai rencana, pelaksanaan, dan evaluasi; koreksi mempertahankan catatan awal.

### Rilis 3 — Ibu hamil, layanan lanjutan, dan konvergensi

- Episode kehamilan per penduduk, ANC, hasil pemeriksaan, status validasi,
  risiko kehamilan, dan riwayat tindak lanjut.
- Riwayat kelahiran/penyakit, imunisasi, ASI/MPASI dan pelayanan terkait.
- Peta kasus dan faktor risiko dengan pemisahan tampilan agregat dan individu.
- Dashboard konvergensi lintas desa, kecamatan, kabupaten.
- Integrasi bansos jika modul sumber telah tersedia; sebelumnya hanya catat
  intervensi sosial dengan sumber/bukti, jangan mengklaim sinkronisasi bansos.
- Hubungkan program/intervensi ke referensi anggaran dan realisasi keuangan.
- Laporan ibu hamil, cakupan layanan, konvergensi, dan tren antarperiode.

Kriteria selesai: angka lintas program dapat ditelusuri ke sumber, peta sesuai
scope, dan laporan historis tetap dapat dijelaskan setelah sasaran berpindah.

## 4. Struktur menu

Kelompok menu utama: **Stunting**. Menu tampil sesuai izin dan rilis yang selesai.

| Menu | Rilis | Isi |
| --- | --- | --- |
| Dashboard | 1 | Sasaran, pengukuran, hasil tervalidasi, cakupan dan kelengkapan |
| Sasaran Balita | 1 | Daftar, profil, keluarga, Posyandu, riwayat |
| Pelayanan & Pengukuran | 1 | Sesi Posyandu, pengukuran, grafik |
| Validasi Data | 1 | Antrean pengajuan dan koreksi |
| Laporan | 1–3 | Bertambah sesuai data yang telah tersedia |
| Audit Trail | 1 | Aktivitas sesuai kewenangan |
| Keluarga & Risiko | 2 | DDK dan hasil penilaian risiko |
| Intervensi & Monitoring | 2 | Rencana, realisasi, rujukan, evaluasi |
| Jadwal & Kunjungan | 2 | Jadwal pelayanan dan kunjungan keluarga |
| Edukasi | 2 | Materi dan riwayat kegiatan edukasi |
| Ibu Hamil | 3 | Episode kehamilan, ANC, risiko |
| Peta & Konvergensi | 3 | Sebaran dan capaian lintas program |

Semua tabel mengikuti `population-residents.blade.php`: satu kartu
`overflow-hidden`, ringkasan di atas filter, tabel penuh, kolom Aksi di kanan,
empty state, footer `Halaman X dari Y`, tombol Sebelumnya/Berikutnya, dan reset
halaman saat filter berubah. Detail menggunakan modal. Form panjang memakai
modal scroll dengan header/footer tetap. Gunakan komponen bersama dan teks
Indonesia; relasi besar menggunakan `x-searchable-select`.

## 5. Rancangan data

Nama berikut merupakan usulan teknis, bukan migrasi yang sudah dijalankan.

### Rilis 1

| Struktur | Data penting |
| --- | --- |
| `stunting_child_profiles` | `resident_id` unik, relasi ibu/ayah/wali, metadata kelahiran yang tersedia, sumber dan alasan fallback |
| `stunting_target_enrollments` | Profil anak, desa, KK, Posyandu, tanggal mulai/akhir, alasan penutupan; riwayat penempatan |
| `stunting_staff_assignments` | Pengguna, desa/Posyandu, jenis kewenangan, periode penugasan |
| `posyandu_service_sessions` | Organisasi Posyandu, desa, tanggal, petugas, status sesi |
| Perluasan `resident_health_measurements` | Sesi, enrollment, metode panjang/tinggi, lingkar kepala/lengan, sumber, status workflow, pengaju/validator/waktu, versi koreksi |
| `child_growth_assessments` | Pengukuran, input umur/jenis kelamin yang dipakai, versi standar/algoritma, nilai indikator, klasifikasi, peringatan kualitas, validasi |
| Referensi pertumbuhan terversi | Dataset resmi, sumber, versi, checksum; format penyimpanan ditentukan setelah dataset diperiksa |

Pertahankan input mentah dan hasil penilaian secara terpisah. Koreksi pengukuran
membuat versi baru dengan `supersedes_id`, alasan, dan pembuat. Versi lama tetap
tersimpan. Hanya satu versi efektif boleh digunakan untuk agregasi.

Data pengukuran lama diberi sumber `LEGACY`, tanpa status tervalidasi otomatis.
Kolom baru nullable atau memiliki default kompatibel. Tinjau presisi desimal
terhadap kebutuhan standar; jangan membulatkan sebelum perhitungan.

### Rilis 2–3

- Penilaian risiko keluarga dan rincian indikator, referensi versi DDK.
- Rencana intervensi, penerima anak/keluarga/kehamilan, pelaksanaan, evaluasi.
- Kunjungan rumah terkait agenda dan intervensi.
- Materi edukasi dan kegiatan/peserta terkait pelayanan.
- Episode kehamilan, pemeriksaan ANC, penilaian risiko tervalidasi.
- Riwayat pelayanan seperti imunisasi dan suplementasi memakai kode referensi.
- Dokumen pendukung disimpan privat dengan metadata dan kontrol unduhan.
- Hubungan anggaran/program ke catatan keuangan yang sudah ada.
- Snapshot laporan bila diperlukan untuk laporan yang sudah difinalisasi.

Gunakan FK dan indeks untuk relasi/wilayah/periode/status. Hindari tabel identitas,
organisasi, GIS, notifikasi, dan audit duplikat. Relasi sasaran harus eksplisit
dan diperiksa cakupan wilayahnya pada server.

## 6. Aturan pengukuran dan data historis

1. Usia dihitung pada tanggal pengukuran, bukan hari membuka halaman. Definisi
   batas usia sasaran dan periode pelaporan dibakukan sebelum kalkulasi dirilis.
2. Tanggal tidak boleh sebelum kelahiran atau melampaui tanggal lokal saat ini.
   Ikuti `LocalTime` untuk tanggal operasional; timestamp audit tetap konsisten.
3. Validasi metode pengukuran, satuan, kelengkapan, rentang, dan kualitas mengikuti
   referensi yang ditetapkan. Rentang umum input penduduk saat ini tidak cukup.
4. BMI umum yang ada tidak digunakan sebagai klasifikasi stunting.
5. Aturan antropometri menggunakan standar resmi yang terversi dan contoh hasil
   pembanding. Referensi awal: https://www.who.int/tools/child-growth-standards/software
   Pemilihan standar nasional, ambang, dan aturan operasional harus diverifikasi
   pada sumber resmi dan ditinjau bidan/petugas gizi sebelum aktivasi.
6. Alur: Draf → Diajukan → Tervalidasi atau Dikembalikan. Hasil kalkulasi sebelum
   validasi ditandai sementara. Perubahan input membatalkan hasil validasi lama
   untuk versi baru; validator tidak boleh menyetujui versinya sendiri.
7. Data belum lengkap tidak diberi label normal. Tampilkan alasan belum dapat
   dihitung, belum divalidasi, atau memerlukan pengukuran ulang.
8. Cegah kiriman ganda saat tombol disubmit ulang. Pengukuran ulang pada tanggal
   sama tetap mungkin dengan urutan/waktu dan alasan, bukan ditimpa diam-diam.
9. Identitas anak berasal dari penduduk. Anak tanpa NIK diarahkan ke alur pendataan
   penduduk yang didukung; aturan pengecualian NIK wajib diputuskan karena BRD
   mensyaratkan NIK valid. Jangan menciptakan NIK sementara buatan.
10. Anak yang pindah tidak membuat profil baru. Tutup enrollment lama dan buat
    enrollment baru; akses riwayat lintas desa memerlukan aturan transfer khusus.
11. Hapus permanen catatan kesehatan/intervensi tidak disediakan. Tinjau FK
    `cascadeOnDelete` pengukuran lama agar riwayat tidak hilang karena induk dihapus.
12. Koreksi tanggal lahir/jenis kelamin tidak menulis ulang penilaian sah lama;
    proses penilaian ulang menghasilkan versi baru dengan hubungan ke hasil awal.

## 7. Hak akses dan keamanan

| Peran | Default yang direncanakan |
| --- | --- |
| Kader Posyandu | Sasaran dan input pengukuran pada penugasan aktif |
| Bidan | Pemeriksaan/validasi data sesuai kewenangan, termasuk kehamilan pada rilis 3 |
| Petugas gizi | Validasi indikator/status gizi dan tindak lanjut gizi |
| TPPS desa | Monitoring, validasi administratif risiko/intervensi; bukan otomatis validator klinis |
| Operator desa | Administrasi sasaran dan referensi, tanpa validasi klinis |
| Pendamping keluarga | Keluarga yang ditugaskan, kunjungan dan tindak lanjut |
| Kepala desa | Ringkasan dan persetujuan program/intervensi; bukan validasi klinis |
| Admin kecamatan/kabupaten | Monitoring agregat dalam wilayah |
| Auditor | Baca audit/laporan sesuai scope, tanpa mutasi |
| Super admin | Konfigurasi akses; kewenangan teknis tidak otomatis menjadi kompetensi klinis |

- Usulkan permission terpisah untuk lihat agregat, lihat individu, kelola sasaran,
  input, ajukan, validasi pengukuran/gizi, koreksi, intervensi, persetujuan, ekspor,
  GIS individu, dan audit. Ikuti format kode `stunting.*` pada katalog aplikasi.
- Bangun `StuntingScope`. `AdministrationScope` saat ini memiliki daftar role
  eksplisit; role kesehatan baru tidak otomatis mendapat cakupan. Uji role aktif,
  izin, desa, dan penugasan bersama-sama dengan default menolak akses.
- Terapkan scope pada daftar, detail UID, autocomplete, mutasi, ekspor, file,
  pekerjaan antrean, notifikasi, dan data peta. Permission penduduk tidak otomatis
  membuka catatan klinis baru pada tab Kesehatan lama.
- Simpan catatan klinis/dokumen sensitif secara terenkripsi sesuai rancangan
  penyimpanan; tetapkan enkripsi database/backup, manajemen kunci, dan pemulihan.
  Pastikan indeks/agregasi tetap bekerja tanpa menduplikasi plaintext sensitif.
- Audit mencatat aktor, waktu, aksi, objek, dan alasan. Jangan menaruh NIK,
  diagnosis, atau isi dokumen pada notifikasi dan log umum.
- Peta individu hanya untuk petugas berwenang; monitoring umum memakai agregat.

## 8. Definisi dashboard dan laporan

- Periode default bulanan dengan filter desa, dusun, Posyandu, dan status.
- Total sasaran berasal dari enrollment yang berlaku pada tanggal acuan laporan.
- Jumlah diukur menghitung anak unik dengan pengukuran efektif pada periode.
- Status gizi memakai hasil tervalidasi terakhir per anak dalam periode. Anak
  tanpa hasil sah masuk kategori tersendiri, bukan denominator status gizi.
- Persentase kasus = anak dengan klasifikasi terkait / anak dengan penilaian sah
  pada indikator terkait × 100. Tampilkan pembilang, penyebut, dan cakupan ukur.
- Penyebut nol menghasilkan “Belum ada data”, bukan 0%.
- Perbandingan menampilkan selisih poin persentase; penurunan relatif ditampilkan
  terpisah bila dibutuhkan dan hanya jika periode pembanding valid dan bukan nol.
- Data administratif ini dilabeli sesuai cakupan pengukuran, tidak otomatis
  disebut estimasi prevalensi seluruh populasi.
- Rencana intervensi dan pelaksanaan dihitung terpisah; cakupan penerima memakai
  sasaran unik agar beberapa layanan tidak menggandakan jumlah penerima.
- Laporan memuat periode, waktu pembuatan, filter, definisi indikator, versi
  referensi, dan sumber. Ringkasan UI/PDF/CSV memakai query/service yang sama.
- Laporan final memerlukan snapshot dan kebijakan revisi sehingga koreksi data
  berikutnya tidak diam-diam mengubah laporan yang sudah disahkan.

## 9. Urutan pekerjaan dan titik pemeriksaan

| Paket | Pekerjaan | Dependensi | Bukti selesai |
| --- | --- | --- | --- |
| P0 | Tetapkan kamus data, standar gizi, indikator, matriks akses dan contoh laporan | Tinjauan petugas kesehatan untuk aturan klinis | Dokumen aturan dan contoh hasil acuan |
| P1 | Migrasi kompatibel, reference dataset, scope, permission, audit, proteksi penyimpanan | P0 untuk bagian klinis | Migrasi/data lama dan tes akses lulus |
| P2 | Sasaran, relasi keluarga, penugasan, sesi Posyandu | P1 | Registrasi dan riwayat enrollment berjalan |
| P3 | Pengukuran, koreksi, kalkulasi, validasi, grafik | P0–P2 | Hasil cocok contoh referensi dan workflow teruji |
| P4 | Dashboard, laporan, integrasi menu, UAT rilis 1 | P3 | Angka cocok, akses diuji, Rilis 1 layak digunakan |
| P5 | Risiko keluarga, intervensi, kunjungan, edukasi, pengingat | P4 dan aturan risiko | Alur tindak lanjut lengkap; Rilis 2 |
| P6 | Kehamilan, ANC, pelayanan lanjutan | P4 dan aturan klinis terkait | Riwayat serta validasi sasaran ibu hamil teruji |
| P7 | GIS, bansos, keuangan, dashboard konvergensi | P5–P6 dan kesiapan modul sumber | Rekonsiliasi sumber dan UAT Rilis 3 |

P0 tidak menghalangi penyusunan fondasi nonklinis. Kalkulasi/klasifikasi produksi
menunggu referensi serta validasi klinis yang diperlukan. Tidak memberi estimasi
hari sebelum P0 dan jumlah pelaksana diketahui.

Target lokasi kode: model/migrasi sesuai tabel; `StuntingScope`, service kalkulasi
dan laporan; action registrasi/pengukuran/validasi/koreksi/intervensi; komponen
Livewire terpisah per alur utama; integrasi pada katalog permission, seeder role,
menu `Dashboard`, view dashboard dan route ekspor yang berlaku di proyek.

## 10. Pengujian dan penerimaan

- Feature: sasaran/KK/orang tua/Posyandu satu wilayah, duplikasi, pindah, dan umur.
- Feature: penolakan akses lintas wilayah dan penugasan, manipulasi UID dan
  `village_id`, perubahan role aktif, autocomplete, unduhan serta ekspor.
- Unit kalkulasi: contoh resmi, batas umur/indikator, jenis kelamin, metode ukur,
  satuan, input tidak lengkap, rentang tidak masuk akal, dan presisi.
- Feature workflow: pengajuan, pemisahan pengaju/validator, pengembalian, koreksi,
  kiriman ganda, konflik dua petugas, dan tidak terhitungnya versi superseded.
- Regresi: input kesehatan penduduk lama, keluarga/DDK, agenda, menu dan scope
  modul yang sudah ada; data legacy tidak berubah menjadi diagnosis otomatis.
- Laporan: anak unik, penyebut nol, riwayat enrollment, pemilihan hasil terakhir,
  revisi finalisasi, dan konsistensi UI/PDF/CSV.
- Rilis 2–3: versi DDK, riwayat intervensi, idempotensi pengingat, penerima
  notifikasi, episode kehamilan, peta privat, rekonsiliasi bansos/anggaran.
- UI: tabel/filter/pagination/modal mengikuti Data Penduduk; tampilan mobile dan
  pesan kesalahan Indonesia diperiksa langsung.
- Jalankan focused feature tests dan `vendor/bin/pint --dirty` setelah implementasi;
  build aset hanya jika aset berubah. Simpan hasil verifikasi pada dokumen rilis.
- Ukur target pencarian <3 detik pada volume data dan lingkungan representatif
  yang disepakati. Uptime 99,5% membutuhkan monitoring operasional; bukan klaim
  yang bisa dipenuhi hanya dengan tes fitur.
- Uji backup/restore beserta kunci enkripsi pada staging, kesiapan queue/scheduler,
  akses ekspor privat, dan prosedur koreksi sebelum rollout pilot satu desa.

## 11. Pemetaan kebutuhan dokumen

| Kode | Rilis | Hasil implementasi |
| --- | --- | --- |
| FR-STN-001 | 1 | Role, permission, scope dan penugasan |
| FR-STN-002 | 1–2 | Balita/KK lalu penilaian keluarga sasaran |
| FR-STN-003 | 3 | Kehamilan dan pemeriksaan |
| FR-STN-004 | 1 | Pengukuran antropometri |
| FR-STN-005 | 1 | Grafik dari riwayat pengukuran dan standar |
| FR-STN-006 | 1–2 | Indikator gizi lalu risiko gabungan keluarga |
| FR-STN-007 | 2 | Rencana dan pelaksanaan intervensi |
| FR-STN-008 | 2 | Intervensi spesifik/sensitif |
| FR-STN-009 | 2 | Kunjungan dan monitoring terjadwal |
| FR-STN-010 | 3 | Dashboard konvergensi; dashboard dasar sejak rilis 1 |
| FR-STN-011 | 1–3 | Laporan otomatis sesuai fitur tiap rilis |
| FR-STN-012 | 2 | Pengingat pelayanan/monitoring/tindak lanjut |
| FR-STN-013 | 3 | Peta sebaran dengan pembatasan akses |
| FR-STN-014 | 1–3 | Audit diterapkan pada setiap fitur saat dibuat |

## 12. Keputusan yang perlu ditetapkan sebelum fitur terkait dirilis

1. Standar dan versi penilaian gizi, aturan risiko keluarga/kehamilan, validator,
   serta contoh pembanding resmi. BRD belum merinci hal-hal ini.
2. Penanganan anak tanpa NIK atau orang tua yang belum ada di master penduduk.
3. Akses petugas Puskesmas lintas desa dan prosedur transfer riwayat kesehatan.
4. Penerima/channel pengingat; default usulan adalah notifikasi internal privat,
   tanpa pengiriman WhatsApp/SMS sebelum kanal tersebut ditetapkan.
5. Format laporan TPPS/daerah, tanggal acuan sasaran, finalisasi dan revisi laporan.
6. Klasifikasi data, retensi, mekanisme enkripsi/kunci, target volume, RPO/RTO,
   serta penanggung jawab operasi. Ikuti kebijakan aplikasi yang berlaku dan
   verifikasi kebutuhan regulasi saat rancangan teknisnya ditetapkan.

Status terkini: keputusan identitas sasaran selesai. Referensi WHO versi terpatok
dan tes pembanding sudah tersedia; pengesahan klinis untuk produksi tetap merupakan
gerbang operasional. Paket P1–P7 telah memiliki implementasi lintas alur; detail
pengujian, batas, dan prasyarat deployment tercatat pada `STUNTING_DELIVERY.md`.

## 13. Implementasi fondasi tahap pertama — 16 September 2026

- Rekonsiliasi menolak penautan KK berbeda desa secara transaksional. Nomor KK
  hasil Dukcapil dapat diisi saat rekonsiliasi dan pengajuan yang gagal dapat
  dicoba kembali; nomor/referensi resmi tidak diganti dengan identitas buatan.
- Pengukuran menggunakan permission `kesehatan_penduduk.view/manage`, terpisah
  dari `population.view/update`. Default operator tetap dapat input pengukuran
  umum; ini bukan kewenangan validasi klinis. Ringkasan, tab langsung, query,
  dan aksi diperiksa pada server.
- Pencatatan melalui `RecordResidentHealthMeasurement` dengan audit metadata,
  validasi tanggal lahir/hari lokal, presisi satu desimal, serta submission token
  untuk retry. Pengukuran ulang melalui form baru tetap dimungkinkan.
- Koreksi menyimpan versi baru, wajib alasan, satu pengganti per versi, dan
  menolak koreksi terhadap versi yang sudah diganti. Riwayat asli tidak diedit.
- Batas akses pengukuran disimpan pada `access_village_id`. Untuk legacy,
  migrasi membekukan desa akses saat migrasi, bukan mengklaim lokasi pengukuran
  historis. Catatan tidak otomatis terbuka di desa tujuan ketika penduduk pindah.
- Audit profil keluarga meredaksi isi kesehatan/catatan. Pembacaan payload audit
  lama lewat model juga disaring; raw log lama tidak ditulis ulang atau dihapus.
- Ekspor menyimpan snapshot role dan cakupan wilayah. Worker dan unduhan menolak
  cakupan yang berubah; ekspor legacy tanpa snapshot perlu dibuat ulang.
- Pengingat memeriksa kembali scope dan permission penerima sebelum pengiriman.
- FK pengukuran ke penduduk menggunakan restrict-on-delete. Enkripsi catatan,
  transfer klinis antarwilayah dan kebijakan retensi lengkap belum diimplementasikan.

Validasi: **73 tests passed, 455 assertions**, mencakup suite fondasi baru,
penduduk, rekonsiliasi, ekspor, KK, agenda, audit administrasi, keamanan, dan
sanitasi data. Pint dijalankan pada file PHP terkait; `git diff --check` bersih.
UAT visual/browser dan pengujian beban belum dilakukan.

Migrasi `2026_09_16_000001_harden_health_measurements_and_report_access` dan seeder
aditif `ResidentHealthPermissionSeeder` sudah dijalankan pada database SQLite
lokal. Tidak menjalankan ulang seeder role umum yang dapat menimpa kustomisasi.
Cadangan sebelum migrasi: `/private/tmp/smart-village-foundation.xdwtvD/before.sqlite`.
Pemeriksaan lokal: tidak ada permission lama yang terhapus dan tidak ada error FK.
Database lokal belum memiliki pengukuran; pelestarian nilai pengukuran legacy
diverifikasi terpisah oleh feature test migrasi dengan fixture berisi data.

Catatan di atas merekam keadaan setelah batch fondasi pertama. Implementasi
lanjutan mencakup bayi tanpa NIK, Posyandu, kalkulasi WHO, validasi independen,
risiko dengan konfirmasi indikator, intervensi, ANC, peta dan laporan. Default DDK
baru tidak lagi menganggap rumah/air/sanitasi/listrik telah terverifikasi.
