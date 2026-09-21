# Rencana Implementasi Modul Pajak Desa Internal

Dokumen sumber: `17. MODUL PAJAK DESA.docx`

Keputusan ruang lingkup: **tanpa integrasi eksternal Bapenda, DJP, bank, payment
gateway, atau sistem pemerintah lain**. Seluruh data merupakan catatan internal
Smart Village dan tidak boleh ditampilkan sebagai penetapan atau bukti resmi
instansi perpajakan di luar desa.

## 1. Ringkasan Keputusan

Modul `Pajak & Retribusi` yang sudah ada tidak dihapus. Modul tersebut menjadi
fondasi subdomain **Kewajiban dan Pembayaran Internal**, lalu diperluas dengan:

1. profil wajib pajak internal;
2. master objek pajak;
3. klasifikasi objek dan dasar hukum pungutan;
4. pendataan serta verifikasi lapangan;
5. foto, dokumen, koordinat, dan peta objek;
6. riwayat kepemilikan dan perubahan objek;
7. pengingat jatuh tempo internal;
8. dashboard potensi dan kepatuhan internal;
9. laporan pendataan, pembayaran, tunggakan, dan GIS;
10. relasi aman ke Penduduk, KK, DDK, Tanah, Aset, UMKM, BUMDes, GIS, dan
    Keuangan Desa.

Tidak dibuat:

- API atau antrean sinkronisasi Bapenda;
- tabel mapping identitas eksternal Bapenda;
- role Admin Bapenda;
- webhook pembayaran;
- rekonsiliasi atau conflict resolution terhadap sistem eksternal;
- klaim bahwa tagihan atau pembayaran merupakan administrasi pajak daerah
  resmi;
- penetapan kewajiban otomatis hanya berdasarkan DDK, UMKM, aset, atau lokasi.

## 2. Posisi Modul dan Batas Kewenangan

Nama menu tetap `Pajak & Retribusi`, dengan penjelasan tetap pada setiap halaman:

> Data internal desa untuk pendataan, pemantauan, dan pelayanan informasi.
> Dokumen ini bukan penetapan atau bukti pembayaran pajak daerah resmi.

Jenis pungutan dibedakan secara eksplisit:

- `VILLAGE_LEVY` — pungutan/retribusi yang dikelola desa dan mempunyai dasar
  hukum desa;
- `REGIONAL_TAX_REFERENCE` — catatan monitoring internal untuk pajak daerah,
  misalnya PBB-P2;
- `OTHER_INTERNAL` — informasi internal lain yang tidak boleh diperlakukan
  sebagai penerimaan desa sebelum diklasifikasikan.

Aturan batas:

- hanya `VILLAGE_LEVY` yang dapat dipertimbangkan untuk posting ke Keuangan
  Desa;
- `REGIONAL_TAX_REFERENCE` tidak boleh otomatis membuat transaksi pendapatan
  desa;
- jenis pungutan wajib memiliki nomor, tanggal, dan dokumen dasar hukum sebelum
  dapat diaktifkan untuk membuat kewajiban;
- semua nilai potensi diberi label `estimasi internal`, bukan ketetapan resmi;
- bukti bayar internal diberi watermark/keterangan yang membedakannya dari
  bukti resmi instansi lain.

## 3. Kondisi Awal yang Dipertahankan

Komponen yang sudah tersedia dan digunakan kembali:

- `village_revenue_types`;
- `village_revenue_bills`;
- `village_revenue_payments`;
- `VillageRevenues` dan `VillageRevenueTypes`;
- `ManageVillageRevenue`;
- nomor tagihan dan kuitansi transaksional;
- relasi tagihan ke `residents` atau `family_cards`;
- pembayaran sebagian dan pelunasan;
- pembatalan tagihan tanpa pembayaran;
- scope wilayah melalui `AdministrationScope`;
- permission `pajak_retribusi.*`;
- audit melalui `RecordUserActivity`;
- ekspor CSV dan ringkasan tagihan;
- komponen peta Leaflet dan data wilayah yang sudah ada.

Data lama tidak dihapus atau dihitung ulang. Migrasi dilakukan secara additive
dan dapat di-rollback tanpa menghapus tagihan/pembayaran lama.

### 3.1 Keputusan anti-duplikasi

| Data | Sumber kebenaran | Modul Pajak hanya menyimpan |
|---|---|---|
| Identitas warga/keluarga | Penduduk dan Kartu Keluarga | ID relasi dan atribut khusus perpajakan |
| Profil usaha | UMKM | ID tautan dan peran usaha pada objek pajak |
| Unit usaha BUMDes | BUMDes | ID tautan dan peran unit pada objek pajak |
| Bidang serta hak tanah | Buku Tanah di Desa | ID tautan; tidak menyalin hak/kepemilikan tanah |
| Aset milik desa | Register Aset Desa | ID tautan; tidak menyalin register aset |
| Batas wilayah | GIS Wilayah | Overlay/read-only untuk validasi lokasi |
| Titik rumah KK | GIS Penduduk | Tidak digunakan sebagai titik objek pajak |
| Peraturan/dasar hukum desa | Buku Peraturan di Desa | ID peraturan pada setting jenis per desa |
| Berkas dasar hukum | Arsip Digital | ID arsip setelah lolos `ArchiveAccess` |
| Berita/pengumuman pajak | Pengumuman Desa | ID tautan; tidak membuat engine publikasi kedua |
| Bukti pembayaran | Pembayaran Pajak/Retribusi | Berkas berversi khusus pembayaran, bukan attachment objek |
| Penerimaan kas | Keuangan Desa | ID transaksi keuangan setelah dibuat melalui workflow Keuangan |
| Notifikasi terkirim | Laravel notifications | Jadwal/deduplication domain Pajak saja |
| Audit global | `user_activity_logs` | Aktivitas akses/mutasi lintas modul |
| Histori workflow objek | Event Pajak | Transisi status domain, tanpa menduplikasi payload audit global |

