# Rencana Implementasi MVP Modul Pengaduan Masyarakat

Tanggal: 17 September 2026  
Sumber: `/Users/meowair/Documents/Tanniewa/module/15. MODUL PENGADUAN MASYARAKAT.docx`  
Status: rencana implementasi dengan hardening lintas modul sebagai release gate  
Keputusan ruang lingkup: portal warga terautentikasi, pengaduan offline oleh
petugas, workflow sampai penutupan, SLA, rating, laporan, dan referral sektoral
termasuk MVP; anonimitas penuh, video, GIS dashboard, dan mutasi otomatis lintas
modul tidak termasuk MVP.

## 1. Ringkasan Keputusan

MVP menyediakan alur operasional berikut:

```text
Warga/petugas membuat pengaduan
    -> sistem menerbitkan nomor tiket
    -> operator memverifikasi
    -> Sekretaris/Kepala Desa mendisposisikan
    -> petugas menindaklanjuti
    -> bukti penyelesaian dicatat
    -> pengaduan diselesaikan dan ditutup
    -> warga memberi rating
    -> hasil dapat dimonitor, dicetak, diekspor, dan diaudit
```

Pengaduan dapat diteruskan dan ditautkan ke Bansos, Stunting, UMKM, Pertanian,
Perikanan, atau Pariwisata. Modul Pengaduan tidak boleh langsung membuat atau
mengubah record bisnis modul tersebut. Petugas modul tujuan menerima referral,
menjalankan action resmi modulnya, lalu menautkan record canonical yang sudah
valid.

Implementasi Pengaduan belum boleh dimulai dari integrasi lintas modul sebelum
hardening pada Bagian 3 selesai dan seluruh release gate lulus.

## 2. Tujuan MVP

MVP harus:

1. menyediakan kanal pengaduan yang dapat digunakan warga dengan akun portal;
2. mendukung pencatatan pengaduan telepon, surat, atau datang langsung oleh
   petugas desa;
3. memastikan setiap pengaduan mempunyai pemilik, kategori, status, SLA, dan
   histori yang dapat ditelusuri;
4. memisahkan data pelapor, narasi privat, ringkasan publik, dan catatan internal;
5. menegakkan permission, kepemilikan, penugasan, serta scope wilayah pada setiap
   query, mutation, file, laporan, dan relasi lintas modul;
6. menggunakan identitas penduduk, wilayah, perangkat, dan organisasi yang sudah
   ada sebagai sumber kebenaran;
7. mendukung referral sektoral tanpa melewati workflow atau permission modul
   tujuan;
8. menyediakan ringkasan operasional, laporan, rating, dan audit trail yang dapat
   direkonsiliasi ke record sumber.

## 3. Release Gate Sebelum Implementasi Pengaduan

Audit tanggal 17 September 2026 menemukan bahwa workflow mutasi modul sektoral
umumnya aman, tetapi beberapa selector dan state Livewire belum cukup kuat untuk
dijadikan fondasi integrasi Pengaduan.

### 3.1 Hardening state Livewire

Untuk `SocialAssistanceWorkspace`, `UmkmWorkspace`, `AgricultureWorkspace`,
`FisheryWorkspace`, `TourismWorkspace`, dan `StuntingWorkspace`:

- beri `#[Locked]` pada `section`, `formType`, UID internal, dan state lain yang
  tidak boleh diperbarui langsung oleh klien;
- `villageId` hanya boleh berubah melalui method pemilihan desa yang memeriksa
  scope server; bila tetap public, setiap render dan query referensi wajib
  memvalidasi ulang desa;
- jangan mengandalkan nilai `villageId` untuk otorisasi tanpa menginterseksikannya
  dengan scope service modul;
- ulangi permission section pada setiap request, bukan hanya saat `mount()`;
- query audit harus memakai scope service dan permission audit khusus;
- tambahkan tes yang memanggil `set('villageId', ...)`, `set('section', ...)`,
  dan method Livewire secara langsung.

### 3.2 Kontrak akses referensi lintas modul

Buat pola tunggal untuk selector referensi lintas modul. Referensi hanya dapat
ditampilkan dan dipilih jika aktor memenuhi seluruh syarat berikut:

```text
permission pada modul pemanggil
AND permission referensi pada modul sumber
AND scope modul sumber
AND status record sumber yang diperbolehkan
```

Hardening minimum:

- UMKM -> Arsip Digital menerapkan `ArchiveAccess`, status arsip aktif, dan
  permission arsip yang sesuai;
- Pertanian -> Buku Tanah memerlukan akses tanah dan desa yang sama;
- Perikanan -> Aset/Tanah memerlukan akses modul sumber serta desa yang sama;
- Stunting -> Anggaran/Keuangan memakai kontrak referensi terbatas atau
  konfirmasi petugas Keuangan;
- selector tidak boleh membocorkan judul, nomor, nilai, identitas, atau metadata
  record yang tidak dapat dibuka aktor melalui modul sumber.

### 3.3 Dokumen privat Bansos

- pisahkan hak melihat daftar dari hak mengunduh dokumen privat;
- verifikasi checksum saat dokumen dibuka;
- catat audit download;
- gunakan `Cache-Control: private, no-store` dan
  `X-Content-Type-Options: nosniff`;
