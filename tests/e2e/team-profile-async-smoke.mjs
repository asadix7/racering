import assert from 'node:assert/strict';
import { createTeamProfile } from '../../experiments/modern-ui/src/team-profile.js';

// Isolated interaction test; no dependency on live authentication or mutable data.
export async function runTeamProfileChecks(browser) {
    const context = await browser.newContext();
    const page = await context.newPage();
    const failures = [];
    page.on('pageerror', error => failures.push(error.message));
    await page.route('**/teams/test-profile**', async route => {
        const url = new URL(route.request().url());
        if (route.request().headers()['x-async-fragment'] === '1') {
            const section = url.searchParams.get('section');
            await route.fulfill({
                status: 200,
                headers: { 'content-type': 'text/html', 'x-async-fragment': '1' },
                body: `<article id="${section}-result"><h2>${section}</h2><nav class="ui-pagination"><a href="/teams/test-profile?${section === 'posts' ? 'posts_page' : 'members_page'}=2">بعدی</a></nav></article>`,
            });
        } else {
            await route.fulfill({ status: 200, contentType: 'text/html', body: '<html><body>تیم</body></html>' });
        }
    });
    await page.route('**/dashboard/teams/membership/join', async route => {
        await route.fulfill({
            status: 200, contentType: 'application/json',
            body: JSON.stringify({ notice: 'درخواست ثبت شد', url: '/dashboard/teams/membership', label: 'پیگیری درخواست' }),
        });
    });
    // The existing modern UI smoke runner has already built the Vite app; this test
    // exercises the standalone factory's exported methods in Node and verifies URLs.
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
    assert.deepEqual(failures, []);
    await context.close();
}
