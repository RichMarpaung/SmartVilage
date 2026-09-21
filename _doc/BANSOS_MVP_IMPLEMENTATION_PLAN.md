# Rencana Implementasi MVP Modul Bantuan Sosial

Tanggal: 16 September 2026  
Sumber: `/Users/meowair/Documents/Tanniewa/module/14. MODUL BANTUAN SOSIAL.docx`  
Status: rencana implementasi  
Keputusan ruang lingkup: dashboard Bantuan Sosial tidak termasuk MVP

## 1. Tujuan MVP

MVP menyediakan alur operasional Bantuan Sosial yang dapat digunakan dari awal
sampai akhir:

```text
Program dibuat
    -> keluarga/penduduk diajukan
    -> data diverifikasi
    -> penerima ditetapkan atau ditolak
    -> bantuan disalurkan dengan bukti
    -> hasil dapat dicetak/diekspor dan diaudit
```

MVP tidak mengejar jumlah tabel atau seluruh 250–350 kebutuhan yang diperkirakan
dalam BRD. Keberhasilan diukur dari satu alur yang utuh, aman, tidak menggandakan
data penduduk, dibatasi sesuai wilayah, dan dapat ditelusuri kembali.

## 2. Keputusan Ruang Lingkup

### Termasuk MVP

1. master program bantuan per desa;
2. pendataan calon penerima berbasis KK dan penduduk existing;
3. penggunaan hasil penetapan Data Khusus dan versi Data Dasar Keluarga (DDK)
   dalam pengajuan;
4. pengajuan, pengembalian untuk perbaikan, verifikasi, persetujuan, dan
   penolakan;
5. pencatatan referensi penetapan/Musyawarah Desa jika diwajibkan program;
6. penyaluran satu kali atau bertahap;
7. bukti penyaluran privat;
8. riwayat status dan audit trail;
9. pencarian, filter, pagination, detail, dan ringkasan hasil pada setiap daftar;
10. laporan daftar calon/penerima dan rekap penyaluran dalam tampilan cetak dan
    CSV;
11. permission dan scope desa/kecamatan/kabupaten pada seluruh query, mutation,
    file, cetak, dan ekspor.

### Tidak termasuk MVP

- dashboard khusus Bantuan Sosial;
- pengaduan masyarakat dan tindak lanjutnya;
- GIS/sebaran KPM atau kemiskinan;
- portal masyarakat untuk mengecek status bantuan;
- notifikasi WhatsApp, SMS, email, atau push notification;
- tanda tangan elektronik tersertifikasi;
- integrasi DTKS/DTSEN, SIKS-NG, bank, Pos, atau sistem eksternal lain;
- integrasi otomatis dengan Keuangan Desa dan Persuratan Digital;
- verifikasi berantai terpisah oleh RT, RW, Dusun, Pendamping Sosial, dan Dinas
  Sosial;
- pemeringkatan kelayakan otomatis atau keputusan berbasis skor;
- impor massal dan sinkronisasi dua arah;
- analitik lintas program dan visualisasi grafik.

Fitur yang ditunda tidak ditampilkan sebagai menu kosong.

## 3. Fondasi Aplikasi yang Digunakan Kembali

| Fondasi | Penggunaan dalam MVP |
| --- | --- |
| `Resident` | Sumber identitas penerima individu dan penerima fisik saat penyaluran |
| `FamilyCard` | Sumber identitas keluarga/KPM dan keanggotaan keluarga |
| `FamilySocioeconomicProfile` | Versi DDK yang menjadi dasar pengajuan |
| `SpecialPopulationRecord` | Sumber status Penduduk Miskin, Disabilitas, atau Lansia yang sudah diverifikasi dan ditetapkan |
| `FamilyCardLocation` | Tidak ditampilkan sebagai GIS pada MVP; tersedia untuk fase berikutnya |
| `Village`, `District`, `Regency`, `Hamlet` | Scope dan label wilayah |
| permission, role aktif, dan scope pengguna | Otorisasi menu, query, mutation, laporan, dan file |
| `RecordUserActivity` dan `UserActivityLog` | Audit teknis append-only |
| `AssistanceWorkflow` | Boleh diperluas/digeneralisasi jika tidak mengubah perilaku Pertanian/Perikanan |
| `SafeCsv` | Ekspor CSV yang aman dari formula injection |
| private `local` storage | Penyimpanan bukti penyaluran dan dokumen keputusan |
| komponen Blade/Livewire existing | UI mengikuti pola Data Penduduk |

