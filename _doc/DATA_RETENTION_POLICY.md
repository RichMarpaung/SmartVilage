# Kebijakan Retensi Data

Owner kebijakan: pengendali data/instansi penyelenggara Smart Village. Nilai di bawah
adalah baseline teknis dan harus disahkan oleh owner hukum sebelum production.

| Data | Akses | Retensi baseline | Pemusnahan |
|---|---|---:|---|
| Master penduduk/KK dan peristiwa | Role dan scope wilayah | Sesuai jadwal retensi arsip pemerintah | Koreksi/arsip; tidak hard-delete tanpa keputusan resmi |
| Dokumen resmi dan versinya | Privat, terotorisasi, diaudit | Masa berlaku + jadwal arsip | Keputusan retensi tercatat dan penghapusan terverifikasi |
| Bukti verifikasi/koordinat KK | Minimum privilege | Selama dasar pemrosesan masih berlaku | Cabut akses, hapus file dan salinan sesuai keputusan owner |
| Ekspor laporan | Hanya pembuat | 7 hari | Job menghapus file dan menandai `EXPIRED` |
| Audit keamanan/aktivitas | Auditor terbatas | Minimum 2 tahun atau kebijakan resmi | Append-only selama retensi; purge terkontrol |
| Login audit dan failed jobs | Admin terbatas | 1 tahun / 90 hari | Job terjadwal setelah investigasi selesai |
| Backup | Tim operasi/DBA | Harian 35 hari; bulanan 12 bulan | Crypto-erase/off-site deletion dengan bukti |

NIK, KK, paspor, izin tinggal, kesehatan, ekonomi, dokumen, serta koordinat rumah adalah
data sensitif. Daftar memakai masking, file berada di storage privat, response memakai
`no-store`, dan audit menyimpan payload yang sudah dimask/redact.
