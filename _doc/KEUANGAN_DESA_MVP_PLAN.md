# Rencana MVP Keuangan Desa

Tanggal: 9 September 2026  
Status: MVP telah diimplementasikan; migrasi lokal masih menunggu dijalankan  
Referensi lengkap: `_doc/KEUANGAN_DESA_IMPLEMENTATION_PLAN.md`

## 1. Tujuan

Menyediakan pencatatan anggaran dan kas desa yang sederhana, dapat diaudit, dan
tidak mencatat data yang sama di beberapa tempat.

MVP hanya menjawab lima kebutuhan:

1. menetapkan APBDes per tahun;
2. mencatat penerimaan;
3. mencatat pengeluaran;
4. membentuk Buku Kas Umum secara otomatis;
5. mencetak APBDes dan laporan realisasi.

## 2. Menu

```text
Keuangan Desa
├── APBDes & Ringkasan
├── Penerimaan
├── Pengeluaran
├── Buku Kas Umum
└── Laporan
```

Tidak ada menu Dashboard terpisah. Ringkasan ditempatkan di bagian atas halaman
APBDes.

## 3. Isi Setiap Menu

### APBDes & Ringkasan

- pilih tahun anggaran;
- input pagu pendapatan dan belanja per kode rekening;
- ajukan dan setujui APBDes;
- tampilkan total anggaran, realisasi, sisa anggaran, saldo kas, dan persentase
  serapan;
- APBDes yang sudah disetujui tidak dapat diedit langsung.

### Penerimaan

- tanggal dan nomor bukti;
- kode rekening pendapatan;
- sumber penerimaan;
- nominal;
- metode penerimaan tunai/transfer;
- rekening kas/bank tujuan;
- uraian dan catatan.

### Pengeluaran

- tanggal dan nomor bukti;
- kode rekening belanja;
- penerima berdasarkan relasi penduduk/lembaga bila tersedia;
- fallback nama manual hanya dengan alasan;
- nominal;
- metode pembayaran tunai/transfer;
- rekening kas/bank sumber;
- uraian dan catatan;
- validasi nilai tidak melebihi sisa pagu.

### Buku Kas Umum

Buku Kas Umum bersifat read-only dan dibentuk dari penerimaan serta pengeluaran
yang sudah diposting. Pengguna tidak membuat transaksi BKU secara terpisah.

Kolom minimum:

- nomor urut;
- tanggal;
- nomor bukti;
- uraian;
- kode rekening;
- penerimaan;
- pengeluaran;
- saldo berjalan.

### Laporan

MVP hanya menyediakan:

- Laporan APBDes;
- Laporan Realisasi APBDes;
- Buku Kas Umum;
- rekap penerimaan;
- rekap pengeluaran.

Format awal adalah preview dan PDF. Ekspor XLSX/CSV memakai `report_exports` yang
sudah ada bila kemudian diperlukan.

## 4. Role Sederhana

| Role | Kewenangan MVP |
| --- | --- |
| Kepala Desa | Melihat, menyetujui APBDes, menyetujui pengeluaran, dan melihat laporan |
| Kaur Keuangan | Menyusun APBDes, mencatat/posting penerimaan, mengajukan pengeluaran, posting setelah disetujui, dan mencetak laporan |
| Operator Desa | Membuat draft sesuai permission; tidak menyetujui atau posting |
| Sekretaris Desa | Melihat APBDes dan laporan; review tambahan ditunda |
| Admin Kecamatan/Kabupaten | Monitoring read-only sesuai wilayah |
| Super Admin | Konfigurasi teknis dan audit; tidak menggantikan approval desa |

`kaur_keuangan` memakai `positions`, `village_official_assignments`, dan
`official_access_grants` yang sudah tersedia. Tidak dibuat sistem penugasan baru.
Istilah Bendahara Desa diperlakukan sebagai fungsi Kaur Keuangan pada MVP sampai
owner bisnis memutuskan bahwa keduanya harus dipisah.

## 5. Model Data Minimum

Tidak dibuat tabel Dashboard, BKU, saldo, atau laporan. Semuanya merupakan hasil
query dari sumber transaksi.

- `finance_fiscal_years`: satu record per desa dan tahun;
- `finance_account_codes`: kode rekening minimum yang berlaku pada MVP;
- `village_budgets`: satu APBDes per tahun anggaran;
- `village_budget_lines`: pagu per rekening dan jenis pendapatan/belanja;
- `village_finance_transactions`: header bersama untuk penerimaan dan
  pengeluaran, dibedakan dengan `transaction_type`;
- `village_finance_transaction_lines`: rincian rekening dan nominal; form awal
  dapat menampilkan satu rincian tetapi schema tetap mendukung lebih dari satu;
- `village_cash_accounts`: kas tunai atau rekening bank desa;
- histori approval memakai satu `finance_workflow_events`;
- audit teknis tetap memakai `user_activity_logs`.

Tidak dibuat tabel `village_receipts` dan `village_expenses` terpisah karena
keduanya mempunyai struktur kas yang sama. Penerimaan dan Pengeluaran adalah dua
tampilan terfilter dari sumber transaksi yang sama.

## 6. Relasi