`village_taxpayers` bukan master identitas baru. Tabel ini adalah profil/peran
perpajakan yang selalu menunjuk sumber canonical. Nama, NIK, KK, nama usaha,
dan nama unit BUMDes tidak menjadi sumber utama di tabel tersebut.

### 3.2 Hasil audit implementasi lama dan release blocker

Audit ulang terhadap `VillageRevenues`, `ManageVillageRevenue`, controller
bukti bayar, skema, dan tes yang berjalan menemukan hal berikut:

- NIK/nomor KK saat ini tampil utuh pada tabel, modal detail, dan ekspor CSV;
- upload bukti dilakukan sebelum transaksi pembayaran selesai sehingga file
  dapat tertinggal ketika validasi atau transaksi gagal;
- bukti lama belum memiliki checksum, MIME, ukuran, histori versi, audit
  download, dan header respons privat yang lengkap;
- action pembayaran masih bergantung pada validasi Livewire sehingga caller
  lain dapat melewati aturan metode, tanggal, nominal, dan file;
- sebagian identifier/state publik Livewire belum dikunci;
- permission download masih mengikuti akses umum, belum capability khusus;
- jenis PBB lama masih berisiko terbaca sebagai tagihan/penerimaan resmi bila
  belum diberi klasifikasi kewenangan dan label internal.

Karena itu, relasi yang dirancang pada dokumen ini dinilai aman **setelah**
Fase 0 dan constraint lintas modul diterapkan. Modul lama belum boleh dianggap
memenuhi target keamanan akhir hanya karena regression test saat ini lulus.

## 4. Aktor dan Permission

### 4.1 Role

Gunakan role yang sudah ada sejauh memungkinkan:

- `super_admin` — konfigurasi dan audit seluruh wilayah;
- `admin_kabupaten` — monitoring agregat/read-only;
- `admin_kecamatan` — monitoring agregat/read-only;
- `kepala_desa` — monitoring, verifikasi akhir objek, persetujuan posting
  penerimaan desa;
- `sekretaris_desa` — monitoring dan verifikasi administratif;
- `kaur_keuangan` — pembayaran dan posting penerimaan desa yang sah;
- `operator_desa` — pendataan wajib pajak, objek, survei, tagihan, dan
  pembayaran sesuai permission;
- `petugas_pendataan_pajak` — role baru untuk survei/pendataan pada desa yang
  ditugaskan;
- `auditor_pajak` — role baru read-only sesuai scope;
- `masyarakat` — hanya data kewajiban milik akun sendiri yang sudah
  dipublikasikan.

Tidak ada role Bapenda.

### 4.2 Permission

Pertahankan permission lama untuk kompatibilitas:

- `pajak_retribusi.view`;
- `pajak_retribusi.manage`;
- `pajak_retribusi.payment`;
- `pajak_retribusi.export`.

Permission lama hanya menjadi compatibility bridge untuk layar lama selama
migrasi. `pajak_retribusi.manage` tidak otomatis memberi seluruh permission
granular. Setelah semua layar baru aktif, pemakaiannya dihentikan bertahap.

Tambahkan permission granular:

- `pajak_retribusi.view_identity`;
- `pajak_retribusi.view_map_detail`;
- `pajak_retribusi.manage_taxpayer`;
- `pajak_retribusi.manage_object`;
- `pajak_retribusi.survey`;
- `pajak_retribusi.verify`;
- `pajak_retribusi.manage_obligation`;
- `pajak_retribusi.void_payment`;
- `pajak_retribusi.download`;
- `pajak_retribusi.notify`;
- `pajak_retribusi.create_finance_receipt`;
- `pajak_retribusi.audit`;
- `pajak_retribusi.configure`.

Semua permission mutasi bergantung pada `pajak_retribusi.view`. Permission
identitas, peta detail, download, void, posting keuangan, dan audit tidak boleh
diimplikasikan hanya dari `view`.

## 5. Scope dan Privasi

### 5.1 Scope server-side

- super admin sesuai kewenangan global;
- kabupaten hanya desa dalam kabupatennya;
- kecamatan hanya desa dalam kecamatannya;
- akun desa hanya desa pada `scope_id`;
- petugas pendataan hanya desa/area pada penugasan aktif;
- masyarakat hanya profil yang sumber canonical-nya cocok dengan
  `User.resident_id` atau keluarga aktif penduduk tersebut;
- UID, download, detail, ekspor, statistik, dan peta memakai scope yang sama;
- semua public Livewire identifier seperti `section`, `villageId`, `detailUid`,
  `editingUid`, dan tipe form dikunci atau divalidasi ulang.

### 5.2 Identitas sensitif

- NIK dan nomor KK tetap berasal dari model canonical;
- NPWP, telepon alternatif, email alternatif, dan kontak pihak eksternal
  dienkripsi;
- daftar dan ekspor memakai masking kecuali memiliki `view_identity`;
- pencarian berdasarkan NIK/nomor KK dan tampilan identifier pada pilihan warga
  juga memerlukan `view_identity`; tanpa izin itu pencarian hanya berdasarkan
  nama dan hasil menampilkan identifier termasking;
- nama/NIK/KK snapshot hanya disimpan saat benar-benar diperlukan untuk
  integritas dokumen historis dan ditandai sebagai snapshot;
- DDK tidak boleh ditampilkan kepada role Pajak hanya karena mempunyai akses
  objek pajak;
- peta kabupaten/kecamatan menggunakan agregasi atau clustering tanpa identitas
  individual.

## 6. Struktur Menu

```text
Pajak & Retribusi
├── Dashboard
├── Wajib Pajak
├── Objek Pajak
├── Pendataan Lapangan
├── Verifikasi
├── Kewajiban & Pembayaran
├── Tunggakan & Pengingat
├── Peta Pajak
├── Edukasi Pajak
├── Laporan
├── Audit Trail
└── Pengaturan
    ├── Jenis Pungutan
    ├── Klasifikasi Objek
    └── Dasar Hukum
```

Menu yang tidak diizinkan tidak dirender dan tetap ditolak oleh server jika
dipanggil langsung.

## 7. Model Data

### 7.1 Perluasan `village_revenue_types`

