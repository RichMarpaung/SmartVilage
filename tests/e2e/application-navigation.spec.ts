import { expect, test, type Page } from '@playwright/test';
import { mapTile } from './helpers/map-tiles';

test.beforeEach(async ({ context }) => {
    await context.route(/tile\.openstreetmap\.org/, route => route.fulfill({ contentType: 'image/png', body: mapTile }));
});

const accounts = [
    { username: 'super_admin' },
    { username: 'operator_desa' },
    { username: 'masyarakat' },
];

async function signIn(page: Page, username: string): Promise<void> {
    await page.goto('/');
    await page.locator('input[name="login"]').fill(username);
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole('main')).toBeVisible();
}

async function visibleMenuPages(page: Page): Promise<string[]> {
    return page.locator('button').evaluateAll((buttons) => [...new Set(
        buttons
            .map((button) => button.getAttribute('wire:click'))
            .map((action) => action?.match(/^showPage\('([^']+)'\)$/)?.[1])
            .filter((page): page is string => Boolean(page)),
    )]);
}

for (const account of accounts) {
    test(`${account.username} can open every permitted application page`, async ({ page }, testInfo) => {
        const failures: string[] = [];

        page.on('pageerror', (error) => failures.push(`JavaScript: ${error.message}`));
        page.on('response', (response) => {
            if (response.status() >= 500) {
                failures.push(`HTTP ${response.status()}: ${response.url()}`);
            }
        });

        await signIn(page, account.username);
        const pageFilter = process.env.PLAYWRIGHT_PAGE_FILTER;
        const pages = (await visibleMenuPages(page))
            .filter((pageKey) => !pageFilter || pageKey === pageFilter);

        expect(pages, 'Menu harus menyediakan setidaknya satu halaman untuk diuji.').not.toHaveLength(0);
        await testInfo.attach('halaman-yang-diperiksa.json', { body: JSON.stringify(pages, null, 2), contentType: 'application/json' });

        for (const pageKey of pages) {
            await test.step(`open ${pageKey}`, async () => {
                const applicationPage = await page.context().newPage();
                applicationPage.on('pageerror', (error) => failures.push(`JavaScript (${pageKey}): ${error.message}`));
                applicationPage.on('response', (response) => {
                    if (response.status() >= 500) {
                        failures.push(`HTTP ${response.status()} (${pageKey}): ${response.url()}`);
                    }
                });

                const response = await applicationPage.goto(`/dashboard?page=${pageKey}`, { waitUntil: 'domcontentloaded' });
                expect(response?.status(), `HTTP status for ${pageKey}`).toBe(200);
                await expect(applicationPage).toHaveURL(/\/dashboard(?:\?|$)/);
                await expect(applicationPage.locator('main')).toBeVisible();
                await expect(applicationPage.locator('body')).not.toContainText('Server Error');
                await expect(applicationPage.locator('main')).not.toContainText('@livewire(');
                await expect(applicationPage.locator('body')).not.toContainText('Whoops, looks like something went wrong.');
                await applicationPage.close();
            });
        }

        expect(failures, failures.join('\n')).toEqual([]);
    });
}

test('super_admin can open Pengaduan from the sidebar without a blank modal', async ({ page }) => {
    const failures: string[] = [];

    page.on('pageerror', (error) => failures.push(`JavaScript: ${error.message}`));
    page.on('response', (response) => {
        if (response.status() >= 500) {
            failures.push(`HTTP ${response.status()}: ${response.url()}`);
        }
    });

    await signIn(page, 'super_admin');
    await page.getByRole('button', { name: 'Pengaduan Masyarakat' }).click();
    await expect(page.getByRole('button', { name: 'Daftar Pengaduan' })).toBeVisible();
    await page.getByRole('button', { name: 'Daftar Pengaduan' }).click();

    await expect(page.getByRole('heading', { name: 'Daftar Pengaduan' })).toBeVisible();
    await expect(page.locator('[role="dialog"]')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('Server Error');
    expect(failures, failures.join('\n')).toEqual([]);
});

test('super_admin can move across reported modules without stale menu actions or error dialogs', async ({ page }) => {
    const failures: string[] = [];

    page.on('pageerror', (error) => failures.push(`JavaScript: ${error.message}`));
    page.on('response', (response) => {
        if (response.status() >= 500) failures.push(`HTTP ${response.status()}: ${response.url()}`);
    });
    page.on('dialog', async (dialog) => {
        failures.push(`Dialog: ${dialog.message()}`);
        await dialog.dismiss();
    });

    await signIn(page, 'super_admin');

    let openGroup = '';
    for (const [group, item, pageKey] of [
        ['Bantuan Sosial', 'Laporan', 'bansos_reports'],
        ['Pengaduan Masyarakat', 'Daftar Pengaduan', 'complaint_list'],
        ['Administrasi Desa', 'Profil Desa', 'administration_profile'],
        ['Administrasi Desa', 'Wilayah Administrasi', 'administration_regions'],
        ['Administrasi Desa', 'Arsip Digital & Dokumen', 'administration_archives'],
        ['Pertanian', 'Laporan', 'agriculture_reports'],
        ['Perikanan', 'Laporan', 'fishery_reports'],
    ] as const) {
        const child = page.locator(`button[wire\\:click="showPage('${pageKey}')"]`).filter({ visible: true });
        if (group !== openGroup) {
            await page.getByRole('button', { name: group, exact: true }).click();
            openGroup = group;
        }
        await child.click();
        await expect(page).toHaveURL(new RegExp(`page=${pageKey}`));
        await expect(page.locator('header h1')).toHaveText(group);
        await expect(page.locator('#livewire-error')).toHaveCount(0);
    }

    expect(failures, failures.join('\n')).toEqual([]);
});

test('village search escapes clipped cards and the family coordinate map saves normally', async ({ page }) => {
    await signIn(page, 'super_admin');
    await page.goto('/dashboard?page=bansos_programs');

    const villageSearch = page.getByRole('searchbox', { name: 'Desa' });
    await villageSearch.fill('Jampu');
    const villageOption = page.locator(`button[wire\\:click^="selectVillage("]`).filter({ hasText: 'Jampu', visible: true });
    await expect(villageOption).toBeVisible();
    await expect(villageOption).toHaveCSS('position', 'static');
    expect(await villageOption.evaluate((element) => element.closest('body')?.parentElement?.tagName)).toBe('HTML');
    expect(await villageOption.evaluate((element) => element.closest('section'))).toBeNull();

    await page.context().clearCookies();
    await page.context().grantPermissions(['geolocation']);
    await page.context().setGeolocation({ latitude: -5.147665, longitude: 119.432732, accuracy: 8 });
    await signIn(page, 'operator_desa');
    await page.goto('/dashboard?page=population_gis');
    await page.getByRole('button', { name: /Pilih Titik|Perbarui/ }).first().click();

    const map = page.locator('.leaflet-container');
    await expect(map).toBeVisible();
    await expect(map.locator('img.leaflet-tile').first()).toBeAttached();
    const locationModal = page.locator('[role="presentation"]').filter({ hasText: 'Catat Koordinat Privat' });
    await expect(locationModal.getByLabel('Latitude')).toHaveValue(/-5\.147665/, { timeout: 10_000 });
    await expect(locationModal.getByLabel('Longitude')).toHaveValue(/119\.432732/, { timeout: 10_000 });
    await map.click({ position: { x: 300, y: 200 } });
    await expect(locationModal.getByLabel('Akurasi (meter)')).toHaveCount(0);
    await expect(locationModal.getByLabel('Referensi persetujuan privasi')).toHaveCount(0);
    await page.getByRole('button', { name: 'Simpan dengan Audit' }).click();
    await expect(page.getByText('Koordinat baru tersimpan.')).toBeVisible();
    await expect(page.locator('#livewire-error')).toHaveCount(0);
});
