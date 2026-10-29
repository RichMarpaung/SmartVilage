import { defineConfig } from '@playwright/test';
import base from './playwright.config';

export default defineConfig({
    ...base,
    workers: 1,
    testMatch: ['document-bug-fixes.spec.ts', 'population-region-filters.spec.ts', 'village-tax-gis.spec.ts', 'validation-messages.spec.ts'],
    grep: /RW membuka|draf pengaduan berpindah|keluarga penerima dan|registrasi perbaikan|tile peta|polygon digambar|tanah kas desa|filter wilayah|peta pajak|anggota KK/,
    outputDir: '/private/tmp/smart-village-document-fixes',
    reporter: [['list'], ['json', { outputFile: '/private/tmp/smart-village-document-fixes.json' }]],
});
