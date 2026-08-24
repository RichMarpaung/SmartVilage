# Runbook Operasional Smart Village

## Deployment

1. Ambil backup database dan `storage/app/private`; catat checksum dan uji buka arsip.
2. Aktifkan maintenance mode, deploy kode, lalu jalankan `composer install --no-dev
   --optimize-autoloader`, `npm ci && npm run build`, dan `php artisan migrate --force`.
3. Jalankan `config:cache`, `route:cache`, `view:cache`, serta `queue:restart`.
4. Jalankan `smart-village:production-check`, `schedule:list`, dan
   `smart-village:health --json`. Batalkan release jika pemeriksaan kritis gagal.
5. Nonaktifkan maintenance dan lakukan smoke test untuk setiap portal.

Production memakai PostgreSQL/MySQL, timestamp UTC, tampilan Asia/Makassar, HTTPS,
cookie secure/HTTP-only/SameSite, session terenkripsi, database queue, dan storage privat.

## Proses wajib

- Worker: `php artisan queue:work --queue=default --tries=3 --timeout=900`.
- Scheduler: cron `* * * * * php /path/artisan schedule:run` atau proses
  `php artisan schedule:work`.
- Monitor: scheduler menjalankan `smart-village:monitor` tiap lima menit. Arahkan
  channel log `critical` ke alert manager/Slack/SIEM.

## Alert dan SLA

| Alert | Respons awal | Tindakan |
|---|---:|---|
| Dugaan kebocoran/akun kompromi | 15 menit | Nonaktifkan akun, cabut sesi/token, isolasi akses, simpan bukti, beri tahu owner/DPO. |
| Backup/restore gagal | 30 menit | Hentikan perubahan berisiko, verifikasi salinan terakhir, eskalasi DBA. |
| Scheduler/queue berhenti | 30 menit | Periksa supervisor, failed jobs, disk, database; restart setelah penyebab ditemukan. |
| Disk hampir penuh/OCR gagal massal | 2 jam | Hentikan unggahan besar, bersihkan ekspor kedaluwarsa, periksa dependency OCR. |

Owner ditentukan melalui `INCIDENT_OWNER`; PIC dan kontak aktual wajib diisi oleh
organisasi saat commissioning.

## Insiden keamanan

Jangan menghapus log. Catat correlation ID, aktor, waktu UTC/WITA, scope, dan objek.
Nonaktifkan akun dari Manajemen Pengguna (sesi lama otomatis dicabut), rotasi secret
terdampak, nilai kewajiban notifikasi, dan pulihkan hanya setelah root cause tertutup.

## Backup dan restore drill

Backup harus mencakup database dan seluruh storage privat, dienkripsi di luar host,
memiliki checksum, retensi, serta salinan immutable/off-site. Gunakan fasilitas managed
database untuk backup harian dan point-in-time recovery. Setiap bulan, restore ke
lingkungan terisolasi, jalankan migrasi/status, cocokkan jumlah penduduk/dokumen dan
checksum sampel, lalu dokumentasikan RPO/RTO aktual. Jangan melakukan restore langsung
ke production tanpa change approval dan maintenance window.

## Integrasi eksternal

Integrasi Dukcapil dan TTE dipatok ke proses manual serta tidak mempunyai konfigurasi
driver atau tempat penyimpanan kredensial. Nomor referensi yang dicatat petugas adalah
bukti proses/penyerahan manual, bukan respons API. Adapter manual sengaja tidak
mengklaim data terkirim otomatis atau dokumen ditandatangani secara elektronik.