Aturan reuse:

- nama, NIK, nomor KK, alamat, dusun, dan nama program tidak disalin sebagai
  sumber kebenaran baru bila sudah tersedia melalui relasi;
- snapshot identitas hanya boleh dibuat otomatis saat penetapan sebagai bukti
  historis, tidak boleh dapat diketik bebas dan bukan sumber identitas utama;
- status miskin, disabilitas, dan lansia tidak dibuat ulang di tabel Bansos;
  gunakan `SpecialPopulationRecord` berstatus `APPROVED` dan masih berlaku;
- verifikasi Data Khusus menetapkan kondisi sosial penduduk/keluarga, sedangkan
  verifikasi Bansos menilai kelayakan terhadap satu program tertentu; keduanya
  tidak boleh disamakan atau digabung menjadi satu status;
- Bantuan Pertanian dan Bantuan Perikanan tetap menjadi alur sektoralnya masing-
  masing dan tidak dipindahkan diam-diam ke modul ini;
- integrasi Stunting hanya dilakukan setelah kontrak sumber Bansos disepakati;
  catatan pelayanan `SOCIAL_ASSISTANCE` yang sudah ada tidak otomatis menjadi
  penerima program Bansos.

## 4. Struktur Menu MVP

```text
Bantuan Sosial
├── Program Bantuan
├── Calon & Penerima
├── Verifikasi
├── Penyaluran
└── Laporan
```

Tidak ada item Dashboard. Monitoring harian menggunakan summary dan filter pada
daftar Calon & Penerima, Verifikasi, dan Penyaluran.

Menu hanya tampil jika pengguna memiliki `bansos.view`. Submenu dan tombol aksi
tetap disaring dengan permission yang lebih spesifik, tetapi seluruh pembatasan
wajib ditegakkan kembali di server.

## 5. Role, Permission, dan Scope

### Permission minimum

Tambahkan modul `bansos` pada `PermissionCatalog`:

- `bansos.view` — melihat data sesuai scope;
- `bansos.manage` — membuat/mengubah program dan draf calon penerima;
- `bansos.submit` — mengajukan draf untuk diverifikasi;
- `bansos.verify` — memverifikasi atau mengembalikan pengajuan;
- `bansos.approve` — menyetujui atau menolak penerima;
- `bansos.distribute` — mencatat penyaluran dan bukti;
- `bansos.audit` — melihat riwayat status dan rincian audit yang diizinkan;
- `bansos.export` — mencetak dan mengekspor laporan.

Semua permission mutasi bergantung pada `bansos.view`. `audit` dan `export`
tidak memberikan hak mutasi.

### Matriks akses awal

| Role | Hak MVP | Scope |
| --- | --- | --- |
| Super Admin | Semua permission | Seluruh wilayah |
| Admin Kabupaten | View, audit, export | Kabupaten akun |
| Admin Kecamatan | View, export | Kecamatan akun |
| Kepala Desa | View, approve, audit, export | Satu desa |
| Sekretaris Desa | View, verify, audit, export | Satu desa |
| Operator Desa | View, manage, submit, distribute, export | Satu desa |
| Auditor | View, audit, export | Scope penugasan existing |

RT/RW, Kepala Dusun, Pendamping Sosial, Dinas Sosial, dan akses masyarakat tidak
ditambahkan sebagai role baru pada MVP. Jika mereka terlibat secara offline,
hasilnya dicatat sebagai sumber verifikasi dan catatan oleh petugas desa yang
berwenang.

### Aturan scope

Buat `SocialAssistanceScope` sebagai sumber pembatasan tunggal:

- Super Admin dapat mengakses seluruh desa;
- akun kabupaten hanya desa di kabupatennya;
- akun kecamatan hanya desa di kecamatannya;
- akun desa hanya desanya;
- application, event, distribution, bukti, laporan, dan ekspor mengikuti desa
  dari program induk;
- pemilihan `resident_id`, `family_card_id`, DDK, dusun, dan penerima fisik
  harus divalidasi berada dalam desa program;
- route file dan report controller wajib mengulang authorization; URL atau UID
  tidak dianggap sebagai otorisasi.

## 6. Model Data Minimum

