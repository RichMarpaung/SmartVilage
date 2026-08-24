# Smart Village — Remediation Plan

Tanggal: 8 Agustus 2026  
Sumber: audit aplikasi Smart Village dan dokumen Modul Administrasi Kependudukan  
Status: implementasi aplikasi selesai; commissioning produksi dan integrasi eksternal menunggu prasyarat organisasi

## Status implementasi per 8 Agustus 2026

Seluruh pekerjaan yang dapat dibangun tanpa kredensial atau infrastruktur milik
instansi telah diterapkan. Cakupannya meliputi hardening autentikasi dan sesi,
authorization berbasis peran aktif dan wilayah, storage privat, masking data,
UTC/WITA, queue dan scheduler, correlation ID, audit trail append-only,
rekonsiliasi kependudukan, verifikasi eksternal manual, dokumen penduduk dan
pengajuannya, ekspor CSV/XLSX privat melalui queue, GIS manual berbasis
persetujuan, inbox workflow terpadu, health/monitoring command, adapter integrasi,
CI, runbook, kebijakan retensi, serta checklist UAT produksi.

Validasi terakhir:

- 179 test lulus dengan 1.090 assertion;
- Laravel Pint lulus;
- build Vite lulus;
- Composer audit dan npm audit: tidak ada vulnerability;
- seluruh migration sampai `2026_08_08_000010` berhasil dijalankan;
- route cache, view cache, dan pemeriksaan whitespace diff lulus.

Pekerjaan berikut tidak boleh dipalsukan sebagai selesai oleh aplikasi dan tetap
menjadi release/commissioning gate:

- koneksi Dukcapil/SIAK, DDK, SIGA, Satu Data, SPBE, atau PSrE/TTE memerlukan
  dasar hukum, perjanjian pertukaran data, spesifikasi, sandbox, dan kredensial;
- pemilihan serta penyediaan PostgreSQL/MySQL produksi, TLS, secret manager,
  object storage/off-site backup, dan point-in-time recovery dilakukan oleh tim
  infrastruktur instansi;
- restore drill, UAT seluruh role, penetration test, pengisian PIC/SLA, dan
  persetujuan owner bisnis harus dilakukan pada lingkungan commissioning nyata;
- koordinat GIS rumah baru boleh diisi setelah dasar pemrosesan dan persetujuan
  privasi tersedia.

Aplikasi saat ini dipatok ke adapter manual tanpa environment switch maupun tempat
kredensial integrasi. Label status tetap eksplisit; tidak ada klaim bahwa data
terkirim otomatis ke Dukcapil atau dokumen ditandatangani secara elektronik.

## 1. Tujuan

Rencana ini menutup seluruh temuan audit sebelum Smart Village digunakan untuk
data kependudukan nyata. Urutan pekerjaan mempertimbangkan risiko keamanan,
ketergantungan teknis, migrasi data, dan dampak terhadap pengguna.

Target akhir:

- tidak ada kerentanan dependency berstatus high atau critical;
- akun demo tidak mungkin dibuat pada lingkungan produksi;
- seluruh akses privat dilindungi autentikasi, status akun aktif, permission,
  dan cakupan wilayah;
- data serta dokumen sensitif tidak dapat diakses melalui URL publik;
- waktu yang ditampilkan dan pekerjaan terjadwal konsisten dengan WITA;
- dashboard hanya menampilkan data aktual;
- kelahiran, kematian, dan perpindahan memiliki tahap rekonsiliasi data resmi;
- aktivitas penting tercatat dalam audit trail;
- ekspor aman, lengkap, dan tidak terpotong tanpa pemberitahuan;
- test, CI, backup, queue, scheduler, dan monitoring memenuhi release gate.

## 2. Prinsip implementasi

1. Data desa, dokumen Dukcapil, dan hasil integrasi eksternal harus dibedakan.
2. Persetujuan surat desa tidak otomatis berarti data Dukcapil telah berubah.
3. Perubahan master penduduk harus melalui usulan, verifikasi, dan audit.
4. Permission selalu diperiksa di server; penyembunyian tombol bukan kontrol akses.
5. Data sensitif memakai prinsip akses minimum dan penyimpanan privat.
6. Fitur yang belum terhubung harus diberi label jujur, bukan disimulasikan sebagai
   integrasi aktif.
