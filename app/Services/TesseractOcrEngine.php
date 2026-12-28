<?php

namespace App\Services;

use App\Contracts\OcrEngine;
use RuntimeException;
use Symfony\Component\Process\Process;

class TesseractOcrEngine implements OcrEngine
{
    public function recognize(string $path, string $mimeType, string $languages): array
    {
        if ($mimeType === 'application/pdf') {
            return $this->recognizePdf($path, $languages);
        }

        $preparedPath = $this->prepareImageForOcr($path);
        $targetPath = $preparedPath ?? $path;

        try {
            $timeout = max(5, min((int) config('administration.ocr.timeout', 15), 15));
            $process = new Process([
                config('administration.ocr.tesseract_binary'),
                $targetPath,
                'stdout',
                '-l', $languages,
                '--psm', '6',
            ]);
            $process->setTimeout($timeout);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Tesseract OCR gagal memproses gambar.');
            }

            return ['text' => trim($process->getOutput()), 'confidence' => null, 'searchable_pdf_path' => null];
        } finally {
            if ($preparedPath !== null && is_file($preparedPath)) {
                @unlink($preparedPath);
            }
        }
    }

    private function prepareImageForOcr(string $path): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! @is_file($path)) {
            return null;
        }

        $info = @getimagesize($path);
        if (! $info) {
            return null;
        }

        [$width, $height] = $info;
        $maxDimension = 1400;

        if ($width <= $maxDimension && $height <= $maxDimension) {
            return null;
        }

        $raw = @file_get_contents($path);
        if (! $raw) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if (! $image) {
            return null;
        }

        if ($width >= $height) {
            $newWidth = $maxDimension;
            $newHeight = (int) round(($height / $width) * $maxDimension);
        } else {
            $newHeight = $maxDimension;
            $newWidth = (int) round(($width / $height) * $maxDimension);
        }

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($resized, 255, 255, 255);
        imagefill($resized, 0, 0, $white);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        $tempPath = sys_get_temp_dir().'/smart-village-ocr-img-'.bin2hex(random_bytes(8)).'.jpg';
        $saved = @imagejpeg($resized, $tempPath, 82);
        imagedestroy($resized);

        return $saved && is_file($tempPath) ? $tempPath : null;
    }

    public function available(): bool
    {
        foreach ([config('administration.ocr.tesseract_binary'), config('administration.ocr.ocrmypdf_binary')] as $binary) {
            $process = new Process([$binary, '--version']);
            $process->setTimeout(10);
            $process->run();
            if (! $process->isSuccessful()) {
                return false;
            }
        }

        return true;
    }

    private function recognizePdf(string $path, string $languages): array
    {
        $workDirectory = sys_get_temp_dir().'/smart-village-ocr-'.bin2hex(random_bytes(8));
        if (! mkdir($workDirectory, 0700, true) && ! is_dir($workDirectory)) {
            throw new RuntimeException('Direktori kerja OCR tidak dapat dibuat.');
        }
        $output = $workDirectory.'/searchable.pdf';
        $sidecar = $workDirectory.'/result.txt';
        $process = new Process([
            config('administration.ocr.ocrmypdf_binary'), '--language', $languages,
            '--deskew', '--rotate-pages', '--sidecar', $sidecar, $path, $output,
        ]);
        $process->setTimeout(config('administration.ocr.timeout'));
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'OCRmyPDF gagal memproses dokumen.');
        }

        return [
            'text' => is_file($sidecar) ? trim((string) file_get_contents($sidecar)) : '',
            'confidence' => null,
            'searchable_pdf_path' => $output,
        ];
    }
}
