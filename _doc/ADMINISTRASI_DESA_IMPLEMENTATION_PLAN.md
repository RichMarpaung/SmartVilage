# Rencana Implementasi Modul Administrasi Desa

Dokumen ini memetakan implementasi Modul 1 Administrasi Desa berdasarkan
`_doc/Administrasi Desa.jpeg` ke fondasi aplikasi `smart-village` yang sudah ada.

## Tujuan

Menyediakan pengelolaan administrasi desa yang terintegrasi, memiliki pembatasan
akses berdasarkan wilayah dan peran, mendukung alur persetujuan, serta menyimpan
jejak audit untuk setiap tindakan penting.

## Kondisi Awal

Fondasi berikut sudah tersedia dan harus digunakan kembali:

- autentikasi portal dan pemilihan peran;
- role, permission, dan cakupan wilayah pengguna;
- profil desa pada dashboard desa;
- pola komponen Laravel Livewire;
- pencatatan aktivitas pengguna;
- pola workflow pengajuan, verifikasi, persetujuan, dan penerbitan dari Modul
  Kependudukan.

## Status Implementasi

- Fase 0 selesai pada 19 Juli 2026: permission granular, role aktif, scope
  wilayah, audit polymorphic, dan fondasi delegasi pejabat.
- Fase 1 selesai pada 19 Juli 2026: surat masuk, nomor agenda atomik, lampiran
  privat, disposisi bertingkat, timeline event, notifikasi internal, arsip,
  navigasi Livewire, dan ringkasan dashboard aktual.
- Fase 2 selesai pada 19 Juli 2026: draft dan versi dokumen, pemeriksaan awal Kaur
  TU, review Sekretaris Desa, approval/tanda tangan lokal Kepala Desa, penomoran
  atomik, distribusi beserta bukti, arsip, notifikasi, cetak, dan dashboard.
- Fase 3 selesai pada 19 Juli 2026: Arsip Digital dan Dokumen Desa berversi,
  checksum, file privat, pencarian metadata/isi, review retensi tanpa penghapusan
  langsung, integrasi otomatis dari surat, serta OCR lokal dengan review manusia.
- Fase 4 selesai pada 19 Juli 2026: Agenda Desa dengan penanggung jawab,
  reminder antrean idempotent, hasil kegiatan dan pembatalan; Pengumuman dengan
  review Sekretaris Desa, publikasi Kepala Desa, jadwal dan masa tayang,
  kedaluwarsa otomatis, pencabutan, notifikasi, serta widget dashboard.
- Fase 5 selesai pada 19 Juli 2026: dashboard administrasi berbasis query aktual,
  SLA disposisi dan keterlambatan, laporan surat/disposisi/arsip/agenda/pengumuman
  dengan filter wilayah-periode-status-klasifikasi, cetak dan CSV, serta Audit
  Trail read-only dengan filter aktor, aksi, waktu, objek, role aktif, dan scope.
- Fase 6 ditunda atas keputusan pengguna: BSrE, notifikasi eksternal, cloud
  storage, serta API publik belum diimplementasikan. Seluruh workflow tetap
  memakai tanda tangan lokal, notifikasi database, dan penyimpanan lokal.
- Fase 7 dapat dilanjutkan tanpa mengaktifkan integrasi eksternal.

## Ruang Lingkup

1. Dashboard Administrasi
2. Surat Masuk
3. Surat Keluar
4. Disposisi Surat
5. Arsip Digital
6. Agenda Desa
7. Dokumen Desa
8. Pengumuman
9. Laporan Administrasi
10. Audit Trail
11. Pengaturan Administrasi

Profil Desa tetap memakai fitur yang sudah ada dan hanya diperluas bila field
administrasi yang dibutuhkan belum tersedia.

## Prinsip Teknis

- Semua data wajib memiliki `village_id` dan difilter berdasarkan cakupan wilayah
  pengguna di server, bukan hanya disembunyikan dari antarmuka.
- Identitas publik menggunakan `uid`; primary key internal tetap numerik.
- File disimpan melalui Laravel Filesystem dan tidak diekspos sebagai path bebas.
- Perubahan status dilakukan melalui action/service dan transaksi database.
- Nomor agenda dan nomor surat harus unik per desa, jenis, dan periode yang
  relevan.
