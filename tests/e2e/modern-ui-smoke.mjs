import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { resolve, sep, extname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium, expect } from '@playwright/test';
import { runAsyncFoundationChecks } from './async-foundations-smoke.mjs';
import { runTeamDirectoryChecks } from './team-directory-async-smoke.mjs';
import { runTeamProfileChecks } from './team-profile-async-smoke.mjs';

import { runAsyncNavigationChecks } from './async-navigation-smoke.mjs';

const root = fileURLToPath(new URL('../../experiments/modern-ui/dist/', import.meta.url));
const server = createServer(async (req, res) => {
    const pathname = new URL(req.url, 'http://localhost').pathname;
    const file = resolve(root, '.' + (pathname === '/' ? '/index.html' : pathname));
    if (!file.startsWith(resolve(root) + sep)) {
        res.writeHead(404).end();
        return;
    }
    try {
        const type = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css' }[extname(file)];
        if (!type) { res.writeHead(404).end(); return; }
        res.writeHead(200, { 'content-type': type }).end(await readFile(file));
    } catch {
        res.writeHead(404).end();
    }
});
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
let browser;
try {
    browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('http://127.0.0.1:' + server.address().port);
    assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
    const button = page.getByRole('button');
    await button.waitFor();
    await page.waitForFunction(() => document.querySelector('button').getAttribute('aria-expanded') === 'false');
    assert.notEqual(await button.evaluate(element => getComputedStyle(element).backgroundColor), 'rgba(0, 0, 0, 0)');
    const details = page.locator('p[x-show]');
    assert.equal(await details.isVisible(), false);
    await button.click();
    await details.waitFor({ state: 'visible' });
    assert.equal(await button.getAttribute('aria-expanded'), 'true');
    await button.click();
    await details.waitFor({ state: 'hidden' });
    assert.deepEqual(errors, []);
    // Exercise the real compiled admin enhancement without a production route.
    await page.evaluate(() => {
        document.body.classList.add('modern-shell');
        document.body.style.margin = '0';
        document.body.dataset.theme = 'light';
        const shell = document.createElement('div');
        shell.className = 'ui-admin-shell';
        shell.setAttribute('x-data', 'adminShell');
        shell.setAttribute('data-menu-open', 'true');
        shell.setAttribute(':data-menu-open', "menuOpen ? 'true' : 'false'");
        shell.innerHTML = `
            <header class="ui-admin-header">
                <button class="ui-admin-icon-button" type="button" @click="toggleMenu()" :aria-expanded="menuOpen" aria-label="منوی مدیریت">☰</button>
                <button class="ui-admin-icon-button" type="button" @click="toggleTheme()" :aria-pressed="theme === 'dark'" aria-label="تغییر تم">
                    <span x-show="theme === 'light'" data-icon="moon"><svg width="20" height="20"></svg></span>
                    <span x-show="theme === 'dark'" data-icon="sun"><svg width="20" height="20"></svg></span>
                </button>
            </header>
            <div class="ui-admin-grid"><aside class="ui-admin-sidebar"><div class="ui-admin-brand"><img alt="آتوریت" width="130" height="44"></div><div class="ui-admin-menu" data-admin-menu><nav><ul class="ui-admin-nav"><li data-active="true"><a class="ui-admin-nav-entry" href="#teams"><svg class="ui-admin-icon" width="20" height="20"></svg><span>مدیریت تیم‌ها</span></a></li><li><details class="ui-admin-submenu"><summary>کاربران</summary><a href="#users">فهرست کاربران</a></details></li></ul></nav></div></aside><div class="ui-admin-content"><main class="ui-page" data-size="wide"><div class="ui-card">محتوا<div class="ui-table-scroll"><table class="ui-table"><tbody><tr><td>۱</td></tr><tr><td>۲</td></tr></tbody></table></div></div></main></div></div>`;
        document.body.replaceChildren(shell);
    });
    const theme = page.getByRole('button', { name: 'تغییر تم' });
    const menuToggle = page.getByRole('button', { name: 'منوی مدیریت' });
    const sidebar = page.locator('.ui-admin-sidebar');
    const shell = page.locator('.ui-admin-shell');
    const content = page.locator('.ui-admin-content');
    await expect(shell).toHaveAttribute('data-menu-open', 'false');
    await expect(sidebar).toBeHidden();
    await expect(menuToggle).toHaveAttribute('aria-expanded', 'false');
    await menuToggle.click();
    await expect(shell).toHaveAttribute('data-menu-open', 'true');
    await expect(sidebar).toBeVisible();
    await expect(menuToggle).toHaveAttribute('aria-expanded', 'true');
    await expect(sidebar).toHaveCSS('background-color', 'rgb(35, 34, 57)');
    await expect(sidebar).toHaveCSS('scrollbar-width', 'none');
    await expect(sidebar.locator('.ui-admin-brand img')).toHaveCSS('filter', 'brightness(0) invert(1)');
    await expect(theme).toHaveText('');
    await expect(theme.locator('[data-icon="moon"]')).toBeVisible();
    await theme.click();
    await expect(page.locator('body')).toHaveAttribute('data-theme', 'dark');
    await expect(theme).toHaveAttribute('aria-pressed', 'true');
    await expect(theme.locator('[data-icon="sun"]')).toBeVisible();
    await expect(theme.locator('[data-icon="moon"]')).toBeHidden();
    assert.equal(await page.evaluate(() => localStorage.getItem('atorit.modern-admin.theme')), 'dark');
    await page.setViewportSize({ width: 1440, height: 900 });
    await expect(shell).toHaveAttribute('data-menu-open', 'true');
    await expect(sidebar).toHaveCSS('position', 'sticky');
    const expandedWidth = await content.evaluate(node => node.clientWidth);
    const sidebarWidth = await sidebar.evaluate(node => node.clientWidth);
    await menuToggle.click();
    await expect(shell).toHaveAttribute('data-menu-open', 'false');
    await expect(sidebar).toBeHidden();
    await expect(menuToggle).toHaveAttribute('aria-expanded', 'false');
    assert.ok(await content.evaluate(node => node.clientWidth) >= expandedWidth + sidebarWidth - 2);
    await menuToggle.click();
    await expect(sidebar).toBeVisible();
    await expect(shell).toHaveAttribute('data-menu-open', 'true');
    assert.ok(Math.abs(await content.evaluate(node => node.clientWidth) - expandedWidth) <= 2);
    await theme.click();
    await expect(page.locator('body')).toHaveAttribute('data-theme', 'light');
    await expect(theme.locator('[data-icon="moon"]')).toBeVisible();
    await expect(page.locator('.ui-page')).toHaveCSS('max-width', 'none');
    await expect(page.locator('.ui-table tbody tr:nth-child(2)')).toHaveCSS('background-color', 'rgb(245, 246, 251)');
    const active = sidebar.locator('[data-active="true"] > .ui-admin-nav-entry');
    await expect(active).toHaveCSS('background-color', 'rgb(233, 235, 245)');
    assert.equal(await active.evaluate(node => getComputedStyle(node, '::before').content), '""');
    await sidebar.locator('.ui-admin-submenu summary').click();
    await expect(sidebar.locator('.ui-admin-submenu')).toHaveAttribute('open', '');
    await page.setViewportSize({ width: 320, height: 800 });
    await expect(shell).toHaveAttribute('data-menu-open', 'false');
    await expect(sidebar).toBeHidden();
    await menuToggle.click();
    await expect(sidebar).toBeVisible();
    await menuToggle.click();
    await expect(sidebar).toBeHidden();
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1));

    // The shared layout is full-width outside admin too; compact forms remain constrained.
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.evaluate(() => {
        document.body.replaceChildren();
        for (const size of ['default', 'wide', 'compact']) {
            const main = document.createElement('main');
            main.className = 'ui-page';
            main.dataset.size = size;
            main.textContent = size;
            document.body.append(main);
        }
    });
    for (const size of ['default', 'wide']) {
        await expect(page.locator('.ui-page[data-size="'+size+'"]')).toHaveCSS('max-width', 'none');
        assert.ok(await page.locator('.ui-page[data-size="'+size+'"]').evaluate(node => Math.abs(node.clientWidth - document.documentElement.clientWidth) <= 2));
    }
    await expect(page.locator('.ui-page[data-size="compact"]')).toHaveCSS('max-width', '640px');
    assert.deepEqual(errors, []);
    // Public styling is opt-in and shares the legacy site's theme key.
    await page.evaluate(() => {
        document.body.classList.add('modern-public');
        document.body.dataset.theme = 'dark';
        document.body.innerHTML = `<div class="ui-public-shell" x-data="publicShell"><header class="ui-public-header"><div class="ui-public-container"><button class="ui-public-theme" @click="toggleTheme()" :aria-pressed="theme === \'dark\'" aria-label="تم عمومی">تم</button></div></header><main class="ui-public-main ui-public-container"><div class="ui-public-team-directory">
            <section class="ui-public-card ui-card ui-public-team-filter"><form class="ui-public-filters">
                <label class="ui-field">نام تیم<input class="ui-control" type="search"></label>
                <label class="ui-field">بازی<select class="ui-control"><option>همه بازی‌ها</option></select></label>
                <div class="ui-public-filter-actions"><button class="ui-button" data-variant="primary" type="button">جستجو</button><button class="ui-button" data-variant="secondary" type="button">پاک‌کردن فیلترها</button></div>
            </form></section>
            <div class="ui-public-team-grid"><section class="ui-public-card ui-card ui-public-team-card">
                <div class="ui-public-team-identity"><span class="ui-avatar">ت</span><div class="ui-public-team-name"><h3>تیم یک</h3><span class="ui-muted"><bdi dir="ltr">abcdefghijklmnopqrstuvwxyz1234</bdi></span></div></div>
                <div class="ui-public-team-actions"><span class="ui-badge" data-tone="warning">با تأیید مدیر</span><a class="ui-button" data-variant="secondary" href="#profile">مشاهده تیم</a></div>
            </section><section class="ui-public-card ui-card ui-public-team-card">تیم دو</section><section class="ui-public-card ui-card ui-public-team-card">تیم سه</section><section class="ui-public-card ui-card ui-public-team-card">تیم چهار</section></div>
        </div><div class="ui-public-team-profile" id="profile">
            <div class="ui-public-profile-toolbar"><a class="ui-button" data-variant="secondary" href="#">همه تیم‌ها</a><a class="ui-button" data-variant="secondary" href="#">به‌روزرسانی</a></div>
            <section class="ui-card ui-public-card ui-public-profile-card"><div class="ui-public-profile-heading"><div class="ui-public-team-identity" data-size="lg"><span class="ui-avatar">ت</span><div class="ui-public-team-name"><h1>تیم یک</h1><span class="ui-muted"><bdi dir="ltr">abcdefghijklmnopqrstuvwxyz1234</bdi></span></div></div><div class="ui-public-profile-status"><span class="ui-badge" data-tone="warning">با تأیید مدیر</span></div></div><div class="ui-public-profile-membership"><a class="ui-button" data-variant="primary" href="#">ارسال درخواست عضویت</a></div></section>
            <div class="ui-public-profile-grid"><section class="ui-card ui-public-card">محتوا</section><section class="ui-card ui-public-card">اعضا</section></div>
        </div></main><footer class="ui-public-footer">پابرگ</footer></div>`;
    });
    const publicTheme = page.getByRole('button', { name: 'تم عمومی' });
    const publicMain = page.locator('.ui-public-main');
    await expect(publicTheme).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('body')).toHaveCSS('background-color', 'rgb(10, 11, 13)');
    assert.equal(await publicMain.evaluate(node => node.clientWidth), 1240);
    const teamGrid = page.locator('.ui-public-team-grid');
    const profileGrid = page.locator('.ui-public-profile-grid');
    const columnCount = locator => locator.evaluate(node => getComputedStyle(node).gridTemplateColumns.split(' ').length);
    assert.equal(await columnCount(teamGrid), 4);
    assert.equal(await columnCount(profileGrid), 2);
    const filters = page.locator('.ui-public-team-filter .ui-public-filters');
    assert.equal(await columnCount(filters), 3);
    await expect(page.locator('.ui-public-team-name h1')).toHaveText('تیم یک');
    await expect(page.locator('.ui-public-profile-membership .ui-button')).toHaveCSS('justify-self', 'start');
    await page.setViewportSize({ width: 768, height: 900 });
    assert.equal(await columnCount(teamGrid), 2);
    assert.equal(await columnCount(profileGrid), 1);
    assert.equal(await columnCount(filters), 2);
    await publicTheme.click();
    await expect(page.locator('body')).toHaveAttribute('data-theme', 'light');
    await expect(page.locator('body')).toHaveCSS('background-color', 'rgb(255, 255, 255)');
    assert.equal(await page.evaluate(() => localStorage.getItem('site_theme')), 'light');
    await page.setViewportSize({ width: 320, height: 800 });
    assert.ok(await publicMain.evaluate(node => node.clientWidth <= 288));
    assert.equal(await columnCount(teamGrid), 1);
    assert.equal(await columnCount(filters), 1);
    await expect(page.locator('.ui-public-profile-membership .ui-button')).toHaveCSS('justify-self', 'stretch');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1));
    assert.deepEqual(errors, []);
    await runAsyncNavigationChecks(browser, 'http://127.0.0.1:' + server.address().port);
    // Compact identity stays beside the avatar even when the name is LTR.
    await page.evaluate(() => {
        document.body.className = 'modern-shell modern-glass';
        document.body.innerHTML = '<main class="ui-page" data-size="wide"><section class="ui-card ui-kit-hero" data-hero-variant="compact"><div class="ui-kit-hero-body"><div class="ui-kit-hero-avatar">T</div><div class="ui-kit-hero-identity"><h2><bdi>Team_1</bdi></h2><p>کیف پول اختصاصی تیم</p><span class="ui-badge">فعال</span></div></div></section></main>';
    });
    for (const width of [320,390,1440]) {
        await page.setViewportSize({width,height:900});
        for (const theme of ['light','dark']) {
            await page.evaluate(theme => document.body.dataset.theme=theme,theme);
            const geometry=await page.locator('[data-hero-variant="compact"]').evaluate(hero=>{
                const rect=hero.getBoundingClientRect();
                const avatar=hero.querySelector('.ui-kit-hero-avatar').getBoundingClientRect();
                const name=hero.querySelector('h2 bdi').getBoundingClientRect();
                return {height:rect.height,gap:avatar.left-name.right,overflow:document.documentElement.scrollWidth>document.documentElement.clientWidth+1};
            });
            assert.ok(geometry.height<=128, 'Compact header is too tall: '+JSON.stringify(geometry));
            assert.ok(geometry.gap>=0 && geometry.gap<=24, 'LTR name is detached from avatar: '+JSON.stringify(geometry));
            assert.equal(geometry.overflow,false);
        }
    }

    // Real Alpine input/change handlers must use the editor root, not the triggering control.
    const preflightRequests = [];
    await page.route('**/dashboard/teams/preflight', async route => {
        const request = route.request();
        const data = request.postDataJSON();
        preflightRequests.push({ method: request.method(), token: request.headers()['x-csrf-token'], data });
        if (data.first_member_username === 'ineligible-member') {
            await route.fulfill({ status: 422, json: { errors: { first_member_username: ['عضو واجد شرایط نیست.'] } } });
            return;
        }
        await route.fulfill({ json: { ok: true, message: 'بررسی موفق بود.' } });
    });
    await page.evaluate(() => {
        let meta = document.querySelector('meta[name="csrf-token"]');
        if (!meta) {
            meta = document.createElement('meta');
            meta.name = 'csrf-token';
            document.head.append(meta);
        }
        meta.content = 'test-preflight-token';
        document.body.innerHTML = `
            <form id="preflight-create" class="ui-team-editor" data-team-create-wizard x-data="teamEditor" data-editor-team="" data-member-mode="self" data-preflight-url="/dashboard/teams/preflight">
                <input name="username" x-model="username" x-on:input="schedule('username')">
                <select name="game_id" x-model="selectedGame" x-on:change="schedule('membership')">
                    <option value="">Select</option><option value="42">Test game</option><option value="43">Other game</option>
                </select>
                <div class="ui-team-game-selector"><div class="ui-team-game-choices">
                    <button type="button" class="ui-team-game-choice" data-game-choice="42" x-bind:aria-pressed="selectedGame === $el.dataset.gameChoice" x-on:click="chooseGame($el.dataset.gameChoice)"><span class="ui-team-game-art"><span class="ui-team-game-placeholder">Game</span></span><span class="ui-team-game-label">Test game</span></button>
                </div></div>
                <label><input type="radio" name="editor_member_mode" value="self" x-model="mode" x-on:change="schedule('membership')">Self</label>
                <label><input type="radio" name="editor_member_mode" value="other" x-model="mode" x-on:change="schedule('membership')">Other</label>
                <input name="first_member_username" x-show="mode === 'other'" x-on:input="schedule('membership')">
                <p data-media-notice x-show="mode === 'other'">پس از پذیرش پیشنهاد ایجاد تیم، می‌توانید لوگو و کاور را اضافه کنید.</p>
                <fieldset class="ui-team-editor-media-fieldset" x-show="mode !== 'other'" x-bind:disabled="mode === 'other'"><input type="file" name="avatar"><input type="file" name="cover"></fieldset>
                <span data-check="username" x-bind:data-state="checks.username.state" x-text="checks.username.message"></span>
                <span data-check="membership" x-bind:data-state="checks.membership.state" x-text="checks.membership.message"></span>
            </form>
            <form id="preflight-edit" x-data="teamEditor" data-editor-team="01ARZ3NDEKTSV4RRFFQ69G5FAV" data-preflight-url="/dashboard/teams/preflight">
                <input name="username" x-model="username" x-on:input="schedule('username')">
                <span data-check="username" x-bind:data-state="checks.username.state" x-text="checks.username.message"></span>
            </form>`;
    });
    const createEditor = page.locator('#preflight-create');
    const editEditor = page.locator('#preflight-edit');
    const membershipCheck = createEditor.locator('[data-check="membership"]');
    await expect(createEditor.locator('input[value="self"]')).toBeChecked();
    const gameCards = createEditor.locator('.ui-team-game-choices');
    const mediaFields = createEditor.locator('.ui-team-editor-media-fieldset');
    const mediaNotice = createEditor.locator('[data-media-notice]');
    await expect(mediaFields.locator('[name="avatar"]')).toBeVisible();
    await expect(mediaFields.locator('[name="cover"]')).toBeEnabled();
    await expect(mediaNotice).toBeHidden();
    assert.deepEqual(await createEditor.evaluate(form => [...new FormData(form).keys()].filter(name => ['avatar', 'cover'].includes(name))), ['avatar', 'cover']);
    // Single and multiple cards remain compact at every supported viewport and in both themes.
    for (const count of [1, 2]) {
        if (count === 2) await gameCards.evaluate(grid => {
            const next = grid.firstElementChild.cloneNode(true);
            next.dataset.gameChoice = '43';
            next.querySelector('.ui-team-game-label').textContent = 'Other game';
            grid.append(next);
        });
        for (const width of [320, 390, 768, 1440]) {
            await page.setViewportSize({ width, height: 900 });
            for (const theme of ['light', 'dark']) {
                await page.evaluate(value => document.body.dataset.theme = value, theme);
                const geometry = await gameCards.evaluate(grid => ({
                    width: grid.clientWidth,
                    overflow: grid.scrollWidth > grid.clientWidth + 1,
                    cards: [...grid.children].map(card => {
                        const art = card.querySelector('.ui-team-game-art').getBoundingClientRect();
                        return { width: card.getBoundingClientRect().width, ratio: art.width / art.height };
                    }),
                }));
                assert.equal(geometry.cards.length, count);
                assert.equal(geometry.overflow, false);
                for (const card of geometry.cards) {
                    assert.ok(card.width > 0 && card.width <= 192.5, JSON.stringify({ width, count, geometry }));
                    assert.ok(Math.abs(card.ratio - 16 / 9) < 0.03, JSON.stringify(card));
                }
            }
        }
    }
    await createEditor.locator('input[name="username"]').fill('new-team');
    await expect(createEditor.locator('[data-check="username"]')).toHaveAttribute('data-state', 'success');
    await createEditor.locator('select[name="game_id"]').selectOption('43');
    await expect(membershipCheck).toHaveAttribute('data-state', 'success');
    await expect(gameCards.locator('[data-game-choice="43"]')).toHaveAttribute('aria-pressed', 'true');
    await gameCards.locator('[data-game-choice="42"]').click();
    await expect(gameCards.locator('[data-game-choice="42"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(membershipCheck).toHaveAttribute('data-state', 'success');
    await createEditor.locator('input[value="other"]').check();
    await expect(mediaFields).toBeHidden();
    await expect(mediaFields.locator('[name="avatar"]')).toBeDisabled();
    await expect(mediaFields.locator('[name="cover"]')).toBeDisabled();
    await expect(mediaNotice).toBeVisible();
    assert.deepEqual(await createEditor.evaluate(form => [...new FormData(form).keys()].filter(name => ['avatar', 'cover'].includes(name))), []);
    await createEditor.locator('input[name="first_member_username"]').fill('ineligible-member');
    await expect(membershipCheck).toHaveAttribute('data-state', 'error');
    await expect(membershipCheck).toHaveText('عضو واجد شرایط نیست.');
    await createEditor.locator('input[name="first_member_username"]').fill('eligible-member');
    await expect(membershipCheck).toHaveAttribute('data-state', 'success');
    await editEditor.locator('input[name="username"]').fill('renamed-team');
    await expect(editEditor.locator('[data-check="username"]')).toHaveAttribute('data-state', 'success');
    await createEditor.locator('input[value="self"]').check();
    await expect(mediaFields.locator('[name="avatar"]')).toBeVisible();
    await expect(mediaFields.locator('[name="cover"]')).toBeEnabled();
    await expect(mediaNotice).toBeHidden();
    await expect(membershipCheck).toHaveAttribute('data-state', 'success');
    assert.deepEqual(preflightRequests.map(request => request.data), [
        { check: 'username', team: null, username: 'new-team' },
        { check: 'membership', team: null, game_id: '43', first_member_username: '' },
        { check: 'membership', team: null, game_id: '42', first_member_username: '' },
        { check: 'membership', team: null, game_id: '42', first_member_username: 'ineligible-member' },
        { check: 'membership', team: null, game_id: '42', first_member_username: 'eligible-member' },
        { check: 'username', team: '01ARZ3NDEKTSV4RRFFQ69G5FAV', username: 'renamed-team' },
        { check: 'membership', team: null, game_id: '42', first_member_username: '' },
    ]);
    assert.ok(preflightRequests.every(request => request.method === 'POST' && request.token === 'test-preflight-token'));
    assert.deepEqual(errors, []);
    await runAsyncFoundationChecks(browser);
    await runTeamDirectoryChecks(browser);
    await runTeamProfileChecks(browser, 'http://127.0.0.1:' + server.address().port);
    console.log('Modern RTL, admin and public layout isolation, async foundation and team directory checks passed');
} finally {
    if (browser) await browser.close();
    await new Promise(resolve => server.close(resolve));
}
