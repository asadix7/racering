import { expect, Page, test } from '@playwright/test';
import { as, login, submitLogin } from '../helpers';

async function expectAllowed(page: Page, path: string) {
    const response = await page.goto(path);
    expect(response?.status(), path).toBe(200);
    expect(new URL(page.url()).pathname).toBe(path);
}
async function expectDenied(page: Page, path: string) {
    const response = await page.goto(path);
    expect(response!.status() >= 400 || new URL(page.url()).pathname !== path, `${path} must be denied`).toBeTruthy();
}

test('@ADM-03 @AUTH-05 giving a staff member a role opens exactly the allowed admin pages', async ({ browser }) => {
    const staff = await as(browser, 'guest');
    await login(staff.page, 'test_staff_none');
    await expectDenied(staff.page, '/admin/users');

    const admin = await as(browser, 'god');
    await admin.page.goto('/admin/groups');
    const href = await admin.page.locator('a[href*="/admin/groups/adduser/"]').first().getAttribute('href');
    await admin.page.goto(href!);
    await admin.page.locator('input[name=new_username]').fill('test_staff_none');
    await admin.page.locator('form[name=selectForm2] button[type=submit]').click();
    await admin.page.waitForLoadState('load');

    await expectAllowed(staff.page, '/admin/users');
    await expectDenied(staff.page, '/admin/settings');

    await staff.context.close();
    await admin.context.close();
});

test('@AUTH-05 a member cannot open the admin panel', async ({ browser }) => {
    const member = await as(browser, 'member');
    await expectDenied(member.page, '/admin/users');
    await expectDenied(member.page, '/admin/settings');
    await member.context.close();
});

test('@AUTH-05 a guest is sent to the login page', async ({ browser }) => {
    const guest = await as(browser, 'guest');
    await guest.page.goto('/dashboard/wallet');
    await expect(guest.page).toHaveURL(/\/login/);
    await guest.context.close();
});

test('@AUTH-05 a fully blocked account cannot stay logged in', async ({ browser }) => {
    const blocked = await as(browser, 'guest');
    await submitLogin(blocked.page, 'test_restricted');
    // the password is accepted, then the very next page logs the account out again
    await blocked.page.waitForURL(url => url.pathname === '/login');
    await blocked.page.goto('/dashboard/wallet');
    await expect(blocked.page).toHaveURL(/\/login/);
    await blocked.context.close();
});
