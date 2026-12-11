import { expect, test } from '@playwright/test';
import { as } from '../helpers';

test('@TRN-09 delegate manages only the assigned tournament and loses access when removed', async ({ browser }) => {
    const delegate = await as(browser, 'delegate');
    const manage = await delegate.page.goto('/dashboard/tournaments/AT3');
    expect(manage?.status()).toBe(200);
    await expect(delegate.page).toHaveURL(/\/dashboard\/tournaments\/AT3/);
    // delegate has set_time and set_result only, so cancelling is not offered
    await expect(delegate.page.locator('.mgt-head__cancel')).toHaveCount(0);

    const other = await delegate.page.goto('/dashboard/tournaments/AT6');
    const deniedOther = other!.status() >= 400 || !delegate.page.url().includes('/AT6');
    expect(deniedOther, 'another tournament must not open').toBeTruthy();

    const organizer = await as(browser, 'organizer');
    await organizer.page.goto('/dashboard/tournaments/AT3#admins');
    const remove = organizer.page.locator('[data-action=remove-admin]');
    await expect(remove).toHaveCount(1);
    // the button sits in a tab; open it through the page's own handler
    await remove.evaluate((button: HTMLElement) => button.click());
    const removed = organizer.page.waitForResponse(r => new URL(r.url()).pathname.endsWith('/dashboard/tournaments/AT3') && r.request().method() === 'POST');
    await organizer.page.locator('.dash-modal__btn:not(.dash-modal__btn--ghost)').click();
    expect((await (await removed).json()).ok).toBeTruthy();

    const after = await delegate.page.goto('/dashboard/tournaments/AT3');
    const denied = after!.status() >= 400 || !delegate.page.url().includes('/AT3');
    expect(denied, 'removed delegate must not open the tournament').toBeTruthy();

    await delegate.context.close();
    await organizer.context.close();
});
