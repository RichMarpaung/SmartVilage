# Alur surat fleksibel dan SKTM MVP

## Akses dan penggunaan

- Pelayanan Publik → Surat Tidak Mampu (SKTM): petugas desa membuat pengajuan dari referensi Data Penduduk. SKTM juga muncul pada Permohonan, Dashboard Pelayanan dan Inbox Verifikasi. Surat yang sama tersedia di Surat Keluar untuk penomoran, distribusi, dan arsip.
- MVP SKTM ini berupa pengajuan oleh petugas atas nama penduduk. Pengajuan SKTM mandiri dari portal warga belum termasuk.
- Pilih penduduk hidup pada desa penerbit, isi keperluan, kondisi ekonomi, dan dasar keterangan (misalnya pengantar RT/RW atau hasil pemeriksaan desa). NIK, alamat, dan tanggal lahir harus lengkap pada Data Penduduk. Identitas disalin dari relasi resident_id untuk menjaga cetakan historis.
- Dokumen pendukung dapat diunggah melalui penyimpanan privat. Pemeriksa tetap harus memeriksa kebenaran keterangan; aplikasi tidak menyimpulkan kelayakan ekonomi hanya dari data bantuan sosial.
- Petugas yang mempunyai surat_keluar.view/create/update dapat mengelola SKTM; pelayanan_publik.view/create/update juga berlaku khusus SKTM. Akun masyarakat tidak mendapatkan akses ke pengelolaan SKTM ini. Semua akses dibatasi desa/wilayah di server, termasuk berkas dan cetak.

## Pengaturan alur

Pelayanan Publik → Pengaturan Alur Surat dapat diakses dengan profil_desa.manage atau profil_desa.approve sesuai wilayah.

- Setiap desa dan jenis surat memiliki 1–5 tahap verifikasi dan satu jabatan penandatangan.
- Default kelahiran, kematian, perpindahan, SKTM: Kasi Pemerintahan → Kepala Desa.
- Default surat keluar umum: Kaur Tata Usaha → Sekretaris Desa → Kepala Desa.
- Akun tiap tahap wajib berbeda dan harus memiliki akses melihat layanan yang bersangkutan. Contoh: Kaur TU yang ditugaskan pada surat kelahiran perlu akses pelayanan_publik.view terlebih dahulu.
- Jabatan aktif dicocokkan dengan Data Aparatur dan akun yang terhubung melalui penugasan akses, resident_id, atau pengaturan QR pejabat. Jika belum ada data aparatur, gunakan satu akun aktif desa dengan peran berkode jabatan yang sama. Jika ambigu atau akses tidak tersedia, pengaturan/pengajuan ditolak dengan pesan koreksi.
- Saat diajukan, daftar tahap dan akun penanggung jawab disimpan untuk surat tersebut. Perubahan konfigurasi tidak mengubah surat yang sedang berjalan. Alihkan Tugas membutuhkan alasan dan dicatat dalam riwayat serta audit.
- Akun yang ditugaskan dapat bertindak pada tahapnya meskipun tidak memiliki izin approve global. Ini tidak memberikan kewenangan pada surat lain. Setiap tindakan tetap memeriksa penugasan, status, masa jabatan, akun aktif, dan wilayah.
- Alur surat yang sudah selesai sebelum perubahan tetap dapat dicetak; tidak ada QR baru yang ditempelkan secara retroaktif.

## Status yang ditampilkan

Surat kelahiran/kematian/perpindahan:

1. Menunggu Verifikasi (PENDING), dengan tahap dan nama penanggung jawab.
2. Menunggu Tanda Tangan (VERIFIED).
3. Diterbitkan (APPROVED), tanda tangan dan penerbitan dicatat dalam satu transaksi.
4. Perlu Perbaikan (REJECTED) bila dikembalikan. Setelah diperbaiki, pengajuan ulang memulai verifikasi dan mempertahankan riwayat.

Surat keluar dan SKTM:

1. Draft (DRAFT).
2. Menunggu Verifikasi (IN_PRECHECK), lalu Verifikasi Lanjutan (IN_REVIEW) bila diperlukan.
3. Menunggu Tanda Tangan (PENDING_APPROVAL).
4. Ditandatangani / menunggu penomoran (SIGNED). Ini belum dianggap terbit pada ringkasan pelayanan.
5. Diterbitkan / Bernomor (NUMBERED), kemudian Terdistribusi dan Diarsipkan.
6. Perlu Perbaikan (REVISION_REQUIRED), dengan catatan wajib dan tombol Ubah Draft → Ajukan Pemeriksaan.

Verifikasi tidak lagi dapat langsung menerbitkan surat. Endpoint lama verifyAndIssue tetap kompatibel tetapi hanya meneruskan verifikasi. Surat umum APPROVED dari alur lama masih dapat ditandatangani melalui aksi kompatibilitas.

## Cetak SKTM

Template khusus berisi judul, nomor, identitas, dasar keterangan, kondisi ekonomi dan keperluan. Menggunakan kop desa dan gambar QR tanda tangan pejabat yang sudah diunggah melalui Profil Desa. Sebelum NUMBERED, cetakan diberi label DRAFT — BELUM DITERBITKAN dan tidak menampilkan QR. Data identitas, kop dan penandatangan surat terbit tidak mengikuti perubahan master sesudahnya.

Nomor mengikuti sequence surat keluar desa/tahun yang sudah ada. Kode klasifikasi dapat diisi sesuai kebijakan desa; tidak menganggap satu kode atau persyaratan berlaku nasional. Format lokal tambahan, legalisasi kecamatan, masa berlaku, atau integrasi tanda tangan elektronik tersertifikasi bukan bagian MVP ini.

Rujukan struktur layanan yang diperiksa pada 19 September 2026:

- [Desa Mengwi: layanan SKTM](https://pelita.mengwi-badung.desa.id/e-layanan/surat-keterangan-tidak-mampu/) — identitas pemohon dan keperluan.
- [Desa Petuguran: standar pelayanan](https://petuguran-banjarnegara.desa.id/artikel/2025/11/12/standar-pelayanan-minimal-desa-spm-desa-desa-petuguran) — pengantar RT/RW, KTP/KK dan maksud pengurusan. Digunakan sebagai referensi layanan, bukan penetapan persyaratan untuk semua desa.

## Migrasi dan pemeriksaan

Kedua migrasi berikut sudah diterapkan pada database lokal pada 19 September 2026. Untuk lingkungan lain, jalankan berurutan; migrasi aset surat sebelumnya merupakan prasyarat:

```sh
php artisan migrate --path=database/migrations/2026_09_19_000002_create_letter_workflows.php --no-interaction
php artisan migrate --path=database/migrations/2026_09_19_000003_add_sktm_to_outgoing_letters.php --no-interaction
```

Tes fitur mencakup alur satu/banyak pemeriksa, tanda tangan pejabat alternatif, perubahan konfigurasi, pengalihan tugas, perbaikan dan pengajuan ulang, pemisahan tanda tangan/nomor, pembatasan wilayah, PDF dan arsip SKTM, serta regresi surat kelahiran/kematian/pindah, layanan publik dan portal warga. Contoh PDF sintetis SKTM diperiksa satu halaman A4. Skrip dan contoh berada di /tmp/smart-village-sktm-preview.*; tidak menggunakan data penduduk nyata.
