# Rencana Implementasi Modul Keuangan Desa

Tanggal: 9 September 2026  
Sumber: `5. MODUL KEUANGAN DESA.docx` dan audit source code aplikasi saat ini  
Status: backlog pengembangan penuh; scope implementasi aktif disederhanakan pada
`_doc/KEUANGAN_DESA_MVP_PLAN.md`

## 1. Tujuan

Membangun Modul Keuangan Desa yang mencakup siklus perencanaan, penganggaran,
pelaksanaan, penatausahaan, pelaporan, pertanggungjawaban, dan pengawasan dalam
satu sumber data yang konsisten.

Target akhir modul:

- APBDes dan APBDes Perubahan disusun dari rencana serta kode rekening yang
  tervalidasi;
- kegiatan hanya dapat menggunakan anggaran yang telah disahkan;
- penerimaan, pengeluaran, pajak, panjar, pembayaran, dan SPJ dapat direkonsiliasi;
- Buku Kas Umum, Buku Bank, Buku Pajak, dan laporan APBDes berasal dari transaksi
  yang sama, bukan input laporan terpisah;
- seluruh perubahan penting mempunyai pemisahan tugas, scope wilayah, dan audit
  trail;
- dashboard menampilkan angka aktual yang dapat ditelusuri sampai transaksi asal;
- operasional lokal tetap dapat berjalan tanpa integrasi eksternal.

## 2. Kondisi Awal dan Batas Perubahan

Fondasi aplikasi yang harus digunakan kembali:

- autentikasi, role aktif, permission, dan scope wilayah;
- `AdministrationScope` atau scope khusus keuangan dengan perilaku yang setara;
- pola action/service dan transaksi database untuk setiap perubahan status;
- `RecordUserActivity` dan `user_activity_logs` yang append-only;
- notifikasi database, queue, scheduler, private storage, serta correlation ID;
- pola tabel, filter, modal, detail, empty state, dan pagination dari Data
  Penduduk;
- komponen `x-button`, `x-input`, `x-select`, `x-textarea`, `x-modal`, `x-toast`,
  `x-filter.*`, dan `x-searchable-select`;
- ekspor privat dan pola pembuatan PDF yang sudah digunakan modul lain.

Fitur yang sudah ada dan harus dipertahankan:

- `Keuangan Desa -> Inventaris & Kekayaan Desa`;
- `Keuangan Desa -> Tanah Kas Desa`;
- Pajak & Retribusi warga yang saat ini berada pada Administrasi Desa;
- seluruh data, permission, dan audit trail yang telah dihasilkan fitur tersebut.

Pajak & Retribusi warga tidak boleh langsung dianggap sebagai pembukuan
pendapatan APBDes. Integrasi hanya dilakukan melalui pemetaan jenis pungutan ke
kode rekening dan proses posting penerimaan yang dapat diaudit.

### Hasil audit reuse dan anti-redundansi

Audit terhadap model, migration, action, dan relasi aplikasi saat ini menetapkan
sumber kebenaran berikut. Implementasi keuangan tidak boleh membuat tabel atau
fitur paralel untuk kemampuan yang sudah tersedia.

| Kebutuhan keuangan | Sumber yang digunakan | Keputusan relasi |
| --- | --- | --- |
| Desa dan wilayah | `villages`, `districts`, `regencies`, `hamlets` | Gunakan FK yang ada; tidak membuat master wilayah keuangan |
| Pejabat dan penanggung jawab | `village_official_assignments` dan `positions` | Simpan `official_assignment_id`, bukan nama/jabatan bebas |
| Pemberian role dari jabatan | `official_access_grants` | Perluas mapping Kaur Keuangan/Pelaksana dan fungsi Bendahara sesuai keputusan Fase 0; tidak membuat pivot akses baru |
| Delegasi pejabat | `official_delegations` | Workflow keuangan menyimpan `official_delegation_id` bila aksi berasal dari delegasi |
| Audit teknis | `user_activity_logs` melalui `RecordUserActivity` | Tetap satu audit trail append-only; histori workflow bisnis disimpan terpisah |
| File dan versi dokumen | `digital_archives`, `digital_archive_versions`, `digital_archive_links` | SPJ dan bukti hanya menyimpan link/checklist; path, checksum, versi, OCR, dan retensi tidak diduplikasi |
| Ekspor laporan | `report_exports` | Tambahkan jenis generator laporan keuangan; tidak membuat tabel export baru |
| Notifikasi | tabel Laravel `notifications` | Tambahkan notification class dan idempotency; tidak membuat tabel notifikasi keuangan |
| Agenda Musrenbang | `village_agendas` | Acara memakai agenda yang ada; keputusan/usulan perencanaan tetap entitas keuangan dan merujuk agenda |
| Pajak & Retribusi warga | `village_revenue_types`, `village_revenue_bills`, `village_revenue_payments` | Pertahankan sebagai subdomain penagihan; posting ke APBDes melalui mapping dan receipt unik |
| Buku Tanah/Tanah Kas | `village_land_parcels` dan `village_cash_lands` | Tanah Kas tetap extension satu-ke-satu dari bidang tanah; transaksi belanja hanya membuat link perolehan |
| Inventaris | `village_inventories` | Register saat ini bersifat agregat; jangan menghubungkan satu pembayaran langsung ke satu row tanpa movement/perolehan |
| Nomor dokumen | `letter_number_sequences` saat ini sudah dipakai juga untuk tagihan/pembayaran | Generalisasi menjadi satu layanan dan satu tabel sequence lintas modul; jangan menambah `finance_number_sequences` paralel |
| Referensi sederhana | `system_references` | Hanya untuk key/value sederhana; rekening, tarif, standar harga, dan sumber dana tetap tabel terstruktur berversi |

`village_documents` tidak menjadi penyimpanan file kedua. Bila dokumen keuangan
perlu tampil sebagai Dokumen Desa, record tersebut hanya menjadi katalog yang
menunjuk satu `digital_archive_id`.

### Temuan relasi existing yang harus diremediasi sebelum reuse

Audit ini tidak menyatakan seluruh relasi existing sudah sempurna. Berikut utang
data yang menjadi prerequisite sebelum Modul Keuangan bergantung padanya:

| ID | Temuan | Risiko | Remediasi/gate |
| --- | --- | --- | --- |
| FIN-REL-001 | Nomor tagihan `TAG/{tahun}/{urut}` dan bukti `BYR/{tahun}/{urut}` memakai counter per desa, tetapi kolom nomor unik secara global dan formatnya tidak memuat identitas desa | Desa kedua dapat collision pada nomor urut yang sama | Ubah format agar globally unique atau ubah constraint menjadi scope desa; payment perlu village relation yang terjaga. Backfill dan test dua desa wajib lulus |
| FIN-REL-002 | `letter_number_sequences` sudah dipakai surat, arsip, tagihan, dan pembayaran walau namanya khusus surat | Semantik rancu dan implementasi nomor tersebar | Generalisasi satu service/tabel sequence bernamespace tanpa membuat tabel paralel |
| FIN-REL-003 | `digital_archives` masih memiliki primary `source_type/source_id`, sementara `digital_archive_links` menyimpan relasi source yang sama dan relasi tambahan | Dua mekanisme source dapat drift atau pencarian idempotent membaca mekanisme berbeda | Tetapkan `digital_archive_links` sebagai relasi canonical, backfill/parity test, jadikan morph lama compatibility read-only, lalu hapus setelah semua consumer pindah |
| FIN-REL-004 | `village_cash_lands` dan `village_land_parcels` sama-sama menyimpan desa, luas, hak, serta penggunaan tanah | Update di luar `ManageVillageCashLand` dapat membuat dua buku berbeda | Tetapkan parcel/allocations sebagai canonical untuk luas-hak-penggunaan; cash land hanya extension register. Tambah parity test, backfill, dan hentikan penulisan field duplikat secara bertahap |
| FIN-REL-005 | FK cash land ke parcel nullable, `nullOnDelete`, dan tidak memastikan kedua record berasal dari desa yang sama | Cash land dapat orphan atau tersambung ke parcel desa lain melalui mutation di luar action | Setelah backfill bersih, jadikan relasi wajib dan gunakan constraint/trigger/service guard setara composite FK; hard delete parcel yang menjadi Tanah Kas harus ditolak |
| FIN-REL-006 | Nomor dokumen Tanah Kas hanya unique melalui validasi Livewire, bukan unique constraint database | Import, job, atau request paralel dapat membuat nomor ganda | Tambahkan unique constraint `(village_id, document_type, document_number)` setelah audit duplikat |
| FIN-REL-007 | `village_inventories` adalah register agregat tetapi `item_type` berupa teks dan tidak unik per desa/periode | Jenis inventaris yang sama dapat tercatat sebagai beberapa row dan total menjadi ambigu | Putuskan grain resmi; gunakan referensi jenis barang dan unique key yang sesuai, atau ubah menjadi movement ledger lalu hasilkan register agregat |
| FIN-REL-008 | Link Inventaris/Tanah Kas pada Buku Administrasi Umum juga muncul sebagai pintasan | Dapat tampak seperti menu ganda | Pertahankan hanya sebagai shortcut berlabel `Lokasi: Keuangan Desa`; sumber data dan CRUD tetap satu, seperti implementasi saat ini |
| FIN-REL-009 | Position `kaur_keuangan` sudah ada tetapi belum dipetakan oleh `ManageOfficialAccess`, User Management, autentikasi, atau role seeder | Membuat role baru saja tidak akan menghasilkan akses yang konsisten | Perluas pipeline grant/revoke dan scope yang ada; jangan membuat mekanisme assignment keuangan kedua |
| FIN-REL-010 | Saldo tagihan/pembayaran existing dihitung dengan konversi `float` walau kolom database decimal | Nilai dapat mengalami rounding drift saat dijadikan sumber posting keuangan | Gunakan kalkulasi decimal/minor-unit yang konsisten sebelum mengaktifkan bridge ke APBDes dan tambah boundary/rounding test |

FIN-REL-001, FIN-REL-003, FIN-REL-005, FIN-REL-006, FIN-REL-007, dan
FIN-REL-010 harus mempunyai data audit serta migration plan sebelum tabel
bersangkutan menerima relasi dari transaksi keuangan. Remediasi dilakukan dengan
migration terpisah, backfill idempotent, laporan anomali, dan rollback yang tidak
menghapus data.

## 3. Prinsip Desain dan Invarian Keuangan

1. Semua entitas milik desa memiliki `village_id` dan `uid`. Entitas transaksi
   atau tahunan memiliki `fiscal_year_id`; RPJM dan referensi lintas tahun memakai
   rentang berlaku, bukan dipaksa masuk ke satu tahun anggaran.
2. Scope desa/wilayah diperiksa pada query dan mutation di server. ID dari form
   tidak pernah dipercaya tanpa verifikasi scope dan relasi induknya.
3. Nilai uang menggunakan `decimal`, bukan `float`, dengan skala yang konsisten.
4. Setiap transaksi mempunyai nomor bukti unik dalam lingkup yang disepakati pada
   Fase 0. Nomor dibuat secara atomik dan aman terhadap request bersamaan.
5. APBDes yang telah ditetapkan tidak dapat diedit. Koreksi dilakukan melalui
   versi/perubahan anggaran, bukan menimpa nilai yang telah disahkan.
6. Realisasi tidak boleh melebihi pagu tersedia kecuali terdapat aturan dan
   otorisasi eksplisit yang disepakati pemilik proses.
7. Posting, pembatalan, reversal, dan koreksi tidak menghapus histori. Transaksi
   yang telah diposting dibalik dengan transaksi koreksi yang saling merujuk.
8. Saldo kas, realisasi, dan laporan dihitung dari transaksi terposting. Pengguna
   tidak menginput angka laporan secara bebas.
9. Total header dan rincian wajib seimbang. Perubahan status memakai transaksi
   database dan row lock saat memengaruhi pagu, saldo, atau nomor urut.
10. Dokumen keuangan disimpan privat, memiliki metadata, checksum, versi, dan
    pemeriksaan hak akses saat diunduh.
11. Audit trail merekam aktor, role aktif, scope, tindakan, alasan, data sebelum
    dan sesudah, serta correlation ID tanpa menyimpan rahasia secara terbuka.
12. Laporan menampilkan status data, periode, tahun anggaran, waktu pembuatan,
    desa, dan filter yang digunakan.
13. Integrasi aset, arsip, bank, SIPD, SPBE, atau TTE memakai adapter dan tidak
    boleh diklaim aktif sebelum konfigurasi serta UAT nyata tersedia.
14. Field `village_id` dan `fiscal_year_id` yang disimpan bersama wajib dijaga
    dengan composite foreign key atau constraint setara agar tahun anggaran dari
    desa lain tidak dapat direferensikan.
15. Data fiskal memakai `restrictOnDelete` atau pengarsipan. Penghapusan desa,
    pengguna, rekening, kegiatan, atau dokumen induk tidak boleh melakukan
    cascade terhadap transaksi yang telah diposting.

## 4. Gate Keputusan Bisnis Fase 0

Keputusan berikut wajib ditandatangani oleh owner keuangan desa sebelum schema
transaksi dibekukan:

| Keputusan | Hasil yang harus tersedia |
| --- | --- |
| Kode rekening | Sumber resmi, versi/tahun berlaku, hierarki, panjang kode, dan aturan deaktivasi |
| Tahun anggaran | Kalender, periode buka/tutup, saldo awal, dan aturan lintas tahun |
| Dokumen perencanaan | Struktur RPJM/RKP, hubungan program-kegiatan, indikator, dan format cetak resmi |
| APBDes | Struktur pendapatan, belanja, pembiayaan, evaluasi, penetapan, dan perubahan |
| Pagu | Titik reservasi pagu, toleransi pembulatan, larangan overspend, dan mekanisme pelepasan reservasi |
| Pembayaran | Jenis permintaan, dokumen wajib, urutan verifikasi, approval, pencairan, penolakan, dan pembatalan |
| Pajak | Jenis PPh/PPN/pajak daerah, sumber tarif, pembulatan, pemotongan, penyetoran, dan bukti setor |
| SPJ | Checklist per jenis kegiatan/transaksi, batas waktu, revisi, serta siapa yang menetapkan lengkap |
| Kas dan bank | Daftar rekening, saldo awal, rekonsiliasi bank, tutup buku, dan koreksi transaksi |
| Laporan | Template resmi, kolom, basis angka, penandatangan, periode, pembulatan, serta format PDF/XLSX |
| Pemisahan tugas | Role definitif, pejabat pengganti/delegasi, larangan self-approval, dan nilai yang memerlukan approval tambahan |
| Retensi dan keamanan | Klasifikasi dokumen, masa simpan, masking, enkripsi, backup, serta restore drill |
| Integrasi | Sistem tujuan, dasar kewenangan, format/API, sandbox, kredensial, dan mekanisme rekonsiliasi |

