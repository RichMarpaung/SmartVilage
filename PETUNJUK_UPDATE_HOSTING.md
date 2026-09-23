# Pembaruan Smart Village — 23 September 2026

Paket ini berisi perubahan aplikasi sejak commit `a20d202b2d9902c939d0a2d7bdb675b14e64f29b`, migrasi UID role yang belum terisi, serta hasil build frontend. Paket ini untuk memperbarui instalasi Smart Village yang sudah ada, bukan untuk instalasi baru.

Proyek dan dependensi yang terpasang memerlukan **PHP 8.4.1 atau lebih baru** untuk perintah Artisan. Versi PHP terminal (CLI) dapat berbeda dari versi PHP website; periksa keduanya di panel hosting sebelum menjalankan migrasi. Jangan melewati pemeriksaan versi Composer.

## Cara memasang

1. Cadangkan database dan file aplikasi di hosting. Pastikan kode hosting berasal dari versi dasar yang sesuai sebelum menimpa file.
2. Ekstrak ZIP di **root proyek Laravel** (folder yang berisi `artisan`, `app`, dan `resources`) dengan mempertahankan struktur direktori. Jangan ekstrak seluruh ZIP hanya ke `public_html`.
3. Jika web root hosting memakai folder publik terpisah, salin isi `public/build` dari paket ke `build` di web root tersebut. Pastikan `public/build/manifest.json` dan semua berkas `public/build/assets` ikut terunggah.
4. Jalankan di root proyek menggunakan PHP CLI 8.4.1 atau lebih baru:

   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   ```

5. Muat ulang halaman browser. Jika hosting memakai OPcache dan kode lama masih tampil, restart proses PHP melalui panel hosting.

Tidak perlu menjalankan `npm install` atau `npm run build` di hosting; aset production sudah ada di `public/build`. Paket tidak berisi `.env`, database, `storage`, `vendor`, atau `node_modules`.

Jika role Stunting belum pernah dibuat di hosting, jalankan `php artisan db:seed --class=StuntingPermissionSeeder --force` setelah migrasi. Migrasi UID role yang sudah ada tetap harus dijalankan.
