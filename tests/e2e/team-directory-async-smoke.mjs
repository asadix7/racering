import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { HTTP_MESSAGES } from '../../experiments/modern-ui/src/http.js';
import {
    createTeamDirectory,
    normalizeDirectoryPage,
} from '../../experiments/modern-ui/src/team-directory.js';

const distRoot = fileURLToPath(new URL('../../experiments/modern-ui/dist/', import.meta.url));
const wait = ms => new Promise(resolvePromise => setTimeout(resolvePromise, ms));

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);
}

function pageHref(params, page) {
    const next = new URLSearchParams(params);
    if (page > 1) {
        next.set('page', String(page));
    }
    const query = next.toString();

    return query ? `/teams?${query}` : '/teams';
}

function filterParams(url) {
    const params = new URLSearchParams();
    const q = url.searchParams.get('q') ?? '';
    const game = url.searchParams.get('game') ?? '';
    if (q) params.set('q', q);
    if (game) params.set('game', game);

    return { q, game, params };
}

function defaultResponse(url, { status = 200, headers = {}, injected = true } = {}) {
    const { q, game, params } = filterParams(url);
    const page = Math.max(1, Number.parseInt(url.searchParams.get('page') ?? '1', 10) || 1);
    const label = `q=${q || 'all'} game=${game || 'all'} page=${page}`;
    const cards = ['one', 'two'].map(suffix => `
        <article class="ui-public-team-card" data-card="${escapeHtml(`${label}-${suffix}`)}">
            <p>کارت ${escapeHtml(label)} ${suffix}</p>
            <a class="ui-button" data-variant="secondary" href="/teams/fragment-${page}-${suffix}">مشاهده تیم</a>
        </article>`).join('');
    const previous = page > 1
        ? `<a class="ui-button" data-variant="secondary" rel="prev" href="${escapeHtml(pageHref(params, page - 1))}">قبلی</a>`
        : '<span aria-disabled="true">قبلی</span>';
    const next = `<a class="ui-button" data-variant="secondary" rel="next" href="${escapeHtml(pageHref(params, page + 1))}">بعدی</a>`;

    return {
        status,
        headers: { 'content-type': 'text/html; charset=utf-8', 'x-async-fragment': '1', ...headers },
        body: `
            <div data-fragment-result="true" data-results-page="${page}" data-results-query="${escapeHtml(q)}" data-results-game="${escapeHtml(game)}">
                <div class="ui-section-heading"><h2>نتایج جستجو</h2><span class="ui-badge">۲ تیم</span></div>
                <div class="ui-public-team-grid">${cards}</div>
                <nav class="ui-pagination" aria-label="صفحه‌بندی نتایج تیم‌ها">
                    ${previous}<span>صفحه ${page} از 4</span>${next}
                </nav>
                ${injected ? '<script>window.__injected = "script";</script><img src="/assets/does-not-exist.png" alt="" onerror="window.__injected = \'onerror\';">' : ''}
            </div>`,
    };
}

