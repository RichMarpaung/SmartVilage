<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

class SystemHealthCheck extends Command
{
    protected $signature = 'smart-village:health {--json : Keluarkan hasil dalam JSON}';

    protected $description = 'Memeriksa layanan minimum yang dibutuhkan Smart Village';

    public function handle(): int
    {
        $checks = [
            'database' => $this->attempt(fn () => DB::select('select 1'), true),
            'cache' => $this->attempt(function (): void {
                Cache::put('operations:health-probe', 'ok', 30);
                throw_unless(Cache::get('operations:health-probe') === 'ok', new \RuntimeException('Cache tidak dapat dibaca ulang.'));
            }, true),
            'private_storage' => $this->attempt(function (): void {
                $path = 'health/probe-'.getmypid();
                Storage::disk('local')->put($path, 'ok');
                throw_unless(Storage::disk('local')->get($path) === 'ok', new \RuntimeException('Storage privat tidak dapat dibaca ulang.'));
                Storage::disk('local')->delete($path);
            }, true),
            'scheduler' => $this->schedulerCheck(),
            'queue' => $this->queueCheck(),
            'ocr' => $this->binaryCheck((string) config('administration.ocr.tesseract_binary')),
            'mail' => [
                'status' => config('mail.default') === 'log' ? 'warning' : 'ok',
                'critical' => false,
                'message' => 'Mailer: '.config('mail.default'),
            ],
        ];

        $healthy = collect($checks)->every(fn (array $check): bool => ! $check['critical'] || $check['status'] === 'ok');

        if ($this->option('json')) {
            $this->line((string) json_encode(['healthy' => $healthy, 'checked_at' => now()->toIso8601String(), 'checks' => $checks], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['Layanan', 'Status', 'Kritis', 'Informasi'], collect($checks)->map(fn (array $check, string $name): array => [$name, strtoupper($check['status']), $check['critical'] ? 'ya' : 'tidak', $check['message']])->values());
        }

        return $healthy ? self::SUCCESS : self::FAILURE;
    }

    private function schedulerCheck(): array
    {
        $heartbeat = Cache::get('operations:scheduler-heartbeat');
        if (! $heartbeat) {
            return ['status' => 'failed', 'critical' => true, 'message' => 'Heartbeat scheduler belum tersedia. Jalankan schedule:work/crontab.'];
        }

        $age = CarbonImmutable::parse($heartbeat)->diffInSeconds(now());

        return ['status' => $age <= 180 ? 'ok' : 'failed', 'critical' => true, 'message' => "Heartbeat {$age} detik lalu."];
    }

    private function queueCheck(): array
    {
        return $this->attempt(function (): void {
            $failed = DB::table('failed_jobs')->count();
            throw_if($failed > 0, new \RuntimeException("Terdapat {$failed} job gagal."));
        }, true);
    }

    private function binaryCheck(string $binary): array
    {
        return $this->attempt(function () use ($binary): void {
            $process = new Process([$binary, '--version']);
            $process->setTimeout(5)->run();
            throw_unless($process->isSuccessful(), new \RuntimeException('Binary OCR tidak dapat dijalankan.'));
        }, false);
    }

    private function attempt(callable $callback, bool $critical): array
    {
        try {
            $callback();

            return ['status' => 'ok', 'critical' => $critical, 'message' => 'Siap.'];
        } catch (Throwable $exception) {
            return ['status' => $critical ? 'failed' : 'warning', 'critical' => $critical, 'message' => $exception->getMessage()];
        }
    }
}
