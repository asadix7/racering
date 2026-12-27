import assert from 'node:assert/strict';
import { expect } from '@playwright/test';

export async function runAsyncNavigationChecks(browser, origin) {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(origin);
    await page.evaluate(() => {
        history.replaceState(null,'','/wallet/overview');
        window.navigationSentinel = 1;
        document.body.classList.add('modern-shell','modern-glass');
        document.body.dataset.theme='light';
        const host=document.createElement('main');
        host.setAttribute('x-data','atoritAsyncNavigation');
        host.dataset.asyncPaths=JSON.stringify(['/wallet/overview','/wallet/transactions','/wallet/withdrawals']);
        host.innerHTML='<div data-async-loading hidden>Loading</div><div data-async-error hidden><span data-async-message></span><button data-async-retry>Retry</button><a data-async-native href="/">Open</a></div><div data-async-content><section data-async-fragment data-title="Overview" data-theme="light" tabindex="-1"><h1>Overview</h1><a href="/wallet/transactions">Transactions</a><a href="/wallet/withdrawals">Withdrawals</a></section></div>';
        document.body.replaceChildren(host);
    });
    let requests=0;
    await page.route('**/wallet/**', async route => {
        const url = new URL(route.request().url());
        if (route.request().headers()['x-async-fragment'] !== '1') return route.abort();
        requests++;
        if (url.searchParams.has('denied')) return route.fulfill({status:403,body:'Forbidden'});
        const name=url.pathname.split('/').pop();
        await route.fulfill({status:200,headers:{'content-type':'text/html','x-async-fragment':'1'},body:`<section data-async-fragment data-title="${name}" data-theme="light" tabindex="-1"><h1>${name}</h1><a href="/wallet/overview">Overview</a><a href="/wallet/withdrawals">Withdrawals</a><a href="/wallet/transactions?page=2">Next</a><a href="/wallet/transactions?denied=1">Denied</a><form method="get" action="/wallet/transactions"><input name="q" value="12"><button>Filter</button></form><div x-data="{open:false}"><button x-on:click="open=true">Toggle</button><p x-show="open">Alpine ready</p></div><script>window.navigationSentinel=2</script></section>`});
    });
    await page.getByRole('link',{name:'Transactions'}).click();
    await expect(page.getByRole('heading',{name:'transactions'})).toBeVisible();
    assert.equal(await page.evaluate(()=>window.navigationSentinel),1);
    await page.getByRole('button',{name:'Toggle'}).click();
    await expect(page.getByText('Alpine ready')).toBeVisible();
    await page.getByRole('button',{name:'Filter'}).click();
    await expect(page).toHaveURL(/q=12/);
    await page.getByRole('link',{name:'Next'}).click();
    await expect(page).toHaveURL(/page=2/);
    await page.goBack();
    await expect(page).toHaveURL(/q=12/);
    await expect(page.getByRole('heading',{name:'transactions'})).toBeVisible();
    await page.getByRole('link',{name:'Denied'}).click();
    await expect(page.locator('[data-async-error]')).toBeVisible();
    await expect(page.locator('[data-async-content]')).toBeEmpty();
    assert.ok(requests>=5);
    assert.deepEqual(errors,[]);
    // A second host exercises persistent shell navigation and dynamic route allowlists.
    await page.evaluate(() => {
        history.replaceState(null,'','/wallet/overview?theme=light');
        const host=document.createElement('div');
        host.setAttribute('x-data','atoritAsyncNavigation');
        host.dataset.asyncPaths=JSON.stringify(['/wallet/overview','/wallet/__segment__/details']);
        host.setAttribute('data-async-persist-theme','');
        host.innerHTML='<header data-async-primary-nav><a href="/wallet/overview">Home</a><a href="/wallet/team123/details">Details</a><a data-async-native data-async-theme-toggle href="?theme=dark">Theme</a></header><div data-async-loading hidden>Loading</div><div data-async-error hidden><span data-async-message></span><button data-async-retry>Retry</button><a data-async-native href="/">Open</a></div><div data-async-content><section data-async-fragment data-title="Overview" data-theme="light" tabindex="-1"><h1>Overview</h1></section></div>';
        document.body.replaceChildren(host);
    });
    const beforeTheme = requests;
    await page.locator('[data-async-theme-toggle]').click();
    await expect(page.locator('body')).toHaveAttribute('data-theme','dark');
    assert.equal(requests,beforeTheme);
    await page.getByRole('link',{name:'Details'}).click();
    await expect(page.getByRole('heading',{name:'details'})).toBeVisible();
    await expect(page).toHaveURL(/team123\/details\?theme=dark/);
    await expect(page.locator('body')).toHaveAttribute('data-theme','dark');
    assert.equal(await page.evaluate(()=>window.navigationSentinel),1);
    assert.deepEqual(errors,[]);
    await page.close();
}
