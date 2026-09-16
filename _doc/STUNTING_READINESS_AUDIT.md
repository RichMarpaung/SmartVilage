# Audit Kesiapan Implementasi Modul Stunting

Tanggal: 16 September 2026
Status: implementasi lintas paket telah tersedia; lihat pembaruan akhir dan `STUNTING_DELIVERY.md` untuk status teknis/operasional
Objek: BRD/SRS Modul Stunting, kode workspace, dan `STUNTING_IMPLEMENTATION_PLAN.md`

## Kesimpulan

Fondasi penduduk, KK, DDK, organisasi, scope, dan agenda dapat digunakan.
Plan belum siap dijadikan spesifikasi implementasi langsung: ada celah akses,
audit, kualitas input, dan onboarding bayi tanpa NIK yang harus ditutup lebih
dahulu. Rancangan klinis masih memerlukan standar, dataset, dan contoh pembanding.

Putaran pertama menghasilkan 5 temuan prioritas tinggi dan 5 temuan prioritas sedang.
Prioritas menunjukkan urgensi untuk modul stunting; tidak semuanya merupakan
bug fitur lama. Temuan risiko integrasi dibedakan dari perilaku yang direproduksi.

Putaran kedua pada tanggal yang sama menambahkan STN-A11–A12 dan memperkuat
STN-A08–A09 dengan reproduksi runtime. Lihat bagian Putaran Kedua di akhir
dokumen; angka pengujian setiap putaran tidak dijumlahkan sebagai tes unik.

## Metode dan batas audit

- Membaca kode, migrasi, permission, scope, layanan kelahiran/rekonsiliasi,
  pengukuran, DDK, agenda, notifikasi, audit, dan ekspor.
- Menjalankan 53 feature tests yang sudah ada: seluruhnya lulus, 391 assertions.
- Menjalankan 3 skenario reproduksi tambahan menggunakan data sintetis dan
  SQLite `:memory:`. Ketiganya berhasil membuktikan perilaku yang dijelaskan.
- Memeriksa sumber resmi WHO dan metadata Permenkes terkait antropometri.
- Tidak memeriksa isi database produksi, tidak menjalankan browser/UAT visual,
  tidak menguji layanan eksternal, beban produksi, backup, atau enkripsi disk/DB.
- Tidak mengubah kode aplikasi, migrasi, permission, maupun data produksi.
  Perubahan worktree modul lain dipertahankan.

## Temuan prioritas tinggi

### STN-A01 — Catatan kesehatan mengikuti izin umum Data Penduduk

**Jenis:** perilaku saat ini terkonfirmasi; risiko tinggi bila tabel diperluas.

`PopulationResidents::mount/openDetail` hanya meminta `population.view`;
`detailResident` selalu memuat seluruh `healthMeasurements`. Tab Kesehatan dan
catatan ditampilkan tanpa permission kesehatan terpisah. Kartu ringkasan juga
mengambil pengukuran terakhir.

Bukti: `app/Livewire/PopulationResidents.php:89`, `:257`, `:681`;
`resources/views/livewire/population-residents.blade.php:400`, `:418`.
Reproduksi: pengguna demo Kepala Desa memiliki `population.view`, tidak memiliki
`population.update`, tetapi berhasil membaca marker catatan kesehatan sintetis.
Ini bukan bukti kebocoran antarwilayah; pembatasan wilayah tetap ada.

**Dampak:** menambahkan catatan klinis pada tabel/relasi lama dapat membuka data
kepada pemegang izin kependudukan. Menyembunyikan menu stunting saja tidak cukup.

**Rekomendasi:** buat kontrak akses kesehatan untuk query dan tampilan lama/baru,
termasuk kartu ringkasan. Semua penulisan baru melalui action berizin khusus;
form lama tidak boleh menjadi jalan masuk yang melewati workflow stunting.
Tambahkan tes pembaca penduduk tanpa izin kesehatan, URL tab langsung, dan role aktif.

### STN-A02 — Pengukuran tidak tercatat dalam audit aktivitas

**Jenis:** perilaku saat ini terkonfirmasi.

