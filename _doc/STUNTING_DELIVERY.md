# Delivery modul stunting

Tanggal: 16 September 2026. Lingkungan: workspace dan SQLite lokal, bukan produksi.

## Cakupan yang tersedia

Seluruh kelompok fitur pada plan telah disambungkan ke menu Stunting. Ini adalah
implementasi operasional inti FR-STN-001–014, bukan klaim terpenuhinya estimasi
300–400 butir yang tidak dirinci BRD. Pengesahan klinis dan UAT operasional tidak
dapat digantikan oleh pengujian kode.

| Paket | Implementasi |
| --- | --- |
| P0 | Definisi cohort, denominator, versi WHO dan tes contoh acuan; aktivasi klinis produksi dipagari konfigurasi |
| P1 | Scope/penugasan, permission, FK restrict, enkripsi catatan & bukti, audit metadata |
| P2 | Sasaran balita, kelahiran tanpa NIK, rekonsiliasi identitas, orang tua dari referensi, riwayat kepesertaan, Posyandu dan sesi |
| P3 | BB/PB/TB/LK/LILA, metode ukur, kalkulasi WHO, draf/pengajuan/validasi/pengembalian, koreksi append-only, grafik dan impor legacy eksplisit |
| P4 | Menu, dashboard, daftar belum diukur, filter periode/desa/Posyandu/dusun, PDF/CSV satu service, snapshot final dan revisi |
| P5 | Risiko indikator terkonfirmasi, referensi versi DDK/pengukuran, intervensi spesifik/sensitif, pelaksanaan/evaluasi, kunjungan dan pengingat internal, materi edukasi dan publikasi terpisah |
| P6 | Episode kehamilan, ANC khusus bidan, hasil dan risiko manual berbasis pemeriksaan, layanan imunisasi/vitamin/ASI/MPASI/rujukan |
| P7 | Peta batas wilayah/agregat dan lokasi individu privat, konvergensi/tren, referensi anggaran dan bukti pengeluaran, bantuan eksternal dengan provenance, transfer riwayat dua pihak |

## Keputusan desain

- `stunting_subjects` menunjuk `resident_id` atau `birth_registration_id`, tanpa NIK
  buatan. Pengajuan harus VERIFIED/APPROVED. Rekonsiliasi mengisi resident_id pada
  subjek yang sama. Kepesertaan tidak dibuat ulang dan riwayat tetap terhubung.
- Satu subjek mempunyai riwayat kepesertaan yang tidak bertumpang tindih. Desa,
  KK, Posyandu, dusun serta tanggal lahir/jenis kelamin saat pendaftaran dibekukan
  pada kepesertaan. Perubahan identitas tidak menghitung ulang hasil sah lama.
- Pemeriksaan menggunakan `stunting_records` bertipe (pengukuran, ANC, risiko,
  pelayanan, kunjungan, evaluasi), dengan payload bertipe dan validasi server per
  jenis; bukan formulir JSON bebas. Relasi penting tetap FK, bukan nama duplikat.
  Penyatuan ini sengaja menggantikan usulan tabel pemeriksaan terpisah pada plan.
- Pengukuran umum lama tidak diubah menjadi diagnosis otomatis. Impor eksplisit
  memerlukan akses kesehatan lama, metode/edema yang dikonfirmasi, mempertahankan
  FK sumber unik dan snapshot input, lalu masuk draf validasi. Catatan sumber
  menyatakan asal pelayanan historis legacy belum diketahui.
  Pengukuran stunting baru tidak disalin kembali sebagai baris pengukuran umum;
  sumber klinisnya tetap record stunting, sehingga tidak dihitung dua kali.
- Koreksi adalah record baru dengan supersedes unik dan alasan. Versi superseded
  tidak dihitung; selama koreksi belum sah, sasaran belum mempunyai hasil sah
  untuk versi tersebut. Tidak ada aksi hapus permanen catatan/bukti.
- Validasi antropometri hanya bidan/petugas gizi dengan penugasan aktif, berbeda
  dari pencatat/pengaju. ANC hanya dicatat/divalidasi bidan. Super admin secara
  default mengelola akses, sasaran dan audit; bukan validator klinis.
- TPPS dapat mencatat/meninjau risiko, hasil kunjungan dan evaluasi administratif;
  permission validasi tidak melewati pembatasan jenis catatan pada server.
