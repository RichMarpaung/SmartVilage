import { expect, test } from '@playwright/test';

test('superadmin mengatur logo provinsi dan kabupaten dari Pengaturan', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', response => {
        if (response.status() >= 500) errors.push(`HTTP ${response.status()}: ${response.url()}`);
    });

    await page.goto('/');
    await page.locator('input[name="login"]').fill('super_admin');
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
    await page.goto('/dashboard?page=settings_overview');
    await page.getByRole('link', { name: /Logo Provinsi & Kabupaten\/Kota/ }).click();
    await expect(page.getByRole('heading', { name: 'Logo Provinsi & Kabupaten/Kota' })).toBeVisible();

    const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y3fn6QAAAAASUVORK5CYII=', 'base64');
    for (const [type, search, label] of [
        ['Provinsi', 'Sulawesi Selatan', 'Sulawesi Selatan'],
        ['Kabupaten/Kota', 'Soppeng', 'Soppeng'],
    ]) {
        await page.getByRole('button', { name: type, exact: true }).click();
        await page.getByRole('searchbox', { name: `Cari ${type.toLowerCase()}` }).fill(search);
        await page.locator('button[wire\\:click^="selectRegion("]').filter({ hasText: label, visible: true }).first().click();
        await page.locator('input[type="file"]').setInputFiles({ name: 'logo.png', mimeType: 'image/png', buffer: png });
        await page.getByRole('button', { name: 'Simpan Logo' }).click();
        await expect(page.getByText('Logo wilayah berhasil disimpan.')).toBeVisible();
        await expect(page.getByRole('img', { name: new RegExp(`Logo ${label}`, 'i') })).toBeVisible();
    }
    await page.getByRole('button', { name: 'Keluar dari DesaHub' }).click();
    await page.locator('input[name="login"]').fill('admin_kabupaten');
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole('img', { name: 'Logo Kabupaten SOPPENG' })).toBeVisible();
    expect(errors).toEqual([]);
});
