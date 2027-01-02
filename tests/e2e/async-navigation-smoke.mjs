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
    // Native hash links must retain the selected theme and history traversal must
    // not cause a full document reload or skip a subsequent normal navigation.
    await page.evaluate(() => {
        document.querySelector('[data-async-content] section').insertAdjacentHTML('beforeend',
            '<a href="/wallet/team123/details?theme=dark#anchor">Jump</a><div id="anchor">Anchor</div>');
    });
    const beforeHash = requests;
    await page.getByRole('link',{name:'Jump'}).click();
    await expect(page).toHaveURL(/theme=dark#anchor$/);
    assert.equal(requests,beforeHash);
    await page.goBack();
    await expect(page).toHaveURL(/theme=dark$/);
    await expect(page.getByRole('heading',{name:'details'})).toBeVisible();
    await page.goForward();
    await expect(page).toHaveURL(/theme=dark#anchor$/);
    assert.equal(requests,beforeHash);
    assert.equal(await page.evaluate(()=>window.navigationSentinel),1);
    await page.getByRole('link',{name:'Details',exact:true}).click();
    await expect(page).toHaveURL(/theme=dark$/);
    await expect(page.getByRole('heading',{name:'details'})).toBeVisible();
    await page.evaluate(() => {
        document.querySelector('[data-async-content] section').insertAdjacentHTML('beforeend',
            '<form data-async-form method="POST" action="/wallet/save"><input name="username" value="bad"><button name="accept" value="0">Reject</button></form>');
        const meta=document.createElement('meta'); meta.name='csrf-token'; meta.content='fixture-token'; document.head.append(meta);
    });
    let writes=0;
    await page.route('**/wallet/save',async route=>{
        writes++;
        assert.equal(route.request().headers()['x-async-form'],'1');
        if(writes<=2) assert.ok(route.request().postData().includes('name="accept"'));
        if(writes===1) return route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({message:'Invalid username',errors:{username:['Invalid username']}})});
        return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({notice:'Saved',url:'/wallet/team123/details'})});
    });
    await page.getByRole('button',{name:'Reject'}).click();
    await expect(page.locator('input[name="username"]')).toHaveAttribute('aria-invalid','true');
    await page.locator('input[name="username"]').fill('valid');
    await page.getByRole('button',{name:'Reject'}).click();
    await expect(page.locator('.ui-async-toast')).toHaveText('Saved');
    assert.equal(writes,2);
    assert.deepEqual(errors,[]);
    // Confirm unchanged keyed read-only islands survive a successful same-page mutation.
    await page.evaluate(() => {
        const section=document.querySelector('[data-async-fragment]');
        section.insertAdjacentHTML('beforeend','<div data-async-key="same">Stable</div><form data-async-form method="POST" action="/wallet/save"><button>Save again</button></form>');
        window.stableIsland=section.querySelector('[data-async-key="same"]');
    });
    await page.route('**/wallet/team123/details?*',route=>route.fulfill({status:200,headers:{'content-type':'text/html','x-async-fragment':'1'},body:'<section data-async-fragment data-title="Details" data-theme="dark" tabindex="-1"><h1>Details</h1><div data-async-key="same">Stable</div><div data-async-key="new">New</div></section>'}));
    await page.getByRole('button',{name:'Save again'}).click();
    await expect(page.getByText('New',{exact:true})).toBeVisible();
    assert.equal(await page.evaluate(()=>document.querySelector('[data-async-key="same"]')===window.stableIsland),true);
    // A transport failure may hide a committed write: never retry by clicking or submitting again.
    await page.evaluate(() => {
        document.querySelector('[data-async-fragment]').insertAdjacentHTML('beforeend',
            '<form data-async-form method="POST" action="/wallet/uncertain"><input name="note" value="keep me"><input type="file" name="logo"><button name="accept" value="1">Uncertain save</button></form>');
    });
    let uncertainWrites = 0;
    await page.route('**/wallet/uncertain', async route => {
        uncertainWrites++;
        assert.ok(route.request().postData().includes('fixture.txt'));
        assert.ok(route.request().postData().includes('name="accept"'));
        await route.abort('failed');
    });
    await page.locator('input[name="logo"]').setInputFiles({name:'fixture.txt',mimeType:'text/plain',buffer:Buffer.from('fixture')});
    await page.getByRole('button',{name:'Uncertain save'}).click();
    const uncertain = page.locator('form[action="/wallet/uncertain"]');
    await expect(uncertain).toHaveAttribute('data-async-outcome-unknown','true');
    await expect(uncertain.locator('input[name="note"]')).toHaveValue('keep me');
    assert.equal(await uncertain.locator('input[type="file"]').evaluate(el=>el.files[0]?.name),'fixture.txt');
    await expect(uncertain.getByRole('button',{name:'Uncertain save',exact:true})).toBeDisabled();
    await uncertain.evaluate(form=>form.requestSubmit());
    assert.equal(uncertainWrites,1);
    assert.deepEqual(errors,[]);
    // Opt-in modal reads use the same sanitized fragment transport and history stays on this page.
    await page.evaluate(()=>{
        document.querySelector('[data-async-fragment]').insertAdjacentHTML('beforeend','<button data-ui-kit-open="async-demo">Open async demo</button><dialog id="async-demo" data-ui-kit-dialog data-ui-kit-history data-ui-kit-track-dirty data-ui-kit-content-url="/wallet/modal-demo"><button data-ui-kit-close>Close demo</button><div class="ui-kit-dialog-body"></div><p data-ui-kit-content-status hidden></p><button data-ui-kit-content-retry hidden>Retry demo</button></dialog>');
    });
    let modalReads=0;
    await page.route('**/wallet/modal-demo',async route=>{
        modalReads++;
        if(modalReads===1) return route.fulfill({status:500,body:'failed'});
        return route.fulfill({status:200,headers:{'content-type':'text/html','x-async-fragment':'1'},body:'<div data-ui-kit-fragment><input name="demo" value="initial"><script>window.navigationSentinel=3</script></div>'});
    });
    await page.getByRole('button',{name:'Open async demo'}).click();
    const demo=page.locator('#async-demo');
    await expect(demo.getByRole('button',{name:'Retry demo'})).toBeVisible();
    await demo.getByRole('button',{name:'Retry demo'}).click();
    await expect(demo.locator('input')).toHaveValue('initial');
    assert.equal(await page.evaluate(()=>window.navigationSentinel),1);
    await demo.locator('input').fill('edited');
    await expect(demo).toHaveAttribute('data-ui-kit-dirty','true');
    await demo.locator('input').fill('initial');
    await expect(demo).not.toHaveAttribute('data-ui-kit-dirty','true');
    await page.goBack();
    await expect(demo).toBeHidden();
    await page.goForward();
    await expect(demo).toBeVisible();
    await expect(demo.locator('input')).toHaveValue('initial');
    await demo.getByRole('button',{name:'Close demo'}).click();
    await expect(demo).toBeHidden();
    assert.ok(modalReads>=3);
    assert.deepEqual(errors,[]);
    // Group active state is derived from server fragment paths, not link position.
    await page.evaluate(()=>{
        history.replaceState(null,'','/wallet/overview?theme=dark');
        const host=document.createElement('main');
        host.setAttribute('x-data','atoritAsyncNavigation');
        host.setAttribute('data-async-persist-theme','');
        host.dataset.asyncPaths=JSON.stringify(['/wallet/overview','/wallet/transfer']);
        host.innerHTML='<nav data-async-primary-nav data-team-primary-nav><a href="/wallet/overview" aria-current="page">My teams</a><a href="/teams" data-team-cross-shell>Discover</a><a href="/wallet/inbox" data-async-active-paths="[&quot;/wallet/transfer&quot;]">Inbox</a></nav><nav data-async-secondary-nav><a href="/wallet/transfer">Transfer</a></nav><div data-async-loading hidden>Loading</div><div data-async-error hidden><span data-async-message></span><button data-async-retry>Retry</button><a data-async-native href="/">Open</a></div><div data-async-content><section data-async-fragment data-title="Overview" data-theme="dark" data-active-path="/wallet/overview" tabindex="-1"><h1>Overview</h1></section></div>';
        document.body.replaceChildren(host);
    });
    await page.route('**/wallet/transfer?*',route=>route.fulfill({status:200,headers:{'content-type':'text/html','x-async-fragment':'1'},body:'<section data-async-fragment data-title="Transfer" data-theme="dark" data-active-path="/wallet/transfer" tabindex="-1"><h1>Transfer</h1></section>'}));
    await page.getByRole('link',{name:'Transfer'}).click();
    await expect(page.getByRole('link',{name:'Inbox'})).toHaveAttribute('aria-current','page');
    await expect(page.getByRole('link',{name:'My teams'})).not.toHaveAttribute('aria-current','page');
    await expect(page.getByRole('link',{name:'Transfer'})).toHaveAttribute('aria-current','page');
    await expect(page.getByRole('link',{name:'Discover'})).toHaveAttribute('href',/theme=dark/);
    assert.deepEqual(errors,[]);
    await page.close();
}