MVP menggunakan empat tabel operasional baru. Semua tabel memakai `id`, `uid`,
timestamp, foreign key, index sesuai pola query, dan tidak melakukan cascade
delete terhadap histori transaksi.

### `social_assistance_programs`

Kolom utama:

- `village_id`;
- `code`, unik per desa;
- `name`;
- `category`: `PKH`, `FOOD`, `BLT_DD`, `EDUCATION`, `HEALTH`, `HOUSING`,
  `DISABILITY`, `ELDERLY`, `DISASTER`, `UMKM`, `AGRICULTURE`, `FISHERY`,
  `OTHER`;
- `source_level`: `CENTRAL`, `PROVINCE`, `REGENCY`, `VILLAGE`, `OTHER`;
- `source_name` opsional untuk nama instansi/program eksternal;
- `benefit_type`: `CASH`, `GOODS`, `SERVICE`;
- `distribution_unit`, misalnya `rupiah`, `paket`, `kg`, atau `unit`;
- `default_benefit_value` opsional;
- `recipient_quota` opsional;
- `period_label`, `starts_at`, `ends_at`;
- `application_opens_at`, `application_closes_at`;
- `eligibility_notes`;
- `requires_musdes`;
- `required_special_category` opsional: `POVERTY`, `DISABILITY`, atau `ELDERLY`;
- `status`: `DRAFT`, `OPEN`, `CLOSED`, `COMPLETED`;
- `created_by` dan `updated_by`.

Keputusan MVP: satu record program dimiliki satu desa walaupun sumber bantuannya
pusat/provinsi/kabupaten. Ini menjaga scope operasional dan mencegah program
lintas desa berubah tanpa kontrak pengelolaan yang jelas. Agregasi lintas desa
dapat ditambahkan setelah master program bersama disepakati.

### `social_assistance_applications`

Kolom utama:

- `social_assistance_program_id`;
- `family_card_id`, wajib;
- `recipient_type`: `FAMILY` atau `INDIVIDUAL`;
- `resident_id`, wajib hanya untuk penerima individu;
- `recipient_key`, nilai internal yang dibuat server (`F:{family_card_id}` atau
  `R:{resident_id}`) untuk unique constraint per program;
- `family_socioeconomic_profile_id`, versi DDK yang dipakai saat pengajuan;
- `special_population_record_id` opsional, sumber penetapan kondisi sosial yang
  digunakan untuk menguji kelayakan program;
- `source`: `VILLAGE_DATA`, `FIELD_PROPOSAL`, `COMMUNITY_PROPOSAL`,
  `EXTERNAL_LIST`, `OTHER`;
- `eligibility_notes` dan `proposal_notes`;
- `requested_value` opsional;
- `approved_value` opsional;
- `status`;
- `submitted_by`, `submitted_at`;
- `verified_by`, `verified_at`, `verification_notes`;
- `decided_by`, `decided_at`, `decision_notes`;
- `decision_method`: `ADMINISTRATIVE` atau `MUSDES`;
- `decision_reference`, `decision_date`, dan `decision_document_path` opsional;
- `identity_snapshot` terenkripsi, dibuat server saat approval;
- timestamps.

Aturan relasi:

- `family_card_id` selalu wajib agar semua penerima terhubung dengan keluarga;
- untuk `INDIVIDUAL`, `resident_id` harus merupakan anggota KK tersebut pada
  saat diajukan;
- untuk `FAMILY`, `resident_id` harus kosong;
- DDK boleh kosong selama draf, tetapi wajib sebelum `SUBMITTED`;
- jika program menetapkan `required_special_category`, application wajib
  menunjuk `SpecialPopulationRecord` dengan kategori yang sama, status
  `APPROVED`, masih berlaku, dan subjek yang sama;
- status `POVERTY` harus menunjuk KK application, sedangkan `DISABILITY` dan
  `ELDERLY` harus menunjuk resident application;
- perubahan atau berakhirnya Data Khusus setelah approval Bansos tidak mengubah
  keputusan historis secara diam-diam; application mempertahankan referensi
  record yang dipakai dan memerlukan evaluasi eksplisit untuk periode berikutnya;
- hanya satu pengajuan non-ditolak/non-dibatalkan untuk satu `recipient_key`
  dalam satu program;
- `identity_snapshot` tidak dapat diedit manual dan tidak menggantikan relasi
  canonical ke KK/penduduk.

