import { Browser, BrowserContext, expect, Page } from '@playwright/test';

// Mirrors tests/Support/Seeded.php (throwaway values for the isolated test database).
export const PASSWORD = 'Atorit-Test-2026';
export const USERS = {
    member: 'test_member',
    verified: 'test_verified',
    organizer: 'test_organizer',
    delegate: 'test_delegate',
    staff: 'test_staff',
    god: 'test_god',
} as const;
export type Role = keyof typeof USERS | 'guest';

export const authFile = (role: Role) => `/e2e/.auth/${role}.json`;

/** Players with an unscheduled match get a reminder popup over whatever page they open; journeys turn it off. */
export async function noMatchReminder(context: BrowserContext) {
    await context.route('**/dashboard/matches/pending-time-offer*', route => route.fulfill({ json: { ok: false } }));
}

/** The real two-step login form. */
export async function login(page: Page, username: string) {
    await submitLogin(page, username);
    await page.waitForURL(url => !url.pathname.startsWith('/login'));
}

export async function submitLogin(page: Page, username: string) {
    await page.goto('/login');
    await page.locator('#login-identity').fill(username);
    await page.locator('#authLoginForm button[type=submit]').click();
    await page.waitForURL(/\/login\/confirm/);
    await page.locator('input[name=password]').fill(PASSWORD);
    await page.locator('form button[type=submit].continue-btn').click();
}

/** The internal Docker network has no internet; abort outside requests at once so pages do not hang. */
export async function blockExternal(context: BrowserContext, blocked?: (url: string) => void) {
    const own = new URL(process.env.BASE_URL!).host;
    await context.route(url => /^https?:$/.test(url.protocol) && url.host !== own, route => {
        blocked?.(route.request().url());
        return route.abort('blockedbyclient');
    });
}

/** A fresh, logged-in (or guest) browser context. */
export async function as(browser: Browser, role: Role): Promise<{ context: BrowserContext; page: Page }> {
    const context = await browser.newContext(role === 'guest' ? {} : { storageState: authFile(role) });
    await blockExternal(context);
    return { context, page: await context.newPage() };
}

export async function ok(page: Page, path: string) {
    const response = await page.goto(path);
    expect(response?.status(), `GET ${path}`).toBeLessThan(400);
    return response!;
}