`saveHealthMeasurement` langsung memanggil relasi `create`, tanpa action audit.
`ResidentHealthMeasurement` tidak memiliki observer audit; provider hanya
mendaftarkan observer pada KK, profil sosial ekonomi, dan data khusus.

Bukti: `app/Livewire/PopulationResidents.php:352`;
`app/Providers/AppServiceProvider.php:38`; `app/Models/ResidentHealthMeasurement.php`.
Reproduksi: dua pengukuran tersimpan, jumlah `UserActivityLog` tidak bertambah.
`created_by` tersimpan, tetapi bukan pengganti riwayat perubahan/koreksi/validasi.

**Rekomendasi:** action transaksi untuk pencatatan/pengajuan/validasi/koreksi,
dengan event audit eksplisit, alasan, aktor, wilayah, dan versi yang berkaitan.
Jangan mengaktifkan observer mentah sebelum STN-A03 diselesaikan.

### STN-A03 — Catatan kesehatan DDK tersalin utuh ke audit umum

**Jenis:** perilaku saat ini terkonfirmasi.

Observer mengirim seluruh atribut profil; `SensitiveData` hanya meredaksi daftar
key tertentu dan memasking identifier. `health_notes` dan `notes` tidak termasuk.
Layar audit menampilkan JSON payload dan membatasi wilayah, tanpa klasifikasi
khusus kesehatan.

Bukti: `app/Observers/AuditPopulationModelObserver.php:13`, `:44`;
`app/Support/SensitiveData.php:7`, `:35`;
`app/Livewire/AdministrationAuditTrail.php:61`;
`resources/views/livewire/administration-audit-trail.blade.php:36`.
Reproduksi: marker pada `socioeconomicForm.health_notes` tersimpan utuh dalam
`FAMILY_SOCIOECONOMIC_PROFILE_CREATED.after_payload.health_notes`.

**Dampak:** memperluas audit melalui pola ini dapat menggandakan isi klinis ke
tempat yang kewenangan pembacanya berbeda.

**Rekomendasi:** gunakan allowlist metadata untuk audit kesehatan; simpan isi
revisi klinis pada penyimpanan privat yang terpisah secara akses. Tinjau juga
payload lama dan kebijakan retensinya sebelum memperluas konsumsi audit.

### STN-A04 — Jalur bayi tanpa NIK belum terjangkau rancangan sasaran

**Jenis:** celah plan, dikonfirmasi kode dan tes kelahiran/rekonsiliasi.

Plan mewajibkan `resident_id`. Form penduduk mensyaratkan NIK 16 digit. Pengajuan
kelahiran menerima NIK kosong, tetapi bayi baru dihubungkan ke `Resident` melalui
rekonsiliasi yang mewajibkan NIK hasil Dukcapil. Pengajuan disetujui saja tidak
membuat master penduduk bayi.

Bukti: `app/Livewire/PopulationResidents.php:506`;
`app/Livewire/BirthRegistrations.php:285`;
`app/Actions/ManagePopulationReconciliation.php:92`;
`tests/Feature/PopulationReconciliationTest.php:30`.

**Dampak:** bayi yang sudah tercatat kelahirannya masih tidak dapat diregistrasi
sebagai sasaran berdasarkan skema plan. Ini batas cakupan yang harus diputuskan
sebelum migrasi, bukan cukup diberi pesan untuk membuka Data Penduduk.

**Rekomendasi:** pertahankan aturan resmi penduduk. Rancang opsi sasaran sementara
yang menunjuk `birth_registration_id` sampai rekonsiliasi menghasilkan
`resident_id`, dengan identitas berasal dari registrasi, tanpa NIK buatan.
Tetapkan constraint identitas dan proses tautkan/gabung yang mempertahankan seluruh
riwayat. Opsi ini belum disetujui sebagai perubahan kebutuhan BRD; jika MVP tetap
resident-only, batas bahwa bayi belum direkonsiliasi tidak tercakup harus eksplisit.

### STN-A05 — DDK dapat menyimpan kondisi baik dari nilai bawaan form

**Jenis:** perilaku saat ini terkonfirmasi; risiko terhadap penilaian otomatis.

