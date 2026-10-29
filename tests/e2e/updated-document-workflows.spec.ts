import { execFileSync } from 'node:child_process';
import { expect, test, type Browser, type BrowserContext, type Locator, type Page } from '@playwright/test';
import { mapTile } from './helpers/map-tiles';

let refs: { family_uid: string; family_number: string; family_head: string; hamlet: string; receipt_code: string; expense_code: string };
const failures = new WeakMap<Page, string[]>();
const actors = new WeakMap<Page, BrowserContext[]>();
const day = (offset = 0) => new Date(Date.now() + offset * 86400000).toISOString().slice(0, 10);

test.beforeAll(() => {
    refs = JSON.parse(execFileSync('php', ['tests/e2e/fixtures/updated-workflow-seed.php'], {
        env: { ...process.env, APP_ENV: 'testing', DB_CONNECTION: 'sqlite', DB_DATABASE: '/private/tmp/smart-village-e2e.sqlite' },
    }).toString());
});
async function observe(context: BrowserContext, errors: string[]) {
    await context.route(/tile\.openstreetmap\.org/, route => route.fulfill({ contentType: 'image/png', body: mapTile }));
    const watch = (page: Page) => {
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => { if (response.status() >= 400 && /dashboard|livewire/.test(response.url())) errors.push(`${response.status()} ${response.url()}`); });
    };
    context.pages().forEach(watch);
    context.on('page', watch);
}
test.beforeEach(async ({ page }) => {
    page.setDefaultTimeout(15_000);
    const errors: string[] = [];
    failures.set(page, errors);
    actors.set(page, []);
    await observe(page.context(), errors);
});
test.afterEach(async ({ page }) => {
    for (const context of actors.get(page) ?? []) await context.close();
    expect(failures.get(page)).toEqual([]);
});
async function login(page: Page, username: string) {
    await page.goto('/');
    await page.locator('[name="login"]').fill(username);
    await page.locator('[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/dashboard/);
}
async function actor(browser: Browser, root: Page, username: string) {
    const context = await browser.newContext();
    actors.get(root)!.push(context);
    await observe(context, failures.get(root)!);
    const page = await context.newPage();
    page.setDefaultTimeout(15_000);
    await login(page, username);
    return page;
}
function model(root: Page | Locator, name: string) {
    return root.locator(['', '.live', '.live.debounce.300ms', '.live.debounce.400ms']
        .map(suffix => `[wire\\:model${suffix.replaceAll('.', '\\.')}="${name}"]`).join(','));
}
async function fill(root: Page | Locator, values: Record<string, string>) {
    for (const [name, value] of Object.entries(values)) {
        const input = model(root, name);
        if (await input.evaluate(element => element.tagName) === 'SELECT') await input.selectOption(value);
        else await input.fill(value);
    }
}
async function selectReference(page: Page, label: string, query: string, action: string) {
    await page.getByRole('searchbox', { name: label, exact: true }).fill(query);
    await page.locator(`[wire\\:click^="${action}("]`).filter({ visible: true }).first().click();
}
function row(page: Page, text: string) { return page.getByRole('row').filter({ hasText: text }); }

test('E2E #13 APBDes: cari desa dua huruf → buat → isi penerimaan/pengeluaran → ajukan → Kepala Desa menyetujui', async ({ page, browser }, info) => {
    const year = String(new Date().getFullYear() + 1);
    await login(page, 'super_admin');
    await page.goto('/dashboard?page=finance_budget');
    await page.getByRole('searchbox', { name: 'Desa', exact: true }).fill('Ja');
    await expect(page.locator('[wire\\:click^="selectVillage("]').filter({ visible: true }).first()).toBeVisible();
    await page.getByRole('searchbox', { name: 'Desa', exact: true }).fill('Jampu');
    await page.locator('[wire\\:click^="selectVillage("]').filter({ visible: true, hasText: 'Jampu' }).first().click();
    await expect(page.getByRole('searchbox', { name: 'Desa', exact: true })).toHaveValue('Jampu');
    await model(page, 'year').fill(year);
    await page.getByRole('button', { name: 'Buat APBDes', exact: true }).first().click();
    const budget = page.locator('form[wire\\:submit="saveBudget"]');
    await fill(budget, { 'budgetForm.year': year, 'budgetForm.notes': 'APBDes E2E temuan 13' });
    await budget.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(budget).toHaveCount(0);
    for (const [code, amount, notes] of [[refs.receipt_code, '200000', 'Penerimaan E2E'], [refs.expense_code, '150000', 'Pengeluaran E2E']]) {
        await page.getByRole('button', { name: 'Tambah Rincian', exact: true }).first().click();
        const line = page.locator('form[wire\\:submit="saveLine"]');
        const option = model(line, 'lineForm.account_code_id').locator('option').filter({ hasText: code }).first();
        await model(line, 'lineForm.account_code_id').selectOption(await option.getAttribute('value') as string);
        await fill(line, { 'lineForm.amount': amount, 'lineForm.notes': notes });
        await line.getByRole('button', { name: 'Simpan', exact: true }).click();
        await expect(row(page, notes)).toBeVisible();
    }
    await page.getByRole('button', { name: 'Ajukan APBDes', exact: true }).click();
    await expect(page.locator('body')).toContainText('Status: Diajukan');
    const head = await actor(browser, page, 'kepala_desa');
    await head.goto('/dashboard?page=finance_budget');
    await model(head, 'year').fill(year);
    await head.getByRole('button', { name: 'Setujui APBDes', exact: true }).click();
    await expect(head.locator('body')).toContainText('Status: Disetujui');
    await page.reload();
    await page.getByRole('searchbox', { name: 'Desa', exact: true }).fill('Jampu');
    await page.locator('[wire\\:click^="selectVillage("]').filter({ visible: true, hasText: 'Jampu' }).first().click();
    await model(page, 'year').fill(year);
    await expect(page.locator('body')).toContainText('Status: Disetujui');
    await expect(row(page, 'Penerimaan E2E')).toContainText('200.000,00');
    await expect(row(page, 'Pengeluaran E2E')).toContainText('150.000,00');
    await page.screenshot({ path: info.outputPath('apbdes-disetujui.png'), fullPage: true });
});

test('E2E #14 agenda: petugas membuat dan menjadwalkan → RW membuka daftar dan detail dari dashboard', async ({ page, browser }, info) => {
    await login(page, 'sekretaris_desa');
    await page.goto('/dashboard?page=administration_agendas');
    await page.getByRole('button', { name: 'Buat Agenda', exact: true }).click();
    const form = page.locator('form[wire\\:submit="save"]');
    await fill(form, {
        'form.agenda_type': 'MEETING', 'form.title': 'Rapat Koordinasi RW E2E',
        'form.description': 'Undangan koordinasi pelayanan warga untuk Ketua RW.', 'form.location': 'Aula Desa E2E',
        'form.starts_at': day(2) + 'T10:00', 'form.ends_at': day(2) + 'T12:00',
    });
    await selectReference(page, 'Penanggung Jawab', 'Operator Desa Jampu', 'selectResponsible');
    await form.getByRole('button', { name: 'Simpan Draft', exact: true }).click();
    await expect(form).toHaveCount(0);
    await page.getByRole('dialog').getByRole('button', { name: 'Jadwalkan & Buat Reminder', exact: true }).click();
    await expect(page.getByRole('dialog')).toContainText('Terjadwal');
    const rw = await actor(browser, page, 'e2e_workflow_rw');
    const card = rw.locator('article').filter({ has: rw.getByRole('heading', { name: 'Agenda Terdekat', exact: true }) });
    await expect(card).toContainText('Rapat Koordinasi RW E2E');
    await card.getByRole('button', { name: 'Lihat semua', exact: true }).click();
    await expect(rw.getByRole('dialog', { name: 'Agenda Mendatang' })).toBeVisible();
    await rw.getByRole('dialog').getByRole('button', { name: /Rapat Koordinasi RW E2E/ }).click();
    const detail = rw.getByRole('dialog', { name: 'Rapat Koordinasi RW E2E' });
    await expect(detail).toContainText('Undangan koordinasi pelayanan warga untuk Ketua RW.');
    await expect(detail).toContainText('Aula Desa E2E');
    await expect(detail).toContainText('Operator Desa Jampu');
    await expect(detail.getByRole('button', { name: /Ubah|Jadwalkan|Batalkan/ })).toHaveCount(0);
    await detail.getByRole('button', { name: 'Tutup', exact: true }).click();
    await rw.reload();
    await card.getByRole('button', { name: 'Rapat Koordinasi RW E2E', exact: true }).click();
    await expect(detail).toContainText('Aula Desa E2E');
    await rw.screenshot({ path: info.outputPath('rw-detail-agenda.png'), fullPage: true });
});

test('E2E #15–16 BUMDes: simpan supplier/pelanggan penduduk → beli stok → jual dengan label dan subtotal → posting', async ({ page }, info) => {
    await login(page, 'e2e_updates_bumdes');
    await page.goto('/dashboard?page=bumdes_profile');
    await page.getByRole('button', { name: 'Buat Profil BUM Desa', exact: true }).click();
    let form = page.locator('form[wire\\:submit="save"]');
    await fill(form, { 'form.name': 'BUM Desa E2E Pembaruan', 'form.registration_number': 'REG-E2E-UPDATES' });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(form).toHaveCount(0);
    await page.locator('[wire\\:click="openCreate(\'unit\')"]').click();
    await fill(form, { 'form.code': 'TOKO-E2E', 'form.name': 'Toko E2E Pembaruan' });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(row(page, 'Toko E2E Pembaruan')).toBeVisible();
    await page.goto('/dashboard?page=bumdes_parties');
    for (const type of ['SUPPLIER', 'CUSTOMER']) {
        await page.locator('[wire\\:click="openCreate(\'party\')"]').click();
        await fill(form, { 'form.type': type, 'form.reference_type': 'RESIDENT' });
        await selectReference(page, 'Penduduk', refs.family_head.slice(0, 4), 'selectResident');
        await expect(page.getByRole('searchbox', { name: 'Penduduk', exact: true })).toHaveValue(refs.family_head);
        await form.getByRole('button', { name: 'Simpan', exact: true }).click();
        await expect(form).toHaveCount(0);
        await page.reload();
        const party = row(page, refs.family_head).filter({ hasText: type === 'SUPPLIER' ? 'Supplier' : 'Pelanggan' });
        await party.getByRole('button', { name: 'Ubah', exact: true }).click();
        await expect(page.getByRole('searchbox', { name: 'Penduduk', exact: true })).toHaveValue(refs.family_head);
        await form.getByRole('button', { name: 'Batal', exact: true }).click();
    }
    await page.goto('/dashboard?page=bumdes_products');
    await page.locator('[wire\\:click="openCreate(\'product\')"]').click();
    await model(form, 'form.bumdes_unit_id').selectOption({ label: 'Toko E2E Pembaruan' });
    await fill(form, { 'form.code': 'BRG-E2E-UPDATES', 'form.name': 'Produk E2E Pembaruan', 'form.unit': 'pcs', 'form.purchase_price': '1000', 'form.selling_price': '2000' });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(form).toHaveCount(0);
    for (const [section, quantity, price, paid, description] of [
        ['bumdes_purchases', '10', '1000', '0', 'Pembelian E2E Pembaruan'],
        ['bumdes_sales', '2', '2000', '4000', 'Penjualan E2E Pembaruan'],
    ]) {
        await page.goto('/dashboard?page=' + section);
        await page.locator('[wire\\:click="openCreate(\'transaction\')"]').click();
        await model(form, 'form.bumdes_unit_id').selectOption({ label: 'Toko E2E Pembaruan' });
        await model(form, 'form.bumdes_party_id').selectOption({ label: refs.family_head });
        if (paid !== '0') await model(form, 'form.bumdes_cash_account_id').selectOption({ label: 'Kas Utama' });
        await fill(form, { 'form.paid_amount': paid, 'form.description': description });
        await page.setViewportSize({ width: 390, height: 900 });
        await model(form, 'transactionLines.0.bumdes_product_id').selectOption({ label: 'Produk E2E Pembaruan · pcs' });
        await form.getByRole('spinbutton', { name: 'Jumlah', exact: true }).fill(quantity);
        await form.getByRole('spinbutton', { name: 'Harga Satuan (Rp)', exact: true }).fill(price);
        await expect(form.getByRole('status')).toContainText(paid === '0' ? '10.000' : '4.000');
        await expect(form.getByText('Harga Satuan (Rp)', { exact: true })).toBeVisible();
        await page.setViewportSize({ width: 1280, height: 900 });
        await expect(form.getByRole('spinbutton', { name: 'Jumlah', exact: true })).toHaveValue(quantity);
        await page.screenshot({ path: info.outputPath(section + '-rincian.png'), fullPage: true });
        await form.getByRole('button', { name: 'Simpan', exact: true }).click();
        await expect(form).toHaveCount(0);
        await row(page, description).getByRole('button', { name: 'Posting', exact: true }).click();
        await expect(row(page, description)).toContainText(paid === '0' ? 'POSTED' : 'PAID');
        await page.reload();
        await expect(row(page, description)).toContainText(paid === '0' ? '10.000' : '4.000');
        await row(page, description).getByRole('button', { name: 'Detail', exact: true }).click();
        await expect(page.getByRole('dialog')).toContainText(description);
        await expect(page.getByRole('dialog')).toContainText(paid === '0' ? 'POSTED' : 'PAID');
        await expect(page.getByRole('dialog').getByRole('table')).toContainText(paid === '0' ? '10.000,00' : '4.000,00');
        await page.getByRole('dialog').getByRole('button', { name: 'Tutup detail transaksi', exact: true }).click();
    }
    await page.goto('/dashboard?page=bumdes_inventory');
    await expect(row(page, 'Produk E2E Pembaruan')).toContainText('8,000 pcs');
    await page.goto('/dashboard?page=bumdes_cash');
    await expect(page.locator('body')).toContainText('4.000,00');
});