### `social_assistance_application_events`

Histori bisnis append-only:

- `social_assistance_application_id`;
- `actor_id`;
- `from_status`, `to_status`;
- `action`;
- `notes`;
- `metadata` terenkripsi atau disanitasi bila memuat data sensitif;
- `occurred_at`.

Event tidak boleh diedit atau dihapus melalui aplikasi.

### `social_assistance_distributions`

Setiap pengajuan dapat mempunyai beberapa penyaluran:

- `social_assistance_application_id`;
- `sequence_number`, unik per pengajuan;
- `scheduled_for` opsional;
- `distributed_at`;
- `value`;
- `method`: `CASH`, `TRANSFER`, `GOODS_PICKUP`, `DELIVERY`, `SERVICE`, `OTHER`;
- `location`;
- `received_by_resident_id`, wajib dan harus anggota keluarga penerima;
- `receipt_number`;
- `evidence_path`, `evidence_original_name`, `evidence_mime`, `evidence_size`,
  `evidence_checksum`;
- `notes`;
- `distributed_by`;
- `voided_at`, `voided_by`, `void_reason` untuk koreksi tanpa menghapus histori;
- timestamps.

Satu file bukti wajib untuk setiap penyaluran pada MVP. Banyak lampiran per
penyaluran dapat ditambahkan setelah MVP tanpa mengubah alur utama.

## 7. Workflow dan Transisi Status

```text
DRAFT -> SUBMITTED -> VERIFIED -> APPROVED
   ^          |           |          |
   |          +-> REVISION_REQUIRED  +-> PARTIALLY_DISTRIBUTED
   +----------------------+                    |
                VERIFIED/APPROVED -> REJECTED  +-> DISTRIBUTED
```

Aturan transisi:

1. `DRAFT` dibuat/diubah oleh `bansos.manage`.
2. `SUBMITTED` membutuhkan program `OPEN`, periode pengajuan aktif, relasi KK
   valid, DDK terpilih, bukti Data Khusus aktif jika diwajibkan program, dan
   tidak ada duplikasi penerima aktif.
3. `REVISION_REQUIRED` membutuhkan alasan dan hanya dapat dilakukan verifikator.
4. `VERIFIED` mencatat verifikator, waktu, serta catatan pemeriksaan.
5. `APPROVED` atau `REJECTED` hanya dilakukan pemilik `bansos.approve`; penolakan
   wajib memiliki alasan.
6. Pengaju tidak boleh memverifikasi atau menyetujui pengajuannya sendiri.
7. Jika program `requires_musdes`, approval membutuhkan metode `MUSDES`, nomor,
   tanggal, dan dokumen keputusan.
8. Approval mengunci nilai bantuan yang disetujui dan membuat snapshot identitas
   secara otomatis.
9. Penyaluran hanya boleh dilakukan atas aplikasi `APPROVED` atau
   `PARTIALLY_DISTRIBUTED`.
10. Total penyaluran aktif tidak boleh melebihi `approved_value`.
11. `PARTIALLY_DISTRIBUTED` ditetapkan jika total penyaluran masih kurang dari
    nilai disetujui.
12. `DISTRIBUTED` hanya ditetapkan jika nilai terpenuhi dan seluruh penyaluran
    mempunyai bukti valid.
13. Distribusi yang salah tidak dihapus. Pengguna dengan kewenangan approval
    membatalkannya dengan alasan, lalu mencatat distribusi pengganti.
14. Setiap transisi memakai database transaction, row lock, event bisnis, dan
    `RecordUserActivity`.

Nilai uang dan barang memakai aturan unit program yang sama. Untuk program yang
tidak mempunyai kuantitas tetap, completion dilakukan melalui nilai approval
eksplisit, bukan checkbox tanpa dasar.

## 8. Validasi dan Integritas Data

1. Program, KK, penduduk, DDK, dan penerima fisik harus berasal dari scope desa
   yang sama.
2. NIK dan nomor KK tidak dimasukkan ulang; validitas mengikuti record canonical.
3. Anggota keluarga yang meninggal atau tidak aktif tidak dapat dipilih sebagai
   penerima fisik tanpa kebijakan pengecualian yang eksplisit.
4. DDK yang dipilih harus milik KK penerima. UI menampilkan tanggal pendataan dan
   peringatan jika `valid_until` sudah lewat.
