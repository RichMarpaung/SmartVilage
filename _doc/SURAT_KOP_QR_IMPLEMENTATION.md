# Kop surat dan QR pejabat

## Cakupan

Pengaturan tersedia di Profil Desa → Kop & Tanda Tangan Surat. Pengguna dengan
`profil_desa.manage` atau `profil_desa.approve` dan cakupan desa yang sesuai dapat
mengunggah kop PNG/JPG dan QR yang sudah dimiliki pejabat. File maksimum 2 MB,
dimensi maksimum 4096 × 4096, disimpan pada disk privat `local`.

Kop menggantikan seluruh bagian kop otomatis. Tanpa unggahan, kop memakai
kabupaten, kecamatan, desa/kelurahan, serta logo dan alamat kantor dari profil
aktif yang disetujui; alamat penduduk tidak digunakan sebagai alamat kantor.
Tinggi kop dan posisi blok tanda tangan dapat diatur. QR memiliki ukuran sendiri.

QR dipetakan ke ID penugasan pejabat dan ID akun perangkat desa yang bersangkutan.
Operator harus memilih akun milik pejabat tersebut. QR hanya digunakan saat akun
itu menyetujui surat kependudukan atau menandatangani surat keluar. Tidak ada
pemilihan berdasarkan kesamaan nama. Pengunggahan tidak mengubah permission atau
alur persetujuan surat. Akun dan pejabat lintas desa ditolak.

Pengaturan tampilan disimpan dalam `letter_presentations` saat persetujuan surat
kelahiran, kematian, perpindahan, atau tanda tangan surat keluar. Kop, jabatan,
nama penandatangan dan referensi gambar pada surat tersebut tidak mengikuti
perubahan pengaturan berikutnya. Berkas lama dipertahankan untuk cetak ulang.
Ini adalah snapshot tampilan, bukan snapshot seluruh isi/data identitas surat.
Surat lama tanpa snapshot menggunakan pengaturan pada cetak pertama; QR yang
baru diunggah setelah tanggal persetujuan tidak diterapkan secara retroaktif.

QR unggahan tidak dibuat atau diverifikasi oleh aplikasi. Pemasangan gambar
bukan integrasi penyedia TTE dan tidak menambahkan klaim TTE tersertifikasi.
Nomor pengajuan kependudukan ditampilkan secara jujur sebagai "Nomor registrasi".
Penomoran resmi surat keluar tetap memakai workflow Surat Keluar yang sudah ada.

## Acuan format

Referensi struktur kop, judul, identitas, isi keterangan dan blok penandatangan:
Perbup Buleleng Nomor 12 Tahun 2024, lampiran contoh kelahiran/kematian halaman
PDF 50–51, tersedia pada situs resmi Desa Kalianget:
https://kalianget-buleleng.desa.id/assets/files/dokumen/PERBUP%2012%202024%20TATA%20NASKAH%20DINAS.pdf

Referensi tersebut digunakan sebagai contoh struktur, bukan klaim bahwa aturan
Buleleng berlaku di Soppeng. Kop unggahan memungkinkan penggunaan kop yang telah
disetujui desa setempat. Penyesuaian redaksi atau klasifikasi nomor khusus daerah
memerlukan acuan resmi desa/kabupaten yang bersangkutan.

## Pemeriksaan

- Feature test unggahan, permission, cakupan wilayah, pejabat lintas desa,
  penandatangan yang berbeda, QR sebelum persetujuan, dan snapshot saat persetujuan.
- Regresi alur kelahiran, kematian, perpindahan, profil desa dan surat keluar,
  termasuk pengarsipan PDF.
- Contoh PDF menggunakan identitas sintetis untuk pemeriksaan tata letak.