Master jenis hanya menyimpan sifat katalog yang berlaku lintas desa. Tambahkan:

- `authority_type`: `VILLAGE_LEVY`, `REGIONAL_TAX_REFERENCE`,
  `OTHER_INTERNAL`;
- `requires_object`, `requires_survey`, `requires_photo`;
- `default_billing_cycle` tetap memanfaatkan `billing_cycle` lama;
- `default_due_days`.

Jangan menaruh dasar hukum atau izin pemungutan pada master global karena jenis
bawaan mempunyai `village_id = null`. Buat
`village_revenue_type_settings` sebagai konfigurasi per desa:

- `village_id`, `revenue_type_id` dengan unique gabungan;
- `legal_basis_source`: `REGULATION`, `ARCHIVE`, atau `MANUAL_REFERENCE`;
- `village_regulation_id` dan `legal_basis_reference` yang nullable sesuai
  sumber; arsip ditautkan memakai `digital_archive_links` yang sudah ada dengan
  role `LEGAL_BASIS`, bukan FK/tautan arsip kedua;
- `manual_reference_reason` wajib untuk fallback manual;
- `is_enabled`, `is_payable_in_village`;
- `review_status`: `NEEDS_REVIEW`, `APPROVED`, `REJECTED`;
- `reviewed_by`, `reviewed_at`, `review_notes`;
- `activated_by`, `activated_at`;
- `deactivated_by`, `deactivated_at`, `deactivation_reason`.

Setting hanya boleh menunjuk master global atau master milik desa yang sama.
`is_active` lama pada master tetap berarti katalog tersedia, bukan bukti bahwa
jenis tersebut sah dipakai oleh semua desa. Tagihan baru selalu membutuhkan
setting desa yang enabled dan approved.

Jenis sistem PBB-P2 dimigrasikan sebagai `REGIONAL_TAX_REFERENCE` dan
setiap setting desa dipaksa `is_payable_in_village = false`. Jenis retribusi
lama tidak otomatis dianggap sah; setting-nya diberi `NEEDS_REVIEW` sampai
dasar hukum dilengkapi.

Dasar hukum tidak boleh mempunyai tiga sumber yang saling menyalin. Nilai
`legal_basis_source` menentukan tepat satu field sumber yang boleh terisi.
Action aktivasi tidak menyalin isi/judul dokumen canonical dan memvalidasi
permission, scope, status, serta desa record sumber.

`MANUAL_REFERENCE` hanya boleh dipakai untuk catatan
`REGIONAL_TAX_REFERENCE`/`OTHER_INTERNAL` yang tidak dapat dibayar di desa.
`VILLAGE_LEVY` wajib menunjuk Peraturan Desa atau Arsip Digital yang sah.

### 7.2 `village_taxpayers`

- `uid`, `village_id`;
- `type`: `RESIDENT`, `FAMILY`, `BUSINESS`, `BUMDES_UNIT`, `EXTERNAL`;
- `resident_id`, `family_card_id` nullable;
- `umkm_business_id`, `bumdes_unit_id` nullable dengan foreign key eksplisit;
- `external_name` hanya untuk tipe `EXTERNAL`;
- `tax_identifier` terenkripsi nullable dan `tax_identifier_hash` sebagai blind
  index bila pencarian/keunikan benar-benar diperlukan;
- `contact_phone_override`, `contact_email_override` terenkripsi nullable dan
  `contact_override_reason`; kosong secara default agar kontak tetap dibaca
  dari sumber canonical;
- `external_identity_reason` wajib jika `EXTERNAL`;
- `status`: `DRAFT`, `VERIFIED`, `INACTIVE`;
- `verified_by`, `verified_at`;
- `created_by`, `updated_by`, timestamps.

Constraint aplikasi dan database memastikan tepat satu dari `resident_id`,
`family_card_id`, `umkm_business_id`, `bumdes_unit_id`, atau identitas eksternal
terisi sesuai `type`. Seluruh sumber harus berada pada desa yang sama. Untuk
usaha, pemilik/responsible resident tetap dibaca dari modul sumber; tidak
disalin menjadi identitas kedua.

Snapshot nama hanya dibuat pada tagihan/kuitansi atau dokumen historis saat
diterbitkan, bukan pada profil wajib pajak.

Tidak ada `user_id` pada profil wajib pajak. Akses portal selalu diturunkan dari
relasi canonical `User -> Resident -> FamilyCard`, sehingga pergantian akun
tidak menghasilkan dua sumber ownership.

### 7.3 `village_tax_object_classifications`

- `uid`, `village_id` nullable untuk klasifikasi global;
- `code`, `name`, `description`;
- `object_kind`: `LAND_BUILDING`, `BUSINESS`, `ADVERTISEMENT`, `PARKING`,
  `WATER`, `MARKET`, `SERVICE`, `OTHER`;
- `is_active`;
- `created_by`, `updated_by`.

Klasifikasi objek tidak menggantikan jenis pungutan. Klasifikasi menjelaskan
apa objeknya (tanah, usaha, reklame, dan seterusnya), sedangkan
`village_revenue_types` menjelaskan skema kewajiban/tagihannya. Hubungan yang
diizinkan disimpan pada pivot konfigurasi
`village_revenue_type_object_classifications`; nama/kode tidak disalin silang.

### 7.4 `village_tax_objects`

- `uid`, `village_id`, `object_number`;
- `classification_id`;
- `name`, `description`;
- `hamlet_id`, `neighborhood_unit_id`, `address_text`;
- `land_area_sqm`, `building_area_sqm` nullable;
- `latitude`, `longitude`;
- `geojson` nullable untuk bidang/bangunan jika diperlukan;
- `verification_status`: `DRAFT`, `SUBMITTED`, `REVISION_REQUIRED`,
  `VERIFIED`, `REJECTED`, `INACTIVE`;
- `verified_by`, `verified_at`, `verification_notes`;
- `created_by`, `updated_by`, timestamps.

Unique minimum: `village_id + object_number`. Nomor objek lokal tidak boleh
disamakan dengan NOP resmi kecuali label sumbernya jelas.

