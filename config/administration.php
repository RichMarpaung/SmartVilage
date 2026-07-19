<?php

return [
    'ocr' => [
        'tesseract_binary' => env('OCR_TESSERACT_BINARY', 'tesseract'),
        'ocrmypdf_binary' => env('OCR_MY_PDF_BINARY', 'ocrmypdf'),
        'languages' => env('OCR_LANGUAGES', 'ind+eng'),
        'timeout' => (int) env('OCR_TIMEOUT', 300),
        'max_attempts' => (int) env('OCR_MAX_ATTEMPTS', 3),
    ],
    'default_retention_years' => (int) env('ADMINISTRATION_RETENTION_YEARS', 5),
];