Artefak Fase 0:

- kamus data dan glosarium istilah keuangan;
- diagram proses yang disetujui untuk setiap workflow;
- matriks role-permission final;
- katalog kode rekening dan standar harga contoh;
- template laporan yang telah disahkan owner;
- contoh satu tahun anggaran lengkap sebagai golden dataset;
- keputusan eksplisit atas bagian BRD yang masih terlalu umum atau kontradiktif.

Tidak ada menu transaksi yang boleh dinyatakan selesai sebelum golden dataset
dapat diproses dan direkonsiliasi secara manual oleh owner bisnis.

## 5. Struktur Menu Target

```text
Keuangan Desa
├── Dashboard Keuangan
├── Perencanaan
│   ├── RPJM Desa
│   ├── RKP Desa
│   ├── Musrenbang & Usulan Program
│   └── Target & Indikator Kinerja
├── Penganggaran
│   ├── APBDes
│   ├── APBDes Perubahan
│   ├── RAB Kegiatan
│   ├── DPA Desa
│   ├── Kode Rekening
│   └── Standar Harga
├── Pendapatan Desa
├── Belanja Desa
├── Penatausahaan
│   ├── Buku Kas Umum
│   ├── Buku Bank
│   ├── Buku Pajak
│   ├── Buku Panjar
│   └── Register Penerimaan/Pengeluaran
├── Pembayaran
├── Pajak Transaksi
├── SPJ
├── Monitoring & Audit
├── Pelaporan
├── Inventaris & Kekayaan Desa
└── Tanah Kas Desa
```

`Pajak Transaksi` mengelola potongan dan setoran PPh/PPN/pajak daerah dari
belanja. Fitur ini berbeda dari `Administrasi Desa -> Pajak & Retribusi`, yang
mengelola tagihan kepada warga.

## 6. Role, Scope, dan Pemisahan Tugas

### Role target

- `super_admin`;
- `admin_kabupaten`;
- `admin_kecamatan`;
- `kepala_desa`;
- `sekretaris_desa`;
- `kaur_keuangan`;
- `pelaksana_kegiatan` sebagai capability role untuk Kaur/Kasi yang ditugaskan;
- `operator_desa`;
- `auditor_keuangan` sebagai role read-only berbasis scope dan institusi.

Kaur Keuangan yang sudah ada sebagai `Position` tidak otomatis memberi akses
aplikasi. Istilah Bendahara Desa pada BRD tidak otomatis dibuat menjadi role atau
position kedua: Fase 0 harus memutuskan apakah fungsi tersebut dijalankan Kaur
Keuangan atau pejabat berbeda. Jika orangnya sama, gunakan permission tugas pada
`kaur_keuangan`; jika berbeda, baru tambahkan position/role dari keputusan resmi.
Auditor Internal, Inspektorat, dan BPKP memakai role dasar `auditor_keuangan`
dengan `institution_id`, scope, dan permission profile yang sesuai, kecuali Fase 0
membuktikan ada mutation yang benar-benar berbeda. Penugasan pejabat dan role
pengguna dihubungkan melalui `official_access_grants`, memiliki periode berlaku,
desa, sumber penetapan, dan audit. Satu orang dapat memegang lebih dari satu role
hanya bila keputusan bisnis mengizinkan dan larangan self-approval tetap dipenuhi.

### Matriks kewenangan awal

Legenda: `R` input/proses, `V` verifikasi, `A` persetujuan, `M` monitoring,
`RO` read-only, dan `-` tidak memiliki akses.

| Proses | Super Admin | Kab./Kec. | Kepala Desa | Sekdes | Kaur Keuangan/fungsi Bendahara | Pelaksana | Operator | Auditor berbasis institusi |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Konfigurasi referensi global | R | RO | - | - | - | - | - | RO |
| RPJM/RKP/usulan | - | M | A | V | M | R | R | RO |
| Penyusunan APBDes/RAB | - | M | A | V | R | R sesuai kegiatan | R | RO |
| Perubahan APBDes | - | M | A | V | R | R sesuai kegiatan | R | RO |
| Pengajuan pembayaran | - | M | A akhir | V dokumen | V keuangan/cairkan | R | R draft | RO |
| Penerimaan dan kas | - | M | M | M | R | - | R terbatas | RO |
| Pajak transaksi | - | M | M | V | R | R data dasar | R draft | RO |
| SPJ | - | M | A sesuai kebijakan | V | V keuangan | R | R draft | RO |
| Tutup buku | - | M | A | V | R | - | - | RO |
| Audit trail dan laporan | M teknis | M scope | M desa | M desa | M desa | kegiatan sendiri | terbatas | RO scope |

Matriks ini adalah baseline dan harus dikunci pada Fase 0. Super Admin mempunyai
akses dukungan teknis, tetapi tidak menggantikan persetujuan pejabat desa.

### Kelompok permission

Permission harus granular dan mengikuti aksi nyata, antara lain:

- `keuangan_dashboard.view`;
- `rpjm.view|manage|submit|verify|approve|export`;
- `rkp.view|manage|submit|verify|approve|export`;
- `usulan_program.view|manage|prioritize`;
- `kode_rekening.view|manage|import`;
- `standar_harga.view|manage|approve|import`;
- `apbdes.view|manage|submit|verify|approve|enact|revise|export`;
- `rab.view|manage|submit|verify|approve|export`;
- `pendapatan_keuangan.view|record|post|reverse|export`;
- `belanja_keuangan.view|record|post|reverse|export`;
- `permintaan_pembayaran.view|create|verify|approve|pay|cancel`;
- `kas_desa.view|manage|reconcile|close_period|export`;
- `pajak_transaksi.view|manage|verify|settle|export`;
- `panjar.view|create|approve|settle|cancel`;
- `spj.view|create|verify|approve|revise|download`;
- `laporan_keuangan.view|generate|export`;
- `audit_keuangan.view`;
- permission Inventaris dan Tanah Kas yang sudah ada tetap dipertahankan.

Setiap permission anak bergantung pada `keuangan_desa.view` dan permission
`view` resource yang bersangkutan.

## 7. Model Data Target

Nama akhir mengikuti konvensi Laravel aplikasi, tanpa prefix `tb_`.

### Fondasi dan referensi

