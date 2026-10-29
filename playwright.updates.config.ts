import { defineConfig } from '@playwright/test';
import base from './playwright.config';

export default defineConfig({
    ...base,
    workers: 1,
    testMatch: ['updated-document-workflows.spec.ts'],
    use: { ...base.use, trace: 'on' },
    outputDir: '/private/tmp/smart-village-document-updates',
    reporter: [['list'], ['json', { outputFile: '/private/tmp/smart-village-document-updates.json' }],
        ['html', { outputFolder: '/private/tmp/smart-village-document-updates-report', open: 'never' }]],
});