7. Setiap perubahan schema harus mempunyai migrasi, backfill, verifikasi, dan
   prosedur rollback.

## 3. Prioritas dan release gate

### P0 — Release blocker

Harus selesai sebelum aplikasi menerima data nyata:

- REM-SEC-001: perbarui dependency PHP yang rentan;
- REM-SEC-002: pisahkan demo seeder dari production seeder;
- REM-SEC-003: rate limiting login;
- REM-SEC-004: middleware autentikasi dan pengguna aktif;
- REM-SEC-005: invalidasi sesi setelah akun dinonaktifkan/reset password;
- REM-PRV-001: pindahkan foto penduduk ke storage privat;
- REM-TIME-001: perbaiki UTC/WITA;
- REM-UI-001: hapus seluruh statistik dan aktivitas hardcoded.

### P1 — Data correctness blocker

Harus selesai sebelum operasional kependudukan penuh:

- rekonsiliasi kelahiran, kematian, datang, dan pindah;
- pemisahan verifikasi desa dan verifikasi Dukcapil;
- audit trail kependudukan;
- pengamanan CSV dan ekspor berukuran besar;
- konsolidasi policy/scope serta authorization pada action layer.

### P2 — Production hardening

- klasifikasi dan masking data sensitif;
- backup/restore, queue, scheduler, dan monitoring;
- migrasi database produksi dari SQLite;
- refactor komponen besar;
- aksesibilitas dan konsistensi UX.

### P3 — Capability expansion

- dokumen penduduk generik dan pengajuan dokumen;
- QR verifikasi surat desa;
- Excel `.xlsx`;
- GIS manual;
- integrasi eksternal setelah kredensial dan dasar kerja tersedia.

## 4. Fase implementasi

## Fase 0 — Baseline dan pengamanan perubahan

### REM-BASE-001 — Baseline teknis

Pekerjaan:

- catat versi PHP, Node, Composer, npm, Laravel, Livewire, dan database;
- simpan hasil `php artisan test`, `npm run build`, `composer audit`, `npm audit`,
  dan `pint --test` sebagai artefak CI;
- tambahkan test database migration dari kondisi kosong;
- buat backup database dan storage sebelum migrasi data.

Acceptance criteria:

- baseline mencatat 149 test dan 974 assertion atau jumlah yang lebih tinggi;
- backup dapat direstore pada lingkungan terpisah;
- repository bersih selain file yang memang menjadi bagian perubahan.

## Fase 1 — Dependency dan autentikasi

### REM-SEC-001 — Dependency rentan

Pekerjaan:

- perbarui `guzzlehttp/guzzle` dari 7.14.1 ke minimal 7.15.2;
- perbarui `league/commonmark` dari 2.8.3 ke minimal 2.9.0;
- gunakan update dependency yang terarah agar lock file tidak berubah berlebihan;
- jalankan seluruh test, build, dan audit ulang.

Acceptance criteria:

- `composer audit --locked` tidak memiliki advisory high/critical;
- tidak ada regresi pada test dan pembuatan PDF;
- `composer.lock` berisi versi aman.

### REM-SEC-002 — Isolasi data dan akun demo

Pekerjaan:

- pindahkan `ResidentSeeder` dan `UserSeeder` demo ke `DemoSeeder`;
- jadikan `DatabaseSeeder` produksi hanya mengisi referensi wajib;
- blokir `DemoSeeder` ketika environment production;
- hilangkan password bersama `password` dari alur non-demo;
- buat command provisioning admin pertama dengan password acak sekali pakai;
- tambahkan `must_change_password` dan waktu perubahan password.

Acceptance criteria:

- `php artisan db:seed` pada mode production tidak membuat akun demo;
- Super Admin pertama tidak mempunyai password statis;
- password sementara hanya terlihat sekali dan wajib diganti saat login;
- tersedia test yang memastikan seeder demo ditolak di production.

### REM-SEC-003 — Rate limiting login

Pekerjaan:

- buat limiter gabungan berdasarkan normalisasi identitas dan IP;
- gunakan limiter yang sama pada POST `/login` dan Livewire `PortalLogin`;
- hapus hit counter setelah login berhasil;
- tambahkan cooldown progresif dan pesan yang tidak membocorkan keberadaan akun;
- tetap catat percobaan gagal tanpa menyimpan password.

Acceptance criteria:

- percobaan berlebih menerima respons 429/validation cooldown;
- identitas berbeda dari IP yang sama dan IP berbeda untuk identitas yang sama
  tetap dibatasi secara wajar;
- login normal dan fitur `remember` tetap berfungsi;
- test mencakup keberhasilan, kegagalan, throttle, dan reset limiter.

### REM-SEC-004 — Route dan middleware privat

Pekerjaan:

- kelompokkan dashboard, cetak, unduh, dokumen, bukti, dan logout di middleware
  `auth` dan `active-user`;
- ubah logout menjadi POST dengan CSRF;
- pertahankan pemeriksaan permission dan scope pada controller sebagai defense in depth;
- redirect pengguna anonim ke halaman login dan tolak akun nonaktif dengan aman.

Acceptance criteria:

- semua route privat gagal untuk pengguna anonim;
- akun nonaktif tidak dapat menjalankan Livewire action maupun download langsung;
- logout GET tidak tersedia;
- test route authorization mencakup anonim, role salah, dan scope wilayah salah.

### REM-SEC-005 — Session revocation

Pekerjaan:

- saat akun dinonaktifkan atau password direset, hapus session database milik akun;
- rotasi `remember_token`;
- periksa `is_active` pada setiap request privat;
- bersihkan metadata role dari session saat role tidak lagi dimiliki pengguna;
- pertimbangkan halaman daftar sesi aktif untuk Super Admin.

Acceptance criteria:

- pengguna yang sedang login langsung kehilangan akses setelah dinonaktifkan;
- reset password mengakhiri sesi lama;
- perubahan role berlaku paling lambat pada request berikutnya;
- test mencakup sesi lama, remember cookie, dan role yang dicabut.

## Fase 2 — Privasi dan penyimpanan file

### REM-PRV-001 — Foto penduduk privat

Pekerjaan:

- ubah upload baru dari disk `public` ke disk `local/private`;
- buat controller foto dengan pemeriksaan `population.view` dan scope wilayah;
- migrasikan file lama dari `storage/app/public/population` secara bertahap;
- ubah seluruh URL foto agar memakai route berotorisasi;
- setelah verifikasi checksum dan jumlah file, hapus salinan publik lama.

Acceptance criteria:

- URL storage publik tidak dapat membuka foto penduduk;
- role tanpa permission atau di luar scope menerima 403/404;
- foto tetap tampil pada daftar, detail, review perubahan, dan portal warga;
- migrasi dapat dilanjutkan ulang tanpa menduplikasi atau kehilangan file.

### REM-PRV-002 — Klasifikasi, masking, dan logging data sensitif

Pekerjaan:

- klasifikasikan NIK, KK, dokumen, kesehatan, ekonomi, paspor, dan izin tinggal;
- mask NIK/KK pada daftar dan log; tampilkan penuh hanya pada detail berizin;
- hindari menyimpan seluruh payload sensitif pada log umum;
- definisikan field audit yang boleh disimpan penuh, dimask, atau di-hash;
- tambahkan header `Cache-Control: private, no-store` untuk dokumen sensitif;
- dokumentasikan retensi dan pemusnahan file.

Acceptance criteria:

- data sensitif tidak muncul dalam log aplikasi atau exception output;
- akses dokumen selalu tercatat;
- tampilan daftar menggunakan masking konsisten;
- kebijakan retensi mempunyai owner dan periode yang eksplisit.

### REM-PRV-003 — Database produksi