- `finance_fiscal_years`: tahun, desa, tanggal mulai/akhir, status periode, waktu
  buka/tutup, dan pejabat penutup. Saldo awal tidak disimpan di header ini;
  saldo awal berasal dari jurnal pembukaan yang terposting. Tahun anggaran
  menunjuk tepat satu katalog rekening yang berlaku.
- `finance_account_catalogs`: versi katalog, sumber regulasi, wilayah berlaku,
  tanggal berlaku, dan status. Satu kode tidak boleh berpindah arti dalam katalog
  yang sama.
- `finance_account_codes`: child hierarkis dari katalog, parent, kode, nama,
  tipe pendapatan/belanja/pembiayaan/aset/kewajiban, level, normal balance, dan
  status posting.
- `finance_funding_sources`: referensi sumber dana terstruktur dan berversi;
  tidak disamakan dengan rekening pendapatan.
- `finance_price_standards`: wilayah/desa, tahun, kategori, barang/jasa, satuan,
  harga, sumber keputusan, dan status approval.
- `document_number_sequences`: hasil generalisasi `letter_number_sequences`,
  dengan namespace modul, jenis dokumen, desa, periode, dan counter atomik.
  Migrasi mempertahankan seluruh counter surat dan pembayaran lama. Jika rename
  tabel berisiko, nama tabel lama boleh dipertahankan sementara tetapi hanya ada
  satu service generator dan satu record sequence untuk setiap namespace.
- `finance_settings`: aturan pembulatan, batas approval, format nomor, akun kas,
  dan konfigurasi lokal yang telah disetujui.

### Perencanaan

- `village_medium_term_plans`: dokumen RPJM dan periode jabatan/perencanaan.
- `village_annual_work_plans`: dokumen RKP per tahun anggaran.
- `planning_deliberations`: hasil/keputusan Musrenbang dan referensi opsional ke
  `village_agendas`; tanggal, tempat, serta pengingat tidak disalin dari agenda.
- `planning_proposals`: child hasil Musrenbang/usulan, pengusul berbasis relasi,
  wilayah manfaat, masalah, sasaran, estimasi, dan prioritas.
- `finance_program_codes` dan `finance_activity_codes`: katalog program,
  kegiatan, dan subkegiatan resmi yang berversi.
- `village_plan_activities`: instance kegiatan milik RPJM/RKP yang menunjuk kode
  kegiatan resmi, penugasan pelaksana, lokasi/dusun, jadwal, target, dan status.
- `performance_indicators`: child kegiatan rencana yang menyimpan indikator,
  satuan, baseline, target, dan realisasi.
- tabel pivot/line yang menghubungkan RPJM, RKP, usulan, program, dan kegiatan
  tanpa menduplikasi nama sebagai sumber utama.

### Penganggaran

- `village_budgets`: tepat satu header APBDes per desa dan tahun anggaran.
- `village_budget_versions`: anggaran awal/perubahan, nomor versi, dasar
  perubahan, status, total terhitung, dan waktu penetapan. Actor approval tidak
  disalin ke kolom per tahap; histori berasal dari `finance_workflow_events`.
- `village_budget_lines`: child versi APBDes yang menunjuk rekening, kegiatan
  rencana, dusun/lokasi, jumlah pagu, dan sumber dana. Nama rekening/program hanya
  boleh menjadi snapshot tampilan yang immutable, bukan sumber relasi.
- `activity_budget_plans`: tepat satu header RAB per kegiatan dan versi anggaran.
- `activity_budget_plan_lines`: child RAB yang menunjuk `village_budget_line_id`,
  rincian barang/jasa, standar harga opsional, volume, harga, pajak perkiraan,
  dan subtotal. Total RAB dibatasi oleh line APBDes induknya.
- `village_activity_execution_documents`: DPA atau dokumen pelaksanaan lain yang
  disepakati pada Fase 0.
- `finance_workflow_events`: histori bisnis polymorphic untuk APBDes, RPJM/RKP,
  pembayaran, pajak, SPJ, dan tutup buku; menyimpan status asal/tujuan, keputusan,
  catatan, actor, role aktif, `official_assignment_id`, delegasi bila ada, dan
  waktu. Tabel ini tidak menggantikan audit keamanan `user_activity_logs`.

### Pelaksanaan dan penatausahaan

- `village_revenue_account_mappings`: pemetaan per desa/tahun dari
  `village_revenue_type_id` ke line/rekening pendapatan APBDes, dengan masa
  berlaku dan status. Mapping selalu eksplisit, tidak berdasarkan kemiripan nama.
- `village_finance_receipts`: penerimaan APBDes, rekening, sumber dana, bukti,
  tanggal, kas/bank tujuan, status posting, dan reversal. Kolom nullable
  `village_revenue_payment_id` diberi unique constraint agar satu pembayaran
  Pajak & Retribusi tidak dapat diposting dua kali.
- `village_expenditure_requests`: permintaan pembayaran per kegiatan/RAB,
  penerima, nilai, kebutuhan, status, dan pemohon. Penerima memakai relasi
  penduduk/lembaga bila tersedia; fallback manual wajib menyimpan alasan dan
  provenance. Snapshot nama penerima saat transaksi dipertahankan untuk dokumen
  fiskal tanpa menggantikan relasi sumber.
- `village_expenditure_request_lines`: rincian rekening, nilai bruto, potongan,
  nilai bersih, `village_budget_line_id`, dan referensi RAB line bila berasal dari
  rencana rinci. Referensi manual di luar RAB memerlukan alasan dan izin khusus.
- `village_expenditure_payments`: pencairan tunai/transfer, nomor bukti, rekening
  bank/kas, penerima, waktu bayar, status, dan reversal. Nama ini dibedakan dari
  `village_revenue_payments`, yang merupakan pembayaran tagihan warga.
- `village_cash_accounts`: kas tunai dan rekening bank resmi per desa; setiap akun
  ditautkan ke satu `finance_account_code_id` yang valid untuk katalog tahun
  terkait. Nomor rekening sensitif disimpan terenkripsi/masked sesuai kebijakan.
- `village_bank_reconciliations` dan rincian: saldo buku, saldo bank, selisih,
  item rekonsiliasi, reviewer, dan waktu selesai. Rincian menunjuk journal line
  kas/bank; nilai transaksi tidak disalin sebagai ledger kedua.
- `village_advances`: panjar, penerima, kegiatan, nilai, jatuh tempo, saldo,
  penyelesaian, dan status.
- `village_tax_obligations`: jenis pajak, dasar pengenaan, tarif, nilai potong,
  transaksi sumber, periode, dan status.
- `village_tax_payments`: setoran, NTPN/referensi resmi bila berlaku, bukti setor,
  tanggal, dan status verifikasi.

### SPJ, akuntansi, dan dokumen

- `village_accountability_reports`: SPJ per kegiatan/periode, nilai, status,
  dan pengaju. Histori keputusan memakai `finance_workflow_events`.
- `finance_spj_document_requirements`: master checklist berversi per jenis
  kegiatan/transaksi.
- `village_accountability_document_checks`: child SPJ yang menunjuk requirement
  dan `digital_archive_id`, dengan status pemeriksaan serta catatan. Path,
  checksum, ukuran, MIME, versi, OCR, dan retensi tetap milik Arsip Digital.
