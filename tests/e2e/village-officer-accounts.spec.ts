import { expect, test } from '@playwright/test';
import { readFileSync } from 'node:fs';

test('QR mengikuti jabatan akun dan muncul pada surat yang ditandatangani', async ({ page, browser }) => {
    test.setTimeout(180_000);
    const serverErrors: string[] = [];
    page.on('response', (response) => {
        if (response.status() >= 500) serverErrors.push(`${response.status()} ${response.url()}`);
    });

    await page.goto('/');
    await page.locator('input[name="login"]').fill('operator_desa');
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);

    await page.goto('/dashboard?page=settings_profile');
    await expect(page.getByText('Kepala Desa Jampu')).toBeVisible();

    await page.goto('/dashboard?page=administration_government');
    await expect(page.getByText('Kepala Desa Jampu')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Tambah Pejabat' })).toHaveCount(0);

    await page.goto('/dashboard?page=settings_letters');
    await page.getByRole('button', { name: 'Tambah QR Pejabat' }).first().click();
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByRole('searchbox', { name: 'Akun penandatangan' })).toHaveCount(0);
    await dialog.getByRole('combobox', { name: 'Jabatan penandatangan' }).selectOption('kepala_desa');
    await expect(dialog.getByText('Kepala Desa Jampu')).toBeVisible();
    await dialog.locator('input[type="file"]').setInputFiles({
        name: 'qr.png',
        mimeType: 'image/png',
        buffer: readFileSync('node_modules/leaflet/dist/images/marker-icon.png'),
    });
    await expect(dialog.getByRole('img', { name: 'Pratinjau QR' })).toBeVisible();
    await dialog.getByRole('button', { name: 'Simpan QR' }).click();
    await expect(page.getByText('QR tanda tangan pejabat berhasil disimpan.')).toBeVisible();

    await page.goto('/dashboard?page=public_service_sktm');
    await page.getByRole('button', { name: 'Buat Draft', exact: true }).first().click();
    const draft = page.getByRole('dialog');
    await draft.getByRole('searchbox', { name: 'Penduduk pemohon', exact: true }).fill('7312');
    await page.locator('button[wire\\:click^="selectResident("]').first().click();
    await draft.getByRole('textbox', { name: 'Keperluan surat', exact: true }).fill('Uji QR sesuai jabatan');
    await draft.getByRole('textbox', { name: 'Keterangan kondisi ekonomi', exact: true }).fill('Pendapatan keluarga tidak tetap.');
    await draft.getByRole('textbox', { name: 'Dasar keterangan / referensi pendukung', exact: true }).fill('Pengantar RT dan hasil verifikasi desa.');
    await draft.getByRole('button', { name: 'Simpan Draft', exact: true }).click();
    await page.getByRole('button', { name: 'Ajukan Pemeriksaan', exact: true }).click();

    const reviewerContext = await browser.newContext();
    const reviewer = await reviewerContext.newPage();
    await reviewer.goto('/');
    await reviewer.locator('input[name="login"]').fill('kasi_pemerintahan');
    await reviewer.locator('input[name="password"]').fill('password');
    await reviewer.locator('button[type="submit"]').click();
    await expect(reviewer).toHaveURL(/\/dashboard/);
    await reviewer.goto('/dashboard?page=public_service_sktm');
    await reviewer.getByRole('button', { name: 'Detail', exact: true }).first().click();
    await reviewer.getByRole('button', { name: 'Verifikasi & Lanjutkan', exact: true }).click();
    await reviewerContext.close();

    const signerContext = await browser.newContext();
    const signer = await signerContext.newPage();
    await signer.goto('/');
    await signer.locator('input[name="login"]').fill('kepala_desa');
    await signer.locator('input[name="password"]').fill('password');
    await signer.locator('button[type="submit"]').click();
    await expect(signer).toHaveURL(/\/dashboard/);
    await signer.goto('/dashboard?page=settings_letters');
    await signer.getByRole('button', { name: 'Tambah QR Pejabat' }).first().click();
    const ownQr = signer.getByRole('dialog');
    await expect(ownQr.getByRole('combobox', { name: 'Jabatan penandatangan' })).toHaveCount(0);
    await expect(ownQr.getByText('Kepala Desa Jampu')).toBeVisible();
    await ownQr.getByRole('button', { name: 'Batal' }).click();
    await signer.goto('/dashboard?page=public_service_sktm');
    await signer.getByRole('button', { name: 'Detail', exact: true }).first().click();
    signer.on('dialog', dialog => dialog.accept());
    await signer.getByRole('button', { name: 'Setujui & Tanda Tangani', exact: true }).click();
    const pdfLink = signer.getByRole('link', { name: 'Unduh / Cetak SKTM', exact: true });
    await expect(pdfLink).toBeVisible();
    const pdfResponse = await signer.request.get((await pdfLink.getAttribute('href'))!);
    expect(pdfResponse.status()).toBe(200);
    const pdf = await pdfResponse.body();
    expect(pdf.subarray(0, 5).toString()).toBe('%PDF-');
    expect((pdf.toString('latin1').match(/\/Subtype\s*\/Image/g) ?? []).length).toBeGreaterThanOrEqual(1);
    await signerContext.close();
    expect(serverErrors).toEqual([]);
});
