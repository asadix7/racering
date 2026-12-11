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