Pekerjaan:

- gunakan PostgreSQL atau MySQL untuk produksi, bukan SQLite;
- aktifkan backup terenkripsi, point-in-time recovery bila tersedia, dan TLS;
- uji concurrency untuk nomor surat, pembayaran, verifikasi, dan queue;
- buat rehearsal migrasi SQLite ke database produksi.

Acceptance criteria:

- restore drill berhasil;
- transaksi bersamaan tidak menghasilkan nomor ganda atau pembayaran berlebih;
- secret database hanya berasal dari environment/secret manager.

## Fase 3 — Waktu dan pekerjaan latar belakang

### REM-TIME-001 — UTC storage, WITA display

Pekerjaan:

- tetap simpan timestamp database dalam UTC;
- tambahkan `APP_DISPLAY_TIMEZONE=Asia/Makassar`;
- buat helper/Blade component untuk format waktu lokal;
- konversi input `datetime-local` dari WITA ke UTC sebelum disimpan;
- konversi UTC ke WITA ketika ditampilkan;
- hapus seluruh string `WITA` yang ditempel tanpa konversi;
- audit scheduler pengumuman, agenda, audit, penomoran, dan laporan harian.

Acceptance criteria:

- waktu yang disimpan tetap UTC dan waktu UI sesuai Asia/Makassar;
- pengumuman pukul 08.00 WITA terbit tepat pukul 08.00 WITA;
- test mencakup pergantian hari/bulan dan batas zona waktu;
- PDF dan CSV mencantumkan zona waktu dengan benar.

### REM-OPS-001 — Queue dan scheduler

Pekerjaan:

- dokumentasikan proses worker dan `schedule:run`/`schedule:work` produksi;
- tambahkan monitoring failed job, queue backlog, OCR timeout, dan scheduler heartbeat;
- definisikan retry/backoff serta dead-letter handling;
- tambahkan command health check untuk binary OCR.

Acceptance criteria:

- kegagalan OCR tidak menghentikan worker lain;
- failed job memicu alert;
- scheduler heartbeat dapat dipantau;
- restart worker tidak menggandakan reminder/publikasi.

## Fase 4 — Dashboard dan kejujuran UI

### REM-UI-001 — Dashboard berbasis data aktual

Pekerjaan:

- ganti statistik kecamatan dan kabupaten yang hardcoded dengan query scoped;
- ganti aktivitas contoh dengan audit/event aktual;
- jika data belum tersedia, tampilkan empty state, bukan angka contoh;
- beri label `Data Demo` hanya pada environment demo;
- tambahkan tanggal pembaruan dan cakupan wilayah pada kartu statistik.

Acceptance criteria:

- tidak ada angka atau aktivitas hardcoded pada dashboard operasional;
- angka kecamatan merupakan agregasi desa di kecamatan tersebut;
- angka kabupaten merupakan agregasi kecamatan/desa dalam kabupaten tersebut;
- test membuktikan data di luar scope tidak ikut dihitung.

### REM-UI-002 — Status sumber dan tingkat kepercayaan data

Pekerjaan:

- ubah label generik `Terverifikasi` menjadi `Terverifikasi Desa`;
- tampilkan badge sumber: Manual, Import, Dokumen Dukcapil, atau API;
- tampilkan status integrasi global: `Mode Lokal` atau `Dukcapil Terhubung`;
- bedakan `Surat Desa` dengan `Dokumen Resmi Dukcapil`;
- jangan tampilkan tombol integrasi yang belum tersedia sebagai tombol aktif.

Acceptance criteria:

- pengguna tidak dapat salah mengira persetujuan desa sebagai validasi Dukcapil;
- semua detail penduduk dan dokumen mempunyai sumber serta waktu pembaruan;
- label konsisten pada dashboard, daftar, detail, laporan, dan PDF.

## Fase 5 — Konsistensi data kependudukan

### REM-POP-001 — Verifikasi eksternal terpisah

Buat tabel `population_external_verifications`:

