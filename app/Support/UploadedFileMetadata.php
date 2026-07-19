<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class UploadedFileMetadata
{
    public static function capture(UploadedFile $file): array
    {
        return [
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
        ];
    }
}