5. Data Khusus yang dipilih harus berstatus `APPROVED`, masih berlaku pada
   tanggal pengajuan, berkategori sesuai syarat program, dan menunjuk subjek yang
   sama. Catatan `social_assistance_notes` tidak memenuhi syarat ini.
6. Program tidak menerima pengajuan baru di luar periode atau saat tidak `OPEN`.
7. Kombinasi program dan `recipient_key` harus unik untuk pengajuan aktif.
8. Nilai diminta/disetujui/disalurkan tidak boleh negatif atau nol jika wajib.
9. Jumlah penerima yang disetujui tidak boleh melebihi kuota program. Pemeriksaan
   memakai lock agar dua approval bersamaan tidak melampaui kuota.
10. Total distribusi tidak boleh melebihi nilai disetujui.
11. Bukti menerima MIME yang diizinkan, batas ukuran, checksum, dan nama file
    aman; ekstensi file tidak menjadi satu-satunya validasi.
12. File disimpan pada disk privat dan hanya dilayani oleh controller yang
    memeriksa permission serta scope.
13. Program yang sudah mempunyai pengajuan tidak dapat dihapus; gunakan status
    `CLOSED` atau `COMPLETED`.
14. Pengajuan yang sudah `SUBMITTED` tidak dapat dihapus atau diubah langsung;
    perubahan dilakukan melalui workflow.
15. Event, keputusan, distribusi aktif, dan audit tidak boleh cascade delete.
16. Constraint penting harus mempunyai perilaku setara pada SQLite dan database
    deployment.

## 9. Action dan Service

Mutation tidak ditempatkan langsung di komponen Livewire. Buat action berikut:

- `ManageSocialAssistanceProgram` untuk create/update/status program;
- `ManageSocialAssistanceApplication` untuk create/update draf dan submit;
- `TransitionSocialAssistanceApplication` untuk revision, verify, approve, dan
  reject;
- `RecordSocialAssistanceDistribution` untuk penyaluran, bukti, agregasi status,
  dan koreksi;
- `SocialAssistanceReportData` sebagai sumber query yang sama untuk layar,
  cetak, dan CSV;
- `SocialAssistanceScope` untuk pembatasan seluruh model dan endpoint.

Action workflow wajib:

- mengotorisasi permission dan scope;
- memuat record terkunci di dalam transaction;
- melakukan validasi ulang terhadap state terbaru;
- menyimpan event bisnis;
- merekam audit teknis setelah mutation berhasil;
- membersihkan file baru jika transaction gagal;
- menghapus file lama hanya setelah commit dan hanya pada alur yang memang
  mengizinkan penggantian.

Gunakan `AssistanceWorkflow` bersama hanya bila kontraknya dapat menampung alur
Bansos tanpa mengubah status atau transisi modul Pertanian/Perikanan. Jika tidak,
buat workflow Bansos khusus dan hindari conditional kompleks berbasis nama model.

## 10. Rencana UI

Seluruh layar mengikuti `resources/views/livewire/population-residents.blade.php`:

- satu card `overflow-hidden` berisi heading, summary, filter, tabel, dan footer;
- `x-filter.summary` berada di atas search/filter bar;
- tabel penuh dengan header halus, bordered rows, alternating background, hover,
  dan kolom `Aksi` rata kanan;
- empty state memiliki ikon, judul, penjelasan, dan primary action jika diizinkan;
- footer menampilkan `Halaman X dari Y`, `Sebelumnya`, dan `Berikutnya`;
- perubahan filter mengembalikan halaman ke 1;
- detail read-only dibuka dalam modal;
- form create/edit menggunakan modal scrollable terpisah dengan header/footer
  tetap;
- `x-searchable-select` digunakan untuk KK, penduduk, program, dan penerima
  fisik;
- `x-select` digunakan untuk kategori, sumber, bentuk bantuan, status, metode,
  dan enumerasi lain;
- identitas otomatis diisi dari referensi dan dibuat read-only;
- NIK dimasking di tabel dan hanya ditampilkan penuh sesuai izin pada detail;
- semua label, status, validation message, empty state, dan receipt menggunakan
  Bahasa Indonesia.

### Program Bantuan

- daftar program dengan filter status, periode, kategori, sumber, dan desa bagi
  pengguna lintas wilayah;
