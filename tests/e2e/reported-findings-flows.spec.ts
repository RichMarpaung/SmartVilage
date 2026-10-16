import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page, username = 'super_admin'): Promise<void> {
    await page.goto('/');
    await page.locator('input[name="login"]').fill(username);
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
}

function watchForFailures(page: Page): string[] {
    const failures: string[] = [];
    page.on('pageerror', (error) => failures.push(`JavaScript: ${error.message}`));
    page.on('response', (response) => {
        if (response.status() >= 500) failures.push(`HTTP ${response.status()}: ${response.url()}`);
    });
    page.on('dialog', async (dialog) => {
        failures.push(`Dialog: ${dialog.message()}`);
        await dialog.dismiss();
    });
    return failures;
}

async function assertHealthy(page: Page, failures: string[]): Promise<void> {
    await expect(page.locator('#livewire-error')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('Server Error');
    expect(failures, failures.join('\n')).toEqual([]);
}

async function selectJampu(page: Page): Promise<void> {
    const search = page.getByRole('searchbox', { name: 'Desa' }).first();
    await expect(search).toBeVisible();
    await search.fill('Jampu');
    const option = page.locator('button[wire\\:click^="selectVillage("]').filter({ hasText: 'Jampu', visible: true }).first();
    await expect(option).toBeVisible();
    expect(await option.evaluate((element) => element.closest('section'))).toBeNull();
    await option.click();
    await expect(page.getByText('Pilih desa terlebih dahulu')).toHaveCount(0);
}

test.describe.serial('alur lengkap temuan dokumen', () => {
    test('seluruh role Stunting dapat membuka dan menyimpan hak akses', async ({ page }) => {
        const failures = watchForFailures(page);
        await signIn(page);
        await page.goto('/dashboard?page=user_roles');

        for (const role of ['Kader Posyandu', 'Bidan', 'Petugas Gizi', 'TPPS Desa', 'Pendamping Keluarga', 'Auditor Stunting']) {
            await test.step(role, async () => {
                const card = page.locator('article').filter({ hasText: role }).first();
                await expect(card).toBeVisible();
                await card.getByRole('button', { name: 'Atur hak akses' }).click();
                const modal = page.locator('.fixed.inset-0').filter({ hasText: 'Atur hak akses' });
                await expect(modal.getByRole('heading', { name: role, exact: true })).toBeVisible();
                await modal.getByRole('button', { name: 'Simpan hak akses' }).click();
                await expect(modal).toHaveCount(0);
            });
        }

        await assertHealthy(page, failures);
    });

    test('jenis pungutan menampilkan aksi dan form lokal dapat memilih desa', async ({ page }) => {
        const failures = watchForFailures(page);
        await signIn(page);
        await page.goto('/dashboard?page=master_revenue_types');

        await expect(page.getByText('Bawaan sistem').first()).toBeVisible();
        await page.getByRole('button', { name: /Tambah Jenis Lokal/ }).click();
        const modal = page.locator('[role="presentation"]').filter({ hasText: /Jenis Pungutan/ });
        await expect(modal).toBeVisible();
        const villageSearch = modal.getByRole('searchbox', { name: 'Desa' });
        await villageSearch.fill('Jampu');
        await page.locator('button[wire\\:click^="selectVillage("]').filter({ hasText: 'Jampu', visible: true }).click();
        await modal.getByRole('button', { name: 'Batal' }).click();
        await expect(modal).toHaveCount(0);
        await assertHealthy(page, failures);
    });

    test('semua submenu berbasis desa memuat isi setelah desa dipilih', async ({ page }) => {
        const failures = watchForFailures(page);
        await signIn(page);

        const sections: Array<[string, RegExp]> = [
            ['bansos_programs', /Program Bantuan/],
            ['bansos_recipients', /Calon & Penerima/],
            ['bansos_verification', /Verifikasi Penerima/],
            ['bansos_distributions', /Penyaluran Bantuan/],
            ['bansos_reports', /Rekap program, penerima, dan realisasi/],
            ['agriculture_dashboard', /Operasional Pertanian Desa/],
            ['agriculture_farmers', /Data Petani/],
            ['agriculture_groups', /Kelompok Tani/],
            ['agriculture_lands', /Lahan Pertanian/],
            ['agriculture_seasons', /Musim Tanam/],
            ['agriculture_cultivations', /Tanam & Panen/],
            ['agriculture_assistance', /Bantuan Pertanian/],
            ['agriculture_reports', /Laporan Pertanian/],
            ['fishery_dashboard', /Nelayan aktif/],
            ['fishery_actors', /Pelaku Perikanan/],
            ['fishery_groups', /Kelompok Perikanan/],
            ['fishery_vessels', /Armada & Alat Tangkap/],
            ['fishery_facilities', /Unit Budidaya/],
            ['fishery_capture', /Produksi Tangkap/],
            ['fishery_culture', /Produksi Budidaya/],
            ['fishery_assistance', /Bantuan Perikanan/],
            ['fishery_reports', /Laporan Perikanan/],
        ];

        for (const [pageKey, content] of sections) {
            await test.step(pageKey, async () => {
                await page.goto(`/dashboard?page=${pageKey}`);
                await selectJampu(page);
                await expect(page.getByText(content).filter({ visible: true }).first()).toBeVisible();
                await expect(page).toHaveURL(new RegExp(`page=${pageKey}`));
            });
        }

        await assertHealthy(page, failures);
    });

    test('BUM Desa dibuat lalu seluruh submenu menampilkan konten operasional', async ({ page }) => {
        const failures = watchForFailures(page);
        await signIn(page);
        await page.goto('/dashboard?page=bumdes_dashboard');
        await selectJampu(page);

        const emptyState = page.getByText('BUM Desa belum didaftarkan');
        if (await emptyState.isVisible()) {
            await page.getByRole('button', { name: /Buat Profil BUM Desa/ }).click();
            const modal = page.locator('[role="presentation"]').filter({ hasText: 'Nama BUM Desa' });
            await modal.getByLabel('Nama BUM Desa').fill('BUM Desa Jampu Sejahtera');
            await modal.getByLabel('Nomor Registrasi').fill('BUM-E2E-001');
            await modal.getByRole('button', { name: 'Simpan' }).click();
            await expect(emptyState).toHaveCount(0);
        }

        const sections: Array<[string, string]> = [
            ['bumdes_dashboard', 'Dashboard BUM Desa'],
            ['bumdes_profile', 'Profil & Unit Usaha'],
            ['bumdes_parties', 'Pelanggan & Supplier'],
            ['bumdes_products', 'Produk & Jasa'],
            ['bumdes_inventory', 'Persediaan'],
            ['bumdes_sales', 'Penjualan'],
            ['bumdes_purchases', 'Pembelian'],
            ['bumdes_cash', 'Kas & Bank'],
            ['bumdes_assets', 'Aset BUM Desa'],
            ['bumdes_reports', 'Laporan BUM Desa'],
            ['bumdes_audit', 'Audit Trail BUM Desa'],
        ];
        for (const [pageKey, heading] of sections) {
            await page.goto(`/dashboard?page=${pageKey}`);
            await selectJampu(page);
            await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
        }

        await assertHealthy(page, failures);
    });

    test('seluruh submenu Pengaduan dan halaman administrasi benar-benar menampilkan isi', async ({ page }) => {
        const failures = watchForFailures(page);
        await signIn(page);

        for (const [pageKey, heading] of [
            ['complaint_dashboard', 'Dashboard Pengaduan'],
            ['complaint_list', 'Daftar Pengaduan'],
            ['complaint_reports', 'Laporan Pengaduan'],
        ] as const) {
            await page.goto(`/dashboard?page=${pageKey}`);
            await selectJampu(page);
            await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
            await expect(page.getByRole('table')).toBeVisible();
        }

        await page.goto('/dashboard?page=administration_profile');
        await selectJampu(page);
        await expect(page.getByRole('heading', { name: 'Jampu', exact: true })).toBeVisible();

        await page.goto('/dashboard?page=administration_regions');
        await selectJampu(page);
        await expect(page.getByText('Dusun aktif')).toBeVisible();
        await page.getByRole('button', { name: 'Dusun', exact: true }).click();
        await expect(page.getByRole('table')).toBeVisible();

        await page.goto('/dashboard?page=administration_archives');
        await expect(page.getByRole('heading', { name: 'Arsip Digital & Dokumen Desa' })).toBeVisible();
        await page.getByRole('button', { name: /Unggah Dokumen Desa/ }).click();
        const modal = page.locator('[role="presentation"]').filter({ hasText: 'Unggah Dokumen Desa' });
        await modal.getByRole('searchbox', { name: 'Desa' }).fill('Jampu');
        await page.locator('button[wire\\:click^="selectVillage("]').filter({ hasText: 'Jampu', visible: true }).click();
        await modal.getByLabel('Judul').fill('Dokumen Pengujian Playwright');
        await modal.getByLabel('Nomor dokumen').fill('E2E/001/2026');
        const uploadFinished = page.waitForResponse((response) => response.url().includes('/upload-file'));
        await modal.locator('input[type="file"]').setInputFiles({
            name: 'dokumen-e2e.pdf',
            mimeType: 'application/pdf',
            buffer: Buffer.from('%PDF-1.4\n% Playwright test document\n%%EOF'),
        });
        expect((await uploadFinished).ok()).toBeTruthy();
        const saveArchive = modal.getByRole('button', { name: 'Simpan Arsip' });
        await saveArchive.click();
        await expect(page.getByText('Dokumen Pengujian Playwright')).toBeVisible({ timeout: 15_000 });

        await assertHealthy(page, failures);
    });

    test('submenu Pengaduan berpindah melalui sidebar dan menampilkan identitas halaman yang benar', async ({ page }, testInfo) => {
        const failures = watchForFailures(page);
        await signIn(page);
        await page.getByRole('button', { name: 'Pengaduan Masyarakat', exact: true }).click();

        for (const [label, pageKey, heading] of [
            ['Dashboard', 'complaint_dashboard', 'Dashboard Pengaduan'],
            ['Daftar Pengaduan', 'complaint_list', 'Daftar Pengaduan'],
            ['Laporan', 'complaint_reports', 'Laporan Pengaduan'],
        ] as const) {
            const complaintNavButton = page.locator(`nav[wire\\:key^="sidebar-nav-d"] button[wire\\:click="showPage('${pageKey}')"]`);
            await complaintNavButton.click();
            await expect(complaintNavButton).toHaveClass(/bg-white\/20/);
            await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
        }

        await expect(page.getByRole('button', { name: 'Referral Sektoral', exact: true })).toHaveCount(0);
        await expect(page.getByRole('button', { name: 'Tugas Saya', exact: true })).toHaveCount(0);
        await page.goto('/dashboard?page=complaint_list');
        await page.getByRole('combobox', { name: 'Filter penugasan', exact: true }).selectOption('mine');
        await expect(page.getByRole('combobox', { name: 'Filter penugasan', exact: true })).toHaveValue('mine');
        await page.getByRole('combobox', { name: 'Filter status', exact: true }).selectOption('SUBMITTED');
        await expect(page.getByRole('combobox', { name: 'Filter status', exact: true })).toHaveValue('SUBMITTED');
        await page.setViewportSize({ width: 1440, height: 1100 });
        await page.screenshot({ path: testInfo.outputPath('pengaduan-daftar-terpadu.png'), fullPage: true });

        await assertHealthy(page, failures);
    });

    test('Buku Tanah menyimpan bidang lalu detail dapat ditutup tanpa halaman kedaluwarsa', async ({ page }) => {
        const failures = watchForFailures(page);
        await signIn(page, 'operator_desa');
        await page.goto('/dashboard?page=administration_village_lands');
        await page.getByRole('button', { name: /Tambah Bidang/ }).click();
        const modal = page.locator('[role="presentation"]').filter({ hasText: 'Tambah Bidang Tanah' });
        await modal.getByLabel('Jenis Pemilik').selectOption('STATE');
        await modal.getByLabel('Luas Keseluruhan (m²)').fill('100');
        for (const button of await modal.getByRole('button', { name: 'Isi Sisa' }).all()) await button.click();
        await modal.getByRole('button', { name: 'Simpan', exact: true }).click();

        const detail = page.locator('[role="presentation"]').filter({ hasText: 'Status Hak Tanah' });
        await expect(detail).toBeVisible();
        await detail.getByRole('button', { name: 'Tutup', exact: true }).click();
        await expect(detail).toHaveCount(0);
        await expect(page.getByRole('table')).toBeVisible();
        await assertHealthy(page, failures);
    });
});
