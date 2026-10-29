import { expect, test, type Page } from '@playwright/test';

test.setTimeout(60_000);
test.beforeEach(({ page }) => page.setDefaultTimeout(12_000));

async function signIn(page: Page, username: string) {
    await page.goto('/');
    await page.locator('input[name="login"]').fill(username);
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
    await page.goto('/dashboard?page=population_residents');
}

async function selectRegion(page: Page, label: string, name: string) {
    await page.getByRole('searchbox', { name: `Filter ${label}`, exact: true }).fill(name);
    await page.locator('[wire\\:click^="selectRegionFilter("]')
        .filter({ has: page.getByText(name, { exact: true }), visible: true }).first().click();
    await expect(page.getByRole('searchbox', { name: `Filter ${label}`, exact: true })).toHaveValue(name);
}

for (const width of [390, 1280]) {
    test(`filter wilayah Super Admin berjenjang dan menghapus pilihan turunan (${width}px)`, async ({ page }, info) => {
        await page.setViewportSize({ width, height: 900 });
        const failures: string[] = [];
        page.on('pageerror', error => failures.push(error.message));
        page.on('response', response => { if (response.status() >= 500) failures.push(`${response.status()} ${response.url()}`); });
        await signIn(page, 'super_admin');
        await expect(page.getByRole('searchbox', { name: 'Filter Provinsi', exact: true })).toBeVisible();
        await expect(page.getByRole('combobox', { name: 'Filter dusun', exact: true })).toHaveCount(0);
        await selectRegion(page, 'Provinsi', 'SULAWESI SELATAN');
        await selectRegion(page, 'Kabupaten/Kota', 'SOPPENG');
        await selectRegion(page, 'Kecamatan', 'Liliraja');
        await selectRegion(page, 'Desa/Kelurahan', 'Jampu');
        await expect(page.getByRole('combobox', { name: 'Filter dusun', exact: true })).toBeVisible();
        await expect(page.locator('table tbody')).toContainText('Penduduk Contoh Jampu');
        for (const input of await page.getByRole('searchbox', { name: /^Filter / }).all()) {
            const bounds = await input.boundingBox();
            expect(bounds!.x).toBeGreaterThanOrEqual(0);
            expect(bounds!.x + bounds!.width).toBeLessThanOrEqual(width + 1);
        }
        await page.screenshot({ path: info.outputPath('filter-wilayah-terpilih.png'), fullPage: true });
        await selectRegion(page, 'Provinsi', 'BALI');
        await expect(page.getByRole('searchbox', { name: 'Filter Kabupaten/Kota', exact: true })).toHaveValue('');
        await expect(page.getByRole('searchbox', { name: 'Filter Kecamatan', exact: true })).toHaveCount(0);
        await expect(page.getByRole('searchbox', { name: 'Filter Desa/Kelurahan', exact: true })).toHaveCount(0);
        await expect(page.getByRole('combobox', { name: 'Filter dusun', exact: true })).toHaveCount(0);
        await expect(page.locator('table tbody')).not.toContainText('Penduduk Contoh Jampu');
        await page.getByRole('button', { name: 'Reset filter wilayah', exact: true }).click();
        await expect(page.getByRole('searchbox', { name: 'Filter Provinsi', exact: true })).toHaveValue('');
        await expect(page.locator('table tbody')).toContainText('Penduduk Contoh Jampu');
        expect(failures).toEqual([]);
    });
}

test('filter wilayah admin kabupaten dimulai dari kecamatan dan dibatasi cakupannya', async ({ page }) => {
    await signIn(page, 'admin_kabupaten');
    await expect(page.getByRole('searchbox', { name: 'Filter Provinsi', exact: true })).toHaveCount(0);
    await expect(page.getByRole('searchbox', { name: 'Filter Kabupaten/Kota', exact: true })).toHaveCount(0);
    await expect(page.getByRole('searchbox', { name: 'Filter Kecamatan', exact: true })).toBeVisible();
    await selectRegion(page, 'Kecamatan', 'Liliraja');
    await selectRegion(page, 'Desa/Kelurahan', 'Jampu');
    await expect(page.getByRole('combobox', { name: 'Filter dusun', exact: true })).toBeVisible();
    await page.getByRole('searchbox', { name: 'Filter Kecamatan', exact: true }).fill('Topoyo');
    await expect(page.getByText('Wilayah tidak ditemukan dalam cakupan akun Anda.').filter({ visible: true })).toBeVisible();
    await expect(page.getByRole('searchbox', { name: 'Filter Desa/Kelurahan', exact: true })).toHaveCount(0);
    await expect(page.getByRole('combobox', { name: 'Filter dusun', exact: true })).toHaveCount(0);
});

test('filter wilayah admin kecamatan dimulai dari desa', async ({ page }) => {
    await signIn(page, 'admin_kecamatan');
    await expect(page.getByRole('searchbox', { name: 'Filter Provinsi', exact: true })).toHaveCount(0);
    await expect(page.getByRole('searchbox', { name: 'Filter Kecamatan', exact: true })).toHaveCount(0);
    await expect(page.getByRole('searchbox', { name: 'Filter Desa/Kelurahan', exact: true })).toBeVisible();
    await expect(page.getByRole('combobox', { name: 'Filter dusun', exact: true })).toHaveCount(0);
    await selectRegion(page, 'Desa/Kelurahan', 'Jampu');
    await expect(page.getByRole('combobox', { name: 'Filter dusun', exact: true })).toBeVisible();
});

test('filter wilayah akun desa tetap langsung menyediakan dusun', async ({ page }, info) => {
    await signIn(page, 'operator_desa');
    await expect(page.getByRole('searchbox', { name: /^Filter / })).toHaveCount(0);
    const hamlet = page.getByRole('combobox', { name: 'Filter dusun', exact: true });
    await expect(hamlet).toBeVisible();
    const value = await hamlet.locator('option').nth(1).getAttribute('value');
    await hamlet.selectOption(value!);
    await expect(hamlet).toHaveValue(value!);
    await hamlet.selectOption('');
    await expect(page.locator('table tbody')).toContainText('Penduduk Contoh Jampu');
    await page.screenshot({ path: info.outputPath('filter-akun-desa.png'), fullPage: true });
});
