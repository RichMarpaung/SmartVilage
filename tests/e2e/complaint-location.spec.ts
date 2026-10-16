import { expect, test } from '@playwright/test';

test('titik kejadian dipilih pada peta, otomatis diperbesar, dan tampil pada detail', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', response => {
        if (response.status() >= 500) errors.push(`HTTP ${response.status()}: ${response.url()}`);
    });

    await page.goto('/');
    await page.locator('input[name="login"]').fill('operator_desa');
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
    await page.goto('/dashboard?page=complaint_list');
    await page.getByRole('button', { name: 'Buat Pengaduan' }).first().click();

    const form = page.getByRole('dialog');
    await form.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Infrastruktur' });
    await form.getByRole('textbox', { name: 'Judul', exact: true }).fill('Lokasi kejadian Playwright');
    await form.getByRole('textbox', { name: 'Uraian lengkap' }).fill('Jalan lingkungan rusak dan perlu pemeriksaan.');
    await form.getByRole('textbox', { name: 'Lokasi kejadian', exact: true }).fill('Dekat balai desa.');
    const location = form.getByRole('region', { name: 'Koordinat lokasi kejadian' });
    const map = location.locator('[x-ref="map"]');
    await expect(map.locator('.leaflet-control-zoom-in')).toBeVisible();
    await map.click({ position: { x: 160, y: 120 } });
    await expect(location.getByRole('spinbutton', { name: 'Latitude' })).not.toHaveValue('');
    await expect(location.getByRole('spinbutton', { name: 'Longitude' })).not.toHaveValue('');
    const zoom = await location.locator('[x-data^="leafletCoordinatePicker"]').evaluate(element =>
        (window as any).Alpine.$data(element).map.getZoom(),
    );
    expect(zoom).toBeGreaterThanOrEqual(16);

    const latitude = await location.getByRole('spinbutton', { name: 'Latitude' }).inputValue();
    const longitude = await location.getByRole('spinbutton', { name: 'Longitude' }).inputValue();
    await form.getByRole('button', { name: 'Simpan Draf' }).click();
    await expect(form).toHaveCount(0);
    const row = page.getByRole('row').filter({ hasText: 'Lokasi kejadian Playwright' });
    await row.getByRole('button', { name: 'Detail' }).click();
    const detail = page.getByRole('dialog');
    await expect(detail.getByRole('region', { name: 'Lokasi kejadian pengaduan' })).toContainText(`${latitude}, ${longitude}`);
    await expect(detail.getByRole('region', { name: 'Lokasi kejadian pengaduan' }).locator('.leaflet-marker-icon')).toBeVisible();
    expect(errors).toEqual([]);
});
