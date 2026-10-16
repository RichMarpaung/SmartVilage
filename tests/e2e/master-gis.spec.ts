import { expect, test } from '@playwright/test';

test('superadmin meninjau dan mengimpor batas GIS Master', async ({ page }) => {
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
    await page.goto('/dashboard?page=master_gis');
    await expect(page.getByRole('heading', { name: 'Peta Batas Wilayah' })).toBeVisible();

    await page.getByRole('searchbox', { name: 'Cari wilayah' }).fill('Sulawesi Selatan');
    const row = page.getByRole('row').filter({ hasText: 'Sulawesi Selatan' });
    await row.getByRole('button', { name: 'Impor GeoJSON' }).click();
    const file = Buffer.from(JSON.stringify({
        type: 'FeatureCollection',
        features: [{ type: 'Feature', properties: { KODE_WILAYAH: '73' }, geometry: {
            type: 'Polygon', coordinates: [[[119.5, -5], [120, -5], [120, -4.5], [119.5, -5]]],
        } }],
    }));
    await page.locator('input[type="file"]').setInputFiles({ name: 'sulsel.geojson', mimeType: 'application/geo+json', buffer: file });
    await page.getByRole('button', { name: 'Pratinjau Batas' }).click();
    await expect(page.getByText('Periksa bentuk batas pada peta.')).toBeVisible();
    await expect(page.locator('.leaflet-interactive').first()).toBeVisible();
    await page.getByPlaceholder('Contoh: Badan Informasi Geospasial').fill('Badan Informasi Geospasial');
    await page.getByPlaceholder('Contoh: Juni 2026').fill('Juni 2026');
    await page.getByPlaceholder('https://data.go.id/dataset/...').fill('https://data.go.id/dataset/dataset/peta-batas-administrasi-provinsi-dan-kabupaten-kota');
    await page.getByRole('button', { name: 'Simpan Versi Baru' }).click();
    await expect(page.getByText(/Batas SULAWESI SELATAN disimpan sebagai versi 1/)).toBeVisible();
    await expect(page.getByRole('dialog').getByText(/Edisi Juni 2026/)).toBeVisible();
    await expect(page.locator('.leaflet-interactive').first()).toBeVisible();
    await page.getByRole('button', { name: 'Tutup' }).click();
    await page.getByRole('button', { name: 'Kabupaten/Kota', exact: true }).click();
    await expect(page.getByRole('columnheader', { name: 'Kabupaten/Kota' })).toBeVisible();
    await page.getByRole('button', { name: 'Kecamatan', exact: true }).click();
    await expect(page.getByRole('columnheader', { name: 'Kecamatan' })).toBeVisible();
    await page.getByRole('button', { name: 'Desa', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Wilayah & Peta Desa' })).toBeVisible();
    expect(errors).toEqual([]);
});
