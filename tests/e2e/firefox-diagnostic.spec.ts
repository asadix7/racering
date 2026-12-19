import { expect, test } from '@playwright/test';
import { blockExternal, login, USERS } from './helpers';

const origin = new URL(process.env.BASE_URL!).origin;
for (const mode of ['normal', 'storage-blocked'] as const) {
    test('Firefox public entry points: ' + mode, async ({ page, context, browserName }, testInfo) => {
        expect(browserName).toBe('firefox');
        await blockExternal(context);
        if (mode === 'storage-blocked') {
            await context.addInitScript(() => {
                Object.defineProperty(window, 'localStorage', {
                    configurable: true,
                    get() { throw new DOMException('Storage denied (diagnostic)', 'SecurityError'); },
                });
            });
        }
        const findings: string[] = [];
        const critical: string[] = [];
        const storageErrors: string[] = [];
        page.on('pageerror', error => {
            findings.push('exception: ' + error.message);
            if (error.message.includes('Storage denied (diagnostic)')) storageErrors.push(error.message);
        });
        page.on('console', msg => {
            if (msg.type() === 'error') findings.push('console: ' + msg.text());
        });
        page.on('response', res => {
            if (new URL(res.url()).origin !== origin || res.status() < 400) return;
            const event = 'http ' + res.status() + ': ' + new URL(res.url()).pathname;
            findings.push(event);
            if (res.status() >= 500 || ['document', 'script', 'stylesheet'].includes(res.request().resourceType())) critical.push(event);
        });
        page.on('requestfailed', req => {
            if (new URL(req.url()).origin !== origin) return;
            const event = 'request failed: ' + new URL(req.url()).pathname + ' ' + req.failure()?.errorText;
            findings.push(event);
        });
        try {
            for (const path of ['/', '/login', '/tournaments']) {
                const response = await page.goto(path, { waitUntil: 'load' });
                expect(response?.status(), path).toBe(200);
                await expect(page.locator('body')).toBeVisible();
                await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
                expect(new URL(page.url()).pathname).toBe(path);
                if (path === '/') await expect(page.locator('.features-section')).toBeVisible();
                if (path === '/login') await expect(page.locator('#login-identity')).toBeVisible();
            }
            expect(critical).toEqual([]);
            // Missing optional images remain report-only; require the targeted storage regression to be fixed.
            if (mode === 'storage-blocked') expect(storageErrors).toEqual([]);
        } finally {
            console.log('Firefox ' + mode + ' findings: ' + JSON.stringify([...new Set(findings)]));
            await testInfo.attach('firefox-findings', { body: JSON.stringify({ mode, findings, critical }, null, 2), contentType: 'application/json' });
        }
    });
}

test('Firefox member login and dashboard', async ({ page, context, browserName }, testInfo) => {
    expect(browserName).toBe('firefox');
    await blockExternal(context);
    const findings: string[] = [];
    page.on('pageerror', error => findings.push(error.message));
    try {
        await login(page, USERS.member);
        await expect(page).toHaveURL(/\/dashboard/);
        await expect(page.locator('body')).toBeVisible();
    } finally {
        console.log('Firefox login findings: ' + JSON.stringify(findings));
        await testInfo.attach('firefox-login-findings', { body: JSON.stringify(findings, null, 2), contentType: 'application/json' });
    }
});
