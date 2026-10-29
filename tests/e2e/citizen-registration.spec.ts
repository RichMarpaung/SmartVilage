import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

test('E2E registrasi: daftar lewat KTP → perbaikan foto → persetujuan operator → login warga', async ({ page, browser }) => {
    const failures: string[] = [];
    const watch = (target: typeof page) => {
        target.on('pageerror', error => failures.push(error.message));
        target.on('response', response => { if (response.status() >= 500) failures.push(`${response.status()} ${response.url()}`); });
    };
    watch(page);
    const nik = '7312020303900003';
    const familyCardNumber = '7312020303900000';
    const email = 'warga.playwright@example.test';
    const password = 'PasswordBaru123';

    execFileSync('php', ['-r', `
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
        if (!$app->environment('testing') || Illuminate\\Support\\Facades\\DB::connection()->getDatabaseName() !== '/private/tmp/smart-village-e2e.sqlite') throw new RuntimeException('Isolated browser database required');
        $base = App\\Models\\Resident::where('nik', '7312020101900001')->firstOrFail();
        $resident = $base->replicate();
        $resident->uid = null;
        $resident->nik = '${nik}';
        $resident->family_card_id = null;
        $resident->family_card_number = '${familyCardNumber}';
        $resident->full_name = 'Warga Uji Playwright';
        $resident->save();
    `], {
        cwd: process.cwd(),
        env: {
            ...process.env,
            APP_ENV: 'testing',
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: '/private/tmp/smart-village-e2e.sqlite',
        },
    });

    await page.goto('/');
    await page.getByRole('button', { name: 'Daftar Akun Masyarakat' }).click();
    const form = page.getByRole('dialog');
    await expect(form).toBeVisible();
    await expect(form.locator('input[wire\\:model="registrationForm.nik"]')).toHaveCount(0);

    await form.getByRole('button', { name: 'Daftar', exact: true }).click();
    await expect(form.getByRole('alert').last()).toHaveText('Foto KTP wajib diunggah.');

    const base64 = await page.evaluate((number) => {
        const canvas = document.createElement('canvas');
        canvas.width = 1100;
        canvas.height = 690;
        const context = canvas.getContext('2d')!;
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.fillStyle = '#111111';
        context.font = 'bold 48px Arial';
        context.fillText('KARTU TANDA PENDUDUK', 75, 105);
        context.font = 'bold 52px Arial';
        context.fillText(`NIK : ${number}`, 75, 220);

        return canvas.toDataURL('image/png').split(',')[1];
    }, nik);
    await form.locator('input[type="file"]').setInputFiles({
        name: 'ktp-uji.png',
        mimeType: 'image/png',
        buffer: Buffer.from(base64, 'base64'),
    });

    await expect(form.getByText('NIK terbaca dari foto KTP')).toBeVisible();
    await expect(form.getByText(nik, { exact: true })).toBeVisible();
    await expect(form.locator('input[wire\\:model="registrationForm.nik"]')).toHaveCount(0);

    await form.getByRole('textbox', { name: 'Nomor KK' }).fill(`abc${familyCardNumber}xyz`);
    await expect(form.getByRole('textbox', { name: 'Nomor KK' })).toHaveValue(familyCardNumber);
    await form.getByRole('textbox', { name: 'Email' }).fill(email);
    await form.locator('input[type="password"]').first().fill(password);
    await form.locator('input[type="password"]').last().fill(password);
    await form.getByRole('button', { name: 'Daftar', exact: true }).click();

    await expect(page).toHaveURL(/\/pendaftaran-masyarakat\/status\/[A-Za-z0-9]{64}$/);
    await expect(page.getByText('Terkirim', { exact: true }).first()).toBeVisible();
    const trackingUrl = page.url();

    const operatorContext = await browser.newContext();
    const operator = await operatorContext.newPage();
    watch(operator);
    await operator.goto('/');
    await operator.locator('input[name="login"]').fill('operator_desa');
    await operator.locator('input[name="password"]').fill('password');
    await operator.locator('button[type="submit"]').click();
    await expect(operator).toHaveURL(/\/dashboard/);
    await operator.goto('/dashboard?page=citizen_registrations');
    const row = operator.getByRole('row').filter({ hasText: 'Warga Uji Playwright' });
    await expect(row).toBeVisible();
    await row.getByRole('button', { name: 'Lihat detail' }).click();
    await operator.locator('[wire\\:model="reviewNote"]').fill('Foto KTP perlu dikirim ulang untuk pemeriksaan.');
    await operator.getByRole('dialog').getByRole('button', { name: 'Minta perbaikan', exact: true }).click();
    await expect(row).toContainText('Perlu perbaikan');
    await page.goto(trackingUrl);
    await expect(page.locator('body')).toContainText('Foto KTP perlu dikirim ulang untuk pemeriksaan.');
    const finishUpload = page.waitForResponse(response => /\/livewire[^/]*\/update/.test(response.url()) && (response.request().postData() ?? '').includes('_finishUpload'));
    await page.locator('input[type="file"]').setInputFiles({ name: 'ktp-perbaikan.png', mimeType: 'image/png', buffer: Buffer.from(base64, 'base64') });
    await finishUpload;
    await page.getByRole('button', { name: 'Kirim perbaikan', exact: true }).click();
    await expect(page.locator('body')).toContainText('Perbaikan sudah dikirim.');
    await operator.reload();
    await expect(row).toContainText('Terkirim');
    await row.getByRole('button', { name: 'Lihat detail' }).click();
    await operator.getByRole('dialog').getByRole('button', { name: 'Setujui' }).click();
    await expect(row).toContainText('Disetujui');

    await page.goto(trackingUrl);
    await expect(page.getByText('Disetujui', { exact: true }).first()).toBeVisible();
    await page.goto('/');
    await page.locator('input[name="login"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
    await operatorContext.close();
    expect(failures).toEqual([]);
});