Form DDK baru memberi nilai `OWNED`, `PIPED`, `PRIVATE`, dan `PLN_METER` tanpa
pilihan “Belum diketahui”. Nilai tersebut memenuhi validasi meskipun tidak
dipilih ulang oleh petugas. Versi profil menunjukkan kapan data disimpan, belum
menunjukkan bahwa masing-masing indikator sudah dikonfirmasi.

Bukti: `app/Livewire/FamilyCards.php:978`, `:988`, `:291`.
Reproduksi: membuka profil baru lalu menyimpan tanpa mengubah air/sanitasi
menghasilkan `PIPED`/`PRIVATE` pada database tes.

**Dampak:** risiko keluarga dapat dinilai terlalu rendah bila nilai DDK langsung
dianggap hasil survei yang terkonfirmasi.

**Rekomendasi:** definisikan status belum diketahui dan konfirmasi per indikator
yang diperlukan. Profil historis perlu konfirmasi ulang untuk kalkulasi risiko;
jangan menyatakan semua nilai default lama salah atau mengoreksinya otomatis.
Profil kedaluwarsa/tidak lengkap harus menghasilkan “Perlu pendataan”.

## Temuan prioritas sedang

### STN-A06 — Input pengukuran menerima tanggal sebelum lahir dan pengulangan identik

**Jenis:** perilaku saat ini terkonfirmasi.

Validasi tanggal hanya `before_or_equal:today`. Tidak dibandingkan dengan
`resident.birth_date`; tidak ada token idempotensi untuk submission identik.
Reproduksi: tanggal satu hari sebelum lahir disimpan dua kali tanpa error.

Bukti: `app/Livewire/PopulationResidents.php:357`;
`database/migrations/2026_08_05_000002_create_resident_health_measurements_table.php:22`.

**Rekomendasi:** validasi kronologi dan satuan pada action bersama, tanggal lokal,
token submission, serta bedakan pengukuran ulang sah dari klik/retry ganda.
Jangan memaksakan unique anak/tanggal karena pengukuran ulang mungkin diperlukan.

### STN-A07 — Enkripsi isi dan perlindungan retensi belum siap dipakai apa adanya

**Jenis:** bukti kode dan reproduksi penyimpanan, bukan audit infrastruktur.

Model pengukuran menyimpan `notes` tanpa encrypted cast; marker sintetis dapat
dibaca sebagai plaintext pada raw attribute. FK `resident_id` memakai
`cascadeOnDelete`, sehingga hard-delete induk dapat menghapus pengukuran.
Penduduk memakai soft-delete dalam alur normal; audit ini tidak menemukan atau
menjalankan penghapusan permanen lewat UI.

Bukti: `app/Models/ResidentHealthMeasurement.php:17`;
`database/migrations/2026_08_05_000002_create_resident_health_measurements_table.php:14`.

**Rekomendasi:** tetapkan batas enkripsi field/dokumen, kunci dan migrasi legacy;
gunakan proteksi FK/retensi yang disepakati. Enkripsi disk, backup dan restore
masih harus diperiksa pada lingkungan target; tidak disimpulkan gagal dari kode.

### STN-A08 — Agenda dan pengingat masih berbasis wilayah, belum kasus kesehatan

**Jenis:** risiko integrasi berdasarkan kode, bukan kebocoran stunting yang sudah terjadi.

Agenda wilayah tidak memiliki akses per kasus/pendamping. Pengingat memuat judul
dan lokasi; job pengiriman mengecek status agenda dan akun aktif, tetapi tidak
mengecek ulang penugasan kesehatan. Penerima default adalah penanggung jawab,
ditambah pimpinan desa untuk agenda tingkat wilayah atas.

Bukti: `app/Support/AgendaScope.php:16`;
`app/Actions/ManageVillageAgenda.php:184`;
`app/Jobs/SendAgendaReminder.php:28`;
`app/Notifications/AgendaReminderNotification.php:20`.

**Rekomendasi:** agenda bersama hanya menyimpan metadata nonklinis; tautan kunjungan
privat dibatasi kasus/penugasan. Periksa hak penerima ketika membuat dan mengirim
pengingat. Uji pencabutan penugasan serta perubahan scope selama job menunggu.

