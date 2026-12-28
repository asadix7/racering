import assert from 'node:assert/strict';
import { chromium } from '@playwright/test';
import { readFile } from 'node:fs/promises';

const source = await readFile(new URL('../../experiments/modern-ui/src/team-live.js', import.meta.url), 'utf8');
const browser = await chromium.launch();
try {
    const page = await browser.newPage();
    await page.route('http://team.test/**', route => route.fulfill({ contentType: 'text/html', body: '<main data-team-live data-user-id="2" data-index-url="/dashboard/teams"><span data-team-status></span><a data-team-refresh href="/dashboard/teams">refresh</a><div data-team-content>Old private detail</div></main>' }));
    await page.goto('http://team.test/dashboard/teams?team=example');
    await page.evaluate(async source => {
        const { mountTeamLive } = await import(URL.createObjectURL(new Blob([source], { type: 'text/javascript' })));
        const handlers = {}, connection = {};
        window.calls = [];
        window.mode = 'ok';
        window.blocked = false;
        window.handlers = handlers;
        const client = {
            subscribe(name) { window.channelName = name; return { bind: (event, fn) => handlers[event] = fn, unbind: event => delete handlers[event] }; },
            unsubscribe(name) { window.unsubscribed = name; },
            connection: { bind: (event, fn) => connection[event] = fn, unbind: event => delete connection[event] }
        };
        window.connectionHandlers = connection;
        window.cleanup = mountTeamLive(document.querySelector('main'), { client, delay: 20, blocked:()=>window.blocked, request: async url => {
            window.calls.push(url);
            if (window.mode === 'removed' && new URL(url).searchParams.has('team')) return new Response('', { status: 404 });
            if (window.mode === 'denied') return new Response('', { status: 403 });
            return new Response('<p>Fresh list</p><script>window.injected=true</script>', { headers: { 'X-Team-Fragment': '1' } });
        } });
    }, source);
    assert.equal(await page.evaluate(() => window.channelName), 'private-App.Models.User.2');
    await page.evaluate(() => { window.handlers['teams.updated']({ refresh: false }); });
    await page.waitForTimeout(50);
    assert.equal(await page.evaluate(() => window.calls.length), 0);
    await page.evaluate(() => { for (let i = 0; i < 5; i++) window.handlers['teams.updated']({ refresh: true }); });
    await page.waitForFunction(() => document.querySelector('[data-team-content]').textContent === 'Fresh list');
    assert.equal(await page.evaluate(() => window.calls.length), 1);
    assert.equal(await page.evaluate(() => window.injected), undefined);
    await page.evaluate(() => { window.connectionHandlers.state_change({ current: 'disconnected' }); window.handlers['pusher:subscription_succeeded'](); });
    await page.waitForFunction(() => window.calls.length === 2);
    await page.waitForFunction(() => document.querySelector('[data-team-status]').textContent.includes('اطلاعات به‌روز'));
    await page.evaluate(() => { window.mode = 'removed'; window.handlers['teams.updated']({ refresh: true }); });
    await page.waitForFunction(() => !new URL(location.href).searchParams.has('team'));
    assert.equal(await page.evaluate(() => window.calls.length), 4);
    // Invalidation while a mutation is pending is retained and flushed after idle.
    await page.evaluate(() => { window.blocked=true; window.handlers['teams.updated']({refresh:true}); });
    await page.waitForTimeout(60);
    assert.equal(await page.evaluate(()=>window.calls.length),4);
    await page.evaluate(() => { window.blocked=false; document.dispatchEvent(new CustomEvent('atorit:mutation:after')); });
    await page.waitForFunction(()=>window.calls.length===5);
    await page.waitForFunction(()=>document.querySelector('[data-team-status]').textContent.includes('اطلاعات به‌روز'));
    await page.evaluate(() => { window.mode = 'denied'; });
    await page.locator('[data-team-refresh]').click();
    await page.waitForFunction(() => window.unsubscribed === 'private-App.Models.User.2');
    assert.equal(await page.locator('[data-team-content]').textContent(), '');

    // Follow reconciliation must retain invalidation while another request is pending.
    const queueSource = await readFile(new URL('../../experiments/modern-ui/src/live-invalidation.js', import.meta.url), 'utf8');
    await page.evaluate(async source => {
        const { createInvalidationQueue } = await import(URL.createObjectURL(new Blob([source], {type:'text/javascript'})));
        window.followReads = 0;
        window.followBusy = true;
        window.followQueue = createInvalidationQueue({
            delay: 10,
            blocked: () => window.followBusy,
            refresh: async () => { window.followReads++; return window.followReads === 1 ? 'deferred' : undefined; },
        });
        window.followQueue.invalidate();
        window.followQueue.invalidate();
    }, queueSource);
    await page.waitForTimeout(50);
    assert.equal(await page.evaluate(() => window.followReads), 0);
    await page.evaluate(() => { window.followBusy = false; window.followQueue.resume(); });
    await page.waitForFunction(() => window.followReads === 2);
    await page.evaluate(() => window.followQueue.destroy());
    assert.equal(await page.evaluate(() => window.followReads), 2);
    console.log('Team live: private subscription, burst coalescing, reconnect, revocation, manual refresh and cleanup passed');
} finally { await browser.close(); }
