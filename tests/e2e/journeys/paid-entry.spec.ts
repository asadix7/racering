import { expect, test } from '@playwright/test';
import { as, noMatchReminder } from '../helpers';

// One story in two steps: buy a ticket from the wallet, then the organizer cancels and the money comes back.
test.describe.serial('paid tournament', () => {
    test('@TRN-04 @PAY-02 member buys a ticket from the wallet and it survives a reload', async ({ browser }) => {
        const { context, page } = await as(browser, 'member');
        await noMatchReminder(context);
        await page.goto('/dashboard/wallet');
        await expect(page.locator('.wlt-stat__value--success span').first()).toHaveText('1,000,000');

        await page.goto('/t/test-paid');
        await page.locator('.btn-join-competition:visible').first().click();
        // online tournaments first ask for the in-game id
        const gameId = page.locator('#gameIdInput');
        if (await gameId.isVisible()) {
            await gameId.fill('test-player-id');
            await page.locator('#gameIdNextBtn').click();
            await page.locator('[onclick="confirmGameId()"]').click();
        }
        await expect(page.locator('#joinCompetitionModal')).toBeVisible();
        await expect(page.locator('#walletPayCheck')).toBeChecked();
        const paid = page.waitForResponse(r => /\/t\/AT4\/action/.test(r.url()) && r.request().method() === 'POST');
        await page.locator('#joinSubmitBtn').click();
        const body = await (await paid).json();
        expect(body.ok, JSON.stringify(body)).toBeTruthy();

        await page.goto('/dashboard/wallet');
        await expect(page.locator('.wlt-stat__value--success span').first()).toHaveText('900,000');
        await page.goto('/dashboard/payments');
        await expect(page.locator('body')).toContainText('100,000');
        await page.reload();
        await expect(page.locator('body')).toContainText('100,000');
        await context.close();
    });

    test('@TRN-06 @PAY-02 organizer cancels and the entry fee is refunded', async ({ browser }) => {
        const organizer = await as(browser, 'organizer');
        await organizer.page.goto('/dashboard/tournaments/AT4');
        await organizer.page.locator('.mgt-head__cancel').click();
        const cancelled = organizer.page.waitForResponse(r => /\/dashboard\/tournaments\/AT4$/.test(new URL(r.url()).pathname) && r.request().method() === 'POST');
        await organizer.page.locator('.dash-modal').getByRole('button', { name: 'لغو مسابقه' }).click();
        const body = await (await cancelled).json();
        expect(body.ok, JSON.stringify(body)).toBeTruthy();

        const member = await as(browser, 'member');
        await noMatchReminder(member.context);
        await member.page.goto('/dashboard/wallet');
        await expect(member.page.locator('.wlt-stat__value--success span').first()).toHaveText('1,000,000');
        await organizer.context.close();
        await member.context.close();
    });
});
