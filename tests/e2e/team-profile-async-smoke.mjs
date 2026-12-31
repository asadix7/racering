import assert from 'node:assert/strict';
import { expect } from '@playwright/test';
import { runTeamProfileLiveChecks } from './team-profile-live-smoke.mjs';
import { createTeamProfile } from '../../experiments/modern-ui/src/team-profile.js';

export async function runTeamProfileChecks(browser, base) {
    await runTeamProfileLiveChecks();
    // Foundation behavior under cancellation and History navigation.
    const fakeWindow = {
        location: { href: 'https://app.test/teams/test-profile', origin: 'https://app.test' },
        history: { state: null, pushState(_state, _title, url) { fakeWindow.location.href = String(url); } },
        addEventListener() {},
        removeEventListener() {},
    };
    const seen = [];
    const client = {
        get(url, { signal }) {
            seen.push({ url, signal });
            return Promise.resolve({ children: ['safe-fragment'] });
        },
    };
    const profile = createTeamProfile({ window: fakeWindow, client });
    const panel = { replacements: 0, replaceChildren() { this.replacements += 1; }, focus() { this.focused = true; } };
    profile.$root = { dataset: { profileUrl: '/teams/test-profile' } };
    profile.$refs = { posts: panel, members: { replacements: 0, replaceChildren() { this.replacements += 1; } } };
    profile.init();
    await profile.fetchPanel('posts', 'https://app.test/teams/test-profile?posts_page=2', { push: true, focus: true });
    assert.equal(panel.replacements, 1);
    assert.equal(panel.focused, true);
    assert.equal(new URL(seen[0].url).searchParams.get('section'), 'posts');
    assert.equal(fakeWindow.location.href, 'https://app.test/teams/test-profile?posts_page=2');
    profile.handlePopState();
    await new Promise(resolve => setTimeout(resolve, 0));
    assert.equal(profile.$refs.members.replacements, 1);
    profile.destroy();
    await profile.fetchPanel('posts', 'https://app.test/teams/test-profile?posts_page=3');
    assert.equal(panel.replacements, 2);

    // Independent competitions tab must keep its own pagination, native URL
    // and back/forward history without mixing the results page parameter.
    const tabWindow = {
        location: {href:'https://app.test/teams/test-profile?tab=overview&results_page=3'},
        history: {state:null,pushState(_s,_t,url){tabWindow.location.href=String(url);}},
        addEventListener(){},removeEventListener(){},
    };
    const tabCalls=[];
    const tabProfile=createTeamProfile({window:tabWindow,client:{
        get(url){tabCalls.push(new URL(url));return Promise.resolve({cloneNode(){return this;}});}
    }});
    const tabPanel={replaceChildren(){this.rendered=true;}};
    tabProfile.$root={dataset:{profileUrl:'/teams/test-profile',activeTab:'overview'},querySelector(){return null;}};
    tabProfile.$refs={tabPanel};
    tabProfile.init();
    await tabProfile.loadTab('competitions',new URL(tabWindow.location.href),{push:true});
    assert.equal(tabProfile.displayedTab,'competitions');
    assert.equal(tabCalls[0].searchParams.get('section'),'competitions');
    const next={href:'https://app.test/teams/test-profile?tab=competitions&competitions_page=2',closest(){return this;},hasAttribute(){return false;}};
    await tabProfile.paginateTab({button:0,target:{closest(){return next;}},preventDefault(){}});
    assert.equal(tabCalls[1].searchParams.get('competitions_page'),'2');
    assert.equal(tabCalls[1].searchParams.get('results_page'),'3');
    tabWindow.location.href='https://app.test/teams/test-profile?tab=overview&results_page=3';
    await tabProfile.restoreTab();
    assert.equal(tabProfile.displayedTab,'overview');
    tabProfile.destroy();

    // Real compiled Alpine, native Fetch and native browser navigation.
    const context = await browser.newContext();
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    const calls = [];
    await page.route('**/teams/test-profile*', async route => {
        const url = new URL(route.request().url());
        if (route.request().headers()['x-async-fragment'] === '1') {
            calls.push(url.searchParams.get('section'));
            const section = url.searchParams.get('section');
            if (section === 'snapshot' || section === 'header') {
                const header = '<p data-live-membership>وضعیت تازه</p>';
                const body = section === 'header' ? header : `
                    <div data-profile-fragment="header">${header}</div>
                    <div data-profile-fragment="posts"><p data-live-post>پست تازه</p></div>
                    <div data-profile-fragment="members"><p data-live-member>عضو تازه</p></div>`;
                await route.fulfill({
                    status: 200, headers: { 'content-type': 'text/html', 'x-async-fragment': '1' }, body,
                });
                return;
            }
            await route.fulfill({
                status: 200,
                headers: { 'content-type': 'text/html; charset=utf-8', 'x-async-fragment': '1' },
                body: `<article id="${section}-result"><h2>${section}</h2><nav class="ui-pagination"><a href="/teams/test-profile?${section === 'posts' ? 'posts_page' : 'members_page'}=2">بعدی</a></nav></article>`,
            });
        } else {
            await route.fulfill({ status: 200, contentType: 'text/html', body: '<!doctype html><html><body>تیم</body></html>' });
        }
    });
    let submitted = 0;
    await page.route('**/dashboard/teams/membership/join', async route => {
        submitted += 1;
        await route.fulfill({
            status: 200, headers: { 'content-type': 'application/json' },
            body: JSON.stringify({ notice: 'درخواست ثبت شد', url: '/dashboard/teams/membership', label: 'پیگیری درخواست' }),
        });
    });
    await page.goto(base + '/');
    await page.evaluate(() => {
        history.replaceState(null, '', '/teams/test-profile');
        const meta = document.createElement('meta');
        meta.name = 'csrf-token';
        meta.content = 'test-token';
        document.head.append(meta);
        document.body.innerHTML = `
            <div x-data="teamProfile" data-profile-url="/teams/test-profile">
                <p x-text="notice" x-show="notice" data-notice></p>
                <p x-text="error" x-show="error" data-error></p>
                <form method="POST" action="/dashboard/teams/membership/join" x-on:submit.prevent="join($el)" x-show="!joined">
                    <input type="hidden" name="team" value="01234567890123456789012345">
                    <input type="hidden" name="from_public" value="1">
                    <button type="submit" data-join>عضویت</button>
                </form>
                <a x-show="joined" x-cloak :href="membershipLink" x-text="membershipLabel" data-membership-link></a>
                <div x-ref="posts" data-team-panel="posts" x-on:click="paginate($event, 'posts')" tabindex="-1">
                    <article><nav class="ui-pagination"><a href="/teams/test-profile?posts_page=2">بعدی</a></nav></article>
                </div>
                <div x-ref="members" data-team-panel="members" x-on:click="paginate($event, 'members')" tabindex="-1">
                    <article><nav class="ui-pagination"><a href="/teams/test-profile?members_page=2">بعدی</a></nav></article>
                </div>
            </div>`;
    });
    await page.locator('[data-team-panel="posts"] .ui-pagination a').click();
    await page.locator('#posts-result').waitFor();
    assert.equal(new URL(page.url()).searchParams.get('posts_page'), '2');
    await page.locator('[data-team-panel="members"] .ui-pagination a').click();
    await page.locator('#members-result').waitFor();
    assert.equal(new URL(page.url()).searchParams.get('members_page'), '2');
    assert.equal(new URL(page.url()).searchParams.get('posts_page'), '2');
    assert.deepEqual(calls, ['posts', 'members']);
    await page.locator('[data-join]').click();
    await expect(page.locator('[data-notice]')).toHaveText('درخواست ثبت شد');
    await expect(page.locator('[data-membership-link]')).toHaveAttribute('href', base + '/dashboard/teams/membership');
    assert.equal(submitted, 1);

    // Compiled Alpine profile with a deterministic Pusher-compatible client.
    await page.evaluate(() => {
        const subscriptions = new Map();
        const emitter = () => {
            const handlers = new Map();
            return {
                bind: (name, fn) => handlers.set(name, fn),
                unbind: name => handlers.delete(name),
                emit: (name, payload) => handlers.get(name)?.(payload),
            };
        };
        window.testProfileChannels = subscriptions;
        window.atoritRealtime = {
            get: () => ({
                connection: emitter(),
                subscribe: name => {
                    const channel = emitter();
                    subscriptions.set(name, channel);
                    return channel;
                },
                unsubscribe: name => subscriptions.delete(name),
                disconnect() {},
            }),
        };
        document.body.innerHTML = `
            <div x-data="teamProfile" data-profile-url="/teams/test-profile"
                data-public-team-id="01J00000000000000000000000" data-user-id="42">
                <div x-ref="header" data-live-header>قدیمی</div>
                <div x-ref="posts" data-live-posts>قدیمی</div>
                <div x-ref="members" data-live-members>قدیمی</div>
                <button x-on:click="refreshLive()" data-manual-refresh>به‌روزرسانی</button>
                <p x-text="liveStatus"></p>
            </div>`;
    });
    await expect.poll(() => page.evaluate(() => window.testProfileChannels.size)).toBe(2);
    await page.evaluate(() => {
        window.testProfileChannels.get('private-App.Models.User.42').emit('teams.updated', { refresh: true });
    });
    await expect(page.locator('[data-live-membership]')).toHaveText('وضعیت تازه');
    await expect(page.locator('[data-live-posts]')).toHaveText('قدیمی');
    await page.evaluate(() => {
        const channel = window.testProfileChannels.get('teams.public.01J00000000000000000000000');
        channel.emit('teams.public.updated', { refresh: true });
        channel.emit('teams.public.updated', { refresh: true });
    });
    await expect(page.locator('[data-live-post]')).toHaveText('پست تازه');
    await expect(page.locator('[data-live-member]')).toHaveText('عضو تازه');
    assert.deepEqual(calls.slice(2), ['header', 'snapshot']);
    assert.equal(new URL(page.url()).searchParams.get('posts_page'), '2');
    assert.equal(new URL(page.url()).searchParams.get('members_page'), '2');
    await page.locator('[data-manual-refresh]').click();
    await expect.poll(() => calls.length).toBe(5);
    await page.evaluate(() => document.body.replaceChildren());
    await expect.poll(() => page.evaluate(() => window.testProfileChannels.size)).toBe(0);
    assert.deepEqual(errors, []);
    await context.close();
}