- form program;
- detail berisi ketentuan, periode, kuota, jumlah calon/disetujui/disalurkan,
  tanpa grafik dashboard;
- aksi buka/tutup/selesaikan program sesuai permission.

### Calon & Penerima

- daftar seluruh application dengan pencarian nama/NIK/KK dan filter program,
  dusun, status, tipe penerima, serta periode;
- summary jumlah hasil, diajukan, disetujui, ditolak, dan selesai disalurkan;
- form memilih program, KK, tipe penerima, anggota bila individu, versi DDK,
  hasil Data Khusus bila disyaratkan, sumber, nilai, dan alasan;
- kandidat untuk program yang mensyaratkan kemiskinan/disabilitas/lansia diambil
  dari Data Khusus aktif; operator tidak menetapkan ulang klasifikasinya di form
  Bansos;
- detail menampilkan identitas, DDK yang dipakai, histori status, keputusan, dan
  riwayat penyaluran.

### Verifikasi

- antrean `SUBMITTED`, `VERIFIED`, dan `REVISION_REQUIRED` sesuai hak akses;
- filter program, status, dusun, tanggal pengajuan, dan desa;
- modal detail membandingkan identitas, data keluarga, DDK, kriteria program,
  catatan pengajuan, dan histori;
- aksi kembalikan, verifikasi, setujui, dan tolak hanya muncul sesuai status dan
  permission.

### Penyaluran

- daftar penerima `APPROVED`, `PARTIALLY_DISTRIBUTED`, dan `DISTRIBUTED`;
- filter program, periode, jadwal, status, dusun, dan desa;
- form penyaluran mencatat tanggal, nilai, metode, lokasi, penerima fisik, nomor
  tanda terima, bukti, dan catatan;
- detail memperlihatkan nilai disetujui, total tersalurkan, sisa, dan seluruh
  penyaluran aktif maupun dibatalkan.

### Laporan

Jenis laporan MVP:

- daftar calon penerima;
- daftar penerima disetujui/KPM;
- daftar penerima aktif per program dan dusun;
- rekap penyaluran per program/periode/dusun;
- daftar penyaluran rinci beserta status bukti.

Filter laporan: desa sesuai scope, program, kategori, status, dusun, tipe
penerima, dan rentang tanggal. Tampilan, cetak, dan CSV harus menggunakan query
dan definisi filter yang sama.

CSV menggunakan `SafeCsv`. Tampilan cetak memuat waktu pembuatan, filter, desa,
status data, dan identitas pembuat. Data pribadi yang tidak diperlukan tidak
disertakan. Ekspor besar dapat dialihkan ke `report_exports` setelah ambang volume
ditetapkan; MVP awal boleh streaming terkontrol dengan `chunkById`.

## 11. Urutan Implementasi

### Tahap 0 — Kontrak dan baseline

- sahkan enum program, unit, dan definisi nilai bantuan;
- sahkan apakah semua program wajib DDK atau ada pengecualian kebencanaan;
- sahkan kebutuhan Musdes per jenis program;
- sahkan ukuran/MIME bukti dan masa retensi;
- catat database deployment dan jalankan baseline test;
- siapkan golden dataset minimal dua desa, dua program, lima keluarga, satu
  pengajuan ditolak, satu penyaluran penuh, dan satu penyaluran bertahap.

### Tahap 1 — Akses, scope, dan schema

- tambahkan `bansos.*` pada `PermissionCatalog` dan access seeder idempotent;
- buat matriks role-permission;
- buat `SocialAssistanceScope`;
- buat migration empat tabel, model, relasi, cast sensitif, index, dan constraint;
- tambahkan policy/authorization untuk file dan laporan;
- test permission, menu, scope lintas wilayah, dan konsistensi relasi.

### Tahap 2 — Program Bantuan

- implementasikan `ManageSocialAssistanceProgram`;
- buat submenu dan halaman Program Bantuan;
- implementasikan create/edit/open/close/complete;
- cegah perubahan unit/nilai yang merusak application existing;
- test periode, status, kuota, scope, dan audit.

### Tahap 3 — Calon dan Penerima

- implementasikan pemilihan KK/penduduk/DDK dengan searchable select;
- implementasikan pemilihan atau autofill Data Khusus aktif sesuai persyaratan
  program;