- `village_journal_entries`: header jurnal dari posting/reversal dan referensi
  transaksi asal melalui morph atau pasangan tipe/ID yang dibatasi service.
- `village_journal_lines`: rekening debit/kredit dan nilai. Total debit dan
  kredit wajib seimbang sebelum posting.
- `finance_acquisition_links`: penghubung polymorphic dari line pembayaran ke
  aset hasil pengadaan. Untuk Tanah Kas, target menunjuk `village_cash_lands`
  yang sudah one-to-one dengan `village_land_parcels`. Untuk Inventaris agregat,
  target baru dibuat setelah ada movement/perolehan yang dapat menampung banyak
  pembayaran ke satu register dan satu pembayaran ke banyak jenis barang.
- `digital_archive_links` yang sudah ada langsung digunakan untuk APBDes,
  pembayaran, pajak, dan SPJ tanpa membuat attachment/path/checksum kedua.

Tidak dibuat `village_cash_transactions` terpisah karena akan menduplikasi jurnal.
BKU, Buku Bank, dan saldo kas dibentuk dari source transaction yang sudah posting
serta journal line akun kas/bank. Saldo pagu dan realisasi juga tidak disimpan
sebagai angka bebas. Jika performa memerlukan tabel agregat/materialized summary,
tabel tersebut harus dapat dibangun ulang dan direkonsiliasi dari sumber.

### Cardinality dan constraint wajib

```text
Village 1 -- * FinanceFiscalYear 1 -- 1 VillageBudget
FinanceAccountCatalog 1 -- * FinanceAccountCode (self-parent hierarchy)
VillageBudget 1 -- * VillageBudgetVersion 1 -- * VillageBudgetLine
VillageMediumTermPlan 1 -- * VillageAnnualWorkPlan
VillageAnnualWorkPlan 1 -- * VillagePlanActivity
VillagePlanActivity 1 -- * VillageBudgetLine
VillagePlanActivity 1 -- * ActivityBudgetPlan
ActivityBudgetPlan 1 -- * ActivityBudgetPlanLine
VillageBudgetLine 1 -- * ActivityBudgetPlanLine
VillageExpenditureRequest 1 -- * VillageExpenditureRequestLine
VillageExpenditureRequest 1 -- * VillageExpenditurePayment
BusinessTransaction 1 -- * VillageJournalEntry 1 -- * VillageJournalLine
VillageAccountabilityReport 1 -- * VillageAccountabilityDocumentCheck
DigitalArchive 1 -- * DigitalArchiveLink -- 1 FinanceSource
VillageRevenuePayment 0..1 -- 0..1 VillageFinanceReceipt
VillageLandParcel 1 -- 0..1 VillageCashLand
WorkflowSubject 1 -- * FinanceWorkflowEvent
```

Constraint lintas entitas:

- setiap FK kegiatan, RAB, budget line, receipt, request, payment, pajak, SPJ,
  jurnal, kas, dan arsip harus berada pada `village_id` yang sama;
- entitas tahunan harus menunjuk `fiscal_year_id` yang dimiliki desa yang sama;
- line transaksi hanya boleh menunjuk budget line dari versi APBDes efektif;
- RAB line harus berada di bawah budget line dan kegiatan yang sama;
- payment tidak boleh melampaui nilai request terverifikasi dikurangi pembayaran
  non-cancelled sebelumnya;
- receipt/payment/reversal hanya boleh mempunyai satu rangkaian posting aktif;
- journal line tidak boleh menunjuk rekening non-postable atau katalog yang tidak
  berlaku pada tahun transaksi;
- morph link dibatasi oleh allow-list model dan tetap diverifikasi scope-nya;
- FK data fiskal memakai `restrictOnDelete`; nullable FK hanya digunakan untuk
  aktor/referensi yang secara hukum boleh hilang, dengan snapshot audit tetap ada.

## 8. Workflow Target

### Perencanaan

```text
DRAFT -> SUBMITTED -> VERIFIED -> APPROVED
                 \-> REVISION_REQUIRED -> DRAFT
```

- Operator/Pelaksana menyusun draft dan usulan.
- Sekretaris Desa memverifikasi konsistensi dokumen.
- Kepala Desa menyetujui sesuai hasil keputusan resmi.
- Versi yang disetujui tidak ditimpa; perubahan menghasilkan versi baru.

### APBDes dan APBDes Perubahan

```text
DRAFT -> SUBMITTED -> VERIFIED -> APPROVED -> ENACTED -> CLOSED
                 \-> REVISION_REQUIRED -> DRAFT
```

- `ENACTED` mengunci versi dan mengaktifkan pagu untuk transaksi.
- APBDes Perubahan menyalin baseline yang ditetapkan, menyimpan delta dan alasan,
  lalu melalui workflow yang sama.
- Hanya satu versi efektif untuk kombinasi desa dan tahun pada satu waktu.
- Aktivasi versi perubahan tidak mengubah histori transaksi sebelum tanggal
  efektif.

### Permintaan dan pembayaran

```text
DRAFT -> SUBMITTED -> DOCUMENT_VERIFIED -> FINANCE_VERIFIED
      -> APPROVED -> PAID -> ACCOUNTED
```

Cabang lain:

- `REVISION_REQUIRED` kembali ke pemohon dengan alasan wajib;
- `REJECTED` mengakhiri permintaan dan melepaskan reservasi pagu;
- `CANCELLED` hanya melalui aksi berizin dan alasan wajib;
- transaksi `PAID` tidak dihapus, tetapi direversal jika terjadi koreksi.

Saat permintaan diajukan, sistem mereservasi pagu berdasarkan kebijakan Fase 0.
Saat dibayar, reservasi menjadi realisasi. Semua pemeriksaan pagu memakai row lock
agar dua pembayaran bersamaan tidak menyebabkan overspend.

### Pajak

```text
CALCULATED -> VERIFIED -> WITHHELD -> DUE -> PAID -> REPORTED
```

Tarif selalu menyimpan versi/sumber aturan yang dipakai. Perubahan tarif tidak
mengubah transaksi lama. Nilai manual hanya diizinkan dengan permission khusus,
alasan, dan audit.

### SPJ

```text
DRAFT -> SUBMITTED -> VERIFIED -> APPROVED -> COMPLETE
                 \-> REVISION_REQUIRED -> DRAFT
```

Kegiatan tidak dapat dinyatakan selesai jika checklist dokumen wajib, nilai
pertanggungjawaban, panjar, pajak, atau selisih kas belum tuntas.

### Tutup periode

- lakukan validasi transaksi draft, panjar terbuka, pajak belum disetor, selisih
  bank, SPJ belum lengkap, serta jurnal tidak seimbang;
- hasil validasi ditampilkan sebagai blocker atau warning sesuai keputusan Fase 0;
- periode tertutup menolak posting baru;
- pembukaan kembali periode memerlukan permission khusus, alasan, persetujuan,
  dan audit trail.

## 9. Fase Implementasi

### Fase 0 — Elaborasi dan baseline

Pekerjaan:

