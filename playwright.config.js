import { defineConfig } from '@playwright/test';

// Browser checks that the PHP tests can't make: a real WebAuthn ceremony
// between @laravel/passkeys (npm) and laravel/passkeys (Composer), so a
// version bump on either side that breaks the protocol fails CI.
//
// Run with: npx playwright test (after `npm run build` and migrations).
const port = 8000;
const baseURL = `http://localhost:${port}`;

export default defineConfig({
    testDir: 'tests/Browser',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    reporter: process.env.CI ? 'github' : 'list',
    use: {
        baseURL,
        // Lets a machine with a preinstalled Chromium skip `playwright install`.
        launchOptions: process.env.PLAYWRIGHT_CHROMIUM_PATH
            ? { executablePath: process.env.PLAYWRIGHT_CHROMIUM_PATH }
            : {},
    },
    webServer: {
        // Plain `php -S` rather than `artisan serve`, which drops most
        // environment variables. Laravel never overwrites variables that are
        // already set, so these win over .env.
        command: `php -S localhost:${port} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        // server.php treats the working directory as the document root.
        cwd: 'public',
        url: `${baseURL}/up`,
        reuseExistingServer: !process.env.CI,
        env: {
            // Passkeys are bound to this exact origin.
            APP_URL: baseURL,
            SESSION_DRIVER: 'file',
            CACHE_STORE: 'file',
            QUEUE_CONNECTION: 'sync',
            MAIL_MAILER: 'log',
            LOG_CHANNEL: 'stderr',
        },
    },
});
