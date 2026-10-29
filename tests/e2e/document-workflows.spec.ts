import { execFileSync } from 'node:child_process';
import { expect, test, type Browser, type BrowserContext, type Locator, type Page } from '@playwright/test';
import { mapTile } from './helpers/map-tiles';

let refs: { family_uid: string; family_number: string; family_head: string; hamlet: string };
const failures = new WeakMap<Page, string[]>();
const actors = new WeakMap<Page, BrowserContext[]>();
const day = (offset = 0) => new Date(Date.now() + offset * 86400000).toISOString().slice(0, 10);

test.beforeAll(() => {
    refs = JSON.parse(execFileSync('php', ['tests/e2e/fixtures/workflow-seed.php'], {
        env: { ...process.env, APP_ENV: 'testing', DB_CONNECTION: 'sqlite', DB_DATABASE: '/private/tmp/smart-village-e2e.sqlite' },
    }).toString());
});
async function observe(context: BrowserContext, errors: string[]) {
    await context.route(/tile\.openstreetmap\.org/, route => route.fulfill({ contentType: 'image/png', body: mapTile }));
    const watch = (page: Page) => {
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => { if (response.status() >= 500) errors.push(`${response.status()} ${response.url()}`); });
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
async function openFamily(page: Page) {
    await page.goto('/dashboard?page=population_family_cards');
    await page.locator(`[wire\\:click="openDetail('${refs.family_uid}')"]`).click();
}
async function upload(form: Locator, field: string, name: string) {
    const finished = form.page().waitForResponse(response => /\/livewire[^/]*\/update/.test(response.url()) && (response.request().postData() ?? '').includes('_finishUpload'));
    await model(form, field).setInputFiles({ name, mimeType: 'image/png', buffer: mapTile });
    await finished;
}

test('E2E KK: validasi → tambah anggota → persetujuan Kasi → data resmi dan filter wilayah', async ({ page, browser }, info) => {
    await login(page, 'operator_desa');
    await openFamily(page);
    await page.locator('[wire\\:click="openAddMember"]').click();
    await page.locator('[wire\\:click="chooseMemberMode(\'new\')"]').click();
    const form = page.locator('form[wire\\:submit="saveMember"]');
    await form.locator('button[type="submit"]').click();
    await expect(form).toContainText('Tanggal Lahir wajib diisi.');
    await fill(form, {
        'memberForm.nik': '9999999999999801', 'memberForm.full_name': 'Anggota E2E Resmi',
        'memberForm.gender': 'FEMALE', 'memberForm.birth_place': 'Soppeng', 'memberForm.birth_date': '2002-06-20',
        'memberForm.religion': 'ISLAM', 'memberForm.marital_status': 'SINGLE',
        'memberForm.marriage_registration_status': 'NOT_APPLICABLE', 'memberForm.family_relationship': 'CHILD',
        'memberForm.education': 'BACHELOR', 'memberForm.occupation': 'Pekerja paruh waktu',
    });
    await form.locator('button[type="submit"]').click();
    await expect(form).toHaveCount(0);
    await expect(page.locator('body')).toContainText('Anggota baru ditambahkan dan menunggu verifikasi.');
    const reviewer = await actor(browser, page, 'kasi_pemerintahan');
    await reviewer.goto('/dashboard?page=population_residents');
    await reviewer.getByRole('button', { name: 'Menunggu', exact: true }).click();
    await model(reviewer, 'search').fill('Anggota E2E Resmi');
    await row(reviewer, 'Anggota E2E Resmi').getByRole('button', { name: /Periksa|Verifikasi/ }).click();
    await reviewer.getByRole('button', { name: 'Setujui', exact: true }).click();
    await reviewer.getByRole('button', { name: 'Ya, setujui', exact: true }).click();
    await openFamily(page);
    await page.getByRole('button', { name: 'Anggota Keluarga', exact: true }).click();
    await expect(page.locator('body')).toContainText('Anggota E2E Resmi');
    await page.reload();
    await openFamily(page);
    await page.getByRole('button', { name: 'Anggota Keluarga', exact: true }).click();
    await expect(page.locator('body')).toContainText('Anggota E2E Resmi');
    const admin = await actor(browser, page, 'super_admin');
    await admin.goto('/dashboard?page=population_residents');
    for (const [label, query] of [['Provinsi','SULAWESI SELATAN'],['Kabupaten/Kota','SOPPENG'],['Kecamatan','Liliraja'],['Desa/Kelurahan','Jampu']]) {
        await selectReference(admin, `Filter ${label}`, query, 'selectRegionFilter');
    }
    await model(admin, 'search').fill('Anggota E2E Resmi');
    await expect(row(admin, 'Anggota E2E Resmi')).toContainText('Terverifikasi');
    await admin.screenshot({ path: info.outputPath('anggota-resmi-filter.png'), fullPage: true });
});

test('E2E bansos: buat DDK dan program → ajukan → verifikasi → setujui → salurkan dengan bukti', async ({ page, browser }, info) => {
    await login(page, 'operator_desa');
    await openFamily(page);
    await page.locator('[wire\\:click="openSocioeconomicProfile"]').click();
    const ddk = page.locator('form[wire\\:submit="saveSocioeconomicProfile"]');
    await fill(ddk, {
        'socioeconomicForm.assessed_at': day(), 'socioeconomicForm.source': 'Pendataan E2E melalui UI',
        'socioeconomicForm.dwelling_status': 'OWNED', 'socioeconomicForm.drinking_water_source': 'PROTECTED_WELL',
        'socioeconomicForm.sanitation': 'PRIVATE', 'socioeconomicForm.electricity_source': 'PLN_METER',
    });
    await ddk.getByRole('button', { name: /Simpan/ }).click();
    await expect(ddk).toHaveCount(0);
    await page.goto('/dashboard?page=bansos_programs');
    await page.getByRole('button', { name: 'Tambah Program', exact: true }).click();
    const form = page.locator('form[wire\\:submit="save"]');
    await fill(form, {
        'form.code': 'E2E-UI-BLT', 'form.name': 'BLT Alur E2E UI', 'form.source_name': 'Dana Desa',
        'form.distribution_unit': 'rupiah', 'form.default_benefit_value': '600000', 'form.recipient_quota': '5',
        'form.period_label': 'Periode E2E', 'form.starts_at': day(-10), 'form.ends_at': day(60),
        'form.application_opens_at': day(-1), 'form.application_closes_at': day(30),
    });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(row(page, 'BLT Alur E2E UI')).toContainText('Draf');
    await row(page, 'BLT Alur E2E UI').getByRole('button', { name: 'Buka', exact: true }).click();
    await expect(row(page, 'BLT Alur E2E UI')).toContainText('Dibuka');
    await page.goto('/dashboard?page=bansos_recipients');
    await page.getByRole('button', { name: 'Tambah Calon', exact: true }).click();
    await model(form, 'form.social_assistance_program_id').selectOption({ label: 'BLT Alur E2E UI · Periode E2E' });
    await selectReference(page, 'Kartu Keluarga', refs.family_number, 'selectFamily');
    await model(form, 'form.family_socioeconomic_profile_id').selectOption(await model(form, 'form.family_socioeconomic_profile_id').locator('option').nth(1).getAttribute('value') as string);
    await model(form, 'form.requested_value').fill('600000');
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await row(page, 'BLT Alur E2E UI').getByRole('button', { name: 'Detail', exact: true }).click();
    await page.getByRole('button', { name: 'Ajukan Verifikasi', exact: true }).click();
    await expect(row(page, 'BLT Alur E2E UI')).toContainText('Diajukan');
    const verifier = await actor(browser, page, 'sekretaris_desa');
    await verifier.goto('/dashboard?page=bansos_verification');
    await row(verifier, 'BLT Alur E2E UI').getByRole('button', { name: 'Detail', exact: true }).click();
    await verifier.getByRole('dialog').getByRole('button', { name: 'Verifikasi', exact: true }).click();
    await verifier.locator('form[wire\\:submit="saveReview"]').getByRole('button', { name: 'Simpan Keputusan' }).click();
    await expect(row(verifier, 'BLT Alur E2E UI')).toContainText('Terverifikasi');
    const head = await actor(browser, page, 'kepala_desa');
    await head.goto('/dashboard?page=bansos_verification');
    await row(head, 'BLT Alur E2E UI').getByRole('button', { name: 'Detail', exact: true }).click();
    await head.getByRole('dialog').getByRole('button', { name: 'Setujui', exact: true }).click();
    const decision = head.locator('form[wire\\:submit="saveReview"]');
    await fill(decision, { 'review.decision_reference': 'SK-E2E-001', 'review.notes': 'Disetujui setelah pemeriksaan E2E.' });
    await decision.getByRole('button', { name: 'Simpan Keputusan' }).click();
    await expect(decision).toHaveCount(0);
    await head.goto('/dashboard?page=bansos_recipients');
    await expect(row(head, 'BLT Alur E2E UI')).toContainText('Disetujui');
    await page.goto('/dashboard?page=bansos_distributions');
    await row(page, 'BLT Alur E2E UI').getByRole('button', { name: 'Detail', exact: true }).click();
    await page.getByRole('button', { name: /Catat Penyaluran|Salurkan/, exact: true }).click();
    const distribution = page.locator('form[wire\\:submit="saveDistribution"]');
    await model(distribution, 'distribution.received_by_resident_id').selectOption(await model(distribution, 'distribution.received_by_resident_id').locator('option').nth(1).getAttribute('value') as string);
    await fill(distribution, { 'distribution.receipt_number': 'BST-E2E-001', 'distribution.location': 'Kantor Desa' });
    await upload(distribution, 'distributionEvidence', 'bukti-serah.png');
    await distribution.getByRole('button', { name: 'Simpan Penyaluran' }).click();
    await expect(row(page, 'BLT Alur E2E UI')).toContainText('Selesai Disalurkan');
    await page.reload();
    await expect(row(page, 'BLT Alur E2E UI')).toContainText('Selesai Disalurkan');
    await row(page, 'BLT Alur E2E UI').getByRole('button', { name: 'Detail', exact: true }).click();
    await expect(page.locator('body')).toContainText('BST-E2E-001');
    await page.screenshot({ path: info.outputPath('bansos-selesai-disalurkan.png'), fullPage: true });
});

test('E2E lokasi KK: pilih titik → simpan → muat ulang → ubah titik → periksa riwayat', async ({ page }, info) => {
    await login(page, 'operator_desa');
    await openFamily(page);
    await page.getByRole('button', { name: 'Identitas & Lokasi', exact: true }).click();
    await page.locator('[wire\\:click="openLocationForm"]').first().click();
    let form = page.locator('form[wire\\:submit="saveLocation"]');
    await fill(form, { 'locationForm.latitude': '-4.1234567', 'locationForm.longitude': '119.9876543', 'locationForm.notes': 'Lokasi awal E2E' });
    await form.getByRole('button', { name: /Simpan/ }).click();
    await expect(form).toHaveCount(0);
    await page.reload();
    await openFamily(page);
    await page.getByRole('button', { name: 'Identitas & Lokasi', exact: true }).click();
    await page.locator('[wire\\:click="openLocationForm"]').first().click();
    form = page.locator('form[wire\\:submit="saveLocation"]');
    await expect(model(form, 'locationForm.latitude')).toHaveValue('-4.1234567');
    await fill(form, { 'locationForm.latitude': '-4.2234567', 'locationForm.notes': 'Perubahan lokasi E2E' });
    await form.getByRole('button', { name: /Simpan/ }).click();
    await page.reload();
    await openFamily(page);
    await page.getByRole('button', { name: 'Identitas & Lokasi', exact: true }).click();
    await page.locator('[wire\\:click="openLocationForm"]').first().click();
    await expect(model(page, 'locationForm.latitude')).toHaveValue('-4.2234567');
    await page.screenshot({ path: info.outputPath('lokasi-kk-tersimpan.png'), fullPage: true });
});

test('E2E tanah kas desa: tolak luas tidak seimbang → simpan → buka ulang → ubah → periksa hasil', async ({ page }, info) => {
    await login(page, 'operator_desa');
    await page.goto('/dashboard?page=finance_village_land');
    await page.locator('[wire\\:click="openCreate"]').first().click();
    let form = page.locator('form[wire\\:submit="save"]');
    await fill(form, {
        'form.document_number': 'E2E-TKD-FULL-001', 'form.area_sqm': '100', 'form.acquired_at': day(-1),
        'form.location_detail': 'Blok tanah kas E2E', 'form.village_purchase_sqm': '90', 'form.garden_sqm': '100',
        'form.boundary_unmarked_sqm': '100', 'form.name_board_absent_sqm': '100',
    });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(form).toContainText('Total pembagian Perolehan tanah harus sama dengan luas tanah keseluruhan.');
    await model(form, 'form.village_purchase_sqm').fill('100');
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(form).toHaveCount(0);
    await page.reload();
    await model(page, 'search').fill('E2E-TKD-FULL-001');
    await row(page, 'E2E-TKD-FULL-001').getByRole('button', { name: 'Edit', exact: true }).click();
    form = page.locator('form[wire\\:submit="save"]');
    expect(Number(await model(form, 'form.area_sqm').inputValue())).toBe(100);
    await fill(form, {
        'form.area_sqm': '200', 'form.village_purchase_sqm': '200', 'form.garden_sqm': '200',
        'form.boundary_unmarked_sqm': '200', 'form.name_board_absent_sqm': '200',
    });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(form).toHaveCount(0);
    await page.reload();
    await model(page, 'search').fill('E2E-TKD-FULL-001');
    await row(page, 'E2E-TKD-FULL-001').getByRole('button', { name: 'Edit', exact: true }).click();
    expect(Number(await model(page, 'form.area_sqm').inputValue())).toBe(200);
    expect(Number(await model(page, 'form.garden_sqm').inputValue())).toBe(200);
    await page.screenshot({ path: info.outputPath('tanah-kas-hasil-edit.png'), fullPage: true });
});

test('E2E profil dan aparat: operator menyimpan → RW membaca hasil, register dan riwayat lewat akses cepat', async ({ page, browser }, info) => {
    await login(page, 'operator_desa');
    await page.goto('/dashboard?page=settings_profile');
    await page.getByRole('button', { name: 'Ubah Profil', exact: true }).click();
    let form = page.locator('form[wire\\:submit="save"]');
    await fill(form, { 'form.motto': 'Desa Melayani Warga E2E', 'form.office_address': 'Jalan Pelayanan E2E nomor 27' });
    await form.getByRole('button', { name: 'Simpan Profil', exact: true }).click();
    await expect(form).toHaveCount(0);
    await page.reload();
    await expect(page.locator('body')).toContainText('Jalan Pelayanan E2E nomor 27');
    await page.goto('/dashboard?page=administration_officials');
    await page.getByRole('button', { name: 'Tambah Catatan SK', exact: true }).first().click();
    form = page.locator('form[wire\\:submit="save"]');
    await model(form, 'form.position_id').selectOption({ label: 'Kaur Tata Usaha dan Umum' });
    await selectReference(page, 'Penduduk', refs.family_head, 'selectResident');
    await fill(form, {
        'form.appointment_decision_number': 'SK-E2E-APARAT-001',
        'form.appointment_decision_date': day(-1), 'form.started_at': day(-1),
    });
    await form.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(form).toHaveCount(0);
    const rw = await actor(browser, page, 'e2e_workflow_rw');
    await rw.goto('/dashboard');
    await rw.getByRole('button', { name: 'Profil Desa', exact: false }).filter({ has: rw.locator('h4') }).click();
    await expect(rw.getByRole('heading', { name: 'Jampu', exact: true })).toBeVisible();
    await expect(rw.locator('body')).toContainText('Jalan Pelayanan E2E nomor 27');
    await expect(rw.getByRole('button', { name: 'Ubah Profil', exact: true })).toHaveCount(0);
    await rw.reload();
    await expect(rw.locator('body')).toContainText('Jalan Pelayanan E2E nomor 27');
    await rw.goto('/dashboard');
    await rw.getByRole('button', { name: 'Pemerintah Desa', exact: false }).filter({ has: rw.locator('h4') }).click();
    await rw.getByRole('button', { name: 'Register Aparat & SK', exact: true }).click();
    await expect(rw.getByRole('heading', { name: 'Aparat Pemerintah Desa', exact: true })).toBeVisible();
    const villageSearch = rw.getByRole('searchbox', { name: 'Desa', exact: true });
    if (await villageSearch.count()) await selectReference(rw, 'Desa', 'Jampu', 'selectRegisterVillage');
    await expect(row(rw, refs.family_head)).toContainText('SK-E2E-APARAT-001');
    await expect(rw.locator('[wire\\:click="openCreate"]')).toHaveCount(0);
    const previousComponent = await rw.getByRole('heading', { name: 'Aparat Pemerintah Desa', exact: true }).evaluate(element => element.closest('[wire\\:id]')!.getAttribute('wire:id'));
    await rw.getByRole('button', { name: 'Riwayat Jabatan', exact: true }).click();
    await expect(rw.locator(`[wire\\:id="${previousComponent}"]`)).toHaveCount(0);
    if (await villageSearch.count()) await selectReference(rw, 'Desa', 'Jampu', 'selectRegisterVillage');
    await expect(row(rw, refs.family_head)).toContainText('SK-E2E-APARAT-001');
    await expect(rw.locator('body')).not.toContainText('@livewire(');
    await rw.screenshot({ path: info.outputPath('rw-register-tersimpan.png'), fullPage: true });
});

test('E2E objek pajak: buat wajib pajak → verifikasi → buat objek bertitik → verifikasi → tampil pada peta', async ({ page, browser }, info) => {
    await login(page, 'operator_desa');
    await page.goto('/dashboard?page=administration_revenues');
    await page.getByRole('button', { name: 'Wajib Pajak', exact: true }).click();
    await page.locator('[wire\\:click="openTaxpayerForm"]').first().click();
    const taxpayer = page.locator('form[wire\\:submit="saveTaxpayer"]');
    await selectReference(page, 'Sumber Identitas', refs.family_head, 'selectSource');
    await taxpayer.getByRole('button', { name: 'Simpan Profil', exact: true }).click();
    await expect(taxpayer).toHaveCount(0);
    const verifier = await actor(browser, page, 'sekretaris_desa');
    await verifier.goto('/dashboard?page=administration_revenues');
    await verifier.getByRole('button', { name: 'Wajib Pajak', exact: true }).click();
    await row(verifier, refs.family_head).getByRole('button', { name: 'Verifikasi', exact: true }).click();
    await expect(row(verifier, refs.family_head)).toContainText('Terverifikasi');
    await page.reload();
    await page.getByRole('button', { name: 'Objek Pajak', exact: true }).click();
    await page.getByRole('button', { name: '+ Tambah Objek', exact: true }).click();
    const object = page.locator('form[wire\\:submit="saveObject"]');
    await selectReference(page, 'Wajib Pajak Terverifikasi', refs.family_head, 'selectOwner');
    const classification = model(object, 'object.classification_id');
    await classification.selectOption(await classification.locator('option').nth(1).getAttribute('value') as string);
    await fill(object, {
        'object.object_number': 'PJK-E2E-FULL-001', 'object.name': 'Kebun Objek Pajak E2E',
        'object.address_text': 'Blok Kebun E2E', 'object.land_area_sqm': '250', 'object.building_area_sqm': '0',
    });
    await object.locator('.leaflet-container').click({ position: { x: 180, y: 160 } });
    await expect(model(object, 'object.latitude')).not.toHaveValue('');
    const latitude = await model(object, 'object.latitude').inputValue();
    const longitude = await model(object, 'object.longitude').inputValue();
    await object.getByRole('button', { name: 'Simpan Objek', exact: true }).click();
    await expect(object).toHaveCount(0);
    await row(page, 'PJK-E2E-FULL-001').getByRole('button', { name: 'Ajukan', exact: true }).click();
    await verifier.getByRole('button', { name: 'Objek Pajak', exact: true }).click();
    await row(verifier, 'PJK-E2E-FULL-001').getByRole('button', { name: 'Verifikasi', exact: true }).click();
    await expect(row(verifier, 'PJK-E2E-FULL-001')).toContainText('VERIFIED');
    await page.reload();
    await page.getByRole('button', { name: 'Peta Objek', exact: true }).click();
    await expect(page.locator('.leaflet-container path.leaflet-interactive')).toHaveCount(1);
    await page.locator('.leaflet-container path.leaflet-interactive').click();
    await expect(page.locator('.leaflet-popup')).toContainText('PJK-E2E-FULL-001');
    await page.getByRole('button', { name: 'Lihat peta bidang terkait' }).click();
    await expect(page.getByRole('dialog')).toContainText('PJK-E2E-FULL-001');
    const detailMap = page.getByRole('dialog').locator('.leaflet-container');
    const point = await detailMap.evaluate(element => {
        const map = (window as any).Alpine.$data(element.parentElement).map;
        const points: Array<{ lat: number; lng: number }> = [];
        map.eachLayer((layer: any) => { if (layer.getLatLng) points.push(layer.getLatLng()); });
        return points[0];
    });
    expect(point.lat).toBeCloseTo(Number(latitude), 6);
    expect(point.lng).toBeCloseTo(Number(longitude), 6);
    await page.screenshot({ path: info.outputPath('objek-pajak-terverifikasi.png'), fullPage: true });
});

test('E2E pengaduan warga: draf → ajukan → verifikasi → penugasan → tindak lanjut → tutup', async ({ page, browser }) => {
    const errors: string[] = [];
    const watchErrors = (target: Page) => {
        target.on('pageerror', error => errors.push(error.message));
        target.on('response', response => {
            if (response.status() >= 500 || response.status() === 422) {
                errors.push(`HTTP ${response.status()}: ${response.url()}`);
            }
        });
    };
    watchErrors(page);

    await login(page, 'masyarakat');
    await page.goto('/dashboard?page=citizen_complaints_new');
    const form = page.getByRole('dialog');
    await form.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Infrastruktur' });
    const title = 'Jalan warga E2E sampai selesai';
    await form.getByRole('textbox', { name: 'Judul', exact: true }).fill(title);
    await form.getByRole('textbox', { name: 'Uraian lengkap', exact: true }).fill('Jalan lingkungan rusak dan memerlukan tindak lanjut petugas desa.');
    await form.getByRole('textbox', { name: 'Lokasi kejadian', exact: true }).fill('Jalan lingkungan Desa Jampu');
    await form.getByRole('button', { name: 'Simpan Draf' }).click();
    await expect(form).toHaveCount(0);
    await expect(page).toHaveURL(/citizen_complaints_mine/);
    await page.reload();
    await expect(page.locator('form[wire\\:submit="save"]')).toHaveCount(0);
    const reporterRow = page.getByRole('row').filter({ hasText: title });
    await expect(reporterRow).toContainText('Draf');
    await reporterRow.getByRole('button', { name: 'Ajukan' }).click();
    await expect(reporterRow).toContainText('Diajukan');
    await expect(reporterRow).toContainText('PGD/');

    const operator = await actor(browser, page, 'operator_desa');
    watchErrors(operator);
    await operator.goto('/dashboard?page=complaint_list');
    const operatorRow = operator.getByRole('row').filter({ hasText: title });
    const act = async (label: string, expectedStatus: string, fill?: (dialog: ReturnType<Page['getByRole']>) => Promise<void>) => {
        await operatorRow.getByRole('button', { name: 'Detail' }).click();
        await operator.getByRole('dialog').first().getByRole('button', { name: label, exact: true }).click();
        const actionDialog = operator.getByRole('dialog').last();
        if (fill) await fill(actionDialog);
        await actionDialog.getByRole('button', { name: 'Simpan Tindakan' }).click();
        await expect(actionDialog).toHaveCount(0);
        await expect(operatorRow).toContainText(expectedStatus);
    };
    await act('Verifikasi', 'Terverifikasi');
    await act('Tugaskan', 'Ditugaskan', async dialog => {
        await dialog.getByRole('searchbox', { name: 'Petugas penerima' }).fill('Operator');
        await operator.locator('button[wire\\:click^="selectAssignee("]').filter({ hasText: 'Operator Desa Jampu', visible: true }).click();
        await dialog.getByRole('textbox', { name: 'Instruksi' }).fill('Periksa kondisi jalan dan lakukan koordinasi perbaikan.');
    });
    await act('Catat Tindak Lanjut', 'Ditindaklanjuti', async dialog => {
        await dialog.getByRole('textbox', { name: 'Ringkasan untuk pelapor' }).fill('Petugas telah memeriksa lokasi jalan rusak.');
    });
    await act('Selesaikan', 'Diselesaikan', async dialog => {
        await dialog.getByRole('textbox', { name: 'Catatan (wajib)' }).fill('Perbaikan jalan telah selesai dan diperiksa petugas.');
    });

    const head = await actor(browser, page, 'kepala_desa');
    watchErrors(head);
    await head.goto('/dashboard?page=complaint_list');
    const headRow = head.getByRole('row').filter({ hasText: title });
    await expect(headRow).toContainText('Diselesaikan');
    await headRow.getByRole('button', { name: 'Detail' }).click();
    await head.getByRole('dialog').first().getByRole('button', { name: 'Tutup', exact: true }).click();
    const closeDialog = head.getByRole('dialog').last();
    await closeDialog.getByRole('button', { name: 'Simpan Tindakan' }).click();
    await expect(closeDialog).toHaveCount(0);
    await expect(headRow).toContainText('Ditutup');

    await page.reload();
    await expect(page.getByRole('row').filter({ hasText: title })).toContainText('Ditutup');
    expect(errors).toEqual([]);

});


test('E2E polygon: gambar → simpan → buka ulang → ubah → batal hapus → periksa versi', async ({ page }, info) => {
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