- Risiko keluarga memakai indikator YES/NO/UNKNOWN yang diverifikasi petugas,
  bukan skor medis buatan. DDK tidak dikonfirmasi otomatis; versi kedaluwarsa
  ditolak. Tanpa DDK, alasan fallback wajib. Kehamilan/anemia tidak didiagnosis
  otomatis dari satu angka; penilaian petugas dan dasar klinis dicatat eksplisit.
- Data raw/hasil klinis, catatan risiko, intervensi, snapshot serta lampiran privat
  dienkripsi menggunakan kunci aplikasi. Migrasi terpisah mengenkripsi notes dan
  correction_reason pengukuran lama serta health_notes/notes DDK. Cast kompatibel
  pembacaan data lama selama rolling deployment. Metadata audit tidak memuat isi.
- Riwayat lintas wilayah tidak mengikuti perubahan desa secara otomatis. Tujuan
  meminta transfer dengan referensi persetujuan; petugas sumber yang berbeda
  menyetujui. Transfer memberi akses baca hasil sah, bukan hak mengubah atau
  memasukkan pelayanan sumber ke statistik tujuan. Akses dapat dicabut.
- Agenda umum hanya berisi judul/lokasi generik. Subjek dan catatan berada di
  modul privat. Pengingat internal memeriksa kembali peran, izin, dan penugasan
  saat eksekusi; payload notifikasi tidak berisi identitas sasaran.
- Peta agregat memakai geometri resmi desa, bukan centroid rumah. Titik individual
  hanya dengan izin khusus dan lokasi KK yang memiliki referensi persetujuan.
  Warna/popup membedakan kasus, risiko dan belum dapat dinilai. Laporan historis
  tidak mengklaim titik rumah historis: koordinat adalah lokasi KK yang saat ini
  tersedia. Gunakan tile server yang sesuai kebijakan privasi organisasi.
- Sumber bansos umum belum ada: layanan bantuan sosial adalah catatan eksternal
  dengan referensi bukti dan alasan, **bukan sinkronisasi bansos otomatis**.
- Pagu dan bukti pengeluaran ditautkan ke record keuangan satu desa; aplikasi tidak
  mengarang alokasi biaya per pasien atau menjumlahkan seluruh pagu sebagai biaya
  stunting. Posting/reversal tetap dilakukan modul keuangan.

## Referensi klinis dan batas penggunaan

Dataset numerik WHO Child Growth Standards dipatok pada revision
`b776d8a12b1c97369c748b561159fd2ec4f4db58`, disimpan offline beserta lisensi upstream
dan checksum di `resources/data/who-growth`. Implementasi LMS menggunakan umur
hari dan aturan konversi panjang/tinggi WHO, serta ekstensi ekor distribusi BB/IMT.
Empat contoh numerik upstream menjadi tes pembanding; batas klasifikasi dan
edema juga diuji. Flag kualitas bukan diagnosis normal.

Sumber primer:

- https://github.com/WorldHealthOrganization/anthro
- https://www.who.int/tools/child-growth-standards/software
- https://jdih.kemkes.go.id/storage/documents/pdfs/2020permenkes002.pdf

Permenkes menjelaskan umur bulan penuh, sementara kalkulator ini adalah algoritma
WHO harian. Versi ini tidak dilabeli sebagai implementasi identik tabel bulanan
Permenkes. Penanggung jawab kesehatan perlu mengesahkan metode, aturan operasional,
contoh kasus, dan workflow sebelum produksi. Pada APP_ENV=production, validasi
antropometri diblokir sampai `STUNTING_CLINICAL_STANDARD_REVIEWED=true` ditetapkan
sesudah pengesahan tersebut. Hasil lokal/testing tetap memerlukan validator
independen; tidak otomatis menjadi hasil sah.

## Definisi laporan

Sasaran aktif pada akhir periode dengan usia <5 tahun memakai snapshot identitas
kepesertaan. Anak diukur dihitung unik; status gizi adalah pengukuran efektif sah
terakhir dalam periode. Kasus pendek/sangat pendek dibagi anak dengan hasil sah,
bukan seluruh penduduk. Penyebut nol ditampilkan sebagai belum ada data. Laporan
tanpa snapshot adalah draf dinamis; finalisasi membekukan angka dan filter,
revisi membuat snapshot baru beserta alasan. Unduhan snapshot hanya pembuat dan
ditolak setelah role/scope/penugasan berubah. Perbandingan memakai periode
sebelumnya dengan panjang hari sama, dalam poin persentase.

