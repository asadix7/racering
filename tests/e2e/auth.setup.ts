import { expect, test } from '@playwright/test';
import { authFile, blockExternal, login, Role, USERS } from './helpers';

for (const [role, username] of Object.entries(USERS)) {
    test(`@AUTH-01 login as ${role}`, async ({ page, context }) => {
        await blockExternal(context);
        await login(page, username);
        await expect(page).toHaveURL(role === 'god' ? /\/admin\/home/ : /\/dashboard/);
        await context.storageState({ path: authFile(role as Role) });
    });
}
