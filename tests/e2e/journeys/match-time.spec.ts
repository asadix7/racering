import { expect, Page, test } from '@playwright/test';
import { as, noMatchReminder } from '../helpers';

const MATCH = '00000000-0000-4000-8000-000000000601'; // seeded semi-final: member vs verified

async function openMatch(page: Page) {
    await page.goto(`/dashboard/matches?matchId=${MATCH}&type=1`);
    await page.locator('#mt-card [data-time]:visible').first().click();
}

const saved = (page: Page) => page.waitForResponse(r => r.request().method() === 'POST' && /\/dashboard\/matches\/\d+$/.test(new URL(r.url()).pathname));

test('@MAT-01 @MAT-02 one player proposes a match time and the opponent accepts it', async ({ browser }) => {
    const host = await as(browser, 'member');
    const guest = await as(browser, 'verified');
    await noMatchReminder(host.context);
    await noMatchReminder(guest.context);

    await openMatch(host.page);
    await host.page.locator('#mt-modal [data-cal-quick]').selectOption('2'); // the day after tomorrow
    const proposed = saved(host.page);
    await host.page.locator('#mt-modal [data-submit-time]').click();
    expect((await (await proposed).json()).ok).toBeTruthy();

    await openMatch(guest.page);
    const accepted = saved(guest.page);
    await guest.page.locator('#mt-modal [data-accept-time]').click();
    expect((await (await accepted).json()).ok).toBeTruthy();

    // the time is now fixed for both: nothing left to propose after a reload
    for (const page of [host.page, guest.page]) {
        const list = page.waitForResponse(r => new URL(r.url()).pathname === '/dashboard/matches/ajax');
        await page.goto(`/dashboard/matches?matchId=${MATCH}&type=1`);
        const row = (await (await list).json()).items.find((item: any) => item.matchId === MATCH);
        expect(row.time.mode).toBe('fixed');
    }

    await host.context.close();
    await guest.context.close();
});
