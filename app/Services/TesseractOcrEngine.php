<?php

namespace App\Services;

use App\Contracts\OcrEngine;
use RuntimeException;
use Symfony\Component\Process\Process;
use thiagoalessio\TesseractOCR\TesseractOCR;

class TesseractOcrEngine implements OcrEngine
{
    public function recognize(string $path, string $mimeType, string $languages): array
    {
        if ($mimeType === 'application/pdf') {
            return $this->recognizePdf($path, $languages);
        }

        $ocr = (new TesseractOCR($path))
            ->executable(config('administration.ocr.tesseract_binary'))
            ->lang(...explode('+', $languages))
            ->psm(6);

        return ['text' => trim($ocr->run()), 'confidence' => null, 'searchable_pdf_path' => null];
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
