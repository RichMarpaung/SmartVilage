import { expect, test, type Page } from '@playwright/test';
import { resolve } from 'node:path';

async function signIn(page: Page, username: string): Promise<void> {
    await page.goto('/');
    await page.locator('input[name="login"]').fill(username);
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
}

async function openFamilyDeciles(page: Page): Promise<void> {
    await page.goto('/dashboard?page=population_family_cards');
    await page.getByRole('button', { name: 'Detail', exact: true }).first().click();
    await page.getByRole('button', { name: 'Data Dasar Keluarga', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Desil Keluarga' })).toBeVisible();
}

test('desil keluarga dicatat dengan bukti dan diverifikasi oleh petugas berbeda', async ({ page, browser }, testInfo) => {
    const failures: string[] = [];
    page.on('pageerror', (error) => failures.push(error.message));
    page.on('response', (response) => {
        if (response.status() >= 500) failures.push(`HTTP ${response.status()}: ${response.url()}`);
    });

    await signIn(page, 'operator_desa');
    await openFamilyDeciles(page);
    await expect(page.getByText('Belum ada catatan desil terverifikasi')).toBeVisible();
    await page.getByRole('button', { name: 'Catat Desil' }).click();

    const form = page.getByRole('dialog').filter({ hasText: 'Catat Desil Keluarga' });
    const decile = form.locator('select[wire\\:model="decileForm.decile"]');
    await expect(decile.locator('option')).toHaveCount(11);
    await expect(decile.locator('option[value="10"]')).toHaveCount(1);

    await form.getByRole('textbox', { name: 'Instansi atau nama sumber' }).fill('Dinas Sosial');
    await form.getByRole('textbox', { name: 'Versi atau periode sumber' }).fill('2026 versi 3');
    await form.getByRole('textbox', { name: 'Nomor referensi' }).fill('E2E-DESIL-001');

    await expect(form.getByRole('button', { name: 'Simpan Catatan' })).toBeDisabled();
    let releaseUpload!: () => void;
    const uploadGate = new Promise<void>((resolve) => { releaseUpload = resolve; });
    await page.route('**/upload-file*', async (route) => {
        await uploadGate;
        await route.continue();
    });
    const uploaded = page.waitForResponse((response) => response.url().includes('/upload-file') && response.ok());
    await form.locator('input[type="file"]').setInputFiles(resolve('_doc/3. MODUL ADMINISTRASI KEPENDUDUKAN.docx.pdf'));
    await expect(form.getByText('Mengunggah bukti…')).toBeVisible();
    await expect(form.getByRole('button', { name: 'Simpan Catatan' })).toBeDisabled();
    releaseUpload();
    await uploaded;
    await page.unroute('**/upload-file*');

    await expect(form.getByText('Siap disimpan:')).toBeVisible();
    await decile.selectOption('10');
    await page.setViewportSize({ width: 1280, height: 1000 });
    await form.screenshot({ path: testInfo.outputPath('desil-formulaire.png') });
    await form.getByRole('button', { name: 'Simpan Catatan' }).click();
    await expect(form).toHaveCount(0);
    await expect(page.getByText('Catatan desil disimpan dan menunggu verifikasi.')).toBeVisible();
    await expect(page.getByText('Belum ada desil terverifikasi')).toBeVisible();

    await expect(page.getByText('Anda mencatat data ini. Verifikasi harus dilakukan oleh petugas lain.')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Periksa', exact: true })).toHaveCount(0);

    await page.setViewportSize({ width: 390, height: 1400 });
    const decileSection = page.locator('section').filter({ has: page.getByRole('heading', { name: 'Desil Keluarga', exact: true }) }).last();
    await decileSection.screenshot({ path: testInfo.outputPath('desil-mobile.png') });
    const sectionSize = await decileSection.boundingBox();
    expect(sectionSize!.width).toBeLessThanOrEqual(390);
    await page.setViewportSize({ width: 1280, height: 1400 });
    await page.locator('section').filter({ has: page.getByRole('heading', { name: 'Desil Keluarga', exact: true }) }).last().screenshot({ path: testInfo.outputPath('desil-menunggu-verifikasi.png') });

    const reviewer = await browser.newPage();
    try {
        await signIn(reviewer, 'kasi_pemerintahan');
        await openFamilyDeciles(reviewer);
        await reviewer.getByRole('button', { name: 'Periksa' }).click();
        const review = reviewer.getByRole('dialog').filter({ hasText: 'Periksa Catatan Desil' });
        const proofUrl = await review.getByRole('link', { name: 'Lihat PDF Bukti' }).getAttribute('href');
        expect(proofUrl).toBeTruthy();
        const proof = await reviewer.request.get(proofUrl!);
        expect(proof.status()).toBe(200);
        expect(proof.headers()['content-type']).toContain('application/pdf');

        await review.getByRole('button', { name: 'Verifikasi' }).click();
        await expect(review).toHaveCount(0);
        await expect(reviewer.getByText('Desil terverifikasi terbaru').locator('..')).toContainText('Desil 10');
    } finally {
        await reviewer.close();
    }

    expect(failures, failures.join('\n')).toEqual([]);
});
