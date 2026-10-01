import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page, username: string) {
    await page.goto('/');
    await page.locator('input[name="login"]').fill(username);
    await page.locator('input[name="password"]').fill('password');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
}

test('pengaturan darurat, multi penerima, pengajuan warga dan running text', async ({ page, browser }) => {
    test.setTimeout(60_000);
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    await signIn(page, 'sekretaris_desa');
    await page.goto('/dashboard?page=complaint_settings');
    await expect(page.getByRole('heading', { name: 'Pengaturan Tujuan & SLA' })).toBeVisible();
    await page.getByRole('button', { name: 'Tambah Pengaturan' }).first().click();
    const settings = page.getByRole('dialog');
    await settings.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Kecelakaan' });
    await settings.getByRole('combobox', { name: 'Tipe pengaduan', exact: true }).selectOption('EMERGENCY');
    await expect(settings.getByRole('spinbutton', { name: 'Batas respons (menit)', exact: true })).toHaveValue('15');
    await settings.getByRole('searchbox', { name: 'Instansi / Dinas' }).fill('Kantor Desa');
    await page.locator('button[wire\\:click^="selectInstitution("]').filter({ hasText: 'Kantor Desa', visible: true }).click();
    await settings.getByRole('searchbox', { name: 'Tambah Petugas / Pimpinan Penerima' }).fill('Operator');
    const firstRecipient = page.locator('button[wire\\:click^="selectRecipient("]').filter({ hasText: 'Operator Desa Jampu', visible: true });
    await expect(firstRecipient).toBeVisible();
    await firstRecipient.click();
    await expect(settings.getByRole('button', { name: 'Hapus', exact: true })).toHaveCount(1);
    await settings.getByRole('searchbox', { name: 'Tambah Petugas / Pimpinan Penerima' }).fill('Sekretaris');
    await page.locator('button[wire\\:click^="selectRecipient("]').filter({ hasText: 'Sekretaris Desa Jampu', visible: true }).click();
    await expect(settings.getByRole('button', { name: 'Hapus', exact: true })).toHaveCount(2);
    await settings.getByRole('button', { name: 'Simpan Pengaturan' }).click();
    await expect(settings).toHaveCount(0);
    const row = page.getByRole('row').filter({ hasText: 'Kecelakaan' });
    await expect(row).toContainText('Darurat');
    await expect(row).toContainText('Kantor Desa');
    await expect(row).toContainText('Respons: 15 menit');

    const citizenContext = await browser.newContext();
    const citizen = await citizenContext.newPage();
    citizen.on('pageerror', error => errors.push(error.message));
    await signIn(citizen, 'masyarakat');
    await citizen.goto('/dashboard?page=citizen_complaints_new');
    const form = citizen.getByRole('dialog');
    await form.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Kecelakaan' });
    await expect(form.getByRole('combobox', { name: 'Tipe pengaduan', exact: true })).toHaveValue('EMERGENCY');
    await expect(form).toContainText('Kantor Desa');
    await form.getByRole('textbox', { name: 'Judul', exact: true }).fill('Kecelakaan uji penerusan otomatis');
    await form.getByRole('textbox', { name: 'Uraian lengkap', exact: true }).fill('Pengujian penanganan kecelakaan yang membutuhkan dua penerima.');
    await form.getByRole('textbox', { name: 'Lokasi kejadian', exact: true }).fill('Jalan lingkungan dekat balai desa');
    await form.getByRole('button', { name: 'Simpan Draf' }).click();
    await expect(form).toHaveCount(0);
    const complaint = citizen.getByRole('row').filter({ hasText: 'Kecelakaan uji penerusan otomatis' });
    await complaint.getByRole('button', { name: 'Ajukan', exact: true }).click();
    await expect(complaint).toContainText('Ditugaskan');
    await page.goto('/dashboard?page=complaint_assignments');
    const ticker = page.getByRole('region', { name: 'Pengaduan darurat aktif' });
    await expect(ticker).toBeVisible();
    await expect(ticker).toContainText('Kecelakaan');
    await ticker.getByRole('button', { name: 'Jeda', exact: true }).click();
    await expect(ticker.getByRole('button', { name: 'Lanjutkan', exact: true })).toHaveAttribute('aria-pressed', 'true');
    await page.getByRole('row').filter({ hasText: 'Kecelakaan uji penerusan otomatis' }).getByRole('button', { name: 'Detail' }).click();
    await expect(page.getByRole('dialog')).toContainText('Penerima & Batas Tindak Lanjut');
    await expect(page.getByRole('dialog')).toContainText('Kantor Desa');
    expect(errors).toEqual([]);
    await citizenContext.close();
});