- selesaikan seluruh gate keputusan pada Bagian 4;
- inventarisasi format laporan dan dokumen resmi yang benar-benar digunakan;
- susun golden dataset satu tahun anggaran;
- petakan BRD menjadi skenario penerimaan dan penolakan yang teruji;
- catat baseline test, migration, build, dependency audit, backup, dan restore;
- tetapkan konvensi nilai uang, zona waktu, nomor dokumen, dan retensi.

Acceptance criteria:

- owner bisnis menyetujui kamus data, workflow, matriks kewenangan, kode rekening,
  aturan pajak, serta template laporan;
- seluruh angka dalam golden dataset mempunyai hasil manual pembanding;
- tidak ada keputusan akuntansi penting yang hanya diasumsikan developer.

### Fase 1 — Fondasi keuangan, role, dan referensi

Pekerjaan:

- buat tahun anggaran, periode, kode rekening hierarkis, standar harga, sumber
  dana, satuan, rekening kas/bank, sequence, dan pengaturan;
- tambahkan role serta permission keuangan granular;
- buat `FinanceScope` yang menggunakan cakupan wilayah yang sama dengan fondasi
  administrasi dan mempunyai helper `allowsVillage`; role auditor harus
  ditentukan dari `scope_type`, tidak bergantung pada daftar role desa hardcoded;
- perluas `ManageOfficialAccess`, pemetaan scope User Management, dan daftar role
  autentikasi agar `kaur_keuangan` serta `pelaksana_kegiatan` memakai
  `village_official_assignments`, `official_access_grants`, dan delegasi yang ada;
- generalisasi service `LetterNumberSequence` menjadi nomor dokumen lintas modul
  dengan namespace, tanpa membuat counter paralel;
- sediakan import referensi tervalidasi dengan preview, error report, checksum,
  dan idempotency;
- bangun audit dan test lintas role/scope sejak migration pertama.

Acceptance criteria:

- kode rekening dan standar harga dapat dicari, difilter, diimpor, dinonaktifkan,
  serta dibatasi tahun/wilayah;
- role monitoring hanya read-only dan tidak dapat mutation lewat pemanggilan
  Livewire/action langsung;
- desa A tidak dapat melihat atau mengubah data desa B;
- sequence tetap unik pada request bersamaan.

### Fase 2 — RPJM, RKP, Musrenbang, dan kinerja

Pekerjaan:

- implementasikan RPJM berversi, RKP tahunan, usulan musrenbang, prioritas,
  program, kegiatan, subkegiatan, lokasi/dusun, target, dan indikator;
- tautkan pelaksanaan Musrenbang ke `village_agendas`; jangan menyalin jadwal,
  lokasi, penanggung jawab, reminder, atau status acara ke tabel perencanaan;
- gunakan referensi aparatur/penanggung jawab yang sudah ada;
- tambahkan workflow submit, verifikasi, revisi, persetujuan, dan cetak;
- sediakan penelusuran dari usulan ke RKP dan dari RKP ke kegiatan anggaran.

Acceptance criteria:

- satu kegiatan anggaran dapat ditelusuri ke rencana dan usulan sumbernya;
- identitas pejabat/penduduk/desa berasal dari relasi, bukan salinan nama sebagai
  sumber utama;
- dokumen yang disetujui tidak dapat diedit tanpa versi baru;
- FR-KD-002 dan FR-KD-003 terpenuhi dan teruji.

### Fase 3 — APBDes, perubahan, RAB, dan DPA

Pekerjaan:

- implementasikan APBDes berversi, line pendapatan/belanja/pembiayaan, sumber
  dana, program/kegiatan, RAB, DPA, dan pagu;
- hitung total dari rincian dan validasi keseimbangan sesuai aturan Fase 0;
- implementasikan workflow verifikasi, approval, penetapan, revisi, dan perubahan;
- buat snapshot/version comparison APBDes awal terhadap perubahan;
- hubungkan setiap line ke kode rekening serta tahun yang valid.

Acceptance criteria:

- satu desa hanya mempunyai satu versi anggaran efektif per tahun;
- APBDes ditetapkan bersifat immutable;
- versi perubahan memperlihatkan nilai sebelum, sesudah, dan selisih;
- RAB tidak melampaui pagu kegiatan dan standar harga menghasilkan warning atau
  blocker sesuai kebijakan;
- FR-KD-004 sampai FR-KD-006 dan FR-KD-009 terpenuhi.

### Fase 4 — Pendapatan, belanja, dan pembayaran

Pekerjaan:

- implementasikan transaksi penerimaan APBDes dan register sumber pendapatan;
- buat `village_revenue_account_mappings` dan posting payment warga ke
  `village_finance_receipts` dengan unique source ID serta idempotency key;
- implementasikan permintaan pembayaran, rincian belanja, reservasi pagu,
  verifikasi dokumen, verifikasi keuangan, persetujuan, pencairan, dan reversal;
- dukung tunai dan transfer dengan bukti privat;
- gunakan action/service terpisah untuk setiap transisi status;
- kirim notifikasi kepada actor berikutnya secara idempotent.

Acceptance criteria:

- nomor transaksi unik dan tidak ganda saat request bersamaan;
- transaksi tidak dapat memakai rekening/tahun/kegiatan yang tidak aktif;
- pagu tidak dapat terlampaui oleh dua request paralel;
- pembuat tidak dapat menyetujui pembayarannya sendiri bila separation of duties
  mensyaratkannya;
- pembayaran terposting menghasilkan jurnal seimbang; BKU/Buku Bank membaca
  source transaction dan journal line, bukan ledger kas kedua;
- FR-KD-007, FR-KD-008, dan FR-KD-010 sampai FR-KD-012 terpenuhi.

### Fase 5 — BKU, bank, pajak, panjar, dan SPJ

Pekerjaan:

- bangun BKU, Buku Bank, Buku Pajak, Buku Panjar, Buku Pembantu Kas, register
  penerimaan, dan register pengeluaran dari transaksi terposting;
- implementasikan panjar dan penyelesaiannya;
- implementasikan perhitungan, potongan, kewajiban, setoran, dan bukti pajak;
- implementasikan rekonsiliasi bank;
- implementasikan SPJ dengan checklist dokumen, upload privat, verifikasi,
  revisi, persetujuan, dan riwayat;
- hubungkan checklist SPJ ke `digital_archives`/`digital_archive_links`; jangan
  membuat penyimpanan path, checksum, versi, atau retensi khusus SPJ.

Acceptance criteria:

- saldo awal + penerimaan - pengeluaran sama dengan saldo akhir setiap buku;
- BKU dan Buku Bank dapat direkonsiliasi sampai transaksi sumber;
- pajak yang dipotong sama dengan kewajiban disetor atau mempunyai selisih yang
  dijelaskan;
- panjar dan SPJ terbuka menjadi blocker penyelesaian kegiatan sesuai kebijakan;
- FR-KD-013 sampai FR-KD-016 terpenuhi.

### Fase 6 — Laporan dan dashboard keuangan

Pekerjaan:

- bangun laporan APBDes, perubahan, pagu, RAB, realisasi pendapatan, belanja,
  pembiayaan, serapan, BKU, bank, pajak, panjar, neraca, arus kas, laporan
  operasional, rekap pajak, dan rekap SPJ;
