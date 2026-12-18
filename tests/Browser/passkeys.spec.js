import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

// A full passkey round trip with Chromium's virtual authenticator:
// register, add a passkey, sign in with it (autofill and button), remove it.

const password = 'password-123456';

async function addVirtualAuthenticator(page) {
    const cdp = await page.context().newCDPSession(page);
    await cdp.send('WebAuthn.enable');
    await cdp.send('WebAuthn.addVirtualAuthenticator', {
        options: {
            protocol: 'ctap2',
            transport: 'internal',
            hasResidentKey: true,
            hasUserVerification: true,
            isUserVerified: true,
            automaticPresenceSimulation: true,
        },
    });
}

function markEmailVerified(email) {
    execFileSync('php', [
        'artisan',
        'tinker',
        `--execute=App\\Models\\User::where('email', '${email}')->update(['email_verified_at' => now()]);`,
    ]);
}

async function logOut(page) {
    await page.locator('.dropdown-toggle').click();
    await page.getByRole('button', { name: 'Log out' }).click();
    await page.waitForURL('/');
}

async function confirmPassword(page) {
    await page.waitForURL('**/user/confirm-password');
    await page.fill('#password', password);
    await page.locator('button[type=submit]').click();
}

test('a passkey can be added, used to sign in, and removed', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    await addVirtualAuthenticator(page);

    const email = `e2e-${Date.now()}@example.com`;
    await page.goto('/register');
    await page.fill('#name', 'E2E User');
    await page.fill('#email', email);
    await page.fill('#password', password);
    await page.fill('#password_confirmation', password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL('**/email/verify');
    markEmailVerified(email);

    await test.step('add a passkey', async () => {
        await page.goto('/profile');
        await page.getByText('Confirm your password to manage passkeys').click();
        await confirmPassword(page);
        await page.fill('#passkey_name', 'Virtual key');
        await page.locator('[data-passkey-register] button[type=submit]').click();
        await expect(page.getByText('Virtual key')).toBeVisible();
    });

    await test.step('sign in through autofill', async () => {
        await logOut(page);
        await page.goto('/login');
        // The virtual authenticator answers the conditional request at once.
        await page.waitForURL('**/dashboard');
        await expect(page.getByRole('button', { name: 'E2E User' })).toBeVisible();
    });

    await test.step('sign in with the button', async () => {
        await logOut(page);
        await page.addInitScript(() => {
            window.PublicKeyCredential.isConditionalMediationAvailable = async () => false;
        });
        await page.goto('/login');
        await page.locator('[data-passkey-login]').click();
        await page.waitForURL('**/dashboard');
        await expect(page.getByRole('button', { name: 'E2E User' })).toBeVisible();
    });

    await test.step('remove the passkey', async () => {
        await page.goto('/profile/passkeys');
        await confirmPassword(page);
        await page.getByRole('button', { name: 'Remove' }).click();
        await expect(page.getByText('Virtual key')).toHaveCount(0);
    });

    expect(errors).toEqual([]);
});

test('passkey controls are hidden without WebAuthn', async ({ page }) => {
    await page.addInitScript(() => {
        delete window.PublicKeyCredential;
    });
    await page.goto('/login');
    await expect(page.locator('[data-passkey-login]')).toBeHidden();
    await expect(page.locator('#password')).toBeVisible();
});