- `uid`;
- `subject_type`, `subject_id`;
- `verification_type`;
- `provider`;
- `method` (`MANUAL`, `DOCUMENT`, `IMPORT`, `API`);
- `result` (`NOT_CHECKED`, `MATCHED`, `MISMATCH`, `NOT_FOUND`);
- `reference_number`;
- `evidence_disk`, `evidence_path`, `evidence_checksum`;
- `data_snapshot`;
- `notes`, `verified_by`, `verified_at`.

Ketentuan:

- jangan gunakan `residents.verification_status` untuk hasil Dukcapil;
- bukti disimpan privat;
- hasil baru tidak menghapus riwayat hasil lama.

Acceptance criteria:

- verifikasi desa dan eksternal tampil sebagai dua status berbeda;
- setiap perubahan hasil mempunyai aktor, waktu, bukti, dan snapshot;
- role tanpa akses tidak dapat membuka bukti.

### REM-POP-002 — Rekonsiliasi peristiwa kependudukan

Tambahkan state setelah surat desa disetujui:

```text
PENDING
→ VERIFIED
→ APPROVED / SURAT_DESA_ISSUED
→ WAITING_EXTERNAL_CONFIRMATION
→ READY_TO_RECONCILE
→ RECONCILED
```

Pekerjaan:

- buat tabel/record rekonsiliasi yang terhubung secara polymorphic ke kelahiran,
  kematian, atau perpindahan;
- wajibkan nomor referensi atau bukti resmi sebelum rekonsiliasi;
- tampilkan perbandingan master saat ini dan perubahan yang akan diterapkan;
- gunakan transaksi dan row lock;
- buat operasi idempotent agar tombol ganda tidak menerapkan perubahan dua kali.

Efek rekonsiliasi:

- kelahiran: membuat/menghubungkan resident dan anggota KK setelah NIK tersedia;
- kematian: mengubah `life_status`, menonaktifkan akun terkait, dan merekonsiliasi KK;
- pindah keluar: mengubah status/alamat sesuai keputusan data;
- datang: membuat atau memindahkan resident setelah identitas terkonfirmasi.

Acceptance criteria:

- persetujuan surat tidak langsung mengubah master;
- event yang telah direkonsiliasi selalu selaras dengan resident dan KK;
- satu event tidak dapat direkonsiliasi dua kali;
- tersedia mekanisme koreksi dengan audit, bukan penghapusan riwayat.

### REM-POP-003 — Field tambahan tanpa konflik flow

Pekerjaan:

- tambahkan `stay_status` dan `residing_since` pada resident;
- hitung lama tinggal, jangan menyimpannya sebagai angka tetap;
- kode pos tetap menjadi atribut KK/alamat dan ditampilkan pada detail penduduk;
- buat `resident_contacts` atau definisikan dengan tegas perbedaan kontak penduduk
  dan kontak akun;
- semua perubahan field mengikuti `PopulationChangeRequest`.

Acceptance criteria:

- data lama dapat dibackfill tanpa memaksa nilai palsu;
- perubahan field tidak langsung menimpa data terverifikasi;
- kontak login dan kontak penduduk memiliki label serta owner yang berbeda.

### REM-POP-004 — Dokumen dan pengajuan dokumen

Buat tabel `resident_documents` dan `document_applications`.

Jenis awal:

- KTP-el;
- KIA;
- KK;
- akta kelahiran;
- akta kematian;
- akta perkawinan;
- akta perceraian;
- paspor dan izin tinggal.

Alur pengajuan manual:

```text
DRAFT
→ DOCUMENTS_INCOMPLETE / DOCUMENTS_COMPLETE
→ SENT_TO_DUKCAPIL
→ IN_PROCESS
→ COMPLETED
→ DOCUMENT_RECEIVED
```

Acceptance criteria:

- UI tidak mengklaim desa menerbitkan KTP, KK, KIA, atau akta;
- file resmi disimpan privat dengan checksum dan riwayat versi;
- nomor dokumen lama tidak hilang ketika dokumen diganti;
- citizen hanya dapat melihat dokumen dirinya/KK sesuai aturan.