- test akses dokumen lintas desa, tanpa permission, dokumen void, checksum salah,
  dan file hilang.

### 3.4 Portabilitas constraint

Constraint konsistensi lintas desa pada Pertanian dan Perikanan saat ini memiliki
trigger khusus SQLite. Sebelum deployment pada driver lain:

- tentukan driver database produksi;
- sediakan composite constraint/trigger ekuivalen bila bukan SQLite;
- jalankan migration fresh, rollback, dan integration test pada driver produksi;
- jangan menganggap feature test SQLite cukup membuktikan constraint database
  pada MySQL/PostgreSQL.

### 3.5 Kriteria lulus release gate

Pengembangan integrasi Pengaduan boleh dilanjutkan setelah:

- state Livewire yang sensitif terkunci dan scope dibuktikan melalui negative
  tests;
- selector lintas modul memeriksa permission sumber;
- metadata arsip, tanah, aset, anggaran, dan keuangan tidak bocor;
- dokumen privat Bansos mengikuti pola keamanan file Stunting;
- test lintas desa, lintas role, revoked assignment, guessed ID/UID, dan direct
  Livewire invocation lulus;
- seluruh perubahan hardening lulus focused tests dan full suite.

## 4. Ruang Lingkup MVP

### 4.1 Termasuk MVP

1. pengajuan oleh warga terautentikasi;
2. registrasi pengaduan offline oleh operator/petugas loket;
3. jenis pengajuan: pengaduan, aspirasi, saran, kritik, dan permohonan informasi;
4. nomor tiket otomatis dan unik per desa/tahun;
5. master kategori dan SLA yang dapat dikonfigurasi;
6. prioritas, wilayah kejadian, alamat, dan koordinat opsional;
7. lampiran foto dan dokumen privat;
8. verifikasi, perbaikan, penolakan, disposisi, tindak lanjut, penyelesaian,
   penutupan, dan pembukaan kembali;
9. bukti penyelesaian wajib sebelum `RESOLVED` sesuai kategori;
10. identitas pelapor normal atau dirahasiakan dari petugas non-esensial;
11. riwayat status dan audit teknis append-only;
12. referral dan penautan aman ke modul sektoral existing;
13. notifikasi dalam aplikasi;
14. rating dan ulasan setelah penyelesaian;
15. dashboard operasional tanpa GIS;
16. pencarian, filter, pagination, detail modal, cetak, dan CSV;
17. monitoring kecamatan/kabupaten sesuai scope dengan identitas pelapor
    disembunyikan secara default.

### 4.2 Tidak termasuk MVP

- pengaduan publik tanpa akun;
- anonimitas penuh;
- upload video;
- WhatsApp, SMS, email, atau push notification eksternal;
- peta publik, heatmap, dan dashboard GIS;
- publikasi isi pengaduan secara terbuka;
- komentar percakapan real-time;
- tanda tangan elektronik tersertifikasi;
- eskalasi otomatis ke instansi eksternal;
- pembuatan otomatis penerima Bansos, data klinis Stunting, usaha UMKM, pelaku
  Pertanian/Perikanan, atau destinasi Pariwisata;
- perubahan status modul sektoral berdasarkan status Pengaduan;
- integrasi otomatis Persuratan/Arsip Digital untuk surat tugas dan berita acara;
- analitik lintas kabupaten yang memuat identitas individual.

Fitur yang ditunda tidak ditampilkan sebagai menu kosong.

## 5. Struktur Menu

### 5.1 Portal petugas

```text
Pengaduan Masyarakat
├── Ringkasan
├── Daftar Pengaduan
├── Verifikasi
├── Penugasan & Tindak Lanjut
├── Referral Sektoral
├── Penilaian
└── Laporan
```

Submenu hanya tampil bila relevan dengan permission aktif. Petugas yang hanya
menerima tugas tidak perlu melihat seluruh daftar desa.

### 5.2 Portal masyarakat

```text
Pengaduan
├── Buat Pengaduan
└── Pengaduan Saya
```

`Pengaduan Saya` hanya menampilkan pengaduan yang dibuat akun aktif. Warga tidak
dapat mencari tiket milik orang lain menggunakan nomor tiket atau UID.

## 6. Role, Permission, dan Scope

### 6.1 Permission minimum

Tambahkan modul `pengaduan`:

- `pengaduan.view` — melihat pengaduan yang diizinkan;
- `pengaduan.view_identity` — melihat identitas pelapor yang tidak dibatasi;
- `pengaduan.submit` — warga mengajukan dan memperbaiki pengaduan miliknya;
- `pengaduan.register` — mencatat pengaduan offline;
- `pengaduan.verify` — memverifikasi, meminta perbaikan, atau menolak;
- `pengaduan.assign` — membuat/meneruskan penugasan dan menetapkan SLA;
- `pengaduan.follow_up` — mencatat tindak lanjut pada tugas yang diterima;
- `pengaduan.resolve` — menyatakan tindak lanjut selesai;
- `pengaduan.close` — menutup atau membuka kembali pengaduan;
- `pengaduan.link` — menerima referral dan menautkan record modul tujuan;
- `pengaduan.download` — membuka lampiran privat sesuai scope;
- `pengaduan.rate` — memberikan rating pada pengaduan milik sendiri;
- `pengaduan.audit` — melihat histori dan audit yang diizinkan;
- `pengaduan.export` — mencetak dan mengekspor laporan;
- `pengaduan.configure` — mengelola kategori dan SLA.

