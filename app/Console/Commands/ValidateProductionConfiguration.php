<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ValidateProductionConfiguration extends Command
{
    protected $signature = 'smart-village:production-check';

    protected $description = 'Menolak konfigurasi yang tidak aman untuk produksi';

    public function handle(): int
    {
        $checks = [
            ['APP_ENV production', app()->environment('production')],
            ['APP_DEBUG false', ! config('app.debug')],
            ['APP_URL HTTPS', str_starts_with((string) config('app.url'), 'https://')],
            ['Database bukan SQLite', config('database.default') !== 'sqlite'],
            ['Queue asynchronous', ! in_array(config('queue.default'), ['sync', 'null'], true)],
            ['Session terenkripsi', (bool) config('session.encrypt')],
            ['Cookie session secure', (bool) config('session.secure')],
            ['Mailer bukan log/array', ! in_array(config('mail.default'), ['log', 'array'], true)],
            ['Kunci enkripsi backup tersedia', filled(config('operations.backup_encryption_key'))],
        ];
        $this->table(['Pemeriksaan', 'Hasil'], collect($checks)->map(fn (array $check) => [$check[0], $check[1] ? 'OK' : 'GAGAL']));

        return collect($checks)->every(fn (array $check) => $check[1]) ? self::SUCCESS : self::FAILURE;
    }
}
