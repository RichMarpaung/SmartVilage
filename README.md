# Smart Village

Smart Village adalah aplikasi Laravel untuk data kependudukan, pelayanan publik,
administrasi desa, dokumen privat, rekonsiliasi data resmi, dan laporan.

## Menjalankan lokal

Prasyarat: PHP 8.3+, Composer, Node 20.19+, ekstensi PHP pada `composer.json`, dan
Tesseract/OCRmyPDF bila OCR akan dipakai.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm ci
npm run build
php artisan serve
```

Data demo hanya dibuat eksplisit dengan `DemoSeeder` dan diblokir di production.
Admin pertama dibuat memakai `php artisan smart-village:provision-super-admin`.

## Proses latar belakang

Production wajib menjalankan worker dan scheduler sebagai proses terkelola:

```bash
php artisan queue:work --queue=default --tries=3 --timeout=900
php artisan schedule:work
```

Health check: `php artisan smart-village:health --json`. Preflight production:
`php artisan smart-village:production-check`.

## Quality gate

```bash
vendor/bin/pint --test
php artisan test
npm run build
composer audit --locked
npm audit --omit=dev --audit-level=high
```

Dokumentasi operasional berada di [_doc/OPERATIONS_RUNBOOK.md](_doc/OPERATIONS_RUNBOOK.md),
kebijakan data di [_doc/DATA_RETENTION_POLICY.md](_doc/DATA_RETENTION_POLICY.md), dan
UAT di [_doc/PRODUCTION_UAT_CHECKLIST.md](_doc/PRODUCTION_UAT_CHECKLIST.md).
