import { defineConfig } from '@playwright/test';
import base from './playwright.config';

export default defineConfig({
    ...base,
    workers: 1,
    testMatch: ['**/validation-messages.spec.ts', '**/application-navigation.spec.ts', '**/village-profile-form.spec.ts'],
    grep: /pesan validasi|anggota KK|form profil desa|can open every permitted application page|kolom dinamis|kop surat|BUM Desa/,
    outputDir: '/private/tmp/smart-village-validation-final',
    reporter: [
        ['list'],
        ['json', { outputFile: '/private/tmp/smart-village-validation-final.json' }],
        ['html', { outputFolder: '/private/tmp/smart-village-validation-report', open: 'never' }],
    ],
});