### 7.5 `village_tax_object_ownerships`

- `tax_object_id`, `taxpayer_id`;
- `ownership_role`: `OWNER`, `OCCUPANT`, `OPERATOR`, `RESPONSIBLE_PARTY`;
- `share_percent` nullable;
- `valid_from`, `valid_until` nullable;
- `source_archive_link_id` nullable ke link Arsip Digital yang sudah lolos
  otorisasi;
- `is_active`;
- `created_by`, timestamps.

Riwayat tidak dihapus. Pergantian pemilik menutup record lama dan membuat
record baru. Kondisi kepemilikan aktif selalu dibaca dari tabel ini; objek tidak
menyimpan kolom `ownership_status` kedua.

### 7.6 `village_tax_surveys`

- `uid`, `tax_object_id`, `assignment_id` nullable;
- `surveyed_at`, `surveyed_by`;
- snapshot koordinat dan ukuran hasil survei;
- kondisi objek dan hasil observasi;
- `status`: `DRAFT`, `SUBMITTED`, `VERIFIED`, `REVISION_REQUIRED`,
  `SUPERSEDED`;
- `submitted_at`, `verified_by`, `verified_at`;
- `revision_reason`;
- timestamps.

`assignment_id` menunjuk `village_tax_staff_assignments`, bukan penugasan bebas
atau `village_official_assignments` yang memiliki tujuan berbeda.

### 7.7 `village_tax_staff_assignments`

- `uid`, `village_id`, `user_id`;
- `hamlet_id`/`neighborhood_unit_id` nullable untuk scope lapangan;
- `role`: `ENUMERATOR`, `VERIFIER`, `AUDITOR`;
- `starts_at`, `ends_at`, `status`;
- `reference`, `created_by`, timestamps.

Satu pengguna hanya dapat bertindak sebagai petugas Pajak jika role aktif,
permission, periode penugasan, dan cakupan areanya sama-sama valid.

### 7.8 `village_tax_object_media`

