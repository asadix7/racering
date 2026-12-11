import { expect, test } from '@playwright/test';
import { as, noMatchReminder } from '../helpers';

const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

test('@SUP-01 member opens a ticket with an attachment and a stranger cannot read it', async ({ browser }) => {
    const member = await as(browser, 'member');
    await noMatchReminder(member.context);
    const page = member.page;
    await page.goto('/dashboard/tickets/create');
    await page.locator('#support-parent').selectOption('4');
    await page.locator('#support-topic').selectOption('5');
    await page.locator('#support-form textarea[name=message]').fill('پیام آزمون مرورگر');
    await page.locator('#support-attach-input').setInputFiles({ name: 'proof.png', mimeType: 'image/png', buffer: PNG });
    await page.locator('#support-form .support-form__submit').click();
    await page.waitForURL(/\/dashboard\/tickets\/\d+$/);
    const url = new URL(page.url()).pathname;
    await expect(page.locator('body')).toContainText('پیام آزمون مرورگر');
    const attachment = page.locator('a.chat-bubble--image').first();
    await expect(attachment).toBeVisible();
    const file = await page.request.get((await attachment.getAttribute('href'))!);
    expect(file.status()).toBe(200);

    const stranger = await as(browser, 'verified');
    const response = await stranger.page.goto(url);
    expect(response?.status()).toBe(404);

    await member.context.close();
    await stranger.context.close();
});