### STN-A09 — Scope dan ekspor umum memerlukan kontrak khusus stunting

**Jenis:** risiko integrasi berdasarkan kode.

Role kesehatan tidak berada dalam daftar role desa `AdministrationScope`;
menambahkan permission saja tetap menghasilkan cakupan kosong. Pengguna mempunyai
satu `scope_type/scope_id`, belum cukup untuk petugas dengan beberapa penugasan
desa/Posyandu. Job ekspor penduduk sudah memulihkan role pembuat dan mengecek
izin, tetapi unduhan file lama mengecek pemilik/permission/expiry, belum memeriksa
ulang cakupan data yang terkandung setelah pengguna pindah penugasan.

Bukti: `app/Support/AdministrationScope.php:11`, `:55`;
`app/Models/User.php:74`;
`app/Jobs/GeneratePopulationReportExport.php:35`;
`app/Http/Controllers/DownloadReportExportController.php:16`.

**Rekomendasi:** scope stunting berdasarkan role aktif dan assignment bertanggal;
hindari memperluas akses semua role lewat perubahan scope umum. Ekspor menyimpan
scope asal dan memeriksa izin/scope kembali saat diunduh; catatan lintas kasus
tidak cukup dilindungi hanya dengan user pembuat.

### STN-A10 — Plan belum menetapkan aturan versi efektif dan cohort laporan secara lengkap

**Jenis:** celah spesifikasi, belum ada implementasi yang dapat diuji.

Plan menyebut satu versi efektif dan hasil tervalidasi terakhir per periode,
tetapi belum menentukan kapan koreksi menggantikan versi sah sebelumnya.
Jumlah enrollment pada tanggal acuan juga belum dipastikan satu populasi dengan
anak yang diukur sepanjang bulan. Anak pindah, keluar usia, atau masuk tengah
bulan dapat menghasilkan angka cakupan yang tidak sebanding.

Bukti: `STUNTING_IMPLEMENTATION_PLAN.md` bagian 5, 6, dan 8.

**Rekomendasi:** tetapkan kontrak sebelum service laporan dibuat:

- Pisahkan “diukur selama periode” dari “cakupan ukur cohort pada tanggal acuan”.
- Pembilang cakupan harus merupakan subset denominator cohort yang sama.
- Tanggal akhir acuan, batas usia, tie-break pengukuran pada hari sama, dan tanggal
  efektif penempatan harus eksplisit dan tersimpan pada laporan.
- Koreksi draf tidak otomatis menghilangkan hasil sah lama. Pembatalan hasil sah
  karena tidak layak harus menjadi aksi eksplisit dengan alasan dan audit.
- Koreksi tervalidasi menggantikan versi lama secara atomik. Laporan final memakai
  snapshot dan revisi eksplisit; laporan berjalan boleh berubah dengan label jelas.

## Referensi klinis yang sudah diverifikasi dan yang belum