- `uid`, `tax_object_id`, `survey_id` nullable;
- `kind`: `OBJECT_PHOTO`, `SURVEY_PHOTO`, `OTHER_PHOTO`;
- `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `checksum`;
- `visibility`: `TAXPAYER`, `STAFF`, `AUDIT`;
- `uploaded_by`, `inactive_at`, timestamps.

Foto disimpan privat, di-decode dan di-encode ulang, checksum diperiksa saat
download, dan semua download diaudit.

Dokumen kepemilikan/survei tidak disimpan lagi pada tabel ini. Dokumen tersebut
masuk Arsip Digital dan dihubungkan melalui `digital_archive_links` yang sudah
ada, dengan `source_type` objek/survei dan `file_role` yang terkontrol. Tambahkan
kolom generik `linked_by`, `ended_by`, `ended_at`, dan `end_reason` pada tabel
tersebut agar pencabutan link tetap historis untuk semua modul. Link wajib
dibuat melalui action Arsip, `ArchiveAccess`, permission Arsip, dan scope desa
kedua modul; modul Pajak tidak membuat tabel link arsip kedua.

Bukti pembayaran juga tidak masuk tabel media atau Arsip objek. Bukti tersebut
tetap dimiliki record pembayaran agar otorisasi, void, dan rekonsiliasinya tidak
bercampur dengan dokumen objek.

### 7.9 `village_tax_object_events`

- `tax_object_id`, `actor_id`;
- `action`, `from_status`, `to_status`;
- `notes` terenkripsi;
- `metadata` yang sudah disanitasi;
- `occurred_at`, timestamps.

Event append-only dan tidak mempunyai aksi update/delete dari UI.

### 7.10 Perluasan `village_revenue_bills`

Tambahkan:

- `taxpayer_id` nullable pada masa transisi, kemudian wajib untuk record baru;
- `tax_object_id` nullable sesuai konfigurasi jenis pungutan;
- `source`: selalu `INTERNAL` pada scope proyek ini;
- `calculation_basis` dan `calculation_notes`;
- `published_at`, `published_by`;
- `cancelled_at`, `cancelled_by`, `cancellation_reason`;
- `version` untuk optimistic locking;
- `updated_by`.

Lifecycle target diturunkan dari timestamp: draft jika belum `published_at`,
aktif jika sudah terbit dan belum `cancelled_at`, serta batal jika sudah
`cancelled_at`. Keadaan pembayaran `UNPAID`, `PARTIAL`, atau `PAID` dihitung
dari nilai tagihan dan jumlah pembayaran aktif. `OVERDUE` juga dihitung dari
tanggal dan sisa. Dengan demikian tidak ada status tersimpan kedua untuk
workflow maupun pembayaran.

Kolom `status` lama dipertahankan sementara sebagai compatibility projection
agar layar dan data lama tetap berjalan. Nilainya hanya boleh diperbarui oleh
action domain di transaksi dan akan dihentikan setelah seluruh query memakai
timestamp serta agregat pembayaran; UI/caller tidak boleh mengirim status itu.

Kolom lama `resident_id`, `family_card_id`, `subject_name`, dan
`subject_identifier` dipertahankan read-only untuk record legacy. Record baru
memakai `taxpayer_id`; snapshot nama/identifier hanya dihasilkan pada dokumen
historis, bukan dipakai sebagai sumber identitas utama.

### 7.11 Perluasan `village_revenue_payments`

Tambahkan:

- `status`: `RECORDED`, `VERIFIED`, `VOIDED`;
- `verified_by`, `verified_at`;
- `voided_by`, `voided_at`, `void_reason`;
- `village_finance_transaction_id` nullable;
- `version`.

Tidak ada `posted_by`/`posted_at` pada pembayaran karena status posting dibaca
dari `village_finance_transactions`. Menyalinnya akan menciptakan dua sumber
kebenaran.

Pembayaran tidak dihapus. Koreksi dilakukan dengan void dan record pengganti.
Nilai pembayaran aktif menghitung hanya status selain `VOIDED`.

Untuk mendukung versi bukti tanpa menduplikasi attachment objek, tambahkan
`village_revenue_payment_evidences` sebagai satu-satunya sumber bukti untuk
record baru, berisi `disk`, `path`, `original_name`, `mime_type`, `size_bytes`,
`checksum`, `is_current`, `uploaded_by`, `inactive_at`, dan timestamps. Kolom
`proof_*` lama pada pembayaran dipertahankan read-only selama migrasi, lalu
dibaca melalui compatibility accessor; metadata baru tidak disalin kembali ke
`village_revenue_payments`.

### 7.12 Mapping Keuangan Desa

Jangan menaruh `finance_account_code_id` langsung pada jenis pungutan karena
akun/budget line dapat berbeda per desa dan tahun anggaran. Gunakan
`village_revenue_finance_mappings`:

- `village_id`, `revenue_type_id`, `fiscal_year_id`;
- `village_budget_line_id` untuk akun pendapatan yang disahkan;
- `is_active`, `valid_from`, `valid_until`;
- `created_by`, `approved_by`, `approved_at`;
- unique aktif per desa + jenis + tahun anggaran.

Mapping hanya memilih budget line berjenis `RECEIPT`, dari APBDes desa/tahun
yang sama dan berstatus disetujui.

### 7.13 Pengingat dan edukasi

`village_tax_reminders`:

- kewajiban, penerima, kanal internal, jadwal, status, template, pengirim;
- tidak menyimpan narasi sensitif di payload notifikasi;
- deduplication key agar pengingat tidak ganda.

Tabel ini hanya menyimpan jadwal dan hasil proses domain Pajak. Pesan yang
benar-benar dikirim memakai tabel `notifications` yang sudah ada; tidak dibuat
outbox/notifikasi generik kedua.

Untuk edukasi:

- berita dan informasi berkala memakai `village_announcements` melalui pivot
  `village_tax_announcement_links`;
- peraturan memakai `village_regulations` dan/atau `digital_archives`;
- hanya FAQ dan panduan evergreen memakai `village_tax_guides` dengan tipe
  `FAQ` atau `PAYMENT_GUIDE`;
- modul Pajak tidak membuat workflow publikasi berita atau penyimpanan
  peraturan kedua.

## 8. Relasi Aman ke Modul Lain

### 8.1 Penduduk dan KK

- simpan `resident_id` atau `family_card_id`;
- gunakan searchable select dengan scope desa;
- jangan menerima NIK/KK bebas untuk warga yang sudah tercatat;
- perubahan identitas canonical tidak mengubah dokumen historis yang sudah
  diterbitkan; gunakan snapshot bertanda waktu bila diperlukan.

### 8.2 DDK

- DDK hanya ditampilkan jika aktor juga memiliki izin DDK/Kependudukan;
- DDK dapat membantu verifikasi alamat atau konteks keluarga;
- DDK tidak boleh menetapkan klasifikasi pajak, nominal, atau kepatuhan secara
  otomatis;
- MVP tidak menyimpan `family_socioeconomic_profile_id` pada objek/survei agar
  data sosial-ekonomi sensitif tidak menjadi relasi permanen yang tidak perlu;
- jika kelak benar-benar diperlukan, akses dilakukan on-demand melalui keluarga
  canonical, permission Kependudukan, scope DDK, dan audit pembacaan.

### 8.3 Tanah di Desa

Gunakan pivot eksplisit `village_tax_object_land_links`:

- `tax_object_id`;
- `village_land_parcel_id`;
- `linked_by`, `linked_at`;
- `ended_by`, `ended_at`, `end_reason`.

Penautan membutuhkan `pajak_retribusi.manage_object`, `tanah_di_desa.view`,
scope kedua modul, dan kesamaan `village_id`.

### 8.4 Aset Desa

Gunakan `village_tax_object_asset_links` ke `village_assets`. Aset desa hanya
menjadi sumber identifikasi; penautan tidak membuat kewajiban atau mengubah
register aset.

### 8.5 UMKM

Gunakan `village_tax_object_umkm_links` ke `umkm_businesses`. Penautan
membutuhkan permission dan scope UMKM. Status usaha tidak otomatis menentukan
objek atau nominal pajak.

### 8.6 BUMDes

Gunakan `village_tax_object_bumdes_unit_links` ke `bumdes_units`. Jangan
menautkan langsung ke transaksi/kas BUMDes dan jangan membuat jurnal BUMDes
dari modul Pajak.

Semua pivot lintas modul menyimpan `village_id`, `linked_by`, `linked_at`,
`ended_by`, `ended_at`, dan `end_reason`. Action target harus memakai scope
service modul tujuan. Kesamaan desa ditegakkan kembali oleh validasi service dan
trigger/constraint database yang disediakan untuk driver produksi; foreign key
ke ID saja tidak dianggap cukup. Pengujian wajib dijalankan pada SQLite dan
driver database produksi agar constraint tidak hanya aman di satu engine.

### 8.7 GIS Desa

- koordinat objek pajak disimpan pada `village_tax_objects`;
- batas Desa/Dusun/RT dari GIS Wilayah hanya dipakai untuk validasi spasial dan
  tampilan overlay;
- jangan menggunakan `family_card_locations` sebagai koordinat objek pajak;
- endpoint peta menerima bounding box, kategori, dan status untuk mencegah
  memuat ribuan detail sekaligus;
- clustering dilakukan pada browser;
- identitas tidak dimasukkan ke GeoJSON atau popup bagi role agregat.

### 8.8 Keuangan Desa

Pembuatan draft penerimaan Keuangan Desa hanya diperbolehkan jika:

1. jenis pungutan `VILLAGE_LEVY`;
2. setting jenis untuk desa tersebut `APPROVED`, enabled, dan
   `is_payable_in_village = true`;
3. pembayaran sudah `VERIFIED`;
4. akun pendapatan sudah dipetakan;
5. aktor memiliki `pajak_retribusi.create_finance_receipt`,
   `pendapatan_keuangan.manage`, dan scope Keuangan yang sesuai;
6. belum ada `village_finance_transaction_id` aktif.

Gunakan action adapter khusus dengan idempotency dan transaction lock. Adapter
hanya membuat transaksi penerimaan berstatus `DRAFT` melalui
`ManageVillageFinanceTransaction`; proses submit dan posting tetap sepenuhnya
mengikuti workflow serta permission Keuangan Desa. Modul Pajak tidak menulis
jurnal/transaction secara langsung dari Livewire. Void setelah transaksi
Keuangan diposting membutuhkan reversal pada Keuangan Desa, bukan menghapus
transaksi atau melepas foreign key.

### 8.9 Peraturan, Arsip, Pengumuman, dan Notifikasi

- pemilihan `village_regulation_id` pada setting jenis memerlukan
  `peraturan_desa.view`, scope peraturan, dan desa yang sama;
- pembuatan `digital_archive_links` untuk setting jenis, objek, atau survei
  memerlukan `arsip_digital.view`, `ArchiveAccess`, status arsip aktif, dan desa
  yang sama;
- link Pengumuman hanya dibuat melalui action Pengumuman dan tidak memberi
  modul Pajak kewenangan publish/retract;
- scheduler Pajak hanya membuat Laravel notification bagi penerima yang masih
  berhak ketika job dijalankan;
- penghapusan atau pencabutan record sumber tidak menghapus histori Pajak;
  link ditutup dengan waktu dan alasan;
- modul Pajak tidak membaca file menggunakan path dari modul sumber, tetapi
  melalui endpoint/service terotorisasi pemilik file.

## 9. Workflow

### 9.1 Wajib pajak

```text
DRAFT -> VERIFIED -> INACTIVE
  └────> REJECTED
