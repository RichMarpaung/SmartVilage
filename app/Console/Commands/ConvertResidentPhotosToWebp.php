<?php

namespace App\Console\Commands;

use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Support\WebpConverter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ConvertResidentPhotosToWebp extends Command
{
    protected $signature = 'population:convert-photos-to-webp {--quality=80 : Kualitas WebP 1-100} {--max-dimension=800 : Dimensi maksimal lebar/tinggi}';

    protected $description = 'Konversi semua foto penduduk dan usulan perubahan yang ada ke format WebP terkompresi';

    public function handle(): int
    {
        $quality = (int) $this->option('quality');
        $maxDimension = (int) $this->option('max-dimension');

        $this->info("Memulai konversi foto penduduk ke format WebP (Kualitas: {$quality}, Maks: {$maxDimension}px)...");

        $residents = Resident::query()->whereNotNull('photo_path')->get();
        $this->info("Ditemukan {$residents->count()} data penduduk dengan foto.");

        $converted = 0;
        $skipped = 0;
        $failed = 0;

        $bar = $this->output->createProgressBar($residents->count());
        $bar->start();

        foreach ($residents as $resident) {
            $path = $resident->photo_path;

            if (empty($path)) {
                $skipped++;
                $bar->advance();
                continue;
            }

            if (str_ends_with(strtolower($path), '.webp')) {
                $skipped++;
                $bar->advance();
                continue;
            }

            if (! Storage::disk('local')->exists($path)) {
                $failed++;
                $bar->advance();
                continue;
            }

            try {
                $rawContent = Storage::disk('local')->get($path);
                $webpContent = WebpConverter::toWebp($rawContent, $maxDimension, $quality);

                if ($webpContent === null) {
                    $failed++;
                    $bar->advance();
                    continue;
                }

                $newPath = preg_replace('/\.[^.]+$/', '.webp', $path);

                Storage::disk('local')->put($newPath, $webpContent);

                if ($newPath !== $path) {
                    Storage::disk('local')->delete($path);
                }

                $resident->update(['photo_path' => $newPath]);
                $converted++;
            } catch (\Throwable $e) {
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Selesai mengonversi foto penduduk: {$converted} berhasil, {$skipped} dilewati, {$failed} gagal/hilang.");

        // Konversi foto pada PopulationChangeRequest jika ada
        $requests = PopulationChangeRequest::query()->whereNotNull('proposed_payload')->get();
        $reqConverted = 0;

        foreach ($requests as $req) {
            $proposed = $req->proposed_payload;
            if (isset($proposed['photo_path']) && ! str_ends_with(strtolower($proposed['photo_path']), '.webp')) {
                $oldReqPath = $proposed['photo_path'];
                if (Storage::disk('local')->exists($oldReqPath)) {
                    $raw = Storage::disk('local')->get($oldReqPath);
                    $webp = WebpConverter::toWebp($raw, $maxDimension, $quality);
                    if ($webp !== null) {
                        $newReqPath = preg_replace('/\.[^.]+$/', '.webp', $oldReqPath);
                        Storage::disk('local')->put($newReqPath, $webp);
                        if ($newReqPath !== $oldReqPath) {
                            Storage::disk('local')->delete($oldReqPath);
                        }
                        $proposed['photo_path'] = $newReqPath;
                        $req->update(['proposed_payload' => $proposed]);
                        $reqConverted++;
                    }
                }
            }
        }

        if ($reqConverted > 0) {
            $this->info("Berhasil mengonversi {$reqConverted} foto pada usulan perubahan data penduduk.");
        }

        return self::SUCCESS;
    }
}