test('super admin dapat membuat draf pengaduan dengan memilih desa di dalam form', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', response => {
        if (response.status() >= 500 || response.status() === 422) errors.push(`HTTP ${response.status()}: ${response.url()}`);
    });
    await signIn(page, 'super_admin');
    await page.goto('/dashboard?page=complaint_list');
    await page.getByRole('button', { name: 'Buat Pengaduan' }).first().click();
    const form = page.getByRole('dialog');
    await expect(form).toBeVisible();
    await expect(form).toContainText('Pilih desa sebelum mengisi pengaduan.');
    await expect(form.getByRole('combobox', { name: 'Prioritas' })).toHaveCount(0);
    const village = form.getByRole('searchbox', { name: 'Desa pengaduan' });
    await village.fill('Jampu');
    const option = page.locator('button[wire\\:click^="selectVillage("]').filter({ hasText: 'Jampu', visible: true }).first();
    await expect(option).toBeVisible();
    await option.click();
    await expect(form).not.toContainText('Pilih desa sebelum mengisi pengaduan.');
    await form.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Infrastruktur' });
    await form.getByRole('textbox', { name: 'Judul', exact: true }).fill('Jalan lingkungan perlu diperbaiki');
    await form.getByRole('textbox', { name: 'Uraian lengkap', exact: true }).fill('Kondisi jalan rusak dan perlu pemeriksaan petugas.');
    await form.getByRole('textbox', { name: 'Lokasi kejadian', exact: true }).fill('Dekat kantor desa.');
    await form.getByRole('button', { name: 'Simpan Draf' }).click();
    await expect(form).toHaveCount(0);
    await expect(page.getByRole('row').filter({ hasText: 'Jalan lingkungan perlu diperbaiki' })).toBeVisible();
    expect(errors).toEqual([]);
});

test('pengaduan normal diproses lintas peran sampai penutupan terkonfirmasi', async ({ page, browser }) => {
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

    await signIn(page, 'super_admin');
    await page.goto('/dashboard?page=complaint_list');
    await page.getByRole('button', { name: 'Buat Pengaduan' }).first().click();
    const form = page.getByRole('dialog');
    await form.getByRole('searchbox', { name: 'Desa pengaduan' }).fill('Jampu');
    await page.locator('button[wire\\:click^="selectVillage("]').filter({ hasText: 'Jampu', visible: true }).first().click();
    await form.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Infrastruktur' });
    const title = 'Jalan rusak untuk uji konfirmasi E2E';
    await form.getByRole('textbox', { name: 'Judul', exact: true }).fill(title);
    await form.getByRole('textbox', { name: 'Uraian lengkap', exact: true }).fill('Jalan lingkungan rusak dan memerlukan tindak lanjut petugas desa.');
    await form.getByRole('textbox', { name: 'Lokasi kejadian', exact: true }).fill('Jalan lingkungan Desa Jampu');
    await form.getByRole('button', { name: 'Simpan Draf' }).click();
    await expect(form).toHaveCount(0);
    const reporterRow = page.getByRole('row').filter({ hasText: title });
    await expect(reporterRow).toContainText('Draf');
    await reporterRow.getByRole('button', { name: 'Ajukan' }).click();
    await expect(reporterRow).toContainText('Diajukan');
    await expect(reporterRow).toContainText('PGD/');

    const operatorContext = await browser.newContext();
    const operator = await operatorContext.newPage();
    watchErrors(operator);
    await signIn(operator, 'operator_desa');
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

    const headContext = await browser.newContext();
    const head = await headContext.newPage();
    watchErrors(head);
    await signIn(head, 'kepala_desa');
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
    await operatorContext.close();
    await headContext.close();
});

