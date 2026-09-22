import { expect, test, type Page } from '@playwright/test';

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
    test(`${account.username} can open every permitted application page`, async ({ page }) => {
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

        for (const pageKey of pages) {
            await test.step(`open ${pageKey}`, async () => {
                const applicationPage = await page.context().newPage();
                applicationPage.on('pageerror', (error) => failures.push(`JavaScript (${pageKey}): ${error.message}`));
                applicationPage.on('response', (response) => {
                    if (response.status() >= 500) {
                        failures.push(`HTTP ${response.status()} (${pageKey}): ${response.url()}`);
                    }
                });

                await applicationPage.goto(`/dashboard?page=${pageKey}`, { waitUntil: 'domcontentloaded' });
                await expect(applicationPage.locator('main')).toBeVisible();
                await expect(applicationPage.locator('body')).not.toContainText('Server Error');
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
