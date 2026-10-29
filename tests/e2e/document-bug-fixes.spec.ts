import { execFileSync } from 'node:child_process';
import { expect, test, type Page } from '@playwright/test';

import { mapTile as tile } from './helpers/map-tiles';
let familyNumber: string;
test.beforeAll(() => {
    const fixture = execFileSync('php', ['tests/e2e/fixtures/document-findings-seed.php'], {
        env: { ...process.env, APP_ENV: 'testing', DB_CONNECTION: 'sqlite', DB_DATABASE: '/private/tmp/smart-village-e2e.sqlite' },
    });
    familyNumber = JSON.parse(fixture.toString()).family_number;
});
test.beforeEach(async ({ page }) => {
    page.setDefaultTimeout(12_000);
    await page.route(/tile\.openstreetmap\.org/, route => route.fulfill({ contentType: 'image/png', body: tile }));
});
async function login(page: Page, username: string) {
    await page.goto('/');
    await page.locator('[name="login"]').fill(username);
    await page.locator('[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/dashboard/);
}

test('RW membuka profil sendiri, seluruh akses cepat, dan tab pemerintah tanpa error', async ({ page }, info) => {
    const failures: string[] = [];
    page.on('pageerror', e => failures.push(e.message));
    page.on('response', r => { if (r.status() >= 400 && /livewire|dashboard/.test(r.url())) failures.push(`${r.status()} ${r.url()}`); });
    await login(page, 'e2e_audit_rw');
    await expect(page.locator('[wire\\:click="showPage(\'population_residents\')"]')).toHaveCount(0);
    const titles = ['Pengaduan Warga', 'Profil Desa', 'Wilayah Administrasi', 'Pemerintah Desa'];
    for (const title of titles) {
        await page.goto('/dashboard');
        const action = page.getByRole('button', { name: title, exact: false }).filter({ has: page.locator('h4') });
        await action.click();
        await expect(page).not.toHaveURL(/page=population/);
        if (title === 'Profil Desa') {
            await expect(page.getByRole('heading', { name: 'Jampu', exact: true })).toBeVisible();
            await expect(page.getByRole('searchbox')).toHaveCount(0);
        }
    }
    for (const tab of ['Register Aparat & SK', 'Riwayat Jabatan']) {
        await page.getByRole('button', { name: tab, exact: true }).click();
        await expect(page.locator('body')).not.toContainText('@livewire(');
    }
    await page.screenshot({ path: info.outputPath('rw-pemerintah.png'), fullPage: true });
    expect(failures).toEqual([]);
});

test('draf pengaduan berpindah ke daftar dan refresh tidak membuka form baru', async ({ page }) => {
    await login(page, 'masyarakat');
    await page.goto('/dashboard?page=citizen_complaints_new');
    const form = page.locator('form[wire\\:submit="save"]');
    await page.locator('[wire\\:model\\.live="form.complaint_category_id"]').selectOption({ label: 'Kategori Audit Dokumen' });
    await form.locator('[wire\\:model="form.title"]').fill('Pengaduan regresi dokumen');
    await form.locator('[wire\\:model="form.description"]').fill('Uraian pengaduan untuk memastikan navigasi setelah disimpan.');
    await form.getByRole('button', { name: 'Simpan Draf' }).click();
    await expect(page).toHaveURL(/page=citizen_complaints_mine/);
    await expect(page.locator('body')).toContainText('Draf pengaduan berhasil disimpan.');
    await page.reload();
    await expect(form).toHaveCount(0);
    await expect(page.locator('table')).toContainText('Pengaduan regresi dokumen');
});

test('keluarga penerima dan detail verifikasi bansos terbuka tanpa 500', async ({ page }) => {
    const failures: string[] = [];
    page.on('response', r => { if (r.status() >= 500) failures.push(r.url()); });
    await login(page, 'operator_desa');
    await page.goto('/dashboard?page=bansos_recipients');
    await page.getByRole('button', { name: 'Tambah Calon', exact: true }).click();
    await page.getByRole('searchbox', { name: 'Kartu Keluarga', exact: true }).fill(familyNumber);
    await page.locator('[wire\\:click^="selectFamily("]').filter({ visible: true }).first().click();
    await expect(page.locator('select[wire\\:model="form.family_socioeconomic_profile_id"]')).toContainText('2026');
    await page.goto('/dashboard?page=bansos_verification');
    await page.locator('table').getByRole('button', { name: 'Detail', exact: true }).first().click();
    await expect(page.locator('body')).toContainText('Program Audit Dokumen');
    expect(failures).toEqual([]);
});

test('pencarian keluarga baru tidak memakai penerima lama secara diam-diam', async ({ page }) => {
    await login(page, 'operator_desa');
    await page.goto('/dashboard?page=bansos_recipients');
    await page.getByRole('button', { name: 'Tambah Calon', exact: true }).click();
    const search = page.getByRole('searchbox', { name: 'Kartu Keluarga', exact: true });
    await search.fill(familyNumber);
    await page.locator('[wire\\:click^="selectFamily("]').filter({ visible: true }).first().click();
    const profiles = page.locator('select[wire\\:model="form.family_socioeconomic_profile_id"]');
    await expect(profiles.locator('option')).toHaveCount(2);
    await profiles.selectOption({ label: 'DDK versi 100 · 01/10/2026' });
    await search.fill('Keluarga lain yang belum dipilih');
    await expect(profiles.locator('option')).toHaveCount(1);
    await expect(profiles).toHaveValue('');
    await page.locator('form[wire\\:submit="save"]').getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(page.getByText('Kartu Keluarga wajib diisi.', { exact: true })).toBeVisible();
});

test('registrasi perbaikan diperiksa ulang lalu tampil Disetujui meskipun akun sudah aktif', async ({ page }) => {
    await login(page, 'super_admin');
    await page.goto('/dashboard?page=citizen_registrations');
    await page.locator('tr').filter({ hasText: 'Warga Perbaikan Audit' }).getByRole('button', { name: 'Lihat detail' }).click();
    await expect(page.locator('body')).toContainText('Persetujuan data penduduk tidak otomatis menyetujui akun.');
    await page.getByRole('button', { name: 'Periksa ulang perbaikan', exact: true }).click();
    await page.locator('tr').filter({ hasText: 'Warga Perbaikan Audit' }).getByRole('button', { name: 'Lihat detail' }).click();
    await page.getByRole('button', { name: 'Setujui', exact: true }).click();
    await expect(page.locator('tr').filter({ hasText: 'Warga Perbaikan Audit' })).toContainText('Disetujui');
    await page.reload();
    await expect(page.locator('tr').filter({ hasText: 'Warga Perbaikan Audit' })).toContainText('Disetujui');
});

test('tile peta mengirim origin saja dan kegagalan dapat dicoba ulang', async ({ page }) => {
    let blocked = true;
    const referers: string[] = [];
    await page.unroute(/tile\.openstreetmap\.org/);
    await page.route(/tile\.openstreetmap\.org/, async route => {
        referers.push((await route.request().allHeaders()).referer);
        await route.fulfill({ status: blocked ? 403 : 200, contentType: 'image/png', body: blocked ? Buffer.from('blocked') : tile });
    });
    await login(page, 'masyarakat');
    await page.goto('/dashboard?page=citizen_complaints_new');
    await expect(page.getByText('Peta dasar belum dapat dimuat.', { exact: false })).toBeVisible();
    expect(referers.length).toBeGreaterThan(0);
    expect(referers.every(value => value === 'http://127.0.0.1:8001/')).toBe(true);
    blocked = false;
    await page.getByRole('button', { name: 'Coba muat peta lagi' }).click();
    await expect(page.locator('.map-tile-status')).toBeHidden();
});

test('polygon digambar, disimpan, dibuka ulang dan diubah melalui alat Indonesia', async ({ page }, info) => {
    const errors: string[] = [];
    page.on('pageerror', e => errors.push(e.message));
    await login(page, 'operator_desa');
    await page.goto('/dashboard?page=administration_regions');
    await page.getByRole('button', { name: 'Batas & Polygon GIS', exact: true }).click();
    await page.locator('[wire\\:click^="openEditor(\'VILLAGE:"]').first().click();
    const map = page.locator('.leaflet-container').filter({ has: page.locator('.leaflet-draw') });
    await expect(map).toBeVisible();
    await page.getByTitle('Gambar batas wilayah', { exact: true }).click();
    await map.click({ position: { x: 150, y: 150 } });
    // Leaflet.draw debounces new vertices for 50 ms after each mouse release.
    await page.waitForTimeout(75);
    await map.click({ position: { x: 280, y: 150 } });
    await page.waitForTimeout(75);
    await map.click({ position: { x: 280, y: 280 } });
    await expect(map.locator('.leaflet-editing-icon')).toHaveCount(3);
    await page.getByTitle('Selesaikan batas wilayah', { exact: true }).click();
    await expect(map.locator('path.leaflet-interactive')).toHaveCount(1);
    await page.getByRole('button', { name: 'Simpan Batas', exact: true }).click();
    await expect(page.locator('body')).toContainText('tersimpan sebagai versi 1');
    await page.getByRole('button', { name: 'Perbarui Batas', exact: true }).click();
    await expect(map.locator('path.leaflet-interactive')).toHaveCount(1);
    await page.getByTitle('Ubah titik batas', { exact: true }).click();
    const handle = map.locator('.leaflet-editing-icon').first();
    const bounds = await handle.boundingBox();
    await page.mouse.move(bounds!.x + bounds!.width / 2, bounds!.y + bounds!.height / 2);
    await page.mouse.down();
    await page.mouse.move(bounds!.x + 30, bounds!.y + 20, { steps: 5 });
    await page.mouse.up();
    await page.getByTitle('Terapkan perubahan gambar', { exact: true }).click();
    await page.getByRole('button', { name: 'Simpan Batas', exact: true }).click();
    await expect(page.locator('body')).toContainText('tersimpan sebagai versi 2');
    await page.screenshot({ path: info.outputPath('polygon-versi-2.png'), fullPage: true });
    await page.getByRole('button', { name: 'Perbarui Batas', exact: true }).click();
    await page.getByTitle('Hapus batas', { exact: true }).click();
    await map.locator('path.leaflet-interactive').click();
    await page.getByTitle('Terapkan perubahan gambar', { exact: true }).click();
    await expect(map.locator('path.leaflet-interactive')).toHaveCount(0);
    await page.getByRole('button', { name: 'Simpan Batas', exact: true }).click();
    await expect(page.getByText('Gambar polygon batas wilayah terlebih dahulu.', { exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Batal', exact: true }).click();
    await page.reload();
    await page.getByRole('button', { name: 'Batas & Polygon GIS', exact: true }).click();
    await page.locator('[wire\\:click^="showDetail(\'VILLAGE:"]').click();
    await expect(page.locator('body')).toContainText('Versi 2');
    await expect(page.locator('.leaflet-container path.leaflet-interactive')).toHaveCount(1);
    expect(errors).toEqual([]);
});

for (const width of [390, 850]) {
    test(`layar kecil ${width}px: profil RW dan rincian luas tetap terbaca`, async ({ page }, info) => {
        const errors: string[] = [];
        page.on('pageerror', e => errors.push(e.message));
        await page.setViewportSize({ width, height: 850 });
        await login(page, 'e2e_audit_rw');
        await page.goto('/dashboard?page=administration_profile');
        await expect(page.getByRole('heading', { name: 'Jampu', exact: true })).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await page.goto('/');
        // Use a fresh browser session for the operator form.
        await page.context().clearCookies();
        await login(page, 'operator_desa');
        await page.goto('/dashboard?page=finance_village_land');
        await page.locator('[wire\\:click="openCreate"]').first().click();
        const form = page.locator('form[wire\\:submit="save"]');
        await form.locator('[wire\\:model="form.area_sqm"]').fill('100');
        await form.locator('[wire\\:model="form.village_purchase_sqm"]').fill('120');
        const summary = form.getByRole('status').first();
        await expect(summary).toContainText('Melebihi luas keseluruhan sebesar 20 m².');
        await summary.scrollIntoViewIfNeeded();
        const box = await summary.boundingBox();
        expect(box!.x).toBeGreaterThanOrEqual(0);
        expect(box!.x + box!.width).toBeLessThanOrEqual(width + 1);
        await page.screenshot({ path: info.outputPath('mobile-rincian-luas.png') });
        expect(errors).toEqual([]);
    });
}

test('tanah kas desa menampilkan selisih luas dan dapat disimpan dengan rincian sesuai', async ({ page }, info) => {
    await login(page, 'operator_desa');
    await page.goto('/dashboard?page=finance_village_land');
    await page.locator('[wire\\:click="openCreate"]').first().click();
    const form = page.locator('form[wire\\:submit="save"]');
    await form.locator('[wire\\:model="form.document_number"]').fill('AUDIT-TKD-001');
    await form.locator('[wire\\:model="form.area_sqm"]').fill('250');
    await form.locator('[wire\\:model="form.acquired_at"]').fill('2026-10-01');
    await form.locator('[wire\\:model="form.location_detail"]').fill('Blok uji dokumen');
    await expect(form.getByRole('status').first()).toContainText('Masih kurang 250 m²');
    for (const field of ['village_purchase_sqm', 'garden_sqm', 'boundary_unmarked_sqm', 'name_board_absent_sqm']) {
        await form.locator(`[wire\\:model="form.${field}"]`).fill('250');
    }
    await expect(form.getByRole('status').filter({ hasText: 'Pembagian luas sudah sesuai.' })).toHaveCount(4);
    await page.screenshot({ path: info.outputPath('rincian-luas.png'), fullPage: true });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(page.locator('body')).toContainText('Data Tanah Kas Desa berhasil ditambahkan.');
    await expect(form).toHaveCount(0);
});