test('akun dinas hanya menerima pengaduan sesuai instansi dan respons pertama tercatat', async ({ page, browser }) => {
    test.setTimeout(120_000);
    const errors: string[] = [];
    const watchErrors = (target: Page) => {
        target.on('pageerror', error => errors.push(error.message));
        target.on('response', response => {
            if (response.status() >= 500 || response.status() === 422) errors.push(`HTTP ${response.status()}: ${response.url()}`);
        });
    };
    watchErrors(page);

    await signIn(page, 'super_admin');
    await page.goto('/dashboard?page=user_accounts');
    await page.getByRole('button', { name: 'Tambah Pengguna' }).click();
    const accountForm = page.locator('form[wire\\:submit="save"]');
    await accountForm.getByRole('textbox', { name: 'Nama lengkap' }).fill('Petugas PUPR E2E');
    await accountForm.getByRole('textbox', { name: 'Email' }).fill('petugas.pupr.e2e@example.test');
    await accountForm.getByRole('textbox', { name: 'Username' }).fill('petugas_pupr_e2e');
    await accountForm.getByRole('textbox', { name: 'Password awal' }).fill('password-awal');
    await accountForm.getByRole('combobox', { name: 'Role', exact: true }).selectOption('petugas_dinas');
    await accountForm.getByRole('searchbox', { name: 'Instansi asal (wajib)' }).fill('Pekerjaan Umum');
    await page.locator('button[wire\\:click^="selectInstitution("]').filter({ hasText: 'Dinas Pekerjaan Umum dan Penataan Ruang', visible: true }).click({ timeout: 10_000 });
    await accountForm.getByRole('combobox', { name: 'Kabupaten' }).selectOption({ label: 'SOPPENG' }, { timeout: 10_000 });
    await accountForm.getByRole('button', { name: 'Simpan pengguna' }).click();
    await expect(accountForm).toHaveCount(0);
    await expect(page.getByRole('row').filter({ hasText: 'Petugas PUPR E2E' })).toContainText('Dinas Pekerjaan Umum dan Penataan Ruang');

    const secretaryContext = await browser.newContext();
    const secretary = await secretaryContext.newPage();
    watchErrors(secretary);
    await signIn(secretary, 'sekretaris_desa');
    await secretary.goto('/dashboard?page=complaint_settings');
    await secretary.getByRole('button', { name: 'Tambah Pengaturan' }).first().click();
    const settings = secretary.getByRole('dialog');
    await settings.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Infrastruktur' });
    await settings.getByRole('searchbox', { name: 'Instansi / Dinas' }).fill('Perhubungan');
    await secretary.locator('button[wire\\:click^="selectInstitution("]').filter({ hasText: 'Dinas Perhubungan', visible: true }).click({ timeout: 10_000 });
    await settings.getByRole('searchbox', { name: 'Tambah Petugas / Pimpinan Penerima' }).fill('Petugas PUPR E2E');
    await expect(secretary.locator('button[wire\\:click^="selectRecipient("]').filter({ hasText: 'Petugas PUPR E2E', visible: true })).toHaveCount(0);
    await settings.getByRole('searchbox', { name: 'Instansi / Dinas' }).fill('Pekerjaan Umum');
    await secretary.locator('button[wire\\:click^="selectInstitution("]').filter({ hasText: 'Dinas Pekerjaan Umum dan Penataan Ruang', visible: true }).click({ timeout: 10_000 });
    await settings.getByRole('searchbox', { name: 'Tambah Petugas / Pimpinan Penerima' }).click();
    const recipient = secretary.locator('button[wire\\:click^="selectRecipient("]').filter({ hasText: 'Petugas PUPR E2E', visible: true });
    await expect(recipient).toBeVisible();
    await recipient.click();
    await settings.getByRole('button', { name: 'Simpan Pengaturan' }).click();
    await expect(settings).toHaveCount(0);

    const citizenContext = await browser.newContext();
    const citizen = await citizenContext.newPage();
    watchErrors(citizen);
    await signIn(citizen, 'masyarakat');
    await citizen.goto('/dashboard?page=citizen_complaints_new');
    const complaintForm = citizen.getByRole('dialog');
    await complaintForm.getByRole('combobox', { name: 'Kategori', exact: true }).selectOption({ label: 'Infrastruktur' });
    const title = 'Jalan rusak untuk uji akun dinas E2E';
    await complaintForm.getByRole('textbox', { name: 'Judul', exact: true }).fill(title);
    await complaintForm.getByRole('textbox', { name: 'Uraian lengkap', exact: true }).fill('Kerusakan jalan memerlukan pemeriksaan petugas PUPR.');
    await complaintForm.getByRole('textbox', { name: 'Lokasi kejadian', exact: true }).fill('Jalan Desa Jampu');
    await complaintForm.getByRole('button', { name: 'Simpan Draf' }).click();
    await citizen.getByRole('row').filter({ hasText: title }).getByRole('button', { name: 'Ajukan' }).click();
    await expect(citizen.getByRole('row').filter({ hasText: title })).toContainText('Diajukan');

    const agencyContext = await browser.newContext();
    const agency = await agencyContext.newPage();
    watchErrors(agency);
    await agency.goto('/');
    await agency.locator('input[name="login"]').fill('petugas_pupr_e2e');
    await agency.locator('input[name="password"]').fill('password-awal');
    await agency.locator('button[type="submit"]').click();
    await expect(agency).toHaveURL(/\/password\/change/);
    await agency.locator('input[name="current_password"]').fill('password-awal');
    await agency.locator('input[name="password"]').fill('PasswordBaru12345');
    await agency.locator('input[name="password_confirmation"]').fill('PasswordBaru12345');
    await agency.getByRole('button', { name: 'Simpan Password' }).click();
    await expect(agency).toHaveURL(/\/dashboard/);
    await agency.goto('/dashboard?page=complaint_list');
    await expect(agency.getByRole('row').filter({ hasText: title })).toHaveCount(0);

    const operatorContext = await browser.newContext();
    const operator = await operatorContext.newPage();
    watchErrors(operator);
    await signIn(operator, 'operator_desa');
    await operator.goto('/dashboard?page=complaint_list');
    await operator.getByRole('row').filter({ hasText: title }).getByRole('button', { name: 'Detail' }).click();
    await operator.getByRole('dialog').first().getByRole('button', { name: 'Verifikasi' }).click();
    await operator.getByRole('dialog').last().getByRole('button', { name: 'Simpan Tindakan' }).click();
    await expect(operator.getByRole('row').filter({ hasText: title })).toContainText('Ditugaskan');

    await agency.reload();
    const agencyRow = agency.getByRole('row').filter({ hasText: title });
    await expect(agencyRow).toContainText('Ditugaskan');
    await agencyRow.getByRole('button', { name: 'Detail' }).click();
    await expect(agency.getByRole('dialog').first()).toContainText('Dinas Pekerjaan Umum dan Penataan Ruang');
    await agency.getByRole('dialog').first().getByRole('button', { name: 'Catat Tindak Lanjut' }).click();
    const followUp = agency.getByRole('dialog').last();
    await expect(followUp).toContainText('sekaligus mencatat penerimaan tugas dan waktu respons');
    await followUp.getByRole('textbox', { name: 'Ringkasan untuk pelapor' }).fill('Petugas PUPR telah memeriksa kerusakan jalan.');
    await followUp.getByRole('button', { name: 'Simpan Tindakan' }).click();
    await expect(agencyRow).toContainText('Ditindaklanjuti');
    expect(errors).toEqual([]);
    await secretaryContext.close();
    await citizenContext.close();
    await agencyContext.close();
    await operatorContext.close();
});