- sediakan preview, PDF, dan XLSX/CSV sesuai sifat laporan;
- bangun dashboard total anggaran, pendapatan, belanja, pembiayaan, realisasi,
  saldo kas, serapan, statistik sumber/bidang/kegiatan/dusun/program, kegiatan
  terlambat, tagihan, SPJ, serta pagu versus realisasi;
- setiap widget dan angka laporan dapat melakukan drill-down ke data sumber;
- proses laporan besar melalui queue dan file privat dengan masa kedaluwarsa.

Acceptance criteria:

- seluruh laporan menghasilkan angka yang sama dengan golden dataset;
- total dashboard sama dengan laporan untuk filter yang identik;
- monitoring kabupaten/kecamatan hanya mencakup desa dalam wilayah pengguna;
- tidak ada angka hardcoded atau input ulang khusus laporan;
- laporan biasa memenuhi target kurang dari 30 detik pada volume uji yang
  disepakati;
- FR-KD-017 dan FR-KD-018 terpenuhi.

### Fase 7 — Monitoring, notifikasi, tutup buku, dan hardening

Pekerjaan:

- tambahkan notifikasi pagu hampir habis dengan threshold per desa dan
  deduplikasi;
- buat monitoring kegiatan, kas, pajak, kelengkapan SPJ, approval aging, dan
  exception keuangan;
- buat audit trail keuangan read-only dengan filter tahun, desa, actor, role,
  tindakan, objek, status, dan correlation ID;
- implementasikan tutup/buka kembali periode;
- tambahkan performance test, concurrency test, security test, restore drill,
  accessibility review, dan production readiness check;
- verifikasi backup mencakup database dan semua file keuangan privat.

Acceptance criteria:

- notifikasi threshold tidak terkirim berulang untuk kondisi yang sama;
- semua mutation dan transisi status mempunyai audit;
- transaksi periode tertutup ditolak di action layer;
- backup terenkripsi dapat direstore dan laporan hasil restore sama dengan
  baseline;
- FR-KD-019 dan FR-KD-020 serta NFR internal terpenuhi.

### Fase 8 — Integrasi eksternal opsional

Pekerjaan hanya dimulai setelah ada kewenangan, spesifikasi, sandbox, dan
kredensial resmi:

- adapter SIPD/Siskeudes atau sistem pemerintah yang benar-benar ditetapkan;
- interoperabilitas SPBE/Satu Data;
- integrasi bank untuk statement atau transfer;
- TTE/PSrE;
- pertukaran data Inspektorat/BPKP;
- observability, retry, dead-letter handling, idempotency key, dan rekonsiliasi
  setiap integrasi.

Acceptance criteria:

- integrasi dapat dimatikan tanpa menghentikan workflow lokal;
- UI membedakan `belum dikirim`, `terkirim`, `diterima`, `ditolak`, dan
  `direkonsiliasi`;
- tidak ada status sukses simulasi;
- credential tidak disimpan di database atau repository secara terbuka;
- kontrak, keamanan, dan UAT disetujui pihak pemilik sistem eksternal.

## 10. Pemetaan Functional Requirement

| Kode | Requirement | Fase target |
| --- | --- | --- |
| FR-KD-001 | Login berdasarkan hak akses | Fondasi tersedia; diperluas Fase 1 |
| FR-KD-002 | RPJM Desa | Fase 2 |
| FR-KD-003 | RKP Desa | Fase 2 |
| FR-KD-004 | APBDes | Fase 3 |
| FR-KD-005 | APBDes Perubahan | Fase 3 |
| FR-KD-006 | Kode rekening | Fase 1 dan 3 |
| FR-KD-007 | Sumber pendapatan desa | Fase 4 |
| FR-KD-008 | Belanja desa | Fase 4 |
| FR-KD-009 | RAB kegiatan | Fase 3 |
| FR-KD-010 | Pengajuan pembayaran | Fase 4 |
| FR-KD-011 | Verifikasi pembayaran | Fase 4 |
| FR-KD-012 | Persetujuan pembayaran | Fase 4 |
| FR-KD-013 | Buku Kas Umum | Fase 5 |
| FR-KD-014 | Buku Bank | Fase 5 |
| FR-KD-015 | Buku Pajak | Fase 5 |
| FR-KD-016 | SPJ kegiatan | Fase 5 |
| FR-KD-017 | Laporan APBDes | Fase 6 |
| FR-KD-018 | Dashboard keuangan | Fase 6 |
| FR-KD-019 | Notifikasi pagu | Fase 7 |
| FR-KD-020 | Audit trail | Semua fase; finalisasi Fase 7 |

## 11. Strategi UI

- Setiap management table memakai satu card `overflow-hidden` yang memuat judul,
  summary, filter, tabel, empty state, dan footer pagination.
- Result summary menggunakan `x-filter.bar` sebelum search/filter bar.
- Kolom `Aksi` selalu rata kanan; detail dibuka dalam modal read-only.
- Form panjang memakai modal terpisah yang scrollable dengan header dan footer
  tetap.
- Filter selalu mereset halaman ke halaman 1.
- Pilihan relasi besar seperti desa, program, kegiatan, rekening, pejabat,
  penerima, dan arsip memakai `x-searchable-select`.
- Status, jenis transaksi, metode bayar, sumber dana, dan pilihan terbatas memakai
  `x-select`.
- Field turunan seperti nama rekening, nama pejabat, kode kegiatan, dan identitas
  penerima diisi dari relasi dan read-only.
- Nilai uang ditampilkan dengan format Indonesia, tetapi disimpan sebagai nilai
  desimal terstandardisasi.
- Daftar besar wajib memakai query pagination dan tidak memuat seluruh pilihan ke
  browser.
- Tombol aksi menjelaskan transisi, misalnya `Ajukan Verifikasi`, `Kembalikan
  untuk Revisi`, `Setujui`, atau `Catat Pencairan`, bukan hanya `Proses`.

## 12. Strategi Test

### Unit test

- perhitungan RAB, pajak, pagu tersedia, reservasi, realisasi, dan saldo;
- state transition serta larangan transisi tidak valid;
- jurnal seimbang;
- pembulatan dan nilai decimal;
- generator nomor atomik;
- threshold notifikasi dan idempotency;
- periode tutup serta reversal.

### Feature test

- menu dan aksi untuk setiap permission;
- scope desa, kecamatan, kabupaten, dan global;
- larangan mutation bagi role monitoring/read-only;
- larangan self-approval;
- seluruh workflow berhasil dan semua jalur penolakan/revisi;
- file privat hanya dapat diakses sesuai scope dan permission;
- APBDes efektif immutable;
- integrasi Pajak & Retribusi tidak menghasilkan posting ganda;
- pembayaran Pajak & Retribusi tetap berada di subdomain asal dan hanya memiliki
  paling banyak satu finance receipt aktif;
- relasi lintas desa/tahun ditolak meskipun setiap ID secara terpisah valid;
- Kaur Keuangan memperoleh dan kehilangan akses mengikuti assignment/grant aktif;
- dokumen SPJ wajib sebelum kegiatan selesai;
- file SPJ menggunakan versi Arsip Digital yang sama tanpa salinan metadata/file;
- audit before/after dan role aktif tercatat;
- filter mengembalikan halaman ke halaman 1;
- PDF/CSV/XLSX membawa filter dan data yang benar.