Mode detail privat menambahkan daftar balita/ibu hamil, hasil sah terakhir, tanggal
ANC/umur kehamilan, jumlah layanan, dan rencana intervensi pada CSV/PDF. Mode ini
memerlukan izin individu selain izin ekspor; snapshot detail lama juga ditolak jika
izin individu dicabut. NIK dan catatan bebas klinis tidak dimasukkan ke ekspor.
Layar membatasi pratinjau individu pada 100 baris; PDF dibatasi 1.000 baris gabungan.
Angka risiko keluarga memakai penilaian sah terbaru per KK, bukan menghitung
saudara kandung sebagai keluarga berbeda atau mempertahankan risiko positif lama
setelah ada penilaian keluarga yang lebih baru.

Desa tanpa kepesertaan tidak dimuat saat laporan lintas wilayah, agar master
nasional tidak dipindai sebagai ribuan baris nol. Laporan kehamilan, risiko,
intervensi, penerima layanan dan keterlambatan tersedia pada ringkasan konvergensi.

## Penerapan lokal dan operasi

- Migrasi modul: `2026_09_16_000002_create_stunting_module`.
- Backfill enkripsi: `2026_09_16_000003_encrypt_legacy_health_notes`.
- Seeder aditif: `StuntingPermissionSeeder`; tidak menjalankan ulang seeder role
  umum pada database yang sudah dikustomisasi.
- Kedua migrasi sudah diterapkan ke SQLite lokal, batch 9. Backup sebelum
  penerapan: `/private/tmp/smart-village-stunting.xAXj4t/before.sqlite`.
  `integrity_check` menghasilkan `ok`; FK tanpa error; permission lama yang
  terhapus = 0; jumlah penduduk tetap 1 dan pengukuran lama tetap 0. Backfill
  dengan data berisi serta rollback diuji pada fixture terpisah, bukan disimpulkan
  dari database lokal kosong.
- Pengguna kesehatan dibuat/ditetapkan melalui manajemen pengguna. Petugas harus
  diberi role yang benar dan penugasan aktif melalui Stunting → Penugasan Petugas.
  Tidak dibuat akun atau pasien demonstrasi pada database lokal saat rollout ini.
- Queue/scheduler menjalankan `SendStuntingReminders` setiap menit. Kanal yang
  digunakan hanya notifikasi internal, bukan WhatsApp/SMS.
- Jangan menghapus/mengganti APP_KEY tanpa prosedur rotasi dan APP_PREVIOUS_KEYS.
  Backup database serta file privat harus dipulihkan bersama kunci yang benar.
  Backup lama dan raw audit historis tetap memerlukan proteksi media/akses.
- Sebelum produksi: UAT oleh kader/bidan/gizi/TPPS, tinjauan standar, audit akun,
  pengujian backup/restore staging, konfigurasi queue/scheduler, retensi dokumen,
  pemantauan performa dan beban representatif. Target SLA bukan klaim hasil unit test.

## Verifikasi

Hasil regresi akhir seluruh aplikasi: **328 tes lulus, 2.098 assertions**, sekitar
377 detik. Limit memori PHPUnit dinaikkan dari 512 MB menjadi 1 GB karena suite
penuh melampaui batas lama; perubahan ini hanya berlaku pada environment test.
Verifikasi terfokus fondasi dan modul stunting juga lulus: **40 tes, 223
assertions**.

Tes modul mencakup contoh WHO & checksum, batas klasifikasi/metode/edema,
bayi tanpa NIK dan rekonsiliasi, duplikasi, lintas desa/penugasan, validasi mandiri
yang ditolak, koreksi, enkripsi/backfill/rollback/impor, pembatasan ANC/TPPS,
transfer/pencabutan, bukti privat, pengingat idempoten, render semua menu yang
diizinkan, form referensi, peta privat, laporan agregat/individu, snapshot dan
pencabutan izin, cohort historis, serta risiko terbaru lintas saudara satu KK.

Build Vite lulus; Pint dijalankan pada file terkait; `git diff --check` bersih.
`PRAGMA integrity_check` menghasilkan `ok`, tidak ada error foreign key, dan 11
tabel stunting tersedia. Scheduler `stunting:due-reminders` terdaftar setiap
menit. Smoke check SQLite lokal mengonfirmasi operator dapat melihat
menu/registrasi, tidak mempunyai izin validasi klinis, dan laporan kosong dapat
dimuat tanpa data demo.

**Batas verifikasi:** UAT visual browser, uji beban, pemulihan staging dengan kunci,
peninjauan klinis dan rollout produksi belum dijalankan. File belum di-commit atau
di-push; pekerjaan lain pada worktree dipertahankan.