Semua permission mutation bergantung pada `pengaduan.view`. Permission
`view_identity`, `download`, `audit`, dan `export` tidak memberikan hak mutation.

### 6.2 Matriks awal

| Role | Hak MVP | Scope |
| --- | --- | --- |
| Super Admin | seluruh permission | seluruh wilayah |
| Admin Kabupaten | view agregat, audit, export | kabupaten akun |
| Admin Kecamatan | view agregat, export | kecamatan akun |
| Kepala Desa | view, identity, assign, resolve, close, audit, export | desa akun |
| Sekretaris Desa | view, identity, verify, assign, follow-up, resolve, audit, export, configure | desa akun |
| Operator Desa | view, identity, register, verify, follow-up, download | desa akun |
| Petugas Loket/Operator Pelayanan | view, identity, register, verify | desa akun |
| Ketua RT/RW | view dan follow-up hanya tugas/wilayahnya | RT/RW penugasan aktif |
| Petugas sektoral | view, follow-up, link hanya referral/tugasnya | assignment modul tujuan |
| Masyarakat | submit, melihat milik sendiri, memperbaiki, rate | resident akun sendiri |
| Auditor | view terbatas, audit, export | scope penugasan |

Admin kecamatan/kabupaten dan auditor tidak melihat identitas pelapor kecuali ada
permission serta tujuan audit yang eksplisit.

### 6.3 Aturan scope

Buat `ComplaintScope` sebagai sumber pembatasan tunggal:

- Super Admin dapat mengakses seluruh desa;
- pengguna kabupaten hanya desa pada kabupatennya;
- pengguna kecamatan hanya desa pada kecamatannya;
- akun desa hanya desanya;
- masyarakat hanya pengaduan dengan `reporter_user_id` miliknya;
- RT/RW hanya pengaduan pada wilayah penugasan aktif atau assignment langsung;
- petugas sektoral hanya referral/assignment yang diterimanya, kecuali mempunyai
  hak monitoring lebih luas;
- attachment, event, follow-up, assignment, rating, referral, laporan, dan file
  mengikuti scope complaint induk;
- query berdasarkan UID tetap harus melewati `ComplaintScope`;
- scope complaint tidak menggantikan scope modul tujuan pada relasi sektoral.

## 7. Jenis Data dan Katalog

### 7.1 Jenis pengajuan

- `COMPLAINT` — pengaduan;
- `ASPIRATION` — aspirasi;
- `SUGGESTION` — saran;
- `CRITICISM` — kritik;
- `INFORMATION_REQUEST` — permohonan informasi.

### 7.2 Kategori awal

- Infrastruktur;
- Pelayanan Publik;
- Administrasi Desa;
- Bantuan Sosial;
- Posyandu;
- Stunting;
- Pertanian;
- Perikanan;
- Lingkungan;
- Sampah;
- Air Bersih;
- Keamanan;
- Pendidikan;
- UMKM;
- Pariwisata;
- Lainnya.

Kategori disimpan sebagai reference data, bukan enum permanen, karena SLA,
status aktif, kewajiban lokasi, dan unit tujuan dapat berubah.

### 7.3 Prioritas

- `LOW` — rendah;
- `NORMAL` — normal;
- `HIGH` — tinggi;
- `URGENT` — mendesak.

Prioritas tidak boleh dinaikkan/diturunkan tanpa event dan alasan.

### 7.4 Kerahasiaan

- `NORMAL` — identitas terlihat bagi petugas berizin;
- `CONFIDENTIAL` — identitas hanya untuk role dengan `view_identity` dan petugas
  yang secara eksplisit membutuhkan identitas.

MVP tidak memiliki anonim penuh. Opsi UI menggunakan teks
`Rahasiakan identitas saya dari petugas yang tidak berkepentingan`, bukan
`Anonim`.

## 8. Workflow dan State Machine

### 8.1 Status

- `DRAFT`;
- `SUBMITTED`;
- `REVISION_REQUIRED`;
- `VERIFIED`;
- `REJECTED`;
- `ASSIGNED`;
- `IN_PROGRESS`;
- `RESOLVED`;
- `CLOSED`;
- `REOPENED`;
- `CANCELLED`.

### 8.2 Transisi

```text
DRAFT -> SUBMITTED | CANCELLED
SUBMITTED -> VERIFIED | REVISION_REQUIRED | REJECTED | CANCELLED
REVISION_REQUIRED -> SUBMITTED | CANCELLED
VERIFIED -> ASSIGNED | REJECTED
ASSIGNED -> IN_PROGRESS | ASSIGNED
IN_PROGRESS -> RESOLVED | ASSIGNED
RESOLVED -> CLOSED | REOPENED
REOPENED -> ASSIGNED | IN_PROGRESS | RESOLVED
CLOSED -> REOPENED
```

