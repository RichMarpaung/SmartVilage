<?php

namespace App\Support;

class OcrMetadataExtractor
{
    public function extract(string $text): array
    {
        $suggestions = [];
        if (preg_match('/(?:Nomor|No\.?)[\s:]+([^\r\n]+)/iu', $text, $match)) {
            $suggestions['document_number'] = trim($match[1]);
        }
        if (preg_match('/(?:Perihal|Hal)[\s:]+([^\r\n]+)/iu', $text, $match)) {
            $suggestions['subject'] = trim($match[1]);
        }
        if (preg_match('/\b(\d{1,2})[\s\/-](Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember|\d{1,2})[\s\/-](\d{4})\b/iu', $text, $match)) {
            $suggestions['document_date_text'] = trim($match[0]);
        }

        return $suggestions;
    }
}