- autofill identitas read-only dan status DDK;
- implementasikan draf, edit, submit, dan duplicate prevention;
- buat detail modal dengan histori awal;
- test keanggotaan KK, DDK salah keluarga, Data Khusus salah kategori/subjek/
  masa berlaku, data lintas desa, periode program, duplicate, dan concurrent
  submission.

### Tahap 4 — Verifikasi dan Penetapan

- implementasikan state machine dan application events;
- buat antrean Verifikasi;
- implementasikan revision, verify, approve, reject, dan alasan wajib;
- implementasikan larangan self-verification/self-approval;
- implementasikan persyaratan Musdes dan snapshot otomatis;
- test setiap transisi, stale state, locking, kuota, role, scope, dan audit.

### Tahap 5 — Penyaluran dan Bukti

- implementasikan upload bukti privat dan endpoint pembacaan terotorisasi;
- implementasikan penyaluran satu kali/bertahap dan perhitungan sisa;
- implementasikan completion hanya setelah bukti tersedia;
- implementasikan pembatalan/koreksi tanpa hard delete;
- test over-distribution, file invalid, akses file lintas desa, checksum,
  concurrent distribution, correction, dan rollback file saat gagal.

### Tahap 6 — Laporan

- buat `SocialAssistanceReportData`;
- buat layar Laporan, print view/controller, dan CSV controller;
- samakan filter dan scope antara daftar, cetak, dan ekspor;
- uji formula injection, masking, private response, data kosong, dan volume;
- rekonsiliasi hasil laporan dengan golden dataset.

### Tahap 7 — Hardening dan UAT

- periksa seluruh mutation Livewire jika dipanggil langsung tanpa tombol UI;
- audit payload sensitif, masking, cache headers, dan URL bukti;
- tambahkan `social_assistance_notes`, snapshot identitas, catatan kelayakan,
  catatan review, dan metadata bukti ke kebijakan redaksi audit; audit existing
  saat ini belum secara eksplisit meredaksi seluruh field sosial tersebut;
- periksa query plan dan index untuk pencarian NIK/KK/program/status/periode;
- jalankan migration fresh dan rollback pada driver yang didukung;
- jalankan focused feature tests, full suite, Laravel Pint, dan frontend build;
- UAT per role menggunakan dua desa untuk membuktikan isolasi wilayah;
- buat panduan operator, verifikator, approver, penyalur, dan prosedur koreksi.

## 12. Strategi Migration dan Deployment

- migration schema dipisahkan dari backfill atau impor data;
- role/permission canonical tetap berada di seeder, sedangkan deployment existing
  memperoleh migration access yang idempotent;
- tidak mengubah atau menghapus tabel bantuan Pertanian/Perikanan;
- tidak mengubah catatan teks `social_assistance_notes` menjadi application
  otomatis karena catatan tersebut tidak mempunyai program, periode, keputusan,
  dan provenance yang cukup;
- data lama hanya diimpor melalui pekerjaan terpisah setelah mapping dan laporan
  anomali disetujui;
- deployment melakukan backup, migration, permission sync, smoke test, dan
  pemeriksaan jumlah record;
- rollback kode tidak boleh menghapus data application, event, distribution,
  atau bukti yang sudah dipakai secara operasional;
- direktori file bukti mengikuti desa dan UID application, bukan nama/NIK:
  `social-assistance/{village_id}/{application_uid}/distributions/`.

## 13. Pengujian Wajib

1. Menu Bansos tidak terlihat tanpa `bansos.view`.
2. Mutation ditolak tanpa permission walaupun method Livewire dipanggil langsung.
3. Pengguna hanya dapat melihat desa dalam scope-nya.
4. UID application atau file dari desa lain menghasilkan 403/404 yang aman.
5. Program tidak dapat menerima submission saat draf, ditutup, atau di luar
   periode.
6. KK, resident, DDK, dan penerima fisik lintas desa ditolak.
7. Resident individu wajib anggota KK yang dipilih.
8. Submit tanpa DDK ditolak sesuai keputusan MVP.
9. Program yang mensyaratkan Data Khusus menolak record yang belum disetujui,
   kedaluwarsa, salah kategori, salah KK/penduduk, atau di luar scope.
10. Catatan teks bantuan pada DDK tidak dianggap sebagai bukti eligibility atau
    histori penyaluran terstruktur.
11. Penerima ganda dalam program yang sama ditolak, termasuk request bersamaan.
12. Pengajuan yang dikembalikan dapat diperbaiki dan diajukan ulang dengan
    histori utuh.