Aturan:

- warga hanya dapat mengubah `DRAFT` atau `REVISION_REQUIRED` miliknya;
- pembatalan oleh warga hanya sebelum `IN_PROGRESS`;
- penolakan dan permintaan perbaikan wajib memiliki alasan;
- assignment ulang mempertahankan assignment lama sebagai histori;
- `RESOLVED` memerlukan ringkasan penyelesaian dan bukti bila kategori
  mewajibkannya;
- `CLOSED` tidak menghapus akses warga terhadap ringkasan penyelesaian;
- reopen wajib mempunyai alasan dan membuat SLA tindak lanjut baru;
- perubahan status menggunakan row lock dan expected current status untuk
  mencegah stale update.

## 9. SLA

`complaint_categories` menyimpan SLA default. Complaint menyimpan snapshot SLA
agar perubahan kategori tidak mengubah tenggat historis.

Kolom minimum:

- `verification_sla_hours`;
- `resolution_sla_hours`;
- `verification_due_at`;
- `resolution_due_at`;
- `first_verified_at`;
- `first_response_at`;
- `resolved_at`;
- `closed_at`;
- `sla_paused_at` dan `sla_paused_seconds` bila status menunggu perbaikan;
- `sla_breach_reason` untuk koreksi administratif yang diaudit.

Aturan:

- SLA verifikasi dimulai dari `submitted_at`/`received_at`;
- SLA penyelesaian dimulai dari `verified_at`;
- periode `REVISION_REQUIRED` dapat dipause sesuai kebijakan kategori;
- keterlambatan dihitung server-side, bukan disimpan sebagai status manual;
- perubahan SLA setelah tiket dibuat hanya boleh melalui tindakan khusus dengan
  alasan dan histori;
- dashboard dan laporan menggunakan zona waktu aplikasi.

## 10. Model Data Minimum

### 10.1 `complaint_categories`

- `village_id` nullable untuk kategori global atau override desa;
- `code`, `name`, `description`;
- `default_priority`;
- `verification_sla_hours`, `resolution_sla_hours`;
- `requires_location`, `requires_resolution_evidence`;
- `default_target_module` nullable;
- `is_active`;
- `created_by`, `updated_by`;
- unique sesuai level kategori dan kode.

### 10.2 `complaint_number_sequences`

- `village_id`, `year`, `current_number`;
- unique `village_id + year`;
- increment dilakukan dalam transaction dengan row lock.

Format tiket:

```text
PGD/{kode-desa}/{tahun}/{nomor-6-digit}
```

### 10.3 `complaints`

- `uid`, `village_id`, `ticket_number`;
- `reporter_user_id`, `reporter_resident_id`;
- `registered_by` nullable untuk input offline;
- `submission_channel`: `PORTAL`, `COUNTER`, `PHONE`, `LETTER`, `OTHER`;
- `type`, `complaint_category_id`, `priority`, `confidentiality`;
- `title` dan `description`;
- `hamlet_id`, `neighborhood_unit_id`, `location_text`;
- `latitude`, `longitude` nullable;
- snapshot SLA dan timestamp proses;
- `status`, `current_assignment_id` nullable;
- `public_resolution_summary`;
- `created_by`, `updated_by`, timestamps.

Aturan:

- akun masyarakat mengambil identitas dari `User -> Resident`;
- nama, NIK, KK, dusun, dan RT/RW tidak disalin sebagai sumber utama;
- input offline harus memilih resident existing jika pelapor adalah warga
  terdaftar;
- fallback pelapor eksternal memerlukan alasan, sumber, dan kontak terenkripsi;
- deskripsi, kontak fallback, catatan sensitif, dan alasan kerahasiaan dienkripsi;
- pencarian menggunakan tiket, judul yang disanitasi, kategori, status, dan
  relasi canonical; isi deskripsi terenkripsi tidak dijadikan pencarian bebas;
- koordinat wajib hanya jika kategori `requires_location`;
- nomor tiket unik dan tidak digunakan sebagai authorization token.

### 10.4 `complaint_attachments`