function directoryFixture(url) {
    const { q, game, params } = filterParams(url);
    const page = Math.max(1, Number.parseInt(url.searchParams.get('page') ?? '1', 10) || 1);
    const active = q.trim() !== '' || game !== '';
    const next = pageHref(params, page + 1);
    const previous = page > 1
        ? `<a class="ui-button" data-variant="secondary" rel="prev" href="${escapeHtml(pageHref(params, page - 1))}">قبلی</a>`
        : '<span aria-disabled="true">قبلی</span>';

    return `
        <div class="ui-public-team-directory"
            x-data="teamDirectory"
            x-init="window.__directoryComponent = $data"
            data-directory-url="/teams"
            data-game="${escapeHtml(game)}"
            data-page="${escapeHtml(page)}">
            <form action="/teams" method="GET" role="search" class="ui-public-filters" x-on:submit.prevent="applyFilters()">
                <label class="ui-field">
                    <span class="ui-field-label">نام یا نام کاربری تیم</span>
                    <input class="ui-control" name="q" type="search" value="${escapeHtml(q)}" x-model="query" x-on:input="scheduleSearch($event.target.value)">
                </label>
                <label class="ui-field">
                    <span class="ui-field-label">بازی</span>
                    <select class="ui-control" name="game" x-model="game" x-on:change="game = $event.target.value; applyFilters()">
                        <option value="">همه بازی‌ها</option>
                        <option value="3">بازی سه</option>
                        <option value="7">بازی هفت</option>
                    </select>
                </label>
                <div>
                    <button type="submit" class="ui-button" data-variant="primary" data-submit-directory x-bind:disabled="loading">جستجو</button>
                    <a class="ui-button" data-variant="secondary" data-clear-directory href="/teams"
                        x-show="query.trim() !== '' || game !== ''" ${active ? '' : 'x-cloak'} x-on:click.prevent="clearFilters()">پاک‌کردن فیلترها</a>
                </div>
            </form>
            <div>
                <div role="status" data-tone="info" data-directory-loading class="ui-alert" x-show="loading" x-cloak>در حال به‌روزرسانی نتایج…</div>
                <div role="alert" data-tone="error" data-directory-error class="ui-alert" x-show="error" x-cloak>
                    <span data-directory-error-text x-text="error"></span>
                    <button type="button" class="ui-button" data-variant="secondary" data-directory-retry x-on:click="retry()">تلاش دوباره</button>
                </div>
            </div>
            <p class="ui-sr-only" role="status" aria-live="polite" aria-atomic="true" data-directory-announcement x-text="announcement"></p>
            <div data-directory-results x-ref="results" x-on:click="handleResultsClick($event)"
                x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1" role="region" aria-label="نتایج جستجوی تیم‌ها">
                <div data-initial-result="true" data-results-page="${page}" data-results-query="${escapeHtml(q)}" data-results-game="${escapeHtml(game)}">
                    <div class="ui-section-heading"><h2>نتایج اولیه</h2><span class="ui-badge">۱ تیم</span></div>
                    <article class="ui-public-team-card"><p>کارت اولیه ${escapeHtml(q)} ${escapeHtml(game)} صفحه ${page}</p></article>
                    <nav class="ui-pagination" aria-label="صفحه‌بندی نتایج تیم‌ها">
                        ${previous}<span>صفحه ${page} از 4</span><a class="ui-button" data-variant="secondary" rel="next" href="${escapeHtml(next)}">بعدی</a>
                    </nav>
                    <a class="ui-button" data-variant="secondary" data-team-link href="/teams/initial-team">مشاهده تیم</a>
                </div>
            </div>
        </div>`;
}

async function mountDirectory(page, base, path) {
    const url = new URL(path, base);
    const { q } = filterParams(url);
    const game = url.searchParams.get('game') ?? '';
    const pageNumber = String(Math.max(1, Number.parseInt(url.searchParams.get('page') ?? '1', 10) || 1));
    await page.evaluate(({ path: nextPath, html }) => {
        window.__documentToken = 'same-document';
        window.__injected = undefined;
        window.__navigatedToTeam = undefined;
        const current = document.querySelector('.ui-public-team-directory');
        if (current) current.remove();
        history.replaceState(null, '', nextPath);
        document.body.className = 'modern-shell modern-public';
        document.body.innerHTML = html + '<div id="outside-sentinel">outside content</div>';
    }, { path: url.pathname + url.search, html: directoryFixture(url) });
    await page.waitForFunction(({ query, selectedGame, selectedPage }) => {
        const component = window.__directoryComponent;
        return component && component.$root?.isConnected
            && component.query === query && component.game === selectedGame && component.page === selectedPage;
    }, { query: q, selectedGame: game, selectedPage: pageNumber });
}

