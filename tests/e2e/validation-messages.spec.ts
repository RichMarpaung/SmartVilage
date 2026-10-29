import { expect, test, type Page, type TestInfo } from '@playwright/test';
import { execFileSync } from 'node:child_process';

test.setTimeout(45_000);

test.beforeAll(() => {
    expect(process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8001').toBe('http://127.0.0.1:8001');
    execFileSync('php', ['tests/e2e/fixtures/validation-seed.php'], {
        env: { ...process.env, APP_ENV: 'testing', DB_CONNECTION: 'sqlite', DB_DATABASE: '/private/tmp/smart-village-e2e.sqlite' },
    });
});

test.beforeEach(({ page }) => page.setDefaultTimeout(12_000));

const action = (page: Page, method: string) => page.locator(`[wire\\:click="${method.replaceAll('"', '\\"')}"]`).filter({ visible: true }).first();

async function signIn(page: Page, username = 'operator_desa') {
    await page.goto('/');
    await page.locator('input[name="login"]').fill(username);
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
}

async function submitAndInspect(page: Page, method: string, info: TestInfo) {
    const form = page.locator(`form[wire\\:submit="${method}"]`).filter({ visible: true }).last();
    await expect(form).toBeVisible();
    const blockedFields = await form.locator('input, select, textarea').evaluateAll(elements => elements
        .filter(element => !(element as HTMLInputElement).checkValidity())
        .map(element => ({ field: element.getAttributeNames().find(name => name.startsWith('wire:model')), message: (element as HTMLInputElement).validationMessage })));
    expect(blockedFields, 'Nilai uji harus dapat dikirim melalui validasi bawaan browser.').toEqual([]);
    const response = page.waitForResponse(r => r.request().method() === 'POST' && /\/livewire[^/]*\/update/.test(r.url()), { timeout: 12_000 });
    await form.locator('[type="submit"]').last().click();
    const result = await response;
    expect(result.status()).toBe(200);
    const payload = await result.json();
    const errors: Record<string, string[]> = {};
    for (const component of payload.components ?? []) {
        Object.assign(errors, JSON.parse(component.snapshot).memo.errors ?? {});
    }
    const errorText = page.locator('.text-rose-500, .text-rose-600, .text-rose-700, .text-red-600, [role="alert"]').filter({ visible: true });
    const renderedErrors = async () => (await errorText.allTextContents()).map(text => text.replace(/\s+/g, ' ').trim()).filter(text => /wajib|harus|tidak|pilih|gagal|berkas/i.test(text));
    await expect.poll(renderedErrors, { message: 'Pesan validasi harus terlihat di browser.' }).not.toHaveLength(0);
    const messages = [...new Set([...Object.values(errors).flat(), ...await renderedErrors()])];
    expect(messages, 'Formulir kosong harus menampilkan kesalahan validasi.').not.toHaveLength(0);
    const visibleMessages: string[] = [];
    for (const message of messages) {
        expect(message).not.toMatch(/\b(?:[a-zA-Z]+Form|form|payload|files)\.[a-z_0-9.]+|\b[a-z]+_[a-z_]+\b|validation\.|:attribute|The .+ field|Kolom ini wajib/);
        if (await page.getByText(message, { exact: false }).filter({ visible: true }).count()) visibleMessages.push(message);
    }
    expect(visibleMessages, 'Pengguna harus dapat melihat pesan validasi.').not.toHaveLength(0);
    await expect(page.locator('#livewire-error')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('Server Error');
    await info.attach('pesan-validasi.json', { body: JSON.stringify({ errors, visibleMessages }, null, 2), contentType: 'application/json' });
    await page.screenshot({ path: info.outputPath('validasi.png'), fullPage: false });
    return { errors, visibleMessages };
}

const forms: Array<{ key: string; open?: string; submit?: string; account?: string; tab?: string; village?: boolean }> = [
    { key: 'population_residents' },
    { key: 'population_family_cards' },
    { key: 'population_births' },
    { key: 'population_deaths' },
    { key: 'population_movements', open: "openCreate('DEPARTURE')" },
    { key: 'finance_inventory' },
    { key: 'finance_receipts', open: 'openTransactionForm', submit: 'saveTransaction' },
    { key: 'finance_expenses', open: 'openTransactionForm', submit: 'saveTransaction' },
    { key: 'bumdes_profile', open: 'openProfile', account: 'e2e_direktur_bumdes' },
    ...Object.entries({ children: 'target', pregnancies: 'target', sessions: 'session', records: 'record', interventions: 'intervention', visits: 'visit', education: 'education', assignments: 'assignment', transfers: 'transfer' }).map(([section, type]) => ({ key: `stunting_${section}`, open: `openForm('${type}')`, account: section === 'assignments' ? 'super_admin' : 'e2e_bidan' })),
    { key: 'finance_assets' },
    { key: 'finance_village_land' },
    { key: 'population_special' },
    { key: 'administration_incoming' },
    { key: 'administration_outgoing' },
    { key: 'administration_archives' },
    { key: 'administration_regulations' },
    { key: 'administration_head_decisions' },
    { key: 'administration_officials' },
    { key: 'administration_government', tab: "setTab('organizations')" },
    { key: 'administration_agendas' },
    { key: 'administration_announcements' },
    { key: 'administration_regions', tab: "setTab('hamlets')" },
    { key: 'administration_village_lands' },
    { key: 'master_revenue_types' },
    { key: 'bansos_programs' },
    { key: 'bansos_recipients' },
    ...['farmers', 'groups', 'lands', 'seasons', 'cultivations', 'assistance'].map(section => ({ key: `agriculture_${section}`, open: 'openCreate()' })),
    ...['actors', 'groups', 'vessels', 'facilities', 'capture', 'culture', 'assistance'].map(section => ({ key: `fishery_${section}` })),
    ...['businesses', 'products', 'legalities', 'metrics'].map(section => ({ key: `umkm_${section}` })),
    ...['destinations', 'attractions', 'visits'].map(section => ({ key: `tourism_${section}` })),
    { key: 'complaint_list' },
    { key: 'complaint_settings', account: 'super_admin', village: true },
    { key: 'user_accounts', account: 'super_admin' },
    ...['provinces', 'regencies', 'districts', 'villages', 'positions', 'institutions'].map(section => ({ key: `master_${section}`, open: 'openCreateMaster', submit: 'saveMaster', account: 'super_admin' })),
];

for (const entry of forms) {
    test(`pesan validasi terbaca: ${entry.key}`, async ({ page }, info) => {
        const failures: string[] = [];
        page.on('pageerror', error => failures.push(error.message));
        page.on('response', response => { if (response.status() >= 500) failures.push(`${response.status()} ${response.url()}`); });
        await signIn(page, entry.account);
        await page.goto(`/dashboard?page=${entry.key}`);
        if (entry.village) {
            await page.getByRole('searchbox', { name: 'Desa', exact: true }).first().fill('Jampu');
            await page.locator('[wire\\:click^="selectVillage("]').filter({ hasText: 'Jampu', visible: true }).first().click();
        }
        if (entry.tab) await action(page, entry.tab).click();
        await action(page, entry.open ?? 'openCreate').click();
        await submitAndInspect(page, entry.submit ?? 'save', info);
        expect(failures).toEqual([]);
    });
}

for (const width of [390, 850, 1280]) {
    test(`anggota KK: pesan jelas dan hilang setelah dikoreksi (${width}px)`, async ({ page }, info) => {
        await page.setViewportSize({ width, height: 800 });
        await signIn(page);
        await page.goto('/dashboard?page=population_family_cards');
        await page.locator('[wire\\:click^="openDetail("]').filter({ visible: true }).first().click();
        await action(page, 'openAddMember').click();
        await action(page, "chooseMemberMode('new')").click();
        const first = await submitAndInspect(page, 'saveMember', info);
        expect(first.errors['memberForm.birth_date']).toContain('Tanggal Lahir wajib diisi.');
        expect(first.errors['memberForm.education']).toContain('Pendidikan wajib diisi.');
        expect(first.errors['memberForm.occupation']).toContain('Pekerjaan wajib diisi.');
        const form = page.locator('form[wire\\:submit="saveMember"]').filter({ visible: true });
        await form.locator('[wire\\:model="memberForm.birth_date"]').scrollIntoViewIfNeeded();
        await page.screenshot({ path: info.outputPath('anggota-kk-validasi.png') });
        const bounds = await form.boundingBox();
        expect(bounds!.x).toBeGreaterThanOrEqual(0);
        expect(bounds!.x + bounds!.width).toBeLessThanOrEqual(width + 1);
        await form.locator('[wire\\:model="memberForm.birth_date"]').fill('2002-06-20');
        await form.locator('[wire\\:model="memberForm.education"]').selectOption('BACHELOR');
        await form.locator('[wire\\:model="memberForm.occupation"]').fill('Pekerja paruh waktu');
        const corrected = await submitAndInspect(page, 'saveMember', info);
        expect(corrected.errors['memberForm.birth_date']).toBeUndefined();
        expect(corrected.errors['memberForm.education']).toBeUndefined();
        expect(corrected.errors['memberForm.occupation']).toBeUndefined();
        await expect(page.getByText('Tanggal Lahir wajib diisi.', { exact: true })).toHaveCount(0);
        await expect(page.getByText('Pendidikan wajib diisi.', { exact: true })).toHaveCount(0);
        await expect(page.getByText('Pekerjaan wajib diisi.', { exact: true })).toHaveCount(0);
    });
}

for (const [key, fields] of Object.entries({
    finance_inventory: ['self_funded_qty', 'government_aid_qty', 'province_aid_qty', 'regency_aid_qty', 'donation_qty', 'beginning_good_qty', 'beginning_damaged_qty', 'disposed_damaged_qty', 'disposed_sold_qty', 'disposed_donated_qty', 'ending_good_qty', 'ending_damaged_qty'],
    finance_village_land: ['village_purchase_sqm', 'government_aid_sqm', 'province_aid_sqm', 'regency_aid_sqm', 'other_acquisition_sqm', 'rice_field_sqm', 'dry_field_sqm', 'garden_sqm', 'pond_sqm', 'dry_land_sqm', 'boundary_marked_sqm', 'boundary_unmarked_sqm', 'name_board_present_sqm', 'name_board_absent_sqm'],
})) {
    test(`kolom dinamis menampilkan nama yang jelas: ${key}`, async ({ page }, info) => {
        await signIn(page);
        await page.goto(`/dashboard?page=${key}`);
        await action(page, 'openCreate').click();
        for (const field of fields) await page.locator(`[wire\\:model="form.${field}"]`).fill('');
        const result = await submitAndInspect(page, 'save', info);
        for (const field of fields) expect(result.errors[`form.${field}`]).toBeDefined();
    });
}

test('kop surat: validasi margin menggunakan nama kolom', async ({ page }, info) => {
    await signIn(page);
    await page.goto('/dashboard?page=settings_letters');
    await action(page, 'openSettings').click();
    await page.locator('[wire\\:model\\.live\\.debounce\\.300ms="settings.margin_top"]').fill('');
    const result = await submitAndInspect(page, 'saveSettings', info);
    expect(result.visibleMessages.join(' ')).toContain('Margin atas (mm) wajib diisi.');
});

test('BUM Desa: validasi seluruh jenis formulir', async ({ page }, info) => {
    test.setTimeout(120_000);
    await signIn(page, 'e2e_direktur_bumdes');
    await page.goto('/dashboard?page=bumdes_profile');
    await action(page, 'openProfile').click();
    await page.locator('[wire\\:model="form.name"]').fill('BUM Desa Pengujian Validasi');
    await page.locator('form[wire\\:submit="save"] [type="submit"]').click();
    await expect(page.locator('form[wire\\:submit="save"]')).toHaveCount(0);
    for (const [section, type] of [['profile', 'unit'], ['parties', 'party'], ['products', 'product'], ['inventory', 'stock'], ['cash', 'cash'], ['assets', 'asset'], ['sales', 'transaction'], ['purchases', 'transaction']]) {
        await test.step(section, async () => {
            await page.goto(`/dashboard?page=bumdes_${section}`);
            await action(page, `openCreate('${type}')`).click();
            if (type === 'stock') await page.locator('[wire\\:model="form.quantity"]').fill('');
            await submitAndInspect(page, 'save', info);
        });
    }
});