### Concurrency dan rekonsiliasi

- dua request tidak memperoleh nomor bukti yang sama;
- dua pembayaran paralel tidak melampaui pagu atau saldo;
- retry job tidak memposting transaksi dua kali;
- pembatalan bersamaan tidak menggandakan reversal;
- tidak ada saldo/ledger kedua yang dapat berubah terpisah dari jurnal;
- dashboard, buku, jurnal, dan laporan menghasilkan total yang identik;
- golden dataset direkonsiliasi sampai nol selisih.

### Non-functional test

- pencarian transaksi pada volume UAT memenuhi target kurang dari 3 detik;
- laporan biasa memenuhi target kurang dari 30 detik;
- ekspor besar menggunakan queue tanpa timeout request;
- authorization diuji dengan pemanggilan method/action langsung, bukan hanya UI;
- dependency audit, static checks, Pint, build, migration fresh, backup/restore,
  dan pemeriksaan storage privat menjadi release gate.

## 13. Strategi Migrasi dan Rollout

1. Jangan mengubah tabel Pajak & Retribusi, Inventaris, atau Tanah Kas menjadi
   tabel APBDes secara langsung.
2. Buat tabel keuangan baru melalui migration kecil per bounded context.
3. Tambahkan mapping eksplisit dari `village_revenue_types` ke kode rekening;
   jangan menebak mapping berdasarkan nama.
4. Generalisasi `letter_number_sequences` melalui migration kompatibel dan
   pertahankan namespace/counter lama; jangan mereset nomor yang sudah terbit.
5. Tampilkan preview sebelum backfill/posting penerimaan historis.
6. Backfill harus idempotent, mempunyai batch ID, source ID unik, hasil
   sukses/gagal, dan dapat diverifikasi tanpa menghapus data asal.
7. Jalankan fase awal dalam mode pilot untuk satu desa dan satu tahun anggaran.
8. Cocokkan golden dataset, buku, saldo, pajak, dan laporan sebelum membuka desa
   berikutnya.
9. Setelah cutover, transaksi lama tetap read-only dan dapat ditelusuri.
10. Rollback aplikasi tidak boleh menghapus transaksi yang sudah diposting.
11. Ambil backup database dan storage privat serta lakukan restore drill sebelum
    setiap perluasan pilot.

## 14. Risiko dan Mitigasi

| Risiko | Mitigasi |
| --- | --- |
| BRD terlalu umum untuk aturan akuntansi | Fase 0, golden dataset, dan persetujuan owner sebelum schema transaksi |
| Salah tafsir kode rekening/format laporan | Referensi berversi dan template resmi sebagai acceptance test |
| Pagu terlampaui akibat concurrency | Row lock, reservasi pagu, transaksi database, dan concurrency test |
| Satu pengguna menyusun sekaligus menyetujui | Permission granular, penugasan pejabat, larangan self-approval, audit |
| Angka dashboard berbeda dengan laporan | Satu sumber transaksi/jurnal dan automated reconciliation test |
| Data Pajak & Retribusi terposting ganda | Mapping dan posting idempotent dengan referensi unik |
| Koreksi menghilangkan histori | Immutable posting, reversal, dan versi dokumen |
| File SPJ bocor | Private storage, authorization controller, checksum, dan audit download |
| Integrasi eksternal tidak tersedia | Adapter opsional; workflow lokal tetap lengkap |
| Performa menurun pada data multi-tahun | Index komposit, query pagination, agregat rebuildable, queue export, load test |
| Perubahan worktree lain tertimpa | Commit per fase/bounded context dan review diff sebelum merge |

## 15. Milestone dan Release Gate

### Milestone A — Fondasi siap

Fase 0–1 selesai. Role, scope, tahun anggaran, rekening, standar harga, sequence,
dan referensi dapat digunakan tanpa membuka transaksi produksi.

### Milestone B — Anggaran siap ditetapkan

Fase 2–3 selesai. RPJM, RKP, APBDes, perubahan, RAB, serta DPA dapat disusun,
diverifikasi, disetujui, dicetak, dan dikunci.

### Milestone C — Transaksi operasional siap pilot

Fase 4–5 selesai. Penerimaan, belanja, pembayaran, kas, bank, pajak, panjar, dan
SPJ berjalan untuk satu desa pilot serta direkonsiliasi ke golden dataset.

### Milestone D — Modul lokal siap produksi

Fase 6–7 selesai. Dashboard, seluruh laporan, notifikasi, audit, tutup buku,
backup/restore, performa, keamanan, dan UAT lintas role lulus.

### Milestone E — Integrasi eksternal

Fase 8 bersifat terpisah. Kegagalannya tidak membatalkan kesiapan Modul Keuangan
lokal dan UI tidak mengklaim koneksi yang belum aktif.

## 16. Definition of Done Setiap Fitur

Sebuah fitur hanya berstatus selesai apabila:

- requirement dan acceptance criteria disetujui owner bisnis;
- migration mempunyai strategi data dan rollback yang aman;
- model, action/service, policy/permission, scope, dan audit terimplementasi;
- UI mengikuti pola Data Penduduk dan seluruh teks jelas dalam Bahasa Indonesia;
- validasi relasi dan invariant diterapkan di server;
- happy path, unauthorized, out-of-scope, invalid transition, concurrency, dan
  audit mempunyai test;
- laporan/angka telah direkonsiliasi dengan golden dataset bila relevan;
- file tersimpan privat dan akses unduh diuji bila fitur memakai dokumen;
- focused test, seluruh test terkait, Laravel Pint, dan build lulus;
- dokumentasi operator, administrator, dan runbook diperbarui;
- tidak ada statistik, status integrasi, atau keberhasilan transaksi palsu.

## 17. Pekerjaan Pertama yang Direkomendasikan

Urutan issue pertama setelah plan disetujui:

1. `FIN-0001` — workshop dan keputusan Fase 0;
2. `FIN-0002` — golden dataset dan template laporan resmi;
3. `FIN-0003` — role, permission, scope, dan matriks separation of duties;
4. `FIN-0004` — tahun anggaran dan kontrol periode;
5. `FIN-0005` — kode rekening hierarkis berversi;
6. `FIN-0006` — standar harga dan satuan;
7. `FIN-0007` — rekening kas/bank serta nomor dokumen atomik;
8. `FIN-0008` — test matrix lintas role dan scope sebagai fondasi fase berikut;
9. `FIN-0101` — RPJM/RKP dan program-kegiatan;
10. `FIN-0201` — APBDes serta RAB setelah seluruh fondasi lulus.

Estimasi waktu dan pembagian sprint ditetapkan setelah Fase 0 karena keduanya
sangat bergantung pada jumlah template laporan, kedalaman kode rekening, variasi
workflow daerah, aturan pajak, volume data, dan jumlah anggota tim. Urutan fase
tidak boleh dipercepat dengan melewati rekonsiliasi dan release gate.