async function createDirectoryPage(browser, base, path = '/teams') {
    const context = await browser.newContext();
    await context.addCookies([{ name: 'session_cookie', value: 'present', url: base + '/' }]);
    const page = await context.newPage();
    const errors = [];
    const routeErrors = [];
    const requests = [];
    let handler = null;
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/teams**', async route => {
        const request = route.request();
        const url = new URL(request.url());
        if (url.pathname !== '/teams') {
            try {
                await route.fulfill({
                    status: 200,
                    contentType: 'text/html; charset=utf-8',
                    body: '<!doctype html><html><body><h1 id="team-detail-page">صفحه تیم</h1><script>window.__navigatedToTeam = 1;</script></body></html>',
                });
            } catch {
                /* The browser may have aborted a superseded request. */
            }
            return;
        }
        requests.push({ url, method: request.method(), headers: request.headers() });
        let response;
        try {
            response = handler
                ? await handler({ url, request, index: requests.length - 1 })
                : defaultResponse(url);
        } catch (error) {
            routeErrors.push(String(error));
            return;
        }
        if (response === 'abort') {
            try {
                await route.abort();
            } catch {
                /* The request may already be aborted. */
            }
            return;
        }
        if (!response) return;
        try {
            await route.fulfill({
                status: response.status ?? 200,
                headers: { 'content-type': 'text/html; charset=utf-8', ...(response.headers ?? {}) },
                body: response.body ?? '',
            });
        } catch {
            /* Superseded or destroyed pages abort their in-flight requests. */
        }
    });
    // Dedicated navigation response: a card link must leave the AJAX directory and load a full page.
    await page.route('**/teams/fragment-*', async route => {
        await route.fulfill({
            status: 200,
            contentType: 'text/html; charset=utf-8',
            body: '<!doctype html><html><body><h1 id="team-detail-page">صفحه تیم</h1></body></html>',
        });
    });
    await page.goto(base + '/');
    await mountDirectory(page, base, path);

    return {
        context,
        page,
        errors,
        requests,
        routeErrors,
        setHandler(next) { handler = next; },
    };
}

async function waitFor(promise, label, timeout = 3000) {
    let timer;
    try {
        return await Promise.race([
            promise,
            new Promise((_, reject) => {
                timer = setTimeout(() => reject(new Error(`Timed out waiting for ${label}`)), timeout);
            }),
        ]);
    } finally {
        clearTimeout(timer);
    }
}

function deferred() {
    let resolve;
    let reject;
    const promise = new Promise((resolvePromise, rejectPromise) => {
        resolve = resolvePromise;
        reject = rejectPromise;
    });

    return { promise, resolve, reject };
}

function fakeDirectoryWindow(href) {
    const current = new URL(href);
    const listeners = new Map();
    const historyCalls = [];
    const location = {
        get href() { return current.href; },
        get origin() { return current.origin; },
        get pathname() { return current.pathname; },
        get search() { return current.search; },
    };
    const history = {
        state: { seed: true },
        pushState(state, _title, next) {
            historyCalls.push({ type: 'push', next });
            this.state = state;
            current.href = new URL(next, current.href).href;
        },
        replaceState(state, _title, next) {
            historyCalls.push({ type: 'replace', next });
            this.state = state;
            current.href = new URL(next, current.href).href;
        },
    };

    return {
        location,
        history,
        historyCalls,
        addEventListener(type, handler) {
            const handlers = listeners.get(type) ?? [];
            handlers.push(handler);
            listeners.set(type, handlers);
        },
        removeEventListener(type, handler) {
            listeners.set(type, (listeners.get(type) ?? []).filter(item => item !== handler));
        },
        listenerCount(type) {
            return listeners.get(type)?.length ?? 0;
        },
    };
}

