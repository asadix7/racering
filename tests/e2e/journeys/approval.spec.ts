import { expect, test } from '@playwright/test';
import { as } from '../helpers';

test('@TRN-03 @ADM-08 admin approves a pending tournament and a guest can see it', async ({ browser }) => {
    const guest = await as(browser, 'guest');
    const before = await guest.page.goto('/t/test-pending');
    expect(before?.status(), 'pending tournament must be hidden from guests').toBe(404);

    const admin = await as(browser, 'god');
    await admin.page.goto('/admin/tournaments/2/review');
    await admin.page.locator('.js-approval[data-action=approve]').click();
    await admin.page.locator('.swal2-confirm, .swal-button--confirm, .sweet-alert button.confirm').first().click();
    await admin.page.waitForURL(/\/admin\/tournaments\?approval=review/);

    const after = await guest.page.goto('/t/test-pending');
    expect(after?.status()).toBe(200);
    await expect(guest.page.locator('body')).toContainText('مسابقه در انتظار تایید');

    await admin.context.close();
    await guest.context.close();
});
