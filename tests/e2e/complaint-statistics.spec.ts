import { expect, test } from '@playwright/test';

test('grafik dashboard pengaduan berubah setelah pengaduan diajukan dan desa dipilih', async ({ page, browser }) => {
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

    await page.goto('/dashboard?page=complaint_dashboard');
    const charts = page.getByRole('region', { name: 'Grafik statistik pengaduan' });
    await expect(charts.getByRole('heading', { name: 'Tren Pengaduan' })).toBeVisible();
    await expect(charts.getByRole('heading', { name: 'Status Pengaduan' })).toBeVisible();
    await expect(charts).toContainText('Komposisi 0 pengaduan');

    await page.goto('/dashboard?page=complaint_list');
    await page.getByRole('button', { name: 'Buat Pengaduan' }).first().click();
    const form = page.getByRole('dialog');
    await form.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Infrastruktur' });
    await form.getByRole('textbox', { name: 'Judul', exact: true }).fill('Laporan statistik Playwright');
    await form.getByRole('textbox', { name: 'Uraian lengkap' }).fill('Kerusakan jalan perlu diperiksa petugas desa.');
    await form.getByRole('textbox', { name: 'Lokasi kejadian' }).fill('Jalan lingkungan Desa Jampu');
    await form.getByRole('button', { name: 'Simpan Draf' }).click();
    await expect(form).toHaveCount(0);

    await page.goto('/dashboard?page=complaint_dashboard');
    await expect(charts).toContainText('Komposisi 0 pengaduan');
    const row = page.getByRole('row').filter({ hasText: 'Laporan statistik Playwright' });
    await row.getByRole('button', { name: 'Ajukan' }).click();
    await expect(row).toContainText('Diajukan');
    await expect(charts).toContainText('Komposisi 1 pengaduan');
    await expect(charts.locator('[title$="1 pengaduan"]')).toHaveCount(1);

    const adminContext = await browser.newContext();
    const admin = await adminContext.newPage();
    admin.on('pageerror', error => errors.push(error.message));
    await admin.goto('/');
    await admin.locator('input[name="login"]').fill('super_admin');
    await admin.locator('input[name="password"]').fill('password');
    await admin.locator('button[type="submit"]').click();
    await expect(admin).toHaveURL(/\/dashboard/);
    await admin.goto('/dashboard?page=complaint_dashboard');
    const adminCharts = admin.getByRole('region', { name: 'Grafik statistik pengaduan' });
    await expect(adminCharts).toContainText('Komposisi 1 pengaduan');
    const villageSearch = admin.getByRole('searchbox', { name: 'Desa' });
    await villageSearch.fill('Pattojo');
    await admin.locator('button[wire\\:click^="selectVillage("]').filter({ hasText: 'Pattojo', visible: true }).first().click();
    await expect(adminCharts).toContainText('Komposisi 0 pengaduan');
    await villageSearch.fill('Jampu');
    await admin.locator('button[wire\\:click^="selectVillage("]').filter({ hasText: 'Jampu', visible: true }).first().click();
    await expect(adminCharts).toContainText('Komposisi 1 pengaduan');

    expect(errors).toEqual([]);
    await adminContext.close();
});
