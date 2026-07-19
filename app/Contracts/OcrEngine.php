<?php

namespace App\Contracts;

interface OcrEngine
{
    /** @return array{text: string, confidence: ?float, searchable_pdf_path: ?string} */
    public function recognize(string $path, string $mimeType, string $languages): array;

    public function available(): bool;
}
