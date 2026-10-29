import { expect, test } from '@playwright/test';
import { mapTile } from './helpers/map-tiles';

test('peta pajak dan pemilih koordinat tetap sinkron setelah form dibuka ulang', async ({ page }) => {
    await page.route(/tile\.openstreetmap\.org/, route => route.fulfill({ contentType: 'image/png', body: mapTile }));
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    await page.locator('input[name="login"]').fill('operator_desa');
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
    await page.goto('/dashboard?page=administration_revenues');
    await page.getByRole('button', { name: 'Peta Objek', exact: true }).click();
    await expect(page.locator('.leaflet-container')).toBeVisible();
    await expect(page.locator('[role="status"]').filter({ hasText: /objek pada area|Belum ada objek/ })).toBeVisible();
    await page.getByRole('button', { name: 'Objek Pajak', exact: true }).click();
    await page.getByRole('button', { name: '+ Tambah Objek', exact: true }).click();
    const map = page.locator('.leaflet-container');
    await expect(map).toBeVisible();
    await map.click({ position: { x: 180, y: 160 } });
    const latitude = page.locator('input[wire\\:model\\.live\\.debounce\\.300ms="object.latitude"]');
    const longitude = page.locator('input[wire\\:model\\.live\\.debounce\\.300ms="object.longitude"]');
    await expect(latitude).not.toHaveValue('');
    await expect(longitude).not.toHaveValue('');
    await latitude.fill('-4.2000000');
    await longitude.fill('120.1000000');
    await expect(page.locator('.leaflet-marker-icon')).toBeVisible();
    await expect.poll(() => map.evaluate(element => {
        const data = (window as any).Alpine.$data(element.parentElement);
        return data.marker?.getLatLng().lat;
    })).toBe(-4.2);
    await page.getByRole('button', { name: 'Batal', exact: true }).click();
    await page.getByRole('button', { name: '+ Tambah Objek', exact: true }).click();
    await expect(latitude).toHaveValue('');
    await expect(page.locator('.leaflet-marker-icon')).toHaveCount(0);
    expect(errors).toEqual([]);
});
