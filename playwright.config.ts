import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    timeout: 180_000,
    forbidOnly: !!process.env.CI,
    reporter: process.env.CI ? 'github' : 'list',
    use: {
        baseURL: process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8001',
        channel: 'chrome',
        headless: true,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    webServer: {
        command: 'touch /private/tmp/smart-village-e2e.sqlite && APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=/private/tmp/smart-village-e2e.sqlite php artisan migrate:fresh --seed --force && cd public && APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=/private/tmp/smart-village-e2e.sqlite php -d memory_limit=512M -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > /private/tmp/smart-village-e2e-server.log 2>&1',
        url: 'http://127.0.0.1:8001',
        reuseExistingServer: false,
        timeout: 30_000,
    },
});