```

### 9.2 Objek pajak

```text
DRAFT -> SUBMITTED -> VERIFIED -> INACTIVE
                   ├-> REVISION_REQUIRED -> SUBMITTED
                   └-> REJECTED
```

Verifikasi mewajibkan:

- identitas objek unik;
- wajib pajak aktif;
- koordinat valid;
- klasifikasi aktif;
- minimal satu foto objek jika jenis mewajibkan;
- luas tidak negatif;
- dusun/RT berada pada desa yang sama;
- semua relasi lintas modul melewati scope target.

### 9.3 Kewajiban

```text
DRAFT --publish--> ACTIVE --cancel--> CANCELLED
```

`ACTIVE` dan `CANCELLED` adalah istilah domain/UI yang diturunkan dari
`published_at` dan `cancelled_at`, bukan kolom status baru. `UNPAID`, `PARTIAL`,
`PAID`, dan `OVERDUE` merupakan hasil kalkulasi dari nominal, pembayaran aktif,
serta `due_date`. Pembatalan hanya diizinkan sebelum ada pembayaran aktif.

### 9.4 Pembayaran

```text
RECORDED -> VERIFIED
    └───────────────> VOIDED
```

`POSTED` bukan status pembayaran. Keterhubungan ke transaksi Keuangan ditandai
oleh `village_finance_transaction_id` dan status transaksi tersebut. Dengan
demikian workflow pembayaran dan workflow pembukuan tidak bercampur.

Semua transisi memakai row lock, expected version/current status, event, dan
activity log.

## 10. UI/UX

Semua layar manajemen mengikuti pola Data Penduduk:

- satu card `overflow-hidden` untuk heading, filter, tabel, dan footer;
- `x-filter.summary` sebelum filter;
- search dan filter status/kategori/desa/tahun;
- tabel full-width, alternating row, hover, dan kolom `Aksi` rata kanan;
- empty state dengan ikon, penjelasan, dan primary action;
- footer `Halaman X dari Y`;
- detail dalam modal read-only;
- create/edit dalam modal scrollable dengan header/footer tetap;
- `x-searchable-select` untuk warga, KK, tanah, aset, UMKM, dan BUMDes;
- label Bahasa Indonesia yang membedakan catatan internal dari dokumen resmi.

Dashboard minimum:

- wajib pajak terverifikasi;
- objek terverifikasi dan perlu verifikasi;
- nilai potensi internal;
- kewajiban, pembayaran, dan sisa;
- jumlah tunggakan;
- tingkat kepatuhan internal;
- distribusi kategori;
- peta agregat objek/tunggakan;
- pekerjaan survei dan verifikasi yang terlambat.

Portal masyarakat:

- objek yang ditautkan ke dirinya;
- kewajiban yang sudah dipublikasikan;
- riwayat pembayaran internal;
- unduh bukti internal;
- panduan dan edukasi;
- tidak dapat mengubah objek atau mengunggah klaim kepemilikan tanpa proses
  pengajuan terpisah.

## 11. Keamanan File dan Data

- maksimum file 5 MB untuk foto/PDF;
- foto maksimal dimensi/pixel tertentu lalu di-encode ulang ke WebP;
- PDF diverifikasi berdasarkan MIME dan signature;
- path menggunakan ULID, tanpa NIK/NOP/nama;
- penyimpanan pada disk privat;
- checksum SHA-256;
- download memeriksa permission, scope, visibility, existence, dan checksum;
- response `Cache-Control: private, no-store` dan `nosniff`;
- nama download disanitasi;
- setiap upload/download/void dicatat;
- file gagal-transaksi dibersihkan;
- attachment lama dinonaktifkan, bukan ditimpa tanpa histori.

## 12. Migrasi Data Lama

1. Tambahkan tabel baru tanpa mengubah data lama.
2. Tambahkan kolom nullable pada type, bill, dan payment.
3. Klasifikasikan PBB-P2 lama sebagai `REGIONAL_TAX_REFERENCE`.
4. Buat setting per desa untuk jenis lama; PBB tetap tidak dapat dibayar di
   desa dan retribusi diberi `NEEDS_REVIEW` sampai dasar hukum dilengkapi.
5. Untuk setiap subject unik pada tagihan lama, buat calon
   `village_taxpayer` dari `resident_id` atau `family_card_id`.
6. Jangan membuat objek pajak jika `object_number` kosong.
7. Jika `object_number` tersedia, buat objek `NEEDS_REVIEW` dan jangan langsung
   `VERIFIED` karena luas, koordinat, foto, dan pemilik belum lengkap.
8. Hubungkan bill lama ke taxpayer/objek hasil backfill.
9. Pembayaran lama tetap `RECORDED`; jangan otomatis `VERIFIED` atau diposting
   ke keuangan.
10. Buat laporan hasil backfill: berhasil, ambigu, dan perlu perbaikan manual.

Backfill harus idempotent dan mempunyai dry-run.

## 13. Tahapan Implementasi

### Fase 0 — Release Gate dan Hardening Modul Lama

- pindahkan seluruh validasi nominal, metode, tanggal, referensi, file, dan
  transisi ke action/service; validasi Livewire hanya lapisan UX;
- kunci state Livewire sensitif dan selalu resolve ulang UID melalui query
  berscope di setiap aksi;
- mask NIK/nomor KK pada daftar, modal, dan CSV kecuali aktor mempunyai
  `pajak_retribusi.view_identity`;
- tambahkan permission download khusus;
- migrasikan bukti lama ke evidence berversi; verifikasi checksum, MIME, ukuran,
  scope, dan audit pada setiap download;
- kirim file dengan nama tersanitasi, `Cache-Control: private, no-store`, dan
  `X-Content-Type-Options: nosniff`;
- decode/re-encode gambar dan validasi signature PDF;
- simpan bukti melalui action dengan cleanup pada exception agar tidak ada
  orphan file ketika validasi atau transaksi pembayaran gagal;
- tambahkan void pembayaran, jangan hard delete;
- pisahkan label PBB/retribusi desa;
- tambahkan dasar hukum dan status review jenis pungutan;
- cegah pembuatan pembayaran/penerimaan PBB sebagai penerimaan desa sampai
  klasifikasi kewenangan selesai;
- tes scope lintas desa dan state tampering.

### Fase 1 — Fondasi Wajib Pajak dan Objek

- permission/role baru;
- kategori, klasifikasi, dan setting jenis per desa;
- wajib pajak canonical;
- objek pajak dan kepemilikan;
- workflow serta event;
- backfill data lama;
- UI Wajib Pajak dan Objek Pajak.

### Fase 2 — Survei, Dokumen, dan Verifikasi

- penugasan petugas;
- survei lapangan;
- foto/dokumen privat;
- validasi koordinat dan wilayah;
- inbox verifikasi;
- histori perubahan immutable.

### Fase 3 — GIS Pajak

- peta objek berbasis bounding box;
- clustering;
- layer kategori, verifikasi, dan tunggakan;
- agregasi bagi role regional;
- overlay wilayah;
- laporan peta tanpa identitas sensitif.

### Fase 4 — Kewajiban dan Pembayaran

- hubungkan bill ke taxpayer dan objek;
- publikasi kewajiban dan portal warga;
- verifikasi/void pembayaran;
- hardening bukti;
- perhitungan tunggakan server-side;
- pengingat internal dan deduplication.

### Fase 5 — Keuangan Desa

- mapping budget line pendapatan per desa dan tahun anggaran;
- pembuatan draft penerimaan hanya untuk `VILLAGE_LEVY`;
- idempotency dan audit;
- alur koreksi/void lintas modul;
- rekonsiliasi internal Pajak vs transaksi Keuangan Desa.

### Fase 6 — Dashboard, Edukasi, dan Laporan

- dashboard operasional dan agregat;
- konten edukasi;
- laporan wajib pajak, objek, survei, verifikasi, potensi, pembayaran,
  tunggakan, kepatuhan, dan GIS;
- CSV/cetak sesuai permission dan masking.

## 14. Tes Wajib

### Akses dan scope

1. Menu tidak terlihat tanpa `pajak_retribusi.view`.
2. Route langsung tetap ditolak tanpa permission.
3. Operator desa tidak dapat melihat/mengubah desa lain.
4. Admin kecamatan terbatas pada kecamatannya.
5. Admin kabupaten terbatas pada kabupatennya.
6. Petugas pendataan hanya melihat penugasan aktif.
7. Masyarakat hanya melihat kewajibannya sendiri.
8. State Livewire `villageId`, UID, section, dan form type tidak dapat ditamper.
9. Aktor tanpa `view_identity` mendapat identitas termasking.
10. Aktor tanpa `view_map_detail` hanya mendapat agregat.

### Wajib pajak dan objek

11. Resident/KK dari desa lain ditolak.
12. External taxpayer membutuhkan alasan dan kontak minimal.
13. Satu sumber identitas sesuai tipe wajib pajak.
14. Nomor objek unik per desa.
15. Koordinat di luar rentang ditolak.
16. Dusun/RT lintas desa ditolak.
17. Submit objek tanpa wajib pajak ditolak.
18. Verifikasi tanpa foto ketika diwajibkan ditolak.
19. Revisi/penolakan tanpa alasan ditolak.
20. Riwayat kepemilikan lama tetap tersimpan.

### Relasi internal

21. Tautan tanah membutuhkan `tanah_di_desa.view` dan scope target.
22. Tautan aset membutuhkan `aset_desa.view` dan scope target.
23. Tautan UMKM membutuhkan permission dan scope UMKM.
24. Tautan BUMDes membutuhkan permission dan scope BUMDes.
25. Menautkan modul target tidak mengubah record target.
26. DDK tidak dapat dibuka hanya dengan permission Pajak.
27. Lokasi KK tidak dipakai otomatis sebagai lokasi objek.

### Kewajiban dan pembayaran

28. Kewajiban untuk jenis yang memerlukan objek menolak object kosong.
29. Nilai pembayaran tidak boleh nol atau melebihi sisa.
30. Dua pembayaran konkuren tidak dapat melebihi tagihan.
31. Tagihan dengan pembayaran aktif tidak dapat dibatalkan.
32. Void pembayaran memulihkan sisa tagihan dan membuat event.
33. Bukti bayar rusak gagal diunduh karena checksum.
34. Unduhan di luar scope ditolak dan unduhan sah diaudit.
35. `REGIONAL_TAX_REFERENCE` tidak dapat membuat draft penerimaan Keuangan Desa.
36. `VILLAGE_LEVY` tanpa setting desa yang approved dan dasar hukum tidak dapat
    dipublikasikan.
37. Pembuatan transaksi keuangan ganda dicegah dengan idempotency.
38. Void pembayaran terposting membutuhkan koreksi keuangan.

### GIS, laporan, dan migrasi

39. Endpoint peta menghormati bounding box dan scope.
40. Payload agregat tidak mengandung NIK/NPWP/kontak.
41. Ekspor tanpa permission ditolak.
42. Ekspor non-identity memasking identifier.
43. Angka dashboard dapat direkonsiliasi ke record operasional.
44. Backfill tidak membuat duplikasi saat dijalankan ulang.
45. Tagihan tanpa nomor objek tidak menghasilkan objek palsu.
46. PBB lama dimigrasikan sebagai referensi, bukan penerimaan desa.
47. Migrasi fresh dan upgrade dari schema lama sama-sama berhasil.
48. Seluruh modul lama tetap lulus regression test.
49. Profil wajib pajak tidak menerima lebih dari satu sumber canonical.
50. Portal warga menurunkan ownership dari `User.resident_id`, bukan field
    ownership duplikat.
51. Klasifikasi objek dan jenis pungutan hanya terhubung melalui pivot
    allowlist.
52. Dokumen objek tanpa `ArchiveAccess` tidak dapat dipilih atau diunduh.
53. Peraturan/arsip/pengumuman lintas desa tidak dapat ditautkan.
54. Bukti pembayaran tidak muncul sebagai media objek pajak.
55. Status overdue dihitung dan tidak menghasilkan status tersimpan kedua.
56. Status unpaid/partial/paid dihitung dari pembayaran aktif dan tidak dapat
    diubah melalui payload UI.
57. Mapping budget line menolak tahun anggaran, desa, tipe akun, atau APBDes
    yang tidak sesuai.
58. Modul Pajak tidak dapat menerbitkan Pengumuman melalui action Pajak.
59. Trigger/constraint lintas desa lulus pada SQLite dan database produksi.
60. Event domain tidak menyimpan ulang NIK, NPWP, kontak, atau isi dokumen.
61. Action pembayaran menolak payload tidak valid meskipun dipanggil tanpa
    Livewire.
62. Kegagalan action setelah upload tidak meninggalkan orphan file.
63. Bukti baru hanya ditulis ke evidence canonical dan kolom `proof_*` legacy
    tetap read-only.
64. Dasar hukum menolak lebih dari satu sumber canonical atau fallback tanpa
    alasan.
65. Status posting pembayaran selalu mengikuti transaksi Keuangan canonical.
66. Setting jenis desa tidak dapat memakai peraturan/arsip dari desa lain dan
    master global tidak membuat desa otomatis berwenang memungut.

## 15. Definition of Done

Modul dapat dinyatakan siap ketika:

- semua query dan mutasi mempunyai permission serta scope server-side;
- data lama tetap dapat dibaca dan direkonsiliasi;
- wajib pajak, objek, survei, dan kepemilikan memiliki histori;
- koordinat, foto, dan dokumen memenuhi validasi keamanan;
- tidak ada komponen integrasi eksternal atau klaim status resmi Bapenda;
- PBB/reference tax tidak dapat masuk ke pendapatan desa;
- hanya retribusi desa yang sah dapat membuat draft penerimaan Keuangan Desa,
  dan posting tetap dilakukan oleh workflow Keuangan;
- dashboard/laporan berasal dari data operasional yang sama;
- seluruh 66 skenario wajib dan regression suite lulus;
- UI mengikuti pola Data Penduduk dan seluruh teks pengguna berbahasa
  Indonesia;
- formatter, Blade compilation, migration fresh/upgrade, dan `git diff --check`
  bersih.

## 16. Urutan Pengerjaan yang Direkomendasikan

Urutan aman adalah:

1. Fase 0 untuk menutup risiko pada modul pembayaran lama;
2. Fase 1–2 untuk membangun sumber data Pajak yang benar;
3. Fase 3 setelah koordinat dan scope stabil;
4. Fase 4 untuk memigrasikan alur tagihan lama;
5. Fase 5 setelah klasifikasi kewenangan pungutan terverifikasi;
6. Fase 6 setelah seluruh sumber dashboard dapat direkonsiliasi.

Menu baru sebaiknya dibuka bertahap dengan feature flag per fase. Data lama
tetap tersedia selama migrasi, tetapi pembuatan tagihan baru untuk jenis yang
belum mempunyai dasar hukum dapat diblokir setelah Fase 0 aktif.

## 17. Kesimpulan Audit Relasi

Dengan koreksi di atas, setiap domain mempunyai satu pemilik data:

- Pajak memiliki profil peran, objek pajak, survei, kewajiban, pembayaran, dan
  jadwal pengingat;
- modul sumber tetap memiliki identitas, keluarga, usaha, tanah, aset,
  peraturan, arsip, pengumuman, wilayah, serta transaksi keuangan;
- relasi lintas modul hanya menyimpan ID, provenance, dan histori link, tanpa
  menyalin record sumber;
- nilai turunan seperti paid/partial/overdue dan status posting tidak disimpan
  sebagai sumber status kedua;
- master jenis global dipisahkan dari kewenangan/dasar hukum per desa;
- semua link diperiksa oleh permission, scope kedua sisi, kesamaan desa,
  constraint database, dan action domain.

Keputusan audit: tidak ada fitur baru yang perlu dibuat untuk GIS wilayah,
Arsip Digital, publikasi Pengumuman, delivery notifikasi, atau workflow
Keuangan. Modul Pajak cukup mengonsumsi layanan yang sudah ada. Implementasi
baru dapat dinyatakan aman setelah Fase 0, migrasi compatibility, dan seluruh
66 tes wajib selesai; kondisi kode lama saat ini masih mempunyai release
blocker yang tercantum pada bagian 3.2.