export async function runTeamDirectoryNodeChecks() {
    assert.equal(normalizeDirectoryPage('2'), '2');
    assert.equal(normalizeDirectoryPage('0'), '1');
    assert.equal(normalizeDirectoryPage('not-a-page'), '1');
    assert.equal(normalizeDirectoryPage(undefined), '1');

    const fakeWindow = fakeDirectoryWindow('https://app.test/teams?q=alpha&game=3&page=2');
    const requests = [];
    const client = {
        get(url, options = {}) {
            const next = deferred();
            requests.push({ url, options, ...next });
            return next.promise;
        },
    };
    const results = {
        children: [],
        replaceCount: 0,
        focused: 0,
        replaceChildren(fragment) {
            this.replaceCount += 1;
            this.children = [fragment];
        },
        focus() {
            this.focused += 1;
        },
    };
    const component = createTeamDirectory({
        client,
        window: fakeWindow,
        history: fakeWindow.history,
        debounceMs: 15,
    });
    component.$root = {
        dataset: { directoryUrl: '/teams', game: '3', page: '2' },
        querySelector() { return null; },
    };
    component.$refs = { results };
    component.init();
    assert.equal(component.query, 'alpha');
    assert.equal(component.game, '3');
    assert.equal(component.page, '2');
    assert.equal(fakeWindow.listenerCount('popstate'), 1);

    const first = component.applyFilters();
    const duplicate = component.applyFilters();
    assert.equal(first, duplicate, 'Duplicate pending filters must reuse the same outer operation.');
    assert.equal(requests.length, 1);
    assert.deepEqual(requests[0].options.query, { q: 'alpha', game: '3' });
    assert.equal(requests[0].options.responseType, 'html');
    assert.equal(new URL(fakeWindow.location.href).searchParams.get('page'), null);
    assert.equal(component.loading, true);
    const firstFragment = { value: 'first-fragment' };
    requests[0].resolve(firstFragment);
    assert.equal(await first, firstFragment);
    assert.equal(await duplicate, firstFragment);
    assert.equal(results.replaceCount, 1, 'Dedupe must replace the results exactly once.');
    assert.equal(results.children[0], firstFragment);
    assert.equal(component.loading, false);
    assert.equal(component.error, '');

    const next = component.applyFilters();
    assert.notEqual(next, first);
    assert.equal(requests.length, 2);
    const secondFragment = { value: 'second-fragment' };
    requests[1].resolve(secondFragment);
    assert.equal(await next, secondFragment);
    assert.equal(results.replaceCount, 2);
    assert.equal(results.children[0], secondFragment);

    const late = component.applyFilters();
    assert.equal(requests.length, 3);
    component.destroy();
    assert.equal(fakeWindow.listenerCount('popstate'), 0);
    assert.equal(requests[2].options.signal.aborted, true);
    requests[2].resolve({ value: 'late-fragment' });
    assert.equal(await late, undefined);
    assert.equal(results.replaceCount, 2);
    assert.equal(results.children[0], secondFragment);
}

