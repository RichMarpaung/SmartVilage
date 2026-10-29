import { defineConfig } from '@playwright/test';
import base from './playwright.config';

export default defineConfig({
    ...base,
    workers: 1,
    testMatch: ['document-workflows.spec.ts', 'citizen-registration.spec.ts', 'updated-document-workflows.spec.ts'],
    use: { ...base.use, trace: 'on' },
    outputDir: '/private/tmp/smart-village-workflows',
    reporter: [
        ['list'],
        ['json', { outputFile: '/private/tmp/smart-village-workflows.json' }],
        ['html', { outputFolder: '/private/tmp/smart-village-workflows-report', open: 'never' }],
    ],
});