## Fase 6 — Audit trail dan authorization

### REM-AUD-001 — Audit trail kependudukan

Pekerjaan:

- gunakan `RecordUserActivity` pada resident, KK, dokumen, kelahiran, kematian,
  perpindahan, data khusus, dan rekonsiliasi;
- catat create, submit, verify, approve, reject, archive, restore, download, import,
  export, dan reconciliation;
- mask data sensitif di payload audit;
- jadikan audit append-only pada application layer;
- catat active role, scope, IP, user-agent, subject, dan correlation ID.

Acceptance criteria:

- seluruh transisi workflow memiliki minimal satu event audit;
- audit tidak menyimpan password, file content, atau NIK penuh tanpa kebutuhan;
- auditor dapat memfilter berdasarkan aktor, subjek, wilayah, aksi, dan periode;
- test membuktikan audit tidak berubah saat data utama diedit.

### REM-AUTH-001 — Policy dan action authorization

Pekerjaan:

- buat policy per aggregate utama;
- pusatkan resolusi scope desa/kecamatan/kabupaten;
- tambahkan permission check pada action/service layer, bukan hanya Livewire;
- gunakan active role, bukan sekadar keberadaan role Super Admin;
- tambahkan matrix test role × action × scope.

Acceptance criteria:

- pemanggilan action langsung tetap ditolak jika aktor tidak berwenang;
- tidak ada query detail/update berbasis UID tanpa scope/policy;
- Super Admin hanya mendapatkan bypass ketika role aktifnya Super Admin;
- matrix test meliputi seluruh role produksi.

## Fase 7 — Laporan dan ekspor

### REM-EXP-001 — Pengamanan CSV

Pekerjaan:

- escape nilai yang diawali `=`, `+`, `-`, `@`, tab, atau carriage return;
- gunakan formatter CSV bersama untuk seluruh modul;
- tambahkan test formula injection pada nama, alamat, subjek, dan catatan;
- pertahankan encoding UTF-8 dan delimiter yang didokumentasikan.

Acceptance criteria:

- spreadsheet tidak mengeksekusi formula dari data pengguna;
- karakter Indonesia tetap terbaca benar;
- seluruh controller ekspor memakai formatter yang sama.

### REM-EXP-002 — Ekspor besar dan batas 10.000

Pekerjaan:

- hapus pemotongan diam-diam;
- gunakan streaming/chunk untuk CSV;
- untuk PDF besar, tampilkan batas eksplisit dan tawarkan CSV/Excel;
- jalankan ekspor besar melalui queue dan berikan status/tautan unduh privat;
- catat ekspor pada audit trail.

Acceptance criteria:

- jumlah baris hasil sesuai filter atau pengguna mendapat peringatan eksplisit;
- ekspor 50.000 baris tidak menghabiskan memory secara tidak terkendali;
- file hasil ekspor memiliki masa berlaku dan scope akses.

### REM-EXP-003 — Excel `.xlsx`

Pekerjaan:

- tambahkan library Excel setelah dependency audit bersih;
- gunakan queued export untuk dataset besar;
- format NIK/KK sebagai teks agar nol awal tidak hilang;
- sertakan metadata periode, wilayah, sumber, dan waktu pembuatan.

Acceptance criteria:

- NIK dan KK tetap 16 digit;
- workbook tidak mengandung formula dari input pengguna;
- role tanpa `laporan.export` tidak dapat membuat atau mengunduh file.

## Fase 8 — Arsitektur dan maintainability

### REM-ARC-001 — Pecah Dashboard

Pekerjaan:

- pisahkan konfigurasi menu per portal;
- pindahkan query statistik ke service/query object;
- pindahkan Master CRUD ke komponen Livewire tersendiri;
- pindahkan resolusi halaman dan permission ke navigation registry;
- pertahankan URL lama melalui alias selama masa transisi.

Acceptance criteria:

- `Dashboard` hanya mengorkestrasi shell dan halaman aktif;
- statistik dapat dites tanpa merender komponen dashboard;
- tidak ada regresi menu berdasarkan role;
- file besar turun ke ukuran yang dapat direview secara wajar.

### REM-ARC-002 — Konsistensi kode

Pekerjaan:

- jalankan Pint dan perbaiki dua file yang gagal;
- format Blade yang sekarang berada dalam satu baris panjang;
- tambahkan Pint, test, build, Composer audit, dan npm audit ke CI;
- upgrade Node ke minimal 20.19 atau 22.12 LTS yang didukung Vite 8.

Acceptance criteria:

- `pint --test` lulus;
- CI menolak build pada versi Node yang tidak didukung;
- seluruh check wajib lulus sebelum merge.

## Fase 9 — UX dan aksesibilitas

### REM-UX-001 — Aksesibilitas interaksi

Pekerjaan:

- ganti row-click dengan link/button yang dapat menerima fokus keyboard;
- tambahkan `aria-label`, focus state, dan navigasi modal yang benar;
- kembalikan fokus ke trigger setelah modal ditutup;
- pastikan status tidak hanya dibedakan lewat warna;
- audit kontras, zoom 200%, screen reader, dan reduced motion.

Acceptance criteria:

- seluruh fungsi utama dapat digunakan tanpa mouse;
- modal mempunyai focus trap dan tombol Escape;
- status memiliki label teks;
- audit aksesibilitas otomatis tidak menemukan pelanggaran kritis.

### REM-UX-002 — Form dan antrean kerja

Pekerjaan:

- ubah form penduduk panjang menjadi beberapa langkah atau section navigator;
- tampilkan ringkasan perubahan sebelum pengajuan;
- buat inbox verifikasi terpadu;
- tampilkan timeline Surat Desa → Konfirmasi Eksternal → Rekonsiliasi;
- tambahkan loading, retry, empty, offline/error, dan stale-data state.

Acceptance criteria:

- operator mengetahui tahap dan tindakan berikutnya tanpa membaca catatan teknis;
- field yang gagal validasi membawa fokus ke section terkait;
- antrean dapat difilter berdasarkan jenis, wilayah, status, dan usia permohonan.

## Fase 10 — Operasional produksi

### REM-OPS-002 — Konfigurasi produksi

Checklist:

- `APP_ENV=production`;
- `APP_DEBUG=false`;
- HTTPS wajib;
- secure, HTTP-only, dan SameSite cookie dikonfigurasi;
- session encryption dipertimbangkan/diaktifkan setelah uji kompatibilitas;
- config/route/view cache dibangun pada deployment;
- storage, queue, scheduler, mail, OCR, dan backup diverifikasi;
- secret tidak berada di repository atau log;
- halaman error tidak membocorkan stack trace atau data sensitif.

### REM-OPS-003 — Observability dan incident readiness

Pekerjaan:

- structured logging dengan correlation ID;
- alert login gagal abnormal, failed job, disk hampir penuh, backup gagal, dan
  scheduler berhenti;
- dashboard health untuk database, cache, queue, storage, OCR, dan mail;
- runbook insiden kebocoran data, akun kompromi, dan kegagalan restore;
- definisikan owner dan SLA respons.

Acceptance criteria:

- alert diuji melalui simulasi;
- operator dapat menemukan satu transaksi dari request sampai audit/queue;
- tersedia prosedur revokasi akun dan rotasi secret.

## Fase 11 — Integrasi eksternal dan fitur lanjutan

Fitur berikut hanya dimulai setelah tersedia dasar hukum, pemilik layanan,
spesifikasi, sandbox, credential, dan data-sharing agreement:

- Dukcapil/SIAK;
- DDK;
- SIGA BKKBN;
- Satu Data Indonesia;
- SPBE;
- TTE tersertifikasi/PSrE.

Sebelum integrasi tersedia, gunakan status dan pencatatan manual. Adapter API
harus mengimplementasikan interface yang sama dengan adapter manual sehingga UI
dan workflow tidak perlu dibangun ulang.

GIS manual dapat dimulai lebih awal setelah tersedia persetujuan privasi:

- koordinat ditempatkan pada tingkat KK/alamat;
- peta detail hanya untuk role berizin;
- data publik menggunakan agregasi, bukan titik rumah;
- perubahan koordinat masuk audit trail.

## 5. Test matrix wajib

### Keamanan

- anonymous access untuk semua route privat;
- akun nonaktif, role dicabut, scope berubah, dan session lama;
- login brute force dan cooldown;
- IDOR antar desa/kecamatan/kabupaten;
- akses foto, dokumen, bukti bayar, arsip, dan hasil ekspor;
- file upload dengan extension/MIME palsu dan ukuran berlebih;
- CSV formula injection.

### Workflow

- setiap transisi legal dan transisi ilegal;
- aksi bersamaan/double click;
- reject lalu resubmit;
- rekonsiliasi idempotent;
- perubahan KK dan kepala keluarga;
- kematian/pindah yang memengaruhi akun dan statistik;
- rollback transaksi saat file/database gagal.

### Waktu

- UTC ↔ WITA;
- jadwal pada pergantian hari/bulan/tahun;
- reminder, publikasi, retensi, dan laporan periode.

### Privasi dan audit

- masking berdasarkan role;
- audit untuk create/update/verify/approve/reject/download/export;
- audit tidak mengandung password atau PII yang tidak diperlukan;
- file lama tetap dapat diakses setelah migrasi privat.

### UI

- mobile, desktop, zoom 200%, keyboard, dan screen reader dasar;
- loading, empty, validation, forbidden, expired link, dan server error;
- label sumber data dan perbedaan Surat Desa/Dokumen Dukcapil.

## 6. Urutan sprint yang disarankan

### Sprint 1 — Tutup risiko langsung

- dependency audit;
- demo seeder;
- login throttling;
- auth/active middleware;
- session revocation;
- POST logout;
- Node dan Pint.

### Sprint 2 — Privasi dan waktu

- foto privat;
- masking dan cache header;
- UTC/WITA;
- queue/scheduler health.

### Sprint 3 — Data yang jujur

- dashboard kecamatan/kabupaten aktual;
- label verifikasi desa;
- status sumber data;
- external verification manual.

### Sprint 4 — Rekonsiliasi kependudukan

- schema rekonsiliasi;
- kelahiran, kematian, datang, dan pindah;
- UI perbandingan dan timeline;
- audit trail kependudukan.

### Sprint 5 — Dokumen dan laporan

- resident documents;
- document applications;
- CSV aman;
- ekspor besar;
- Excel opsional.

### Sprint 6 — Hardening dan release

- policy/action authorization;
- refactor dashboard;
- aksesibilitas;
- database produksi dan restore drill;
- observability;
- UAT dan security regression.

## 7. Definition of Done per item

Sebuah item hanya selesai jika:

1. migration dan rollback tersedia bila schema berubah;
2. authorization dan scope diperiksa di server;
3. audit event tersedia untuk aksi sensitif;
4. feature, authorization, dan failure-path test tersedia;
5. seluruh test, Pint, build, Composer audit, dan npm audit lulus;
6. UI mempunyai loading, empty, error, dan permission state;
7. dokumentasi operasional diperbarui;
8. tidak ada data contoh yang terlihat sebagai data produksi;
9. perubahan telah diuji pada salinan data dan mempunyai rollback plan.

## 8. Final production release gate

Produksi dengan data nyata hanya boleh dibuka ketika:

- seluruh P0 dan P1 selesai;
- tidak ada advisory dependency high/critical;
- tidak ada akun/password demo;
- foto dan dokumen sensitif privat;
- timezone terverifikasi;
- dashboard tidak mengandung placeholder;
- backup dan restore drill berhasil;
- queue dan scheduler termonitor;
- rekonsiliasi kependudukan dan audit trail berfungsi;
- security regression, UAT setiap role, dan smoke test produksi lulus;
- owner bisnis menyetujui perbedaan kewenangan Surat Desa dan Dokumen Dukcapil.
