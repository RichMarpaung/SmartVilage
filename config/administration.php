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
    'maps' => [
        'tile_url' => env('MAP_TILE_URL', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        'default_latitude' => (float) env('MAP_DEFAULT_LATITUDE', -2.5),
        'default_longitude' => (float) env('MAP_DEFAULT_LONGITUDE', 118),
        'default_zoom' => (int) env('MAP_DEFAULT_ZOOM', 5),
    ],
];
