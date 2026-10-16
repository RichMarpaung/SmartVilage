import { expect, test, type Page } from '@playwright/test';
import { readFileSync } from 'node:fs';

async function signIn(page: Page, username: string) {
    await page.goto('/');
    await page.locator('input[name="login"]').fill(username);
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
}

test('dua logo tersimpan, tampil pada empat template dan PDF SKTM yang diterbitkan', async ({ page, browser }, testInfo) => {
    test.setTimeout(180_000);
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    await signIn(page, 'operator_desa');
    await page.goto('/dashboard?page=settings_letters');
    await page.getByRole('button', { name: 'Atur Template & Tata Letak' }).click();
    const form = page.getByRole('dialog');
    await form.getByRole('combobox', { name: 'Jumlah logo', exact: true }).selectOption('dual');
    await form.getByRole('combobox', { name: 'Logo kiri', exact: true }).selectOption('custom');
    await form.getByRole('combobox', { name: 'Logo kanan', exact: true }).selectOption('custom');
    // Distinct local PNG fixtures; the test does not depend on external assets.
    await form.locator('input[type="file"]').nth(0).setInputFiles({ name: 'logo-kiri.png', mimeType: 'image/png', buffer: readFileSync('node_modules/leaflet/dist/images/layers.png') });
    await form.locator('input[type="file"]').nth(1).setInputFiles({ name: 'logo-kanan.png', mimeType: 'image/png', buffer: readFileSync('node_modules/leaflet/dist/images/marker-icon.png') });
    await form.getByRole('spinbutton', { name: 'Ukuran logo kiri (mm)', exact: true }).fill('20');
    await form.getByRole('spinbutton', { name: 'Ukuran logo kanan (mm)', exact: true }).fill('16');
    await form.getByRole('button', { name: 'Simpan Template', exact: true }).click();
    await expect(form).toHaveCount(0);
    await page.reload();
    await page.getByRole('button', { name: 'Atur Template & Tata Letak' }).click();
    await expect(form.getByRole('combobox', { name: 'Jumlah logo', exact: true })).toHaveValue('dual');
    await expect(form.getByRole('spinbutton', { name: 'Ukuran logo kanan (mm)', exact: true })).toHaveValue('16');
    const preview = page.frameLocator('iframe[title="Pratinjau perubahan template kop"]');
    await expect(preview.getByAltText('Logo kiri', { exact: true })).toBeVisible();
    await expect(preview.getByAltText('Logo kanan', { exact: true })).toBeVisible();
    await form.getByRole('button', { name: 'Batal', exact: true }).click();
    await page.locator('summary').filter({ hasText: 'Lihat Pratinjau Surat' }).click();
    const saved = page.frameLocator('iframe[title="Pratinjau template surat tersimpan"]');
    const titles = { sktm: 'SURAT KETERANGAN TIDAK MAMPU', birth: 'SURAT KETERANGAN KELAHIRAN', death: 'SURAT KETERANGAN KEMATIAN', movement: 'SURAT KETERANGAN PINDAH KELUAR' };
    for (const [type, title] of Object.entries(titles)) {
        await page.getByRole('combobox', { name: 'Pratinjau jenis surat', exact: true }).selectOption(type);
        await expect(saved.getByRole('heading', { name: title, exact: true })).toBeVisible();
        const left = saved.getByAltText('Logo kiri', { exact: true });
        const right = saved.getByAltText('Logo kanan', { exact: true });
        await expect(left).toBeVisible();
        await expect(right).toBeVisible();
        await expect.poll(() => left.evaluate(img => (img as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);
        await expect.poll(() => right.evaluate(img => (img as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);
        const leftBox = await left.boundingBox();
        const rightBox = await right.boundingBox();
        expect(leftBox!.x).toBeLessThan(rightBox!.x);
        expect(leftBox!.width).toBeGreaterThan(rightBox!.width);
    }
    await page.screenshot({ path: testInfo.outputPath('kop-dua-logo.png'), fullPage: true });

    await page.goto('/dashboard?page=public_service_sktm');
    await page.getByRole('button', { name: 'Buat Draft', exact: true }).first().click();
    const draft = page.getByRole('dialog');
    await draft.getByRole('searchbox', { name: 'Penduduk pemohon', exact: true }).fill('7312');
    await page.locator('button[wire\\:click^="selectResident("]').first().click();
    await draft.getByRole('textbox', { name: 'Keperluan surat', exact: true }).fill('Keringanan biaya pendidikan - uji dua logo');
    await draft.getByRole('textbox', { name: 'Keterangan kondisi ekonomi', exact: true }).fill('Pendapatan keluarga tidak tetap.');
    await draft.getByRole('textbox', { name: 'Dasar keterangan / referensi pendukung', exact: true }).fill('Pengantar RT dan hasil verifikasi desa.');
    await draft.getByRole('button', { name: 'Simpan Draft', exact: true }).click();
    await page.getByRole('button', { name: 'Ajukan Pemeriksaan', exact: true }).click();

    const reviewerContext = await browser.newContext();
    const reviewer = await reviewerContext.newPage();
    await signIn(reviewer, 'kasi_pemerintahan');
    await reviewer.goto('/dashboard?page=public_service_sktm');
    await reviewer.getByRole('button', { name: 'Detail', exact: true }).first().click();
    await reviewer.getByRole('button', { name: 'Verifikasi & Lanjutkan', exact: true }).click();
    await reviewerContext.close();

    const signerContext = await browser.newContext();
    const signer = await signerContext.newPage();
    await signIn(signer, 'kepala_desa');
    await signer.goto('/dashboard?page=public_service_sktm');
    await signer.getByRole('button', { name: 'Detail', exact: true }).first().click();
    signer.on('dialog', dialog => dialog.accept());
    await signer.getByRole('button', { name: 'Setujui & Tanda Tangani', exact: true }).click();
    const pdfLink = signer.getByRole('link', { name: 'Unduh / Cetak SKTM', exact: true });
    await expect(pdfLink).toBeVisible();
    const pdfResponse = await signer.request.get((await pdfLink.getAttribute('href'))!);
    expect(pdfResponse.status()).toBe(200);
    expect(pdfResponse.headers()['content-type']).toContain('application/pdf');
    const pdf = await pdfResponse.body();
    expect(pdf.subarray(0, 5).toString()).toBe('%PDF-');
    expect((pdf.toString('latin1').match(/\/Subtype\s*\/Image/g) ?? []).length).toBeGreaterThanOrEqual(2);
    await testInfo.attach('SKTM dengan dua logo', { body: pdf, contentType: 'application/pdf' });
    await signerContext.close();
    expect(errors).toEqual([]);
});
