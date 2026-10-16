import { expect, test } from '@playwright/test';

test('jabatan desa mengikuti akun tanpa mengisi penempatan pejabat', async ({ page }) => {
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
    await expect(dialog.getByText('Jabatan dan desa mengikuti role akun.')).toBeVisible();
    await expect(dialog.getByText('Pejabat aktif')).toHaveCount(0);

    await dialog.getByRole('searchbox', { name: 'Akun penandatangan' }).fill('Kepala Desa Jampu');
    await page.locator('button[wire\\:click^="selectUser("]').filter({ hasText: 'Kepala Desa Jampu' }).click();
    await dialog.locator('input[type="file"]').setInputFiles({
        name: 'qr.png',
        mimeType: 'image/png',
        buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/xXcAAAAASUVORK5CYII=', 'base64'),
    });
    await expect(dialog.getByRole('img', { name: 'Pratinjau QR' })).toBeVisible();
    await dialog.getByRole('button', { name: 'Simpan QR' }).click();
    await expect(page.getByText('QR tanda tangan pejabat berhasil disimpan.')).toBeVisible();
    expect(serverErrors).toEqual([]);
});