- Catatan audit bersifat append-only dan merekam aktor, waktu, IP, data sebelum,
  serta data sesudah.
- Integrasi eksternal berada di belakang interface/adapter agar workflow lokal
  tetap dapat berjalan ketika layanan eksternal tidak tersedia.

## Keputusan Teknologi OCR

OCR dijalankan secara mandiri di server agar dokumen administrasi desa tidak
dikirim ke penyedia cloud. Stack yang dipilih:

- [Tesseract OCR](https://github.com/tesseract-ocr/tesseract) sebagai mesin OCR;
- model bahasa `ind+eng` dari
  [tessdata](https://github.com/tesseract-ocr/tessdata) untuk dokumen Indonesia
  yang mungkin mengandung istilah berbahasa Inggris;
- [`thiagoalessio/tesseract_ocr`](https://packagist.org/packages/thiagoalessio/tesseract_ocr)
  sebagai wrapper PHP;
- [OCRmyPDF](https://github.com/ocrmypdf/OCRmyPDF) untuk menambahkan text layer
  pada PDF hasil scan.

Tesseract dan OCRmyPDF merupakan dependency sistem, bukan hanya dependency
Composer. Environment development, test, dan production harus menyediakan
binary serta model bahasa dengan versi yang terdokumentasi. Laravel memanggilnya
melalui service adapter dan queued job dengan batas waktu, batas memori, retry,
serta pencatatan kegagalan.

Environment pengembangan saat Fase 3 memakai Tesseract 5.5.2, model `ind+eng`,
OCRmyPDF 17.8.1, dan wrapper PHP `thiagoalessio/tesseract_ocr` 2.13.x. Smoke test
terhadap `_doc/Administrasi Desa.jpeg` berhasil menghasilkan teks Indonesia.

OCR bersifat bantuan: hasil mentah, confidence bila tersedia, dan usulan metadata
disimpan terpisah. Operator Desa atau Kaur TU wajib mengoreksi dan mengonfirmasi
hasil sebelum metadata menjadi data resmi. File asli tidak ditimpa; PDF hasil OCR
disimpan sebagai turunan/versi yang dapat ditelusuri.

## Model Data Utama

### Persuratan

- `incoming_letters`: identitas surat, pengirim, tanggal surat/terima, perihal,
  klasifikasi, tingkat keamanan, lampiran utama, nomor agenda, status.
- `outgoing_letters`: draft, tujuan, perihal, klasifikasi, penandatangan, nomor
  surat, tanggal terbit, file final, status persetujuan dan distribusi.
- `letter_attachments`: lampiran untuk surat masuk maupun keluar.
- `letter_number_sequences`: aturan dan counter penomoran per desa/periode.
- `letter_distributions`: tujuan serta kanal distribusi surat keluar.

### Disposisi

- `letter_dispositions`: surat asal, pembuat, tujuan pengguna/jabatan, instruksi,
  batas waktu, prioritas, status, waktu dibaca dan diselesaikan.
- `disposition_events`: riwayat pengalihan, komentar, perubahan status, dan
  penyelesaian disposisi.

### Arsip dan Dokumen

- `digital_archives`: metadata arsip, kategori, indeks, lokasi file, checksum,
  retensi, tingkat akses, sumber dokumen, dan status.
- `archive_versions`: versi file dan metadata agar pergantian dokumen terlacak.
- `village_documents`: dokumen desa non-surat seperti SK, peraturan, laporan, dan
  dokumen organisasi.

### Agenda dan Pengumuman

- `village_agendas`: judul, waktu, lokasi, penanggung jawab, peserta, pengingat,
  status, serta hasil kegiatan.
- `announcements`: isi, periode tayang, target audiens, status review/publikasi,
  pembuat, reviewer, dan kanal publikasi.

### Pendukung

- `administration_settings`: format nomor surat, klasifikasi, retensi, pejabat
  penandatangan, serta preferensi notifikasi per desa.
- `administration_activity_logs`: audit khusus objek administrasi atau perluasan
  audit generik yang sudah tersedia agar mendukung polymorphic subject.
- `notification_deliveries`: antrean dan hasil pengiriman setiap kanal.
- `external_signature_requests`: status permintaan tanda tangan elektronik dan
  referensi dari penyedia.
- `ocr_jobs`: status ekstraksi teks beserta hasil mentah dan hasil koreksi.

## Role, Scope, dan Pemisahan Tugas

Tujuh role pada diagram sudah tersedia di `RolePermissionSeeder` dan `UserSeeder`:

- `super_admin`;
- `admin_kabupaten`;
- `admin_kecamatan`;
- `kepala_desa`;
- `sekretaris_desa`;
- `kaur_tata_usaha`;
- `operator_desa`.

Role lain yang sudah ada, seperti `kasi_pemerintahan`, `petugas_loket`,
`operator_pelayanan`, dan `masyarakat`, tidak otomatis mendapat akses Modul
Administrasi Desa. Akses tambahan hanya diberikan melalui keputusan bisnis dan
permission eksplisit.

### Aturan Scope

| Role | Scope data | Batasan utama |
| --- | --- | --- |
| Super Admin | Seluruh wilayah | Akses untuk administrasi sistem dan audit; tidak menjadi approver operasional desa |
| Admin Kabupaten | Semua desa turunan dari `regency` pengguna | Read-only untuk monitoring, dashboard, laporan, dan audit sesuai kewenangan |
| Admin Kecamatan | Semua desa turunan dari `district` pengguna | Read-only untuk monitoring, dashboard, laporan, dan audit sesuai kewenangan |
| Kepala Desa | Tepat satu `village` pengguna | Approval, tanda tangan, disposisi, monitoring, dan laporan desa sendiri |
| Sekretaris Desa | Tepat satu `village` pengguna | Review persuratan, koreksi metadata, koordinasi disposisi, dan laporan desa sendiri |
| Kaur Tata Usaha | Tepat satu `village` pengguna | Operasional persuratan, arsip, dokumen, agenda, pengumuman, dan distribusi |
| Operator Desa | Tepat satu `village` pengguna | Input, unggah, dan perbaikan draft; tidak boleh review/approve/sign |

`scope_type` dan `scope_id` wajib divalidasi di server. Scope kabupaten dan
kecamatan diterjemahkan menjadi daftar desa turunannya. ID desa dari request
tidak boleh dipercaya tanpa pemeriksaan relasi wilayah.

### Matriks Aksi

Legenda: `R` mengerjakan, `V` review/verifikasi, `A` menyetujui, `M` monitoring,
dan `-` tidak memiliki akses.

| Fitur/Aksi | Super Admin | Admin Kabupaten | Admin Kecamatan | Kepala Desa | Sekretaris Desa | Kaur TU | Operator Desa |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Dashboard administrasi | M | M | M | M | M | M | M |
| Input surat masuk | - | - | - | - | V | R | R |
| Registrasi/nomor agenda | - | - | - | - | V | R | R |
| Membuat disposisi | - | - | - | A | R | - | - |
| Meneruskan disposisi | - | - | - | A | R | R jika dituju | - |
| Menyelesaikan disposisi | - | - | - | R jika dituju | R jika dituju | R jika dituju | R jika dituju |
| Membuat draft surat keluar | - | - | - | - | V | R | R |
| Review surat keluar | - | - | - | - | V | R awal | - |
| Approval surat keluar | - | - | - | A | - | - | - |
| Tanda tangan surat | - | - | - | A | - | - | - |
| Penomoran surat keluar | - | - | - | - | V | R | - |
| Distribusi surat keluar | - | - | - | - | V | R | R |
| Kelola arsip/dokumen | Konfigurasi | - | - | M | V | R | R terbatas |
| Kelola agenda | - | - | - | M | V | R | R |
| Review/publikasi pengumuman | Konfigurasi | - | - | A opsional | V | R | Draft saja |
| Laporan | M | M | M | M | R | R | Lihat/ekspor sesuai izin |
| Audit trail | M global | M scope | M scope | M desa | M desa | Lihat aktivitas sendiri/unit | Lihat aktivitas sendiri |
| Pengaturan administrasi | Konfigurasi global | - | - | A desa | R desa | - | - |

Super Admin memiliki akses teknis untuk dukungan dan audit, tetapi tidak boleh
dipakai sebagai pengganti approval Kepala Desa. Jika kebutuhan operasional
memerlukan pejabat pengganti, gunakan delegasi resmi dengan periode berlaku,
alasan, pemberi delegasi, penerima, dan audit; jangan mengubah role pengguna
secara sementara tanpa riwayat.

### Permission yang Direncanakan

Permission generik `administrasi_desa.view/create/update/approve` yang tersedia
saat ini terlalu lebar. Permission perlu dipecah per resource dan aksi, misalnya:

- `administrasi_dashboard.view`;
- `surat_masuk.view`, `surat_masuk.create`, `surat_masuk.update`,
  `surat_masuk.register`, `surat_masuk.archive`;
- `disposisi.view`, `disposisi.create`, `disposisi.forward`,
  `disposisi.complete`;
- `surat_keluar.view`, `surat_keluar.create`, `surat_keluar.update`,
  `surat_keluar.precheck`, `surat_keluar.review`, `surat_keluar.approve`,
  `surat_keluar.sign`, `surat_keluar.number`, `surat_keluar.distribute`,
  `surat_keluar.archive`;
- `arsip_digital.view`, `arsip_digital.upload`, `arsip_digital.manage`,
  `arsip_digital.download`, `arsip_digital.retention_review`;
- `agenda_desa.view`, `agenda_desa.manage`;
- `pengumuman.view`, `pengumuman.create`, `pengumuman.review`,
  `pengumuman.publish`;
- `laporan_administrasi.view`, `laporan_administrasi.export`;
- `audit_administrasi.view`;
- `pengaturan_administrasi.manage`.

Permission harus dievaluasi terhadap role aktif (`smart_village_role_code`),
bukan gabungan seluruh role yang dimiliki pengguna. Ini mencegah pengguna
multi-role membawa hak dari role lain ke sesi yang sedang aktif. Super Admin
dapat memiliki wildcard melalui policy, tetapi aksesnya tetap tercatat.

Admin Kabupaten dan Admin Kecamatan saat ini belum mendapat
`administrasi_desa.view` di seeder. Pada implementasi, keduanya diberi permission
monitoring granular, bukan permission membuat atau mengubah data.

## Workflow dan Status

### Surat Masuk

`RECEIVED -> REGISTERED -> DISPOSITIONED -> IN_PROGRESS -> COMPLETED -> ARCHIVED`

1. Operator Desa atau Kaur TU menerima dan mengunggah hasil scan.
2. Operator Desa atau Kaur TU mengisi metadata; Sekretaris Desa memverifikasi.
3. Sistem memberikan nomor agenda yang atomik.
4. Sekretaris Desa memvalidasi dan meneruskan surat kepada Kepala Desa.
5. Kepala Desa membuat disposisi; Sekretaris Desa dapat menyiapkan instruksi
   tetapi tidak memberi approval atas namanya.
6. Pengguna yang dituju memproses dan menyelesaikan tugas sesuai permission.
7. Surat masuk diarsipkan beserta seluruh riwayatnya.

### Surat Keluar

`DRAFT -> IN_REVIEW -> REVISION_REQUIRED -> APPROVED -> SIGNED -> NUMBERED -> DISTRIBUTED -> ARCHIVED`

1. Operator Desa atau Kaur TU membuat draft dan lampiran.
2. Kaur TU melakukan pemeriksaan awal dan Sekretaris Desa melakukan review.
3. Kepala Desa memberikan persetujuan.
4. Dokumen ditandatangani secara lokal atau melalui adapter BSrE.
5. Kaur TU menjalankan penomoran; sistem hanya mengalokasikan nomor setelah
   persetujuan/tanda tangan berhasil.
6. Kaur TU atau Operator Desa mencatat distribusi dan bukti kirim.
7. Dokumen final masuk ke arsip digital.

### Arsip Digital

`UPLOADED -> METADATA_PENDING -> INDEXED -> ACTIVE -> RETENTION_REVIEW -> ARCHIVED/DESTROYED`

Penghapusan permanen tidak dilakukan langsung dari antarmuka operasional.
Keputusan retensi harus mendapat otorisasi dan meninggalkan audit trail.

### Agenda Desa

`DRAFT -> SCHEDULED -> IN_PROGRESS -> COMPLETED/CANCELLED`

Reminder dibuat sebagai job antrean dan setiap hasil pengiriman disimpan.

### Pengumuman

`DRAFT -> IN_REVIEW -> PUBLISHED -> EXPIRED/RETRACTED`

Publikasi awal dapat ditampilkan di dashboard internal. Website desa dan aplikasi
mobile menggunakan adapter/API yang sama setelah integrasi tersedia.

## Tahapan Implementasi

### Fase 0 — Kontrak dan Fondasi

- Finalisasi field, klasifikasi surat, format nomor, status, dan matriks akses.
- Pecah permission Administrasi Desa per resource/aksi dan petakan ketujuh role
  utama di seeder.
- Tambahkan permission monitoring terpisah untuk Admin Kabupaten dan Admin
  Kecamatan.
- Ubah pemeriksaan authorization agar memakai role aktif serta permission role
  tersebut, bukan union seluruh role pengguna.
- Buat policy/helper pembatasan cakupan wilayah yang dapat digunakan ulang.
- Buat aturan delegasi pejabat bila pengganti Kepala Desa memang dibutuhkan.
- Perluas audit generik agar dapat menunjuk berbagai objek administrasi.
- Lengkapi factory dan data demo untuk ketujuh role pada diagram.

Kriteria selesai: permission tiap role diuji di server, sesi multi-role tidak
mengalami privilege leakage, pengguna lintas desa tidak dapat membaca atau
mengubah data desa lain, admin wilayah hanya dapat monitoring desa turunannya,
dan setiap transisi status tercatat.

### Fase 1 — Surat Masuk dan Disposisi

- Buat migration, model, action workflow, policy, dan penyimpanan lampiran.
- Buat halaman daftar, pencarian/filter, form input, detail, timeline, dan
  disposisi.
- Implementasikan nomor agenda atomik dan notifikasi internal.
- Tambahkan ringkasan surat masuk serta disposisi di dashboard.

Kriteria selesai: alur dari penerimaan hingga arsip berjalan end-to-end, termasuk
penolakan akses, validasi transisi, dan audit.

### Fase 2 — Surat Keluar

- Buat draft, review/revisi, approval, penomoran, dokumen final, dan distribusi.
- Sediakan cetak/PDF lokal sebagai jalur tanda tangan manual terlebih dahulu.
- Pastikan nomor surat tidak dapat dipakai ganda ketika ada request bersamaan.
- Tambahkan ringkasan surat keluar di dashboard.

Kriteria selesai: draft dapat diproses sampai distribusi dan arsip tanpa integrasi
eksternal, dengan riwayat versi dan persetujuan lengkap.

### Fase 3 — Arsip Digital dan Dokumen Desa

- Buat klasifikasi, metadata, indexing, versi, checksum, retensi, dan pencarian.
- Hubungkan surat final ke arsip tanpa duplikasi file yang tidak perlu.
- Terapkan authorization untuk download dan preview file.
- Tambahkan proses review retensi yang aman.
- Pasang adapter Tesseract untuk JPG/PNG dan OCRmyPDF untuk PDF hasil scan.
- Jalankan OCR lewat queue, simpan hasil mentah, dan sediakan layar koreksi oleh
  Operator Desa/Kaur TU sebelum metadata dikonfirmasi.
- Indeks teks hasil OCR agar pencarian dapat menemukan isi dokumen tanpa mengubah
  file asli.

Kriteria selesai: arsip dapat ditelusuri berdasarkan metadata dan isi terindeks,
versi terlacak, kegagalan OCR dapat diulang dengan aman, serta file dan teks OCR
tidak dapat diakses tanpa otorisasi.

### Fase 4 — Agenda dan Pengumuman

- Implementasikan CRUD agenda, penanggung jawab, reminder, dan hasil kegiatan.
- Implementasikan review, penjadwalan publikasi, masa tayang, dan pencabutan
  pengumuman.
- Tambahkan widget agenda terdekat dan notifikasi pada dashboard.

Kriteria selesai: agenda dan pengumuman mengikuti status yang valid dan job
terjadwal aman dijalankan ulang tanpa membuat kiriman ganda.

### Fase 5 — Dashboard, Laporan, dan Audit Trail

- Statistik surat per periode/status, SLA disposisi, agenda terdekat, dan arsip.
- Filter laporan berdasarkan desa, periode, klasifikasi, status, dan unit tujuan.
- Cetak dan ekspor CSV dengan permission khusus.
- Halaman audit dengan filter aktor, objek, aksi, waktu, dan cakupan wilayah.

Kriteria selesai: angka dashboard berasal dari query data aktual, laporan sesuai
scope, ekspor diuji, dan audit tidak dapat diubah melalui UI.

### Fase 6 — Integrasi Eksternal

- Adapter BSrE untuk tanda tangan elektronik.
- Kanal notifikasi email, WhatsApp, SMS, atau push sesuai penyedia terpilih.
- Adapter penyimpanan cloud bila dibutuhkan.
- Endpoint publikasi untuk website desa dan aplikasi mobile.

Kriteria selesai: callback diverifikasi, retry idempotent, kegagalan eksternal
tidak merusak status lokal, secret tidak tersimpan di database/log, dan tersedia
fallback operasional.

### Fase 7 — Hardening dan Rilis

- Uji feature untuk happy path, transisi ilegal, permission, scope, upload,
  penomoran bersamaan, dan ekspor.
- Uji unit untuk generator nomor, state transition, klasifikasi, dan adapter.
- Uji OCR pada JPG/PNG/PDF, dokumen miring, hasil kosong, timeout, retry, dan
  koreksi manusia.
- Validasi ukuran/tipe file, malware-scanning hook, rate limit, dan signed URL.
- Uji backup/restore file dan database serta prosedur retensi.
- Dokumentasi operator, reviewer, approver, dan admin.

Kriteria selesai: seluruh test lulus, migrasi dapat dijalankan pada database baru,
build frontend berhasil, data demo dapat menjalankan skenario end-to-end, dan
tidak ada fitur integrasi yang ditampilkan sebagai aktif sebelum dikonfigurasi.

## Strategi Pengujian

Setiap fase wajib menambahkan pengujian sebelum beralih ke fase berikutnya:

- schema dan relasi model;
- authorization untuk ketujuh role, role aktif, pengguna multi-role, dan cakupan
  wilayah;
- larangan self-approval dan larangan Operator/Kaur TU menandatangani surat;
- monitoring read-only Admin Kabupaten/Kecamatan pada desa turunannya;
- transisi status yang sah dan penolakan transisi ilegal;
- validasi form dan upload;
- keunikan nomor agenda/surat;
- audit sebelum/sesudah;
- isolasi data antar desa;
- komponen Livewire dan navigasi;
- cetak, unduh, pencarian, filter, dan pagination;
- kegagalan serta retry job/integrasi eksternal.

## Urutan Delivery yang Disarankan

1. Fase 0 dan Fase 1 sebagai MVP operasional pertama.
2. Fase 2 untuk melengkapi siklus persuratan.
3. Fase 3 agar seluruh hasil persuratan memiliki arsip resmi.
4. Fase 4 untuk koordinasi dan publikasi internal.
5. Fase 5 untuk kebutuhan pimpinan dan pengawasan.
6. Fase 6 hanya setelah vendor, kredensial, biaya, dan SLA integrasi eksternal
   diputuskan; OCR lokal tidak menunggu fase ini.
7. Fase 7 dilakukan terus-menerus dan menjadi gerbang rilis produksi.

## Di Luar Scope Awal

- Penyedia BSrE, WhatsApp/SMS, push notification, dan cloud tertentu sebelum ada
  keputusan integrasi serta kredensial.
- Migrasi massal arsip fisik lama.
- Editor dokumen perkantoran penuh di dalam browser.
- Penghapusan arsip permanen tanpa kebijakan retensi resmi.
- Klaim bahwa integrasi eksternal aktif sebelum adapter dikonfigurasi dan diuji.
