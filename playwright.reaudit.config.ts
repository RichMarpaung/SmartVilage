import { defineConfig } from '@playwright/test';
import base from './playwright.document-findings.config';

export default defineConfig({
    ...base,
    testMatch: [...base.testMatch as string[], 'application-navigation.spec.ts', 'village-profile-form.spec.ts'],
    grep: /RW membuka|draf pengaduan berpindah|keluarga penerima dan|pencarian keluarga|registrasi perbaikan|tile peta|polygon digambar|tanah kas desa|filter wilayah|peta pajak|anggota KK|layar kecil|can open every permitted application page|form profil desa/,
    outputDir: '/private/tmp/smart-village-reaudit',
    reporter: [['list'], ['json', { outputFile: '/private/tmp/smart-village-reaudit.json' }]],
});
