import { expect, test } from '@playwright/test';
import { as, noMatchReminder } from './helpers';
import { VISUAL } from './pages';
import { freeze, MASKS, settle } from './stabilize';

const VIEWPORTS = {
    desktop: { width: 1440, height: 900 },
    mobile: { width: 390, height: 844 },
};

for (const [device, viewport] of Object.entries(VIEWPORTS)) {
    for (const [name, path, role, features] of VISUAL) {
        test(`${features.replace(/(\S+)/g, '@$1')} visual ${name} ${device}`, async ({ browser }) => {
            const { context, page } = await as(browser, role);
            try {
                await freeze(context);
                // the match reminder popup would hide most dashboard pages; the dashboard screenshot keeps it
                if (name !== 'dashboard') await noMatchReminder(context);
                await page.setViewportSize(viewport);
                const response = await page.goto(path);
                expect(response?.status(), `GET ${path}`).toBe(200);
                expect(new URL(page.url()).pathname, 'was redirected').toBe(new URL(path, process.env.BASE_URL).pathname);
                await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
                await settle(page);
                await expect(page).toHaveScreenshot(`${name}-${device}.png`, {
                    fullPage: true,
                    timeout: 30_000,
                    mask: MASKS.map(selector => page.locator(selector)),
                });
            } finally {
                await context.close();
            }
        });
    }
}

// Lightweight theme and asset-loading regression checks for the extracted homepage CSS.
for (const [device, viewport] of Object.entries(VIEWPORTS)) {
    for (const theme of ['dark', 'light']) {
        test(`@PUB-01 external home styles ${device} ${theme}`, async ({ browser }) => {
            const { context, page } = await as(browser, 'guest');
            try {
                await context.addInitScript(value => localStorage.setItem('site_theme', value), theme);
                await page.setViewportSize(viewport);
                const response = await page.goto('/');
                expect(response?.status()).toBe(200);
                const required = ['helmet-base', 'helmet-components', 'helmet-overrides', 'header-overrides', 'home', 'home-blog'];
                for (const name of required) {
                    const link = page.locator(`link[data-atorit-style="${name}"]`);
                    await expect(link).toHaveCount(1);
                    await expect(link).toHaveAttribute('href', new RegExp('/assets/css/frontend/' + name + '\\.min\\.css\\?id='));
                }
                for (const name of ['header-behavior', 'global-behavior', 'home-behavior', 'home-sliders', 'home-best-players', 'home-community', 'public-search']) {
                    const script = page.locator(`script[data-atorit-script="${name}"]`);
                    await expect(script).toHaveCount(1);
                    await expect(script).toHaveAttribute('src', new RegExp('/assets/js/frontend/' + name + '\\.min\\.js\\?id='));
                }
                await expect(page.locator('script[data-atorit-script="competition-rating"]')).toHaveCount(0);
                await expect(page.locator('script[data-atorit-script="match-reminders"]')).toHaveCount(0);
                const loaded = await page.locator('link[data-atorit-style]').evaluateAll(links => links.every(link => {
                    const sheet = (link as HTMLLinkElement).sheet;
                    return !!sheet && sheet.cssRules.length > 0;
                }));
                expect(loaded).toBe(true);
                expect(await page.locator('body').evaluate(body => body.classList.contains('light-mode'))).toBe(theme === 'light');
                await expect(page.locator('.features-section')).toBeVisible();
            } finally {
                await context.close();
            }
        });
    }
}
