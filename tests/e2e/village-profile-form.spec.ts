import { expect, test } from '@playwright/test';

test('form profil desa tetap muat di layar dan menampilkan validasi', async ({ page }) => {
    await page.goto('/');
    await page.locator('input[name="login"]').fill('operator_desa');
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);

    for (const width of [390, 850, 1280]) {
        await page.setViewportSize({ width, height: 740 });
        await page.goto('/dashboard?page=settings_profile');
        await page.getByRole('button', { name: 'Ubah Profil' }).click();

        const dialog = page.getByRole('dialog', { name: 'Perbarui Profil Desa' });
        await expect(dialog).toBeVisible();
        const bounds = await dialog.boundingBox();
        expect(bounds).not.toBeNull();
        expect(bounds!.x).toBeGreaterThanOrEqual(0);
        expect(bounds!.x + bounds!.width).toBeLessThanOrEqual(width + 1);
        await expect(dialog.getByText('Logo Desa')).toBeVisible();
        await expect(dialog.getByRole('button', { name: 'Simpan Profil' })).toBeVisible();

        if (width === 390) {
            await dialog.locator('input[wire\\:model="form.website"]').fill('alamat-tidak-valid');
            await dialog.getByRole('button', { name: 'Simpan Profil' }).click();
            await expect(dialog.getByRole('alert')).toContainText('Website harus berupa tautan yang valid (contoh: https://contoh.id).');
        }
        if (width === 1280) {
            await dialog.getByRole('button', { name: 'Simpan Profil' }).click();
            await expect(page.getByText('Profil desa berhasil disimpan dan langsung aktif.')).toBeVisible();
            await expect(page.getByRole('button', { name: 'Ajukan ke Kepala Desa' })).toHaveCount(0);
        }
    }
});