13. Pengaju tidak dapat memverifikasi atau menyetujui data sendiri.
14. Transisi status lompat atau transisi dari data stale ditolak.
15. Penolakan dan pengembalian wajib memiliki alasan.
16. Approval program wajib Musdes ditolak tanpa referensi/tanggal/dokumen.
17. Approval bersamaan tidak dapat melampaui kuota penerima.
18. Penyaluran sebelum approval ditolak.
19. Penyaluran tanpa bukti atau melampaui nilai disetujui ditolak.
20. Penyaluran parsial dan penuh menghasilkan status serta sisa yang benar.
21. Koreksi penyaluran mempertahankan record dan bukti sebelumnya.
22. Bukti privat hanya dapat dibuka oleh pengguna berizin dalam scope.
23. Audit mencatat aktor, role aktif, scope, correlation ID, before/after yang
    disanitasi, waktu, dan alasan.
24. Catatan bantuan/DDK, snapshot identitas, catatan review, dan metadata privat
    tidak muncul utuh pada payload audit.
25. Filter mengembalikan pagination ke halaman 1.
26. Summary, tabel, print, dan CSV menghasilkan jumlah yang sama untuk filter
    identik.
27. CSV aman dari formula injection dan tidak membocorkan kolom sensitif.
28. Empty state, detail modal, form modal, tabel, dan pagination mengikuti pola
    Data Penduduk.
29. Constraint penting berperilaku sama pada SQLite dan database deployment.
30. Focused tests, full test suite, Pint, dan frontend build lulus.

## 14. Acceptance Criteria MVP

MVP dinyatakan selesai jika:

- operator dapat membuat program dan calon penerima tanpa mengetik ulang
  identitas canonical;
- setiap calon menunjuk KK, opsional penduduk individu, versi DDK yang valid,
  serta hasil Data Khusus aktif bila program mensyaratkannya;
- status kemiskinan, disabilitas, atau lansia tetap bersumber dari Data Khusus
  dan tidak diduplikasi sebagai klasifikasi baru dalam modul Bansos;
- duplikasi penerima aktif pada program yang sama dicegah;
- Sekretaris Desa dapat mengembalikan atau memverifikasi pengajuan;
- Kepala Desa dapat menyetujui/menolak dengan alasan dan referensi Musdes jika
  diwajibkan;
- pengaju tidak dapat menyetujui pengajuannya sendiri;
- operator dapat mencatat satu atau beberapa penyaluran dengan bukti privat;
- status selesai hanya tercapai saat nilai disetujui terpenuhi dan bukti ada;
- distribusi yang salah dikoreksi tanpa menghilangkan histori;
- daftar dan laporan dapat difilter per program, status, periode, dusun, dan desa
  sesuai scope;
- laporan cetak dan CSV dapat direkonsiliasi sampai application dan distribution
  sumber;
- seluruh mutation penting mempunyai event bisnis dan audit teknis;
- seluruh query, mutation, file, cetak, dan ekspor menegakkan permission serta
  scope server-side;
- UI konsisten dengan Data Penduduk dan seluruh teks pengguna berbahasa
  Indonesia;
- tidak ada Dashboard atau menu placeholder fitur pasca-MVP;
- test dan formatting wajib lulus sebelum rilis.

## 15. Kandidat Fase Setelah MVP

Urutan pengembangan yang disarankan setelah MVP stabil:

1. pengaduan masyarakat dan SLA tindak lanjut;
2. portal masyarakat untuk melihat status miliknya;
3. notifikasi jadwal dan perubahan status;
4. verifikasi lapangan berjenjang RT/RW/Dusun/Pendamping;
5. integrasi dokumen keputusan dengan Persuratan/Arsip Digital;
6. integrasi realisasi dengan Keuangan Desa;
7. GIS agregat KPM dengan kontrol privasi;
8. dashboard Bansos berbasis data operasional yang sudah tervalidasi;
9. impor/sinkronisasi sistem eksternal dengan provenance dan rekonsiliasi;
10. tanda tangan elektronik tersertifikasi.

Dashboard sengaja ditempatkan setelah data program, penerima, keputusan, dan
penyaluran stabil agar indikator berasal dari sumber operasional yang dapat
ditelusuri, bukan angka manual atau menu kosong.