JDIH Kemenkes menampilkan Permenkes Nomor 2 Tahun 2020 tentang Standar Antropometri
Anak dengan status **Berlaku** saat diperiksa. Jadikan dokumen ini kandidat acuan
nasional yang eksplisit dalam P0, bukan hanya referensi WHO umum.
[Metadata resmi Kemenkes](https://jdih.kemkes.go.id/documents/peraturan-menteri-kesehatan-nomor-2-tahun-2020).

WHO menyediakan perangkat penilaian individu dan analisis survei serta menjelaskan
perbedaan metode dan cakupan umur antarperangkat. Karena itu, menyebut “WHO” saja
belum menentukan algoritma dan denominator aplikasi.
[WHO Anthro dan Survey Analyser](https://www.who.int/tools/child-growth-standards/software).

Audit ini belum mengekstrak tabel referensi, memvalidasi rumus terhadap lampiran,
atau menetapkan ambang klinis. Status medis tidak boleh dihitung dari BMI umum.
P0 teknis sudah mendapat temuan audit; P0 klinis dan keputusan cakupan belum selesai.

## Bukti pengujian

1. `php artisan test --compact tests/Feature/PopulationResidentsTest.php tests/Feature/FamilyCardsTest.php tests/Feature/PopulationGisTest.php tests/Feature/AgendaAndAnnouncementsTest.php tests/Feature/DashboardMenuAuthorizationTest.php`
   — 44 passed, 337 assertions.
2. `php artisan test --compact tests/Feature/BirthRegistrationsTest.php tests/Feature/PopulationReconciliationTest.php`
   — 9 passed, 54 assertions.
3. Probe sementara: `/private/tmp/stunting-audit.niodpy/StuntingReadinessProbeTest.php`.
   Menjalankan PHPUnit dengan konfigurasi proyek dan SQLite in-memory.
   Dua skenario awal lulus; skenario DDK awalnya salah menyebut nama method pada
   probe. Setelah nama diperbaiki menjadi `openSocioeconomicProfile`, skenario
   DDK dijalankan ulang dan lulus. Ini koreksi alat audit, bukan bug aplikasi.

Probe merupakan characterization: “lulus” berarti berhasil mereproduksi celah,
bukan menyatakan perilaku tersebut sudah benar atau fitur stunting siap rilis.
File probe berada di direktori sementara, bukan bagian suite regresi proyek.

## Urutan tindak lanjut

1. Putuskan cakupan bayi tanpa NIK dan aturan identitas sebelum merancang migrasi.
2. Rinci matriks akses serta batas data tab kesehatan lama, audit, dan ekspor.
3. Tetapkan kontrak pengukuran/action, versi koreksi, enkripsi, retensi, idempotensi.
4. Susun kamus indikator, standar nasional, dataset dan contoh pembanding, serta
   definisi cohort laporan; tinjau dengan petugas kesehatan.
5. Mulai P1–P4 setelah kontrak rilis 1 jelas. Konfirmasi kualitas DDK sebelum P5;
   perluasan agenda sebelum pengingat kasus diaktifkan.

Tidak diperlukan audit ulang seluruh aplikasi. Perbaikan nantinya diverifikasi
dengan tes terarah pada temuan di atas, lalu UAT dan pemeriksaan lingkungan target.

## Putaran Kedua — Perpindahan dan pencabutan cakupan akses

Tanggal: 16 September 2026. Kode aplikasi belum diperbaiki sejak audit pertama.
Putaran ini memperdalam skenario perubahan wilayah dan akses yang sebelumnya
baru dinilai dari pembacaan kode. Tidak mengulang audit klinis atau mengklaim
verifikasi database produksi.

### STN-A11 — Tinggi: rekonsiliasi pindah dapat menautkan kembali KK desa asal

**Jenis:** bug integritas relasi yang direproduksi melalui action rekonsiliasi.

Pemicu: penduduk direkonsiliasi pindah ke desa lain dengan nomor KK lama masih
tercantum. `reconcileMovement` mengubah `village_id`; model `Resident` membuang
relasi KK yang berbeda desa pada event saving. Namun, di akhir action,
`FamilyCard::ensureForResident` mencari KK hanya berdasarkan nomor, menemukan
KK desa asal, lalu mengisi `family_card_id` dengan `updateQuietly`. Event saving
yang memeriksa kesesuaian desa tidak berjalan pada langkah ini.

Bukti kode: `app/Actions/ManagePopulationReconciliation.php:193`, `:210`;
`app/Models/Resident.php:38`; `app/Models/FamilyCard.php:75`, `:94`.

Reproduksi memakai bentuk fixture yang sama dengan tes perpindahan existing:

- Sebelum pindah: penduduk dan KK berada di desa A.
- Setelah action `prepare` dan `reconcile`: penduduk berada di desa B.
- `family_card_id` penduduk tetap menunjuk KK yang `village_id`-nya desa A.
- Semua kondisi tersebut dibuktikan melalui assertion pada database tes.

**Dampak:** modul stunting yang mengambil DDK/lokasi dari relasi KK dapat memakai
keluarga dan lokasi desa asal seolah-olah merupakan keluarga aktif saat ini.
Belum diuji apakah setiap layar turunan membuka data KK tersebut; klaim audit
dibatasi pada relasi lintas desa yang tidak konsisten.

**Rekomendasi:** tetapkan alur KK tujuan untuk perpindahan seluruh/sebagian keluarga,
jangan menautkan KK berbeda desa secara diam-diam. Perbaiki invariant kesesuaian
wilayah pada action/model dan tambahkan assertion KK pada tes rekonsiliasi.
Jangan sekadar menambahkan desa ke `firstOrCreate` tanpa memeriksa aturan nomor KK
unik serta migrasi keluarga. Ketidakjelasan dokumen tujuan harus menjadi kondisi
yang ditangani eksplisit, dengan transaksi tidak meninggalkan relasi invalid.

**Kriteria verifikasi perbaikan:** setelah perpindahan, relasi KK aktif sesuai
wilayah atau berada pada status transisi yang didefinisikan; DDK dan GIS tidak
diam-diam menggunakan KK lama; riwayat keluarga asal tetap bisa ditelusuri.
Selesaikan sebelum integrasi enrollment/keluarga pada P2.

### STN-A12 — Sedang: akses riwayat pengukuran berpindah mengikuti desa penduduk saat ini

**Jenis:** perilaku runtime terkonfirmasi; kebijakan transfer klinis belum ada.

Pada skenario pindah yang sama, pengukuran dibuat saat penduduk di desa A.
Setelah pindah ke B, petugas desa A tidak lagi lolos `PopulationScope`, sedangkan
operator yang ditempatkan di B dapat membuka catatan pengukuran dari A di tab
Kesehatan. Tidak ada aksi transfer riwayat atau pemeriksaan kewenangan klinis
tambahan. Tabel lama hanya menyimpan `resident_id`, tanpa desa/sesi pengukuran.

Bukti: `app/Livewire/PopulationResidents.php:687`, `:739`;
`app/Support/PopulationScope.php:35`;
`database/migrations/2026_08_05_000002_create_resident_health_measurements_table.php`.

**Dampak:** join terhadap desa penduduk sekarang tidak dapat menjadi dasar asal
pengukuran historis. Rancangan enrollment pada plan membantu untuk data baru,
tetapi belum menyelesaikan klasifikasi riwayat legacy dan transfer aksesnya.
Perilaku ini belum dinyatakan pelanggaran kebijakan existing; menjadi risiko
ketika dipakai untuk catatan klinis dan laporan historis stunting.

**Rekomendasi:** pisahkan desa pelayanan/as-of enrollment dari desa domisili saat
ini. Tetapkan siapa dapat melihat riwayat lintas desa setelah pindah. Untuk
legacy, jangan mengisi asal pengukuran dengan desa penduduk sekarang tanpa bukti;
beri provenance tidak diketahui dan keluarkan dari agregat wilayah historis
yang mensyaratkan asal terverifikasi. Tetap tampilkan jumlah data yang dikecualikan.

### Penguatan STN-A09 — Ekspor lama tetap dapat diunduh setelah scope berubah

Temuan ini naik dari dugaan integrasi berbasis kode menjadi perilaku yang
direproduksi pada ekspor kependudukan existing; prioritas bagian ekspor: tinggi
sebelum digunakan untuk data kesehatan.

Reproduksi:

1. Operator desa A membuat CSV melalui `RequestPopulationReportExport` dan job
   normal; status `COMPLETED`, jumlah baris lebih dari nol.
2. Scope operator dipindahkan ke desa B; akun aktif dan permission ekspor tetap ada.
3. `PopulationScope::allowsResident` menolak penduduk desa A untuk operator tersebut.
4. GET route `report-exports.download` terhadap file lama tetap menghasilkan HTTP 200.

Bukti: `app/Http/Controllers/DownloadReportExportController.php:17` hanya
memeriksa pemilik dan permission, berikutnya memeriksa status, expiry dan file.
`ReportExport` menyimpan role pembuat tetapi tidak snapshot cakupan wilayah data.

**Kriteria perbaikan untuk stunting:** perubahan wilayah/penugasan harus mencabut
unduhan yang cakupannya tidak lagi diizinkan, kecuali ada izin historis eksplisit.
Pemeriksaan saat unduh tidak cukup hanya akun yang sama. File dan audit tetap
dipertahankan menurut retensi; pencabutan akses tidak harus menghapus riwayat.

### Penguatan STN-A08 — Pengingat terkirim walaupun agenda di luar scope penerima

Reproduksi membuat dan menjadwalkan agenda melalui `ManageVillageAgenda`.
Sebelum pengiriman, penerima aktif dipindahkan ke desa lain. Query `AgendaScope`
memastikan agenda tidak terlihat oleh penerima tersebut. Waktu tes dimajukan ke
jadwal pengingat; `SendAgendaReminder::handle` tetap menambah satu notifikasi
database dan mengubah status menjadi `SENT`.

Bukti: `app/Jobs/SendAgendaReminder.php:35` hanya memeriksa akun penerima aktif.
Tidak ada pengiriman email/WhatsApp; reproduksi memakai database tes in-memory.

**Kriteria perbaikan untuk stunting:** periksa scope dan assignment efektif saat
job mengirim, batalkan pengingat yang izinnya sudah tidak berlaku, serta hindari
data pasien pada judul/lokasi/payload notifikasi umum. Ini memperkuat temuan lama,
bukan nomor temuan baru.

### Hasil pengujian putaran kedua

- Existing: `php artisan test --compact tests/Feature/QueuedReportExportsTest.php tests/Feature/PopulationReconciliationTest.php tests/Feature/AgendaAndAnnouncementsTest.php`
  — **16 passed, 75 assertions**.
- Probe: `vendor/bin/phpunit --configuration phpunit.xml /private/tmp/stunting-audit-round2.KCJUOr/StuntingRoundTwoProbeTest.php`
  — **3 passed, 15 assertions**. Satu probe perpindahan membuktikan dua temuan
  (relasi KK dan akses pengukuran). Seluruh probe memakai SQLite `:memory:` dan
  fake local storage; tidak mengubah database aplikasi.
- “Passed” pada probe berarti kondisi bermasalah berhasil direproduksi.
  Tes existing perpindahan memeriksa alamat/desa/referensi, belum invariant desa
  pada relasi KK; tes existing ekspor/pengingat belum menguji perubahan scope ini.

### Perubahan prioritas implementasi

Tambahkan STN-A11 sebagai prasyarat integritas keluarga pada P1/P2. Tambahkan
kontrak asal pengukuran legacy dan transfer riwayat (STN-A12) sebelum P3/P4.
Pencabutan akses ekspor harus masuk rilis 1; pemeriksaan ulang penerima pengingat
harus selesai sebelum rilis 2. Rencana orang tua tetap perlu mengakomodasi orang
tua/wali di KK berbeda; audit ini tidak menetapkan satu KK sebagai syarat biologis.

Temuan A01–A10 tetap terbuka. Putaran kedua tidak mengimplementasikan perbaikan;
hanya memperkuat bukti dan menambahkan prasyarat plan.

## Status penanganan setelah implementasi fondasi — 16 September 2026

Bagian temuan di atas merekam kondisi saat audit, sebelum perbaikan. Status
terbaru berikut menggantikan pernyataan “belum diperbaiki” untuk lingkup yang
disebutkan; bukan klaim bahwa modul stunting lengkap sudah tersedia.

| Temuan | Status terbaru |
| --- | --- |
| A01 | Izin baca/kelola pengukuran dipisahkan, tab/ringkasan dan action terlindungi. Matriks aktor klinis modul stunting masih belum dibuat. |
| A02 | Input/koreksi melalui action transaksi dengan event audit metadata; isi klinis tidak disalin ke log. |
| A03 | Audit DDK baru meredaksi catatan; accessor model menyaring payload lama saat ditampilkan. Raw arsip audit lama tetap dipertahankan. |
| A04 | Terbuka: keputusan bayi tanpa NIK diperlukan sebelum skema sasaran. |
| A05 | Terbuka: default/konfirmasi indikator DDK belum diubah; jangan digunakan untuk penilaian risiko otomatis. |
| A06 | Tanggal sebelum lahir/masa depan ditolak; tanggal lokal dipakai; token retry mencegah pengiriman ulang yang sama. |
| A07 | Sebagian: hard-delete induk dibatasi FK dan revisi append-only. Enkripsi isi/backup belum dikerjakan. |
| A08 | Job mengecek ulang scope dan izin penerima. Agenda klinis per kasus belum tersedia. |
| A09 | Ekspor menyimpan snapshot cakupan, dicek pada worker/unduhan. Role dan assignment khusus stunting belum tersedia. |
| A10 | Terbuka untuk pelaporan klinis; koreksi pengukuran umum sekarang menyimpan versi baru tanpa menimpa nilai asli. |
| A11 | Penautan KK berbeda desa ditolak dan seluruh rekonsiliasi rollback; tersedia input KK resmi tujuan dan retry. Data historis yang sudah tidak konsisten tidak dikoreksi otomatis. |
| A12 | Batas akses pengukuran dibekukan; pindah desa tidak otomatis membuka riwayat. Asal pelayanan historis legacy tidak diinferensikan; transfer klinis belum tersedia. |

Hasil akhir: 73 tests passed, 455 assertions. Termasuk tes retry, koreksi stale,
penolakan kesehatan melalui izin penduduk umum, pencabutan akses ekspor/agenda,
rollback dan retry KK, seeder aditif, dan migrasi legacy dengan data fixture.
Migrasi dan seeder aditif telah diterapkan pada database lokal dengan backup.
Detail perintah/lingkup dan batas implementasi dicatat pada bagian 13 plan.

## Pembaruan setelah implementasi lintas paket — 16 September 2026

Bagian terdahulu merekam temuan sebelum implementasi. Status terbaru:

| Temuan | Tindak lanjut |
| --- | --- |
| A01/A09 | StuntingScope, role dan penugasan aktif per desa/Posyandu, pembatasan tiap query/mutasi, snapshot ekspor dan pemeriksaan ulang unduhan |
| A02 | Permission stunting terpisah; admin teknis bukan validator klinis. TPPS hanya validasi administratif risiko/kunjungan/evaluasi, bukan pengukuran/ANC |
| A03 | Audit metadata tetap tanpa isi klinis; payload audit lama disaring saat baca. Raw arsip tetap memerlukan pengamanan media/akses operasional |
| A04 | Keputusan pengguna sudah diterapkan: bayi tanpa NIK memakai pengajuan kelahiran terverifikasi/disetujui; rekonsiliasi menautkan identitas yang sama |
| A05 | Default positif DDK baru dihapus. Penilaian risiko memakai konfirmasi YES/NO/UNKNOWN, versi sumber dan alasan jika DDK belum tersedia |
| A06 | Validasi tanggal/usia/metode/rentang, sumber WHO berchecksum, idempotensi dan koreksi bertaut |
| A07 | Catatan klinis baru, bukti privat dan snapshot terenkripsi. Backfill notes/correction_reason pengukuran lama dan notes/health_notes DDK tersedia. FK restrict dan append-only tetap berlaku; backup/kunci/retensi produksi perlu UAT operasi |
| A08 | Jadwal privat terhubung agenda generik; pengingat internal memeriksa ulang role/scope/penugasan, tidak memuat identitas pasien |
| A10 | Cohort historis, snapshot tanggal lahir, denominator eksplisit, latest-effective validated, perbandingan poin persentase, snapshot final/revisi. Kalkulator WHO harian bukan klaim identik tabel bulanan nasional; validasi produksi menunggu sign-off |
| A11 | Guard KK dari batch fondasi tetap dipertahankan dan diuji regresi |
| A12 | Akses historis tidak mengikuti perpindahan otomatis; transfer memerlukan permintaan tujuan, persetujuan petugas sumber berbeda, referensi consent, dan dapat dicabut. Legacy tidak dianggap punya asal pelayanan historis yang diketahui |

Lingkup dan hasil tes terbaru tercatat pada `STUNTING_DELIVERY.md`. Belum ada
klaim audit database produksi, UAT visual, pengesahan klinis atau SLA beban produksi.