export async function runTeamDirectoryChecks(browser) {
    await runTeamDirectoryNodeChecks();
    const server = createServer(async (req, res) => {
        const pathname = new URL(req.url, 'http://localhost').pathname;
        const file = resolve(distRoot, '.' + (pathname === '/' ? '/index.html' : pathname));
        if (!file.startsWith(resolve(distRoot) + sep)) {
            res.writeHead(404).end();
            return;
        }
        try {
            const type = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css' }[extname(file)];
            if (!type) {
                res.writeHead(404).end();
                return;
            }
            res.writeHead(200, { 'content-type': type }).end(await readFile(file));
        } catch {
            res.writeHead(404).end();
        }
    });
    await new Promise(resolvePromise => server.listen(0, '127.0.0.1', resolvePromise));
    const base = `http://127.0.0.1:${server.address().port}`;
    try {
        // Debounce, loading state, fragment sanitization, same-origin cookies, and targeted replacement.
        {
            const session = await createDirectoryPage(browser, base, '/teams?q=alpha&game=3&page=2');
            const { page, requests, errors } = session;
            const input = page.locator('input[name="q"]');
            const loading = page.locator('[data-directory-loading]');
            const results = page.locator('[data-directory-results]');
            let releaseBeta;
            let betaStarted;
            const betaGate = new Promise(resolvePromise => { releaseBeta = resolvePromise; });
            const betaStart = new Promise(resolvePromise => { betaStarted = resolvePromise; });
            session.setHandler(async ({ url }) => {
                if (url.searchParams.get('q') === 'beta') {
                    betaStarted();
                    await betaGate;
                }
                return defaultResponse(url);
            });
            assert.equal(requests.length, 0);
            await input.fill('b');
            await wait(80);
            await input.fill('be');
            await wait(80);
            await input.fill('beta');
            await wait(80);
            assert.equal(requests.length, 0, 'Search must wait for the debounce window.');
            await waitFor(betaStart, 'debounced search request');
            assert.equal(requests.length, 1);
            assert.equal(requests[0].url.searchParams.get('q'), 'beta');
            assert.equal(requests[0].url.searchParams.get('game'), '3');
            assert.equal(requests[0].url.searchParams.get('page'), null);
            assert.equal(requests[0].headers['x-async-fragment'], '1');
            assert.match(requests[0].headers.accept, /text\/html/);
            assert.equal(requests[0].headers['x-requested-with'], 'XMLHttpRequest');
            assert.match(requests[0].headers.cookie, /session_cookie=present/);
            assert.match(page.url(), /[?&]q=beta(?:&|$)/);
            assert.match(page.url(), /[?&]game=3(?:&|$)/);
            assert.doesNotMatch(page.url(), /[?&]page=/);
            await loading.waitFor({ state: 'visible' });
            assert.equal(await page.locator('[data-submit-directory]').isDisabled(), true);
            assert.equal(await results.getAttribute('aria-busy'), 'true');
            releaseBeta();
            await page.locator('[data-fragment-result][data-results-query="beta"]').waitFor();
            await loading.waitFor({ state: 'hidden' });
            assert.equal(await results.getAttribute('aria-busy'), 'false');
            assert.equal(await page.locator('[data-initial-result]').count(), 0);
            assert.equal(await results.locator('script').count(), 0);
            assert.equal(await results.locator('img[onerror]').count(), 0);
            assert.equal(await page.evaluate(() => window.__injected), undefined);
            assert.equal(await page.locator('#outside-sentinel').textContent(), 'outside content');
            assert.equal(await page.evaluate(() => window.__documentToken), 'same-document');
            assert.match(await page.locator('[data-directory-announcement]').textContent(), /به‌روزرسانی/);
            assert.deepEqual(errors, []);
            assert.deepEqual(session.routeErrors, []);
            await session.context.close();
        }

        // Pagination, history push/back/forward, and focus management.
        {
            const session = await createDirectoryPage(browser, base, '/teams?q=alpha&game=3&page=1');
            const { page, requests, errors } = session;
            const next = page.locator('[data-directory-results] .ui-pagination a[rel="next"]');
            await next.click();
            await page.locator('[data-fragment-result][data-results-page="2"]').waitFor();
            assert.equal(new URL(page.url()).searchParams.get('page'), '2');
            assert.equal(requests.length, 1);
            assert.equal(requests[0].url.searchParams.get('page'), '2');
            assert.equal(await page.locator('[data-directory-results]').evaluate(element => document.activeElement === element), true);
            await page.locator('select[name="game"]').selectOption('7');
            await page.locator('[data-fragment-result][data-results-game="7"][data-results-page="1"]').waitFor();
            assert.equal(new URL(page.url()).searchParams.get('game'), '7');
            assert.equal(new URL(page.url()).searchParams.get('page'), null);
            assert.equal(requests.length, 2);
            await page.goBack();
            await page.locator('[data-fragment-result][data-results-game="3"][data-results-page="2"]').waitFor();
            assert.equal(new URL(page.url()).searchParams.get('game'), '3');
            assert.equal(new URL(page.url()).searchParams.get('page'), '2');
            assert.equal(await page.locator('select[name="game"]').inputValue(), '3');
            assert.equal(await page.evaluate(() => window.__directoryComponent.page), '2');
            assert.equal(requests.length, 3);
            await page.goForward();
            await page.locator('[data-fragment-result][data-results-game="7"][data-results-page="1"]').waitFor();
            assert.equal(new URL(page.url()).searchParams.get('game'), '7');
            assert.equal(await page.locator('select[name="game"]').inputValue(), '7');
            assert.equal(requests.length, 4);
            assert.deepEqual(errors, []);
            assert.deepEqual(session.routeErrors, []);
            await session.context.close();
        }

        // Submit cancels pending debounce, duplicate filters are deduped, clear works, and card links navigate normally.
        {
            const session = await createDirectoryPage(browser, base, '/teams?q=alpha&game=3&page=1');
            const { page, requests, errors } = session;
            let releaseGamma;
            let gammaStarted;
            const gammaGate = new Promise(resolvePromise => { releaseGamma = resolvePromise; });
            const gammaStart = new Promise(resolvePromise => { gammaStarted = resolvePromise; });
            session.setHandler(async ({ url }) => {
                if (url.searchParams.get('q') === 'gamma') {
                    gammaStarted();
                    await gammaGate;
                }
                return defaultResponse(url);
            });
            await page.locator('input[name="q"]').fill('gamma');
            await page.locator('[data-submit-directory]').click();
            await waitFor(gammaStart, 'submitted filter request');
            await page.evaluate(() => { window.__directoryComponent.applyFilters(); });
            await wait(300);
            assert.equal(requests.length, 1, 'A duplicate filter request while pending must be deduped.');
            releaseGamma();
            await page.locator('[data-fragment-result][data-results-query="gamma"]').waitFor();
            await page.locator('[data-clear-directory]').click();
            await page.locator('[data-fragment-result][data-results-query=""]').waitFor();
            assert.equal(new URL(page.url()).search, '');
            assert.equal(await page.locator('input[name="q"]').inputValue(), '');
            assert.equal(await page.locator('select[name="game"]').inputValue(), '');
            await page.locator('[data-clear-directory]').waitFor({ state: 'hidden' });
            assert.equal(await page.locator('input[name="q"]').evaluate(element => document.activeElement === element), true);
            assert.equal(requests.length, 2);
            await Promise.all([
                page.waitForURL('**/teams/fragment-1-one'),
                page.locator('[data-fragment-result] a[href^="/teams/fragment-"]').first().click(),
            ]);
            await page.locator('#team-detail-page').waitFor({ timeout: 5000 });
            assert.equal(new URL(page.url()).pathname, '/teams/fragment-1-one');
            assert.deepEqual(errors, []);
            assert.deepEqual(session.routeErrors, []);
            await session.context.close();
        }

        // A superseded request must not replace the newer response.
        {
            const session = await createDirectoryPage(browser, base, '/teams');
            const { page, requests, errors } = session;
            let slowStarted;
            const slowStart = new Promise(resolvePromise => { slowStarted = resolvePromise; });
            session.setHandler(async ({ url }) => {
                const q = url.searchParams.get('q') ?? '';
                if (q === 'slow') {
                    slowStarted();
                    await wait(450);
                }
                return defaultResponse(url);
            });
            await page.locator('input[name="q"]').fill('slow');
            await waitFor(slowStart, 'slow request start');
            await page.locator('input[name="q"]').fill('fast');
            await page.locator('[data-fragment-result][data-results-query="fast"]').waitFor();
            await wait(550);
            assert.equal(await page.locator('[data-fragment-result]').getAttribute('data-results-query'), 'fast');
            assert.equal(new URL(page.url()).searchParams.get('q'), 'fast');
            assert.equal(requests.length, 2);
            assert.equal(await page.locator('[data-directory-loading]').isVisible(), false);
            assert.equal(await page.locator('[data-directory-error]').isVisible(), false);
            assert.deepEqual(errors, []);
            await session.context.close();
        }

        // Reject full HTML masquerading as a fragment, map server errors, and retry in place.
        {
            const session = await createDirectoryPage(browser, base, '/teams');
            const { page, requests, errors } = session;
            session.setHandler(async ({ url }) => ({
                status: 200,
                headers: { 'content-type': 'text/html; charset=utf-8' },
                body: '<!doctype html><html><body>full page without fragment header</body></html>',
            }));
            await page.locator('input[name="q"]').fill('badfragment');
            await page.locator('[data-directory-error]').waitFor({ state: 'visible' });
            assert.equal(await page.locator('[data-directory-error-text]').textContent(), HTTP_MESSAGES.invalid);
            assert.equal(await page.locator('[data-initial-result]').count(), 1);
            assert.equal(await page.locator('[data-directory-loading]').isVisible(), false);
            session.setHandler(async ({ url }) => defaultResponse(url));
            await page.locator('[data-directory-retry]').click();
            await page.locator('[data-fragment-result][data-results-query="badfragment"]').waitFor();
            await page.locator('[data-directory-error]').waitFor({ state: 'hidden' });
            assert.equal(requests.length, 2);
            session.setHandler(async () => ({
                status: 500,
                headers: { 'content-type': 'text/html; charset=utf-8', 'x-async-fragment': '1' },
                body: '<pre>SQLSTATE secret stack trace</pre>',
            }));
            await page.locator('input[name="q"]').fill('boom');
            await page.locator('[data-directory-error]').waitFor({ state: 'visible' });
            const errorText = await page.locator('[data-directory-error-text]').textContent();
            assert.equal(errorText, HTTP_MESSAGES[500]);
            assert.doesNotMatch(errorText, /SQLSTATE|stack/i);
            assert.equal(await page.locator('[data-fragment-result]').getAttribute('data-results-query'), 'badfragment');
            assert.deepEqual(errors, []);
            assert.deepEqual(session.routeErrors, []);
            await session.context.close();
        }

        // Removing the Alpine component aborts work, clears timers, and removes popstate handling.
        {
            const session = await createDirectoryPage(browser, base, '/teams');
            const { page, requests, errors } = session;
            let destroyStarted;
            const destroyStart = new Promise(resolvePromise => { destroyStarted = resolvePromise; });
            session.setHandler(async ({ url }) => {
                if (url.searchParams.get('q') === 'destroy') {
                    destroyStarted();
                    await wait(400);
                }
                return defaultResponse(url);
            });
            await page.locator('input[name="q"]').fill('destroy');
            await waitFor(destroyStart, 'destroy request start');
            await page.evaluate(() => document.querySelector('.ui-public-team-directory').remove());
            await page.waitForFunction(() => window.__directoryComponent?._directoryDestroyed === true);
            await wait(500);
            assert.equal(await page.locator('[data-directory-results]').count(), 0);
            assert.equal(requests.length, 1);
            await page.evaluate(() => {
                history.replaceState(null, '', '/teams?q=changed');
                window.dispatchEvent(new PopStateEvent('popstate'));
            });
            await wait(100);
            assert.equal(requests.length, 1, 'Destroyed components must ignore later popstate events.');
            assert.deepEqual(errors, []);
            assert.deepEqual(session.routeErrors, []);
            await session.context.close();
        }

        // Forms keep working as normal GET navigation when JavaScript is unavailable.
        {
            const context = await browser.newContext({ javaScriptEnabled: false });
            const page = await context.newPage();
            await page.route('**/teams**', async route => {
                const url = new URL(route.request().url());
                if (url.searchParams.has('q')) {
                    await route.fulfill({
                        status: 200,
                        contentType: 'text/html; charset=utf-8',
                        body: `<!doctype html><html><body><h1 id="native-results">native q=${escapeHtml(url.searchParams.get('q'))} game=${escapeHtml(url.searchParams.get('game'))}</h1></body></html>`,
                    });
                    return;
                }
                await route.fulfill({
                    status: 200,
                    contentType: 'text/html; charset=utf-8',
                    body: `<!doctype html><html><body>${directoryFixture(url)}</body></html>`,
                });
            });
            await page.goto(base + '/teams');
            await page.locator('input[name="q"]').fill('native-query');
            await page.locator('select[name="game"]').selectOption('7');
            await page.locator('[data-submit-directory]').click();
            await page.locator('#native-results').waitFor();
            const url = new URL(page.url());
            assert.equal(url.pathname, '/teams');
            assert.equal(url.searchParams.get('q'), 'native-query');
            assert.equal(url.searchParams.get('game'), '7');
            assert.equal(await page.locator('#native-results').textContent(), 'native q=native-query game=7');
            await context.close();
        }
    } finally {
        await new Promise(resolvePromise => server.close(resolvePromise));
    }
}

const isDirectRun = process.argv[1] && fileURLToPath(import.meta.url) === resolve(process.argv[1]);
if (isDirectRun) {
    const { chromium } = await import('@playwright/test');
    const browser = await chromium.launch();
    try {
        await runTeamDirectoryChecks(browser);
        console.log('Public team directory async browser checks passed');
    } finally {
        await browser.close();
    }
}