```text
Village 1 -- * FinanceFiscalYear
FinanceFiscalYear 1 -- 1 VillageBudget
VillageBudget 1 -- * VillageBudgetLine
FinanceFiscalYear 1 -- * VillageFinanceTransaction
VillageFinanceTransaction 1 -- * VillageFinanceTransactionLine
VillageBudgetLine 1 -- * VillageFinanceTransactionLine
VillageCashAccount 1 -- * VillageFinanceTransaction
WorkflowSubject 1 -- * FinanceWorkflowEvent
```

Aturan relasi:

- tahun anggaran, APBDes, rekening, kas, dan transaksi harus berasal dari desa
  yang sama;
- kombinasi `(village_id, year)` pada tahun anggaran harus unik;
- satu tahun anggaran hanya mempunyai satu APBDes;
- nomor bukti unik per desa, tahun, dan jenis transaksi;
- transaction line wajib menunjuk budget line dari APBDes tahun yang sama;
- transaksi terposting tidak dapat dihapus atau diedit;
- koreksi dilakukan dengan reversal yang merujuk transaksi asal;
- seluruh FK fiskal memakai `restrictOnDelete`;
- nilai uang memakai decimal/minor unit, bukan `float`.

## 7. Workflow Minimum

### APBDes

```text
DRAFT -> SUBMITTED -> APPROVED
                 \-> REVISION_REQUIRED -> DRAFT
```

Kaur Keuangan menyusun dan mengajukan. Kepala Desa menyetujui. Versi yang sudah
disetujui menjadi sumber pagu aktif.

### Penerimaan

```text
DRAFT -> POSTED
```

Kaur Keuangan dapat memposting penerimaan. Transaksi terposting langsung masuk
BKU dan realisasi pendapatan.

### Pengeluaran

```text
DRAFT -> SUBMITTED -> APPROVED -> POSTED
                 \-> REVISION_REQUIRED -> DRAFT
```

Kaur Keuangan mengajukan, Kepala Desa menyetujui, lalu Kaur Keuangan memposting
pembayaran. Sistem memeriksa sisa pagu saat submit dan kembali saat posting.

## 8. Yang Digunakan Kembali

- desa dan wilayah existing;
- pengguna, role, permission, dan scope existing;
- aparatur, penugasan, grant akses, serta delegasi existing;
- `RecordUserActivity` dan audit trail existing;
- komponen Blade/Livewire existing;
- pola PDF dan `report_exports` existing;
- notification Laravel existing bila reminder approval dibutuhkan.

Pajak & Retribusi warga, Inventaris, Tanah Kas, Arsip Digital, dan Agenda tidak
diintegrasikan pada MVP. Dengan demikian, utang relasi pada fitur-fitur tersebut
tidak menjadi blocker pencatatan APBDes sederhana dan tidak menimbulkan posting
ganda.

## 9. Urutan Pengerjaan

### Tahap 1 — Fondasi

- aktifkan role dan permission Kaur Keuangan;
- buat scope keuangan;
- buat tahun anggaran, kode rekening, serta kas/bank;
- buat generator nomor bukti atomik dan test dua desa;
- buat migration serta constraint relasi.

### Tahap 2 — APBDes

- form APBDes;
- rincian pagu;
- submit, revisi, dan approval;
- ringkasan anggaran tanpa Dashboard terpisah.

### Tahap 3 — Transaksi dan BKU

- form Penerimaan;
- form dan approval Pengeluaran;
- validasi pagu;
- posting, reversal, dan saldo berjalan;
- Buku Kas Umum otomatis.

### Tahap 4 — Laporan dan hardening

- PDF APBDes, realisasi, BKU, penerimaan, dan pengeluaran;
- test role, scope, lintas desa, workflow, concurrency, pagu, saldo, reversal,
  dan audit;
- Laravel Pint, seluruh focused test, migration fresh, serta build.

## 10. Ditunda

- Dashboard terpisah;
- RPJM, RKP, Musrenbang, program, kegiatan, RAB, dan DPA;
- APBDes Perubahan;
- Buku Bank, rekonsiliasi bank, Buku Pajak, dan Buku Panjar;
- pajak transaksi, SPJ, dan dokumen pendukung;
- jurnal umum, neraca, arus kas, dan laporan operasional;
- notifikasi pagu;
- integrasi Pajak & Retribusi warga, Inventaris, Tanah Kas, dan Arsip Digital;
- SIPD/Siskeudes, SPBE, bank, TTE, Inspektorat, dan BPKP.

Fitur yang ditunda tidak dibuat sebagai menu kosong atau placeholder.

## 11. Acceptance Criteria MVP

- hanya lima menu MVP yang muncul sesuai permission;
- tidak ada data transaksi atau saldo yang dicatat dua kali;
- APBDes approved bersifat immutable;
- pengeluaran tidak dapat melebihi sisa pagu;
- BKU dan laporan selalu sama dengan transaksi terposting;
- nomor bukti tidak collision antar-desa atau request bersamaan;
- pengguna tidak dapat mengakses data di luar scope wilayahnya;
- pembuat tidak dapat melakukan approval Kepala Desa;
- transaksi terposting hanya dapat dikoreksi melalui reversal;
- setiap create, submit, approve, post, revision, dan reversal tercatat di audit;
- seluruh angka pada golden dataset MVP dapat direkonsiliasi sampai nol selisih;
- focused feature test dan formatting lulus.