- `complaint_id`;
- `follow_up_id` nullable;
- `kind`: `SUBMISSION`, `FIELD_BEFORE`, `FIELD_AFTER`, `RESOLUTION`, `DOCUMENT`;
- `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `checksum`;
- `visibility`: `REPORTER`, `ASSIGNED_STAFF`, `INTERNAL`;
- `uploaded_by`, timestamps.

Aturan file:

- simpan pada disk privat;
- foto di-decode dan di-encode ulang untuk membuang metadata dan payload asing;
- PDF diverifikasi MIME sebenarnya;
- file maksimum 5 MB pada MVP;
- nama path menggunakan ULID, bukan nama pelapor/tiket;
- checksum diverifikasi saat download;
- endpoint mengulang permission, ownership, assignment, dan scope;
- response memakai `private, no-store` dan `nosniff`;
- download dicatat pada audit;
- file lama tidak dihapus ketika attachment dikoreksi; versi lama dinonaktifkan.

### 10.5 `complaint_assignments`

- `complaint_id`, `parent_id` nullable;
- `from_user_id`, `to_user_id`;
- `village_official_assignment_id` nullable;
- `instruction`, `priority`, `due_at`;
- `status`: `PENDING`, `READ`, `IN_PROGRESS`, `COMPLETED`, `FORWARDED`,
  `CANCELLED`;
- `read_at`, `started_at`, `completed_at`;
- `completion_note`;
- timestamps.

Penerima harus pengguna aktif, mempunyai role/permission yang sesuai, berada
dalam scope complaint, dan jika berasal dari perangkat/RT/RW mempunyai
penugasan aktif.

### 10.6 `complaint_follow_ups`

- `complaint_id`, `complaint_assignment_id`;
- `action_type`: `FIELD_CHECK`, `COORDINATION`, `SERVICE`, `REPAIR`,
  `CLARIFICATION`, `REFERRAL`, `OTHER`;
- `occurred_at`;
- `public_summary`;
- `internal_notes` terenkripsi;
- `result_status`;
- `recorded_by`, timestamps.

### 10.7 `complaint_events`

- `complaint_id`, `actor_id`;
- `from_status`, `to_status`, `action`;
- `notes` dan `metadata` terenkripsi/disanitasi;
- `occurred_at`;
- append-only: tidak dapat di-update atau di-delete melalui aplikasi.

### 10.8 `complaint_ratings`

- `complaint_id` unique;
- `reporter_user_id`;
- `rating` 1–5;
- `review`, `improvement_suggestion`;
- `submitted_at`, timestamps.

Rating hanya dapat dibuat pemilik complaint setelah `RESOLVED` atau `CLOSED`.
Perubahan rating, bila diizinkan dalam jangka waktu tertentu, harus diaudit.

### 10.9 `complaint_referrals`

- `complaint_id`;
- `target_module`: `BANSOS`, `STUNTING`, `UMKM`, `AGRICULTURE`, `FISHERY`,
  `TOURISM`;
- `requested_by`, `requested_at`;
- `assigned_user_id` nullable;
- `status`: `REQUESTED`, `ACCEPTED`, `REJECTED`, `LINKED`, `COMPLETED`,
  `CANCELLED`;
- `accepted_by`, `accepted_at`;
- `reason`, `result_summary`, timestamps.

Referral tidak membawa salinan data klinis, finansial, atau identitas sensitif.

## 11. Relasi Aman ke Modul Sektoral

### 11.1 Prinsip

- complaint menjadi sumber referral, bukan sumber data bisnis sektoral;
- target hanya dipilih melalui adapter ber-allowlist;
- kode Pengaduan tidak boleh menerima nama class dari request;
- penautan membutuhkan `pengaduan.link`, permission mutation target, dan scope
  target;
- aktor yang dapat melihat complaint belum tentu dapat melihat target;
- aktor yang dapat melihat target belum tentu dapat melihat identitas pelapor;
- status target tidak otomatis mengubah status complaint;
- penghapusan relasi dilakukan sebagai end/replacement event, bukan hard delete;
- file tidak dibagi melalui path; bila diperlukan, salin melalui service file
  terotorisasi dan pertahankan checksum/provenance.

### 11.2 Adapter

Buat kontrak seperti:

```text
ComplaintModuleAdapter
├── canReceive(actor, complaint)
├── searchTargets(actor, complaint, term)
├── link(actor, complaint, targetUid)
├── safeSummary(actor, link)
└── closeReferral(actor, referral, summary)
```

Implementasi:

- `SocialAssistanceComplaintAdapter`;
- `StuntingComplaintAdapter`;
- `UmkmComplaintAdapter`;
- `AgricultureComplaintAdapter`;
- `FisheryComplaintAdapter`;
- `TourismComplaintAdapter`.

Setiap adapter harus memanggil scope service target. Tidak boleh hanya memeriksa
`village_id`.

### 11.3 Foreign key eksplisit

Untuk menjaga referential integrity, gunakan pivot khusus, bukan morph bebas:

- `complaint_social_assistance_links` -> `social_assistance_application_id`;
- `complaint_stunting_links` -> `stunting_enrollment_id`;
- `complaint_umkm_links` -> `umkm_business_id`;
- `complaint_agriculture_links` -> `agriculture_assistance_application_id`;
- `complaint_fishery_links` -> `fishery_assistance_application_id`;
- `complaint_tourism_links` -> `tourism_destination_id`.

Setiap pivot memiliki:

- `complaint_referral_id` unique;
- target foreign key dengan `restrictOnDelete`;
- `linked_by`, `linked_at`;
- `ended_by`, `ended_at`, `end_reason` nullable;
- unique complaint-referral-target aktif sesuai kebutuhan.

Jika kebutuhan target baru muncul, tambahkan adapter dan migration eksplisit.
Jangan memperluasnya dengan class/string arbitrary.

### 11.4 Aturan per modul

#### Bansos

- target hanya `SocialAssistanceApplication` dalam scope;
- linker memerlukan `bansos.manage` atau permission khusus yang disepakati;
- complaint tidak boleh submit, verify, approve, distribute, atau void Bansos;
- warga hanya melihat bahwa kasus diteruskan dan ringkasan hasil, bukan status
  eligibility, nilai bantuan, keputusan, atau bukti penyaluran internal.

#### Stunting

- target hanya `StuntingEnrollment`, bukan raw clinical record;
- linker wajib memiliki `stunting.individual` dan assignment aktif;
- pengguna Pengaduan tanpa hak klinis melihat `Diteruskan ke petugas kesehatan`,
  bukan nama sasaran, diagnosis, ukuran, risiko, atau intervensi;
- koordinat/identitas keluarga tidak diteruskan tanpa dasar layanan dan consent;
- complaint tidak boleh membuat atau memvalidasi record klinis.

#### UMKM

- target hanya `UmkmBusiness` yang dapat dilihat melalui `UmkmScope`;
- pelaku UMKM hanya dapat menautkan usaha miliknya;
- complaint tidak boleh mengubah verification status atau legalitas;
- dokumen legalitas tetap mengikuti `ArchiveAccess`.

#### Pertanian

- target MVP hanya `AgricultureAssistanceApplication`;
- ketua kelompok hanya dapat menautkan pengajuan dalam kelompok yang dipimpinnya;
- complaint tidak boleh mengubah lahan, anggota kelompok, produksi, atau status
  bantuan;
- keluhan lahan tanpa application ditangani sebagai complaint biasa sampai
  kontrak target lahan ditambahkan.

#### Perikanan

- target MVP hanya `FisheryAssistanceApplication`;
- scope aktor/kelompok tetap mengikuti `FisheryScope`;
- complaint tidak boleh mengubah produksi, kapal, fasilitas, kepemilikan aset,
  atau status bantuan;
- relasi aset/tanah tetap memerlukan permission modul sumber.

#### Pariwisata

- target hanya `TourismDestination` dalam scope;
- destinasi yang diarsipkan tetap dapat dipertahankan sebagai histori, tetapi
  referral baru hanya menuju destinasi aktif/tutup sementara sesuai kebijakan;
- complaint tidak boleh mengubah status destinasi atau statistik kunjungan.

## 12. Privasi dan Keamanan

### 12.1 Pemisahan data

Pisahkan:

- identitas pelapor;
- isi complaint privat;
- catatan internal petugas;
- ringkasan aman untuk pelapor;
- metadata laporan agregat.

Jangan memasukkan narasi complaint, kontak, koordinat, atau identitas utuh ke
payload audit. Tambahkan seluruh key terkait ke `SensitiveData`.

### 12.2 Hak warga

Warga dapat melihat:

- tiket miliknya;
- status dan waktu perubahan;
- permintaan perbaikan yang ditujukan kepadanya;
- ringkasan tindak lanjut yang ditandai dapat dilihat pelapor;
- ringkasan penyelesaian;
- lampiran yang visibility-nya `REPORTER`;
- rating miliknya.

Warga tidak dapat melihat:

- catatan internal;
- identitas pelapor lain;
- assignment internal yang tidak perlu diumumkan;
- isi target Bansos/Stunting/UMKM/sektoral;
- audit teknis;
- attachment internal.

### 12.3 Rate limiting dan anti-penyalahgunaan

- rate limit pembuatan complaint per akun dan IP;
- cegah double-submit dengan submission token/idempotency key;
- deteksi tiket identik dalam periode pendek sebagai peringatan, bukan penolakan
  otomatis;
- simpan IP/user-agent hanya pada audit yang aksesnya dibatasi;
- jangan menampilkan keberadaan tiket berdasarkan nomor kepada pengguna lain.

## 13. UI

Semua layar manajemen mengikuti pola Data Penduduk:

- satu card `overflow-hidden` untuk heading, summary, filter, tabel, dan footer;
- `x-filter.summary`/`x-filter.bar` di atas filter;
- pencarian tiket/judul/pelapor sesuai permission;
- filter kategori, jenis, status, prioritas, SLA, wilayah, petugas, dan periode;
- tabel penuh dengan kolom `Aksi` rata kanan;
- empty state berikon, judul, penjelasan, dan primary action bila diizinkan;
- footer `Halaman X dari Y`, `Sebelumnya`, `Berikutnya`;
- detail complaint dalam modal read-only;
- create/edit dalam modal terpisah, scrollable, header/footer tetap;
- form menggunakan `x-searchable-select` untuk penduduk, perangkat, dan target
  modul;
- bounded choice menggunakan `x-select`;
- seluruh label dan validasi menggunakan bahasa Indonesia yang jelas;
- filter kembali ke halaman 1 saat berubah.

Portal warga menggunakan komponen portal existing, tetapi tetap memakai sumber
data, action, dan policy yang sama dengan portal petugas.

## 14. Dashboard dan Laporan MVP

### 14.1 Ringkasan

- total pengaduan;
- baru/submitted;
- menunggu verifikasi;
- sedang diproses;
- selesai/ditutup;
- ditolak;
- terlambat verifikasi;
- terlambat penyelesaian;
- tingkat penyelesaian;
- rata-rata waktu penyelesaian;
- jumlah per kategori dan prioritas;
- rating rata-rata dan distribusi rating.

Ringkasan harus berasal dari complaint operasional, bukan tabel agregat manual.
Semua statistik mengikuti scope dan tidak memuat identitas.

### 14.2 Laporan

- daftar complaint per periode;
- rekap per kategori;
- rekap per dusun/RT/RW;
- SLA verifikasi dan penyelesaian;
- complaint terlambat;
- kinerja unit/petugas dalam bentuk agregat;
- rating dan umpan balik;
- referral per modul dan status hasilnya.

CSV menggunakan `SafeCsv`, tidak memuat deskripsi terenkripsi, catatan internal,
kontak, koordinat presisi, atau identitas tanpa permission khusus.

## 15. Notifikasi MVP

Gunakan database notification existing untuk:

- tiket berhasil diajukan;
- permintaan perbaikan;
- complaint terverifikasi/ditolak;
- assignment baru;
- tenggat mendekat atau terlambat;
- complaint diselesaikan/ditutup/dibuka kembali;
- referral diterima/ditolak/diselesaikan.

Payload notifikasi tidak boleh memuat data klinis, nilai bantuan, isi complaint
sensitif, NIK, nomor KK, atau kontak pelapor. Job harus idempotent dan memeriksa
assignment/permission aktif sebelum mengirim.

## 16. Action dan Service

Pisahkan mutation ke action/service:

- `ManageComplaintCategory`;
- `RegisterComplaint`;
- `UpdateComplaintDraft`;
- `SubmitComplaint`;
- `VerifyComplaint`;
- `AssignComplaint`;
- `RecordComplaintFollowUp`;
- `ResolveComplaint`;
- `CloseComplaint`;
- `ReopenComplaint`;
- `AttachComplaintEvidence`;
- `RateComplaint`;
- `ReferComplaintToModule`;
- `LinkComplaintModuleRecord`;
- `ComplaintScope`;
- `ComplaintSla`;
- `ComplaintReportData`.

Seluruh action:

- mengulang permission dan scope;
- memvalidasi expected status;
- memakai transaction dan row lock untuk transisi;
- menyimpan event bisnis;
- memanggil `RecordUserActivity` dengan payload yang disanitasi;
- membersihkan file bila transaction gagal;
- tidak mempercayai state modal atau tombol UI.

## 17. Urutan Implementasi

### Tahap 0 — Hardening prasyarat

- selesaikan seluruh release gate Bagian 3;
- tambahkan negative tests manipulasi Livewire;
- perkeras selector referensi dan file Bansos;
- pastikan full suite tetap hijau.

### Tahap 1 — Fondasi

- tambahkan katalog permission dan role grants;
- buat migration kategori, sequence, complaint, event, dan attachment;
- buat `ComplaintScope`, katalog status, dan state machine;
- seed kategori awal;
- test permission dependency, scope, nomor tiket concurrency, dan audit.

### Tahap 2 — Portal warga dan registrasi offline

- buat form warga dengan identitas autofill/read-only;
- buat registrasi offline dengan resident searchable select dan fallback beralasan;
- implementasikan draft, submit, revisi, pembatalan, attachment privat;
- buat `Pengaduan Saya`;
- test ownership, guessed UID, cross-account, file, duplicate submit, dan rate
  limit.

### Tahap 3 — Verifikasi dan SLA

- implementasikan verifikasi, perbaikan, penolakan, kategori, prioritas, dan SLA;
- buat antrean verifikasi;
- implementasikan indikator terlambat server-side;
- test transition, alasan wajib, SLA snapshot, pause/resume, stale state, dan
  concurrent verification.

### Tahap 4 — Penugasan dan tindak lanjut

- buat assignment dan forwarding dengan user/perangkat existing;
- implementasikan inbox tugas, read/start/complete;
- implementasikan follow-up, bukti sebelum/sesudah, resolve, close, reopen;
- test revoked assignment, RT/RW scope, reassignment history, evidence required,
  dan unauthorized completion.

### Tahap 5 — Referral sektoral

- buat referral core dan adapter registry allowlist;
- implementasikan pivot explicit per modul;
- mulai dari Bansos dan UMKM, lalu Stunting, Pertanian, Perikanan, Pariwisata;
- setiap adapter memperoleh test contract yang sama;
- test intersection permission, target status, target scope, revoked role,
  deleted/archived target, idempotency, dan sanitized summary.

### Tahap 6 — Rating, dashboard, dan laporan

- implementasikan rating pemilik complaint;
- buat dashboard agregat;
- buat print dan CSV dari `ComplaintReportData` yang sama;
- test formula injection, masking, scope, dataset kosong, pagination, dan
  rekonsiliasi jumlah.

### Tahap 7 — Hardening akhir dan UAT

- audit seluruh public Livewire property dan direct method invocation;
- audit semua download dan response cache;
- audit `SensitiveData` dan payload notification;
- uji dua desa, dua warga, dua RT/RW, petugas revoked, dan multi-role aktif;
- jalankan migration fresh/rollback pada driver deployment;
- jalankan focused tests, full suite, Pint, dan frontend build;
- UAT per role serta dokumentasi SOP verifikasi, disposisi, koreksi, dan eskalasi.

## 18. Pengujian Wajib

1. Menu tidak terlihat tanpa `pengaduan.view`.
2. Public property Livewire tidak dapat digunakan untuk mengganti section atau
   desa di luar scope.
3. Mutation ditolak bila method dipanggil langsung tanpa permission.
4. Warga hanya melihat complaint miliknya.
5. Nomor tiket/UID bukan authorization token.
6. Operator desa tidak dapat membaca atau memutasi complaint desa lain.
7. Admin wilayah hanya melihat desa dalam scope.
8. RT/RW hanya melihat assignment/wilayah aktifnya.
9. Assignment revoked segera mencabut akses detail dan file.
10. Nomor tiket tetap unik pada submission bersamaan.
11. Submission token mencegah double-submit.
12. Transisi lompat dan stale update ditolak.
13. Revisi/penolakan/reopen wajib memiliki alasan.
14. SLA memakai snapshot kategori saat tiket diverifikasi.
15. Perubahan master SLA tidak mengubah histori tiket.
16. Kategori wajib lokasi menolak complaint tanpa lokasi.
17. Lampiran invalid, terlalu besar, checksum salah, dan akses lintas scope
    ditolak.
18. Metadata foto dibuang dan file disimpan privat.
19. Resolve tanpa bukti ditolak bila kategori mewajibkannya.
20. Event dan audit append-only.
21. Payload audit meredaksi identitas, kontak, narasi, koordinat, dan catatan
    internal.
22. Rating hanya dapat dibuat pemilik setelah resolved/closed.
23. Satu complaint tidak menerima rating ganda.
24. Referral tidak memberi akses otomatis ke record target.
25. Link memerlukan permission Pengaduan dan permission target.
26. Link target lintas desa ditolak.
27. Link Stunting ditolak tanpa `stunting.individual` dan assignment aktif.
28. Link UMKM oleh pelaku hanya menuju usaha miliknya.
29. Ketua kelompok Pertanian/Perikanan tidak dapat menautkan target kelompok
    lain.
30. Aktor Pengaduan tanpa hak target hanya melihat safe summary.
31. Complaint tidak dapat mengubah workflow target.
32. Target selesai tidak menutup complaint otomatis.
33. Relasi yang salah diakhiri dengan alasan tanpa menghapus histori.
34. Attachment complaint tidak dapat dibuka melalui route target tanpa salinan
    terotorisasi.
35. Notifikasi tidak memuat data sensitif dan tidak dikirim setelah assignment
    dicabut.
36. Dashboard mengikuti scope dan tidak membocorkan identitas.
37. Summary, tabel, print, dan CSV menghasilkan jumlah konsisten.
38. CSV aman dari formula injection.
39. Data individual tidak muncul pada ekspor agregat.
40. Constraint dan hasil test konsisten pada driver database deployment.
41. Empty state, tabel, detail modal, form modal, dan pagination mengikuti pola
    Data Penduduk.
42. Focused tests, full suite, Pint, dan frontend build lulus.

## 19. Acceptance Criteria MVP

MVP dinyatakan selesai jika:

- hardening lintas modul pada release gate telah selesai;
- warga dapat membuat dan memantau complaint miliknya tanpa mengetik ulang
  identitas canonical;
- operator dapat mencatat laporan offline tanpa membuat duplikasi sumber
  identitas;
- nomor tiket unik diterbitkan secara atomic;
- verifikasi, disposisi, tindak lanjut, penyelesaian, penutupan, dan reopen
  mengikuti state machine;
- SLA dapat dihitung dan direkonsiliasi dari timestamp sumber;
- attachment dan bukti penyelesaian tersimpan privat, ber-checksum, dan hanya
  dapat diakses pengguna berizin;
- identitas rahasia, narasi, catatan internal, dan target sensitif tidak bocor
  melalui daftar, audit, notifikasi, file, atau laporan;
- referral sektoral tidak memberikan permission implisit;
- record target hanya ditautkan oleh petugas yang berwenang melalui adapter dan
  scope modul tujuan;
- tidak ada mutation otomatis pada Bansos, Stunting, UMKM, Pertanian, Perikanan,
  atau Pariwisata;
- warga menerima safe summary penyelesaian tanpa melihat data internal target;
- rating hanya berasal dari pemilik complaint;
- dashboard dan laporan mengikuti scope serta dapat direkonsiliasi ke complaint
  sumber;
- seluruh query, mutation, file, referral, link, cetak, dan ekspor menegakkan
  permission dan scope server-side;
- UI konsisten dengan pola Data Penduduk dan teks pengguna berbahasa Indonesia;
- test dan formatting wajib lulus sebelum rilis.

## 20. Kandidat Fase Setelah MVP

1. kanal publik tanpa akun dengan verifikasi kontak dan CAPTCHA;
2. anonimitas penuh dengan kebijakan penyalahgunaan dan akses identitas khusus;
3. notifikasi WhatsApp/SMS/email;
4. upload video dengan scanning dan transcoding;
5. GIS internal dan heatmap agregat yang tidak mengekspos rumah pelapor;
6. portal transparansi agregat;
7. integrasi surat tugas, berita acara, dan Arsip Digital;
8. eskalasi kecamatan/kabupaten berbasis SLA;
9. sinkronisasi status melalui domain event/outbox;
10. analitik tren dan evaluasi kualitas layanan lintas periode.

