import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import {
    HTTP_MESSAGES,
    HttpError,
    createAbortError,
    createHttpClient,
    createRequestTracker,
    isAbortError,
    normalizeValidationErrors,
} from '../../experiments/modern-ui/src/http.js';
import { createAsyncInteraction } from '../../experiments/modern-ui/src/async-interactions.js';

const wait = ms => new Promise(resolvePromise => setTimeout(resolvePromise, ms));

async function waitFor(predicate, message = 'Timed out waiting for condition.', timeout = 1500) {
    const started = Date.now();
    while (!predicate()) {
        if (Date.now() - started > timeout) {
            throw new Error(message);
        }
        await wait(5);
    }
}

async function rejection(promise) {
    try {
        await promise;
    } catch (error) {
        return error;
    }
    throw new Error('Expected the promise to reject.');
}

function deferred() {
    let resolvePromise;
    let rejectPromise;
    const promise = new Promise((resolve, reject) => {
        resolvePromise = resolve;
        rejectPromise = reject;
    });

    return { promise, resolve: resolvePromise, reject: rejectPromise };
}

function jsonResponse(data, { status = 200, headers = {} } = {}) {
    return new Response(status === 204 ? null : JSON.stringify(data), {
        status,
        headers: { 'content-type': 'application/json; charset=utf-8', ...headers },
    });
}

function fakeWindow(initialUrl) {
    let current = new URL(initialUrl);
    const timeline = [current.href];
    let index = 0;
    const listeners = new Map();
    const historyCalls = [];
    const history = {
        state: null,
        get length() {
            return timeline.length;
        },
        pushState(state, _title, url) {
            historyCalls.push({ type: 'push', url: String(url) });
            current = new URL(String(url), current);
            timeline.splice(index + 1);
            timeline.push(current.href);
            index = timeline.length - 1;
            this.state = state;
        },
        replaceState(state, _title, url) {
            historyCalls.push({ type: 'replace', url: String(url) });
            current = new URL(String(url), current);
            timeline[index] = current.href;
            this.state = state;
        },
        back() {
            if (index === 0) {
                return;
            }
            index -= 1;
            current = new URL(timeline[index]);
            this.state = null;
            for (const listener of [...(listeners.get('popstate') ?? [])]) {
                listener({ type: 'popstate', state: null });
            }
        },
    };

    return {
        get location() {
            return {
                href: current.href,
                origin: current.origin,
                search: current.search,
                pathname: current.pathname,
            };
        },
        get history() {
            return history;
        },
        historyCalls,
        get timeline() {
            return timeline;
        },
        addEventListener(type, listener) {
            if (!listeners.has(type)) {
                listeners.set(type, new Set());
            }
            listeners.get(type).add(listener);
        },
        removeEventListener(type, listener) {
            listeners.get(type)?.delete(listener);
        },
        listenerCount(type) {
            return listeners.get(type)?.size ?? 0;
        },
        dispatchPopstate() {
            for (const listener of [...(listeners.get('popstate') ?? [])]) {
                listener({ type: 'popstate', state: null });
            }
        },
    };
}

export async function runHttpFoundationChecks() {
    const metaDocument = {
        querySelector: selector => selector === 'meta[name="csrf-token"]'
            ? { getAttribute: () => 'csrf-123' }
            : null,
    };
    const makeClient = (fetchImpl, options = {}) => createHttpClient({
        fetch: fetchImpl,
        origin: 'https://app.test',
        document: metaDocument,
        ...options,
    });
    const respondWith = (factory, options = {}) => makeClient(async () => factory(), options);

    // GET/POST/PATCH/DELETE, query building, JSON bodies, CSRF, cookies, and same-origin mode.
    const calls = [];
    const client = makeClient(async (url, init) => {
        calls.push({ url, init });
        return jsonResponse({ ok: true, method: init.method });
    });
    const getResult = await client.get('/teams', { query: { q: 'تیم آبی', page: 2, skip: null } });
    assert.deepEqual(getResult, { ok: true, method: 'GET' });
    let call = calls.at(-1);
    let parsedUrl = new URL(call.url);
    assert.equal(parsedUrl.origin, 'https://app.test');
    assert.equal(parsedUrl.pathname, '/teams');
    assert.equal(parsedUrl.searchParams.get('q'), 'تیم آبی');
    assert.equal(parsedUrl.searchParams.get('page'), '2');
    assert.equal(parsedUrl.searchParams.has('skip'), false);
    assert.equal(call.init.credentials, 'same-origin');
    assert.equal(call.init.cache, 'no-store');
    assert.equal(call.init.redirect, 'manual');
    assert.equal(call.init.headers.get('X-Requested-With'), 'XMLHttpRequest');
    assert.equal(call.init.headers.get('Accept'), 'application/json');
    assert.equal(call.init.headers.get('X-CSRF-TOKEN'), null);
    assert.equal(call.init.body, undefined);

    const beforeUnsafeCalls = calls.length;
    assert.deepEqual(await client.post('/teams', { name: 'تیم' }, { query: { from: 'list' } }), { ok: true, method: 'POST' });
    call = calls.at(-1);
    assert.equal(calls.length, beforeUnsafeCalls + 1);
    assert.equal(call.init.headers.get('X-CSRF-TOKEN'), 'csrf-123');
    assert.equal(call.init.headers.get('Content-Type'), 'application/json');
    assert.deepEqual(JSON.parse(call.init.body), { name: 'تیم' });
    assert.equal(new URL(call.url).searchParams.get('from'), 'list');

    await client.patch('/teams/7', { name: 'جدید' });
    call = calls.at(-1);
    assert.equal(call.init.method, 'PATCH');
    assert.equal(call.init.headers.get('X-CSRF-TOKEN'), 'csrf-123');
    assert.deepEqual(JSON.parse(call.init.body), { name: 'جدید' });

    await client.delete('/teams/7');
    call = calls.at(-1);
    assert.equal(call.init.method, 'DELETE');
    assert.equal(call.init.headers.get('X-CSRF-TOKEN'), 'csrf-123');
    assert.equal(call.init.headers.get('Content-Type'), null);
    assert.equal(call.init.body, undefined);

    const multipart = new FormData();
    multipart.append('name', 'تیم فرم');
    await client.post('/teams/form', multipart);
    call = calls.at(-1);
    assert.equal(call.init.body, multipart);
    assert.equal(call.init.headers.get('Content-Type'), null);
    assert.equal(call.init.headers.get('X-CSRF-TOKEN'), 'csrf-123');

    const searchBody = new URLSearchParams([['tag', 'a'], ['tag', 'b']]);
    await client.post('/teams/urlencoded', searchBody);
    call = calls.at(-1);
    assert.equal(call.init.body, searchBody);
    assert.equal(call.init.headers.get('Content-Type'), null);

    const duplicatedQuery = [];
    await makeClient(async (url, init) => {
        duplicatedQuery.push(url);
        return jsonResponse({});
    }).get('/duplicates', { query: new URLSearchParams([['tag', 'a'], ['tag', 'b']]) });
    assert.deepEqual(new URL(duplicatedQuery[0]).searchParams.getAll('tag'), ['a', 'b']);

    const callsBeforeInvalid = calls.length;
    assert.equal((await rejection(client.request('/x', { method: 'PUT' }))).code, 'invalid_request');
    assert.equal((await rejection(client.get('/x', { body: { a: 1 } }))).code, 'invalid_request');
    assert.equal(calls.length, callsBeforeInvalid);
    assert.equal((await rejection(client.get('https://evil.test/steal'))).code, 'invalid_url');
    assert.equal((await rejection(client.get('//evil.test/steal'))).code, 'invalid_url');
    assert.equal((await rejection(client.get('blob:https://app.test/fake'))).code, 'invalid_url');
    assert.equal((await rejection(client.get('https://user:pass@app.test/teams'))).code, 'invalid_url');
    assert.equal(calls.length, callsBeforeInvalid);

    let missingCsrfFetchCalls = 0;
    const missingCsrfClient = makeClient(async () => {
        missingCsrfFetchCalls += 1;
        return jsonResponse({});
    }, { document: { querySelector: () => null } });
    const csrfError = await rejection(missingCsrfClient.post('/teams', { name: 'x' }));
    assert.ok(csrfError instanceof HttpError);
    assert.equal(csrfError.status, 419);
    assert.equal(csrfError.code, 'csrf_missing');
    assert.equal(csrfError.message, HTTP_MESSAGES[419]);
    assert.equal(missingCsrfFetchCalls, 0);

    // Successful response handling and strict content-type validation.
    assert.deepEqual(await makeClient(async () => jsonResponse({ id: 3 })).get('/json'), { id: 3 });
    assert.equal(await makeClient(async () => jsonResponse(null, { status: 204 })).get('/empty'), null);
    assert.equal(await makeClient(async () => new Response('plain سلام', {
        status: 200,
        headers: { 'content-type': 'text/plain; charset=utf-8' },
    })).get('/text', { responseType: 'text' }), 'plain سلام');

    const htmlAsJson = await rejection(respondWith(() => new Response('<html>ورود</html>', {
        status: 200,
        headers: { 'content-type': 'text/html; charset=utf-8' },
    })).get('/json'));
    assert.equal(htmlAsJson.code, 'invalid_response');
    assert.equal(htmlAsJson.message, HTTP_MESSAGES.invalid);

    const brokenJson = await rejection(respondWith(() => new Response('{broken', {
        status: 200,
        headers: { 'content-type': 'application/json' },
    })).get('/json'));
    assert.equal(brokenJson.code, 'invalid_response');

    const fragmentCalls = [];
    const htmlWithoutHeader = await rejection(makeClient(async (url, init) => {
        fragmentCalls.push({ url, init });
        return new Response('<p>قطعه</p>', {
            status: 200,
            headers: { 'content-type': 'text/html; charset=utf-8' },
        });
    }).get('/fragment', { responseType: 'html' }));
    assert.equal(htmlWithoutHeader.code, 'invalid_response');
    assert.equal(fragmentCalls[0].init.headers.get('Accept'), 'text/html');
    assert.equal(fragmentCalls[0].init.headers.get('X-Async-Fragment'), '1');

    const jsonWithFragmentHeader = await rejection(respondWith(() => new Response('{"html":"x"}', {
        status: 200,
        headers: { 'content-type': 'application/json', 'x-async-fragment': '1' },
    })).get('/fragment', { responseType: 'html' }));
    assert.equal(jsonWithFragmentHeader.code, 'invalid_response');

    // Server-side 422 errors are normalized; fixed status errors do not leak server details.
    const validationError = await rejection(respondWith(() => jsonResponse({
        message: 'پیام کلی سرور',
        errors: {
            name: ['نام الزامی است.'],
            email: ['ایمیل نامعتبر است.', 'ایمیل تکراری است.', ''],
            ignored: [],
        },
    }, { status: 422 })).post('/teams', {}));
    assert.ok(validationError instanceof HttpError);
    assert.equal(validationError.isValidationError, true);
    assert.equal(validationError.message, 'نام الزامی است.');
    assert.deepEqual(validationError.errors, {
        name: ['نام الزامی است.'],
        email: ['ایمیل نامعتبر است.', 'ایمیل تکراری است.'],
    });
    assert.equal(validationError.data.message, 'پیام کلی سرور');
    assert.deepEqual(normalizeValidationErrors({ items: ['الف', 12] }), { items: ['الف'] });
    assert.deepEqual(normalizeValidationErrors(null), {});

    for (const status of [401, 403, 404, 419, 429, 500]) {
        const statusError = await rejection(respondWith(() => jsonResponse({
            message: 'SECRET_SERVER_DETAIL',
            errors: { private_field: ['SECRET_VALIDATION_DETAIL'] },
        }, { status })).get('/secure'));
        assert.ok(statusError instanceof HttpError);
        assert.equal(statusError.status, status);
        assert.equal(statusError.message, HTTP_MESSAGES[status]);
        assert.equal(statusError.message.includes('SECRET'), false);
        assert.deepEqual(statusError.errors, {});
    }

    const badRequest = await rejection(respondWith(() => jsonResponse({ message: 'ورودی نامعتبر است.' }, { status: 400 })).get('/bad'));
    assert.equal(badRequest.status, 400);
    assert.equal(badRequest.message, 'ورودی نامعتبر است.');

    const fallbackValidation = await rejection(respondWith(() => new Response('<html>invalid</html>', {
        status: 422,
        headers: { 'content-type': 'text/html' },
    })).post('/teams', {}));
    assert.equal(fallbackValidation.code, 'validation_error');
    assert.equal(fallbackValidation.message, HTTP_MESSAGES.validation);

    const networkError = await rejection(makeClient(async () => {
        throw new TypeError('SECRET_NETWORK_TARGET');
    }).get('/network'));
    assert.equal(networkError.code, 'network_error');
    assert.equal(networkError.message, HTTP_MESSAGES.network);
    assert.equal(networkError.message.includes('SECRET'), false);

    const redirectError = await rejection(respondWith(() => new Response('', {
        status: 302,
        headers: { location: '/login' },
    })).get('/redirect'));
    assert.equal(redirectError.code, 'redirect');
    assert.equal(redirectError.isAuthError, true);
    assert.equal(redirectError.message, HTTP_MESSAGES.redirect);

    // Timeout and external abort cancellation.
    const timeoutClient = makeClient((_url, init) => new Promise((_resolve, reject) => {
        init.signal.addEventListener('abort', () => reject(createAbortError()), { once: true });
    }), { timeout: 20 });
    const started = Date.now();
    const timeoutError = await rejection(timeoutClient.get('/slow'));
    assert.equal(timeoutError.code, 'timeout');
    assert.equal(timeoutError.message, HTTP_MESSAGES.timeout);
    assert.ok(Date.now() - started < 1000);

    const slowBodyClient = makeClient(async (url, init) => ({
        ok: true,
        status: 200,
        type: 'basic',
        redirected: false,
        url,
        headers: new Headers({ 'content-type': 'application/json' }),
        text: () => new Promise((_resolve, reject) => {
            init.signal.addEventListener('abort', () => reject(createAbortError()), { once: true });
        }),
    }), { timeout: 20 });
    const slowBodyError = await rejection(slowBodyClient.get('/slow-body'));
    assert.equal(slowBodyError.code, 'timeout');
    assert.equal(slowBodyError.message, HTTP_MESSAGES.timeout);

    let observedSignal;
    const abortClient = makeClient((_url, init) => new Promise((_resolve, reject) => {
        observedSignal = init.signal;
        init.signal.addEventListener('abort', () => reject(createAbortError()), { once: true });
    }), { timeout: 0 });
    const controller = new AbortController();
    const abortedRequest = abortClient.get('/slow', { signal: controller.signal });
    await wait(5);
    controller.abort();
    const abortError = await rejection(abortedRequest);
    assert.equal(isAbortError(abortError), true);
    assert.equal(observedSignal.aborted, true);

    let preAbortedFetches = 0;
    const preAbortedClient = makeClient(async () => {
        preAbortedFetches += 1;
        return jsonResponse({});
    });
    const preAborted = new AbortController();
    preAborted.abort();
    assert.equal(isAbortError(await rejection(preAbortedClient.get('/x', { signal: preAborted.signal }))), true);
    assert.equal(preAbortedFetches, 0);

    await runRequestTrackerChecks();
}

async function runRequestTrackerChecks() {
    const tracker = createRequestTracker();

    // A newer request for the same key aborts the previous one and wins even if it resolves late.
    let resolveFirst;
    let firstAborted = false;
    const first = tracker.run('search', signal => new Promise(resolvePromise => {
        signal.addEventListener('abort', () => {
            firstAborted = true;
        });
        resolveFirst = resolvePromise;
    }));
    const firstOutcome = first.then(value => ({ value }), error => ({ error }));
    assert.equal(tracker.isActive('search'), true);
    let resolveSecond;
    const second = tracker.run('search', () => new Promise(resolvePromise => {
        resolveSecond = resolvePromise;
    }));
    assert.equal(firstAborted, true);
    resolveFirst('stale');
    assert.equal(isAbortError((await firstOutcome).error), true);
    resolveSecond('fresh');
    assert.equal(await second, 'fresh');
    assert.equal(tracker.isActive('search'), false);

    // A stale rejection must become an abort instead of surfacing as an error.
    let rejectOld;
    const old = tracker.run('search', signal => new Promise((_resolve, reject) => {
        rejectOld = reject;
    }));
    const oldOutcome = old.then(value => ({ value }), error => ({ error }));
    let resolveFresh;
    const fresh = tracker.run('search', () => new Promise(resolvePromise => {
        resolveFresh = resolvePromise;
    }));
    rejectOld(new HttpError('SECRET', { status: 500 }));
    assert.equal(isAbortError((await oldOutcome).error), true);
    resolveFresh('ok');
    assert.equal(await fresh, 'ok');

    // Duplicate suppression shares one in-flight promise per key and resets after settling.
    let duplicateRuns = 0;
    let releaseDuplication;
    const duplicateOne = tracker.run('join', () => {
        duplicateRuns += 1;
        return new Promise(resolvePromise => {
            releaseDuplication = resolvePromise;
        });
    }, { mode: 'dedupe' });
    const duplicateTwo = tracker.run('join', () => {
        duplicateRuns += 1;
        return 'not-called';
    }, { mode: 'dedupe' });
    assert.equal(duplicateRuns, 1);
    releaseDuplication('saved');
    assert.deepEqual(await Promise.all([duplicateOne, duplicateTwo]), ['saved', 'saved']);
    const nextRun = tracker.run('join', async () => {
        duplicateRuns += 1;
        return 'again';
    }, { mode: 'dedupe' });
    assert.equal(await nextRun, 'again');
    assert.equal(duplicateRuns, 2);

    // Different keys run independently; explicit abort and abortAll cancel only their entries.
    let slowSignal;
    const slow = tracker.run('a', signal => new Promise((_resolve, reject) => {
        slowSignal = signal;
        signal.addEventListener('abort', () => reject(createAbortError()));
    }));
    const slowOutcome = slow.then(value => ({ value }), error => ({ error }));
    const fast = tracker.run('b', async () => 'b');
    assert.equal(await fast, 'b');
    assert.equal(slowSignal.aborted, false);
    assert.equal(tracker.abort('a'), true);
    assert.equal(isAbortError((await slowOutcome).error), true);
    assert.equal(tracker.abort('a'), false);

    const signals = [];
    const pending = ['c', 'd'].map(key => {
        const request = tracker.run(key, signal => new Promise((_resolve, reject) => {
            signals.push(signal);
            signal.addEventListener('abort', () => reject(createAbortError()));
        }));
        return request.then(value => ({ value }), error => ({ error }));
    });
    tracker.abortAll();
    for (const outcome of await Promise.all(pending)) {
        assert.equal(isAbortError(outcome.error), true);
    }
    assert.equal(signals.every(signal => signal.aborted), true);
    assert.equal(tracker.isActive('c'), false);
    assert.equal(tracker.isActive('d'), false);
}

export async function runInteractionNodeChecks() {
    const windowObject = fakeWindow('https://app.test/teams?q=initial');
    const calls = [];
    const client = {
        async get(url, options = {}) {
            calls.push({ url, options });
            return { title: `نتیجه:${options.query?.q ?? ''}` };
        },
    };
    const component = createAsyncInteraction({
        client,
        window: windowObject,
        history: windowObject.history,
        debounceMs: 35,
        queryParam: 'q',
        search: function search({ query, signal }) {
            return this.http().get('/api/search', { query: { q: query }, signal });
        },
    });
    component.init();
    component.init();
    assert.equal(component.query, 'initial');
    assert.equal(windowObject.listenerCount('popstate'), 1);

    component.scheduleSearch('a');
    component.scheduleSearch('ab');
    component.scheduleSearch('abc');
    assert.equal(component.query, 'abc');
    assert.equal(calls.length, 0);
    assert.equal(new URL(windowObject.location.href).searchParams.get('q'), 'initial');
    await wait(15);
    assert.equal(calls.length, 0);
    await waitFor(() => component.data?.title === 'نتیجه:abc', 'Debounced search did not resolve.');
    assert.equal(calls.length, 1);
    assert.equal(calls[0].options.query.q, 'abc');
    assert.equal(new URL(windowObject.location.href).searchParams.get('q'), 'abc');
    assert.equal(windowObject.historyCalls.at(-1).type, 'replace');
    assert.equal(component.loading, false);
    assert.equal(component.error, '');
    assert.equal(component.fieldError('name'), '');

    const immediateResult = await component.scheduleSearch('push me', { immediate: true, push: true });
    assert.equal(immediateResult.title, 'نتیجه:push me');
    assert.equal(windowObject.historyCalls.at(-1).type, 'push');
    assert.equal(new URL(windowObject.location.href).searchParams.get('q'), 'push me');
    assert.equal(windowObject.timeline.length, 2);

    const callsBeforeBack = calls.length;
    const historyCallsBeforeBack = windowObject.historyCalls.length;
    windowObject.history.back();
    await waitFor(() => component.data?.title === 'نتیجه:abc', 'Popstate did not restore URL search state.');
    assert.equal(component.query, 'abc');
    assert.equal(new URL(windowObject.location.href).searchParams.get('q'), 'abc');
    assert.equal(calls.length, callsBeforeBack + 1);
    assert.equal(calls.at(-1).options.query.q, 'abc');
    assert.equal(windowObject.historyCalls.length, historyCallsBeforeBack);

    // Destroy aborts in-flight work, cancels timers, and removes the popstate listener.
    const destroyWindow = fakeWindow('https://app.test/teams');
    let pendingSearch = null;
    let searchAborted = false;
    let searchCalls = 0;
    let destroyedHookCalls = 0;
    const destroyClient = {
        get(_url, { signal }) {
            searchCalls += 1;
            pendingSearch = deferred();
            signal.addEventListener('abort', () => {
                searchAborted = true;
                pendingSearch.reject(createAbortError());
            }, { once: true });
            return pendingSearch.promise;
        },
    };
    const destroyable = createAsyncInteraction({
        client: destroyClient,
        window: destroyWindow,
        history: destroyWindow.history,
        debounceMs: 25,
        search: function search({ query, signal }) {
            return this.http().get('/api/search', { query: { q: query }, signal });
        },
        onDestroy() {
            destroyedHookCalls += 1;
        },
    });
    destroyable.init();
    const inFlight = destroyable.scheduleSearch('slow', { immediate: true });
    await wait(5);
    assert.equal(destroyable.loading, true);
    assert.equal(searchCalls, 1);
    assert.equal(destroyWindow.listenerCount('popstate'), 1);
    destroyable.scheduleSearch('timer-should-not-fire', { delay: 25 });
    destroyable.destroy();
    destroyable.destroy();
    assert.equal(searchAborted, true);
    assert.equal(destroyedHookCalls, 1);
    assert.equal(destroyable.loading, false);
    assert.equal(destroyWindow.listenerCount('popstate'), 0);
    assert.equal(await inFlight, undefined);
    await wait(45);
    assert.equal(searchCalls, 1);
    assert.equal(destroyable.data, null);
    assert.equal(destroyable.error, '');
    destroyWindow.dispatchPopstate();
    assert.equal(searchCalls, 1);
    assert.equal(await rejectAfterDestroy(destroyable), undefined);

    // Stale/late component responses, duplicate submission, validation and cancellation.
    const staleWindow = fakeWindow('https://app.test/');
    const stale = createAsyncInteraction({
        window: staleWindow,
        history: staleWindow.history,
        client,
    });
    stale.init();
    const firstDeferred = deferred();
    const secondDeferred = deferred();
    const firstRequest = stale.runRequest('search', () => firstDeferred.promise);
    const secondRequest = stale.runRequest('search', () => secondDeferred.promise);
    assert.equal(stale.loading, true);
    secondDeferred.resolve({ title: 'fresh' });
    assert.deepEqual(await secondRequest, { title: 'fresh' });
    assert.equal(stale.loading, false);
    assert.deepEqual(stale.data, { title: 'fresh' });
    firstDeferred.resolve({ title: 'stale' });
    assert.equal(await firstRequest, undefined);
    assert.deepEqual(stale.data, { title: 'fresh' });
    assert.equal(stale.loading, false);
    assert.equal(stale.error, '');

    const joinDeferred = deferred();
    let duplicateTaskCalls = 0;
    const joinOne = stale.runRequest('join', () => {
        duplicateTaskCalls += 1;
        return joinDeferred.promise;
    }, { mode: 'dedupe' });
    const joinTwo = stale.runRequest('join', () => {
        duplicateTaskCalls += 1;
        return 'wrong';
    }, { mode: 'dedupe' });
    assert.equal(duplicateTaskCalls, 1);
    assert.equal(stale.loading, true);
    joinDeferred.resolve({ ok: true });
    assert.deepEqual(await joinOne, { ok: true });
    assert.deepEqual(await joinTwo, { ok: true });
    assert.equal(stale.loading, false);
    assert.deepEqual(stale.data, { ok: true });

    const validationMessage = 'نام الزامی است.';
    const validationResult = await stale.runRequest('validate', async () => {
        throw new HttpError(validationMessage, {
            status: 422,
            code: 'validation_error',
            errors: { name: [validationMessage] },
        });
    });
    assert.equal(validationResult, undefined);
    assert.equal(stale.error, validationMessage);
    assert.deepEqual(stale.errors, { name: [validationMessage] });
    assert.equal(stale.fieldError('name'), validationMessage);
    assert.equal(stale.loading, false);

    const unexpectedResult = await stale.runRequest('unexpected', async () => {
        throw new Error('SECRET_INTERNAL_DETAIL');
    });
    assert.equal(unexpectedResult, undefined);
    assert.equal(stale.error, HTTP_MESSAGES.unexpected);
    assert.equal(stale.error.includes('SECRET'), false);
    assert.deepEqual(stale.errors, {});
    assert.deepEqual(stale.data, { ok: true });

    let ignoredSignal;
    const ignoredPromise = stale.runRequest('ignored-abort', signal => {
        ignoredSignal = signal;
        return new Promise((_resolve, reject) => {
            signal.addEventListener('abort', () => reject(createAbortError()));
        });
    });
    await wait(2);
    assert.equal(ignoredSignal.aborted, false);
    stale.cancel('ignored-abort');
    assert.equal(ignoredSignal.aborted, true);
    assert.equal(await ignoredPromise, undefined);
    assert.equal(stale.loading, false);
    assert.deepEqual(stale.data, { ok: true });
    const unchangedData = stale.data;
    const sentinel = { fragment: true };
    assert.strictEqual(await stale.runRequest('fragment', async () => sentinel, { store: false }), sentinel);
    assert.strictEqual(stale.data, unchangedData);
    stale.clearError();
    assert.equal(stale.error, '');
    stale.setError('خطای آزمایشی');
    assert.equal(stale.error, 'خطای آزمایشی');
    stale.destroy();
}

async function rejectAfterDestroy(component) {
    return component.runRequest('after-destroy', async () => 'never');
}

const browserFixture = `
<div id="fixtures">
    <section id="search-fixture" x-data="foundationTest">
        <input id="search-input" type="search" x-model="query" x-on:input="scheduleSearch($event.target.value)">
        <button id="search-now" type="button" x-on:click="scheduleSearch(query, { immediate: true, push: true })">جستجو</button>
        <span id="loading" x-text="loading ? 'loading' : 'idle'"></span>
        <span id="error" x-text="error"></span>
        <ul id="field-errors">
            <template x-for="message in (errors.name ?? [])" :key="message">
                <li class="field-error" x-text="message"></li>
            </template>
        </ul>
        <span id="title" x-text="data && typeof data === 'object' && typeof data.title === 'string' ? data.title : ''"></span>
        <span id="ok" x-text="data && data.ok ? 'ok' : ''"></span>
        <form id="join-form" action="/api/join" method="post" x-on:submit.prevent="submitForm($el, { key: 'join', mode: 'dedupe' })">
            <input id="join-name" name="name" value="">
            <button id="join-submit" type="submit">عضویت</button>
        </form>
    </section>
</div>
`;

const rootPage = `<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="browser-token">
    <title>Async foundation fixture</title>
</head>
<body>
    <main id="legacy-page">
        <form id="legacy-form" action="/legacy-submit" method="post">
            <input id="legacy-name" name="name" value="native">
            <button id="legacy-submit" type="submit">ارسال معمولی</button>
        </form>
    </main>
    <div id="fixtures"></div>
</body>
</html>`;

const fragmentPayload = `
<div class="fragment-safe" data-fragment="ok">
    <p class="safe">متن سالم</p>
    <a class="safe-link" href="/teams/next">لینک سالم</a>
    <a class="bad-link" href="javascript:window.__xss=1">لینک بد</a>
    <img class="bad-image" src="x" onerror="window.__xss=1" alt="">
    <img class="bad-data" src="data:image/svg+xml,<svg onload=window.__xss=1>">
    <script>window.__xss=1</script>
    <iframe src="javascript:window.__xss=1"></iframe>
    <button class="bad-handler" onclick="window.__xss=1">کلیک</button>
    <form class="bad-form" action="javascript:window.__xss=1"><button>ارسال</button></form>
    <svg class="bad-svg" onload="window.__xss=1"><a xlink:href="javascript:window.__xss=1">svg</a></svg>
    <div class="bad-style" style="background:url(javascript:window.__xss=1)">x</div>
    <a class="tracking-link" href="/teams/next" ping="/tracking">link</a>
    <svg class="animated-svg"><a href="/teams/next"><set attributeName="href" to="javascript:void(0)"/><animate attributeName="href" to="/other"/><animateTransform attributeName="transform" type="translate" from="0" to="1"/></a></svg>
    <template><script>window.__xss=1</script><p class="inside-template">ok</p></template>
    <noscript><p>no</p></noscript>
    <meta http-equiv="refresh" content="0;url=javascript:window.__xss=1">
    <base href="https://evil.test/">
</div>`;

export async function runBrowserFoundationChecks(browser) {
    const alpineModule = fileURLToPath(new URL('../../experiments/modern-ui/node_modules/alpinejs/dist/module.esm.js', import.meta.url));
    const sourceRoot = fileURLToPath(new URL('../../experiments/modern-ui/src/', import.meta.url));
    const api = { search: [], join: [], legacy: [] };

    const handleRoute = async route => {
        const request = route.request();
        const url = new URL(request.url());
        const method = request.method();
        if (url.pathname === '/') {
            return route.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body: rootPage });
        }
        if (url.pathname === '/vendor/alpine.js') {
            return route.fulfill({
                status: 200,
                contentType: 'text/javascript; charset=utf-8',
                body: await readFile(alpineModule, 'utf8'),
            });
        }
        if (url.pathname.startsWith('/src/')) {
            const relativePath = decodeURIComponent(url.pathname.slice('/src/'.length));
            const file = resolve(sourceRoot, relativePath);
            if (relativePath.includes('..') || !file.startsWith(resolve(sourceRoot) + sep) || !file.endsWith('.js')) {
                return route.fulfill({ status: 404, body: '' });
            }
            return route.fulfill({
                status: 200,
                contentType: 'text/javascript; charset=utf-8',
                body: await readFile(file, 'utf8'),
            });
        }
        if (url.pathname === '/legacy-submit' && method === 'POST') {
            api.legacy.push({ headers: request.headers() });
            return route.fulfill({
                status: 200,
                contentType: 'text/html; charset=utf-8',
                body: '<!doctype html><html lang="fa" dir="rtl"><body><p id="native-result">native-submitted</p></body></html>',
            });
        }
        if (url.pathname === '/api/search' && method === 'GET') {
            const query = url.searchParams.get('q') ?? '';
            api.search.push(query);
            const delay = query === 'first' ? 150 : query === 'second' ? 20 : query === 'slow-destroy' ? 220 : 25;
            await wait(delay);
            try {
                await route.fulfill({
                    status: 200,
                    contentType: 'application/json; charset=utf-8',
                    body: JSON.stringify({ title: `نتیجه:${query}`, query }),
                });
            } catch {
                // The browser aborted the superseded request.
            }
            return;
        }
        if (url.pathname === '/api/join' && method === 'POST') {
            const postData = request.postData() ?? '';
            const match = postData.match(/name="name"\r\n\r\n([^\r\n]*)/);
            const name = match?.[1] ?? '';
            api.join.push({ headers: request.headers(), name });
            const invalid = name.trim() === '';
            await wait(invalid ? 20 : 110);
            try {
                if (invalid) {
                    await route.fulfill({
                        status: 422,
                        contentType: 'application/json; charset=utf-8',
                        body: JSON.stringify({
                            message: 'اطلاعات نامعتبر است.',
                            errors: { name: ['نام را وارد کنید.'] },
                        }),
                    });
                } else {
                    await route.fulfill({
                        status: 200,
                        contentType: 'application/json; charset=utf-8',
                        body: JSON.stringify({ ok: true, name }),
                    });
                }
            } catch {
                // Ignore a response aborted after page cleanup.
            }
            return;
        }
        if (url.pathname === '/api/fragment') {
            return route.fulfill({
                status: 200,
                contentType: 'text/html; charset=utf-8',
                headers: { 'X-Async-Fragment': '1' },
                body: fragmentPayload,
            });
        }
        if (url.pathname === '/api/no-fragment') {
            return route.fulfill({
                status: 200,
                contentType: 'text/html; charset=utf-8',
                body: '<p>missing header</p>',
            });
        }
        if (url.pathname === '/api/redirect') {
            return route.fulfill({ status: 302, headers: { Location: '/api/search?q=redirected' }, body: '' });
        }
        if (url.pathname === '/api/slow') {
            await wait(250);
            try {
                await route.fulfill({
                    status: 200,
                    contentType: 'application/json; charset=utf-8',
                    body: '{"late":true}',
                });
            } catch {
                // Aborted by timeout.
            }
            return;
        }
        if (url.pathname === '/api/network-error') {
            return route.abort('failed');
        }
        return route.fulfill({ status: 404, contentType: 'text/html; charset=utf-8', body: '<p>not found</p>' });
    };

    // No-JavaScript baseline: the nested native form still posts without any Alpine or Fetch layer.
    const noJsContext = await browser.newContext({ javaScriptEnabled: false });
    try {
        await noJsContext.route('http://async.test/**', handleRoute);
        const noJsPage = await noJsContext.newPage();
        await noJsPage.goto('http://async.test/');
        assert.equal(await noJsPage.locator('#legacy-form').getAttribute('action'), '/legacy-submit');
        await noJsPage.fill('#legacy-name', 'no-js');
        await noJsPage.click('#legacy-submit');
        await noJsPage.locator('#native-result').waitFor();
        assert.equal(await noJsPage.locator('#native-result').textContent(), 'native-submitted');
        assert.equal(api.legacy.length, 1);
    } finally {
        await noJsContext.close();
    }

    const context = await browser.newContext();
    try {
        await context.route('http://async.test/**', handleRoute);
        const page = await context.newPage();
        const pageErrors = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await page.goto('http://async.test/?q=initial');

        await page.evaluate(async fixtureHtml => {
            const Alpine = (await import(location.origin + '/vendor/alpine.js')).default;
            const { createAsyncInteraction } = await import(location.origin + '/src/async-interactions.js');
            Alpine.data('foundationTest', () => createAsyncInteraction({
                debounceMs: 60,
                queryParam: 'q',
                search: function search({ query, signal }) {
                    return this.http().get('/api/search', { query: { q: query }, signal });
                },
            }));
            Alpine.data('fragmentLoader', () => {
                const component = createAsyncInteraction();
                return Object.assign(component, {
                    async load(url) {
                        const fragment = await this.runRequest(
                            'fragment',
                            signal => this.http().get(url, { signal, responseType: 'html' }),
                            { store: false },
                        );
                        if (fragment) {
                            this.$refs.host.replaceChildren(fragment);
                        }
                    },
                });
            });
            window.__Alpine = Alpine;
            window.__createAsyncInteraction = createAsyncInteraction;
            document.getElementById('fixtures').innerHTML = fixtureHtml;
            Alpine.start();
        }, browserFixture);
        await page.waitForFunction(() => window.__Alpine.$data(document.getElementById('search-fixture'))?.query === 'initial');
        assert.equal(await page.locator('#search-input').inputValue(), 'initial');
        const initialHistoryLength = await page.evaluate(() => history.length);
        assert.equal(api.search.length, 0);

        // Debounced search: rapid inputs send one request and replace (not push) the URL.
        await page.evaluate(() => {
            const input = document.getElementById('search-input');
            for (const value of ['a', 'ab', 'abc']) {
                input.value = value;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        assert.equal(api.search.length, 0);
        assert.equal(new URL(page.url()).searchParams.get('q'), 'initial');
        await wait(20);
        assert.equal(api.search.length, 0);
        await page.waitForFunction(() => (
            document.getElementById('title')?.textContent === 'نتیجه:abc'
            && document.getElementById('loading')?.textContent === 'idle'
        ));
        assert.deepEqual(api.search, ['abc']);
        assert.equal(new URL(page.url()).searchParams.get('q'), 'abc');
        assert.equal(await page.evaluate(() => history.length), initialHistoryLength);

        // A superseded in-flight search cannot overwrite the latest result and pushes URL history.
        await page.evaluate(() => {
            const component = window.__Alpine.$data(document.getElementById('search-fixture'));
            component.scheduleSearch('first', { immediate: true, push: true });
        });
        await waitFor(() => api.search.includes('first'), 'The first browser search never started.');
        await page.waitForFunction(() => document.getElementById('loading')?.textContent === 'loading');
        await page.waitForFunction(() => new URL(location.href).searchParams.get('q') === 'first');
        assert.equal(await page.evaluate(() => history.length), initialHistoryLength + 1);
        await page.evaluate(() => {
            const component = window.__Alpine.$data(document.getElementById('search-fixture'));
            component.scheduleSearch('second', { immediate: true, push: true });
        });
        await page.waitForFunction(() => (
            document.getElementById('title')?.textContent === 'نتیجه:second'
            && document.getElementById('loading')?.textContent === 'idle'
        ));
        assert.equal(new URL(page.url()).searchParams.get('q'), 'second');
        assert.equal(await page.evaluate(() => history.length), initialHistoryLength + 2);
        assert.deepEqual(api.search, ['abc', 'first', 'second']);
        await wait(200);
        assert.equal(await page.locator('#title').textContent(), 'نتیجه:second');
        assert.equal(await page.locator('#error').textContent(), '');
        assert.equal(await page.locator('#loading').textContent(), 'idle');

        // Browser Back restores the URL-backed query and triggers the search without pushing history.
        const historyCallsBeforeBack = await page.evaluate(() => history.length);
        await page.evaluate(() => history.back());
        await page.waitForFunction(() => (
            new URL(location.href).searchParams.get('q') === 'first'
            && document.getElementById('title')?.textContent === 'نتیجه:first'
            && document.getElementById('loading')?.textContent === 'idle'
        ));
        assert.equal(await page.evaluate(() => history.length), historyCallsBeforeBack);
        assert.equal(await page.locator('#search-input').inputValue(), 'first');
        assert.equal(api.search.at(-1), 'first');

        // Form validation, server errors, CSRF header, and duplicate submit suppression.
        await page.click('#join-submit');
        await page.waitForFunction(() => document.getElementById('error')?.textContent === 'نام را وارد کنید.');
        assert.equal(await page.locator('#field-errors .field-error').count(), 1);
        assert.equal(await page.locator('#field-errors .field-error').textContent(), 'نام را وارد کنید.');
        assert.equal(api.join.length, 1);
        assert.equal(api.join[0].name, '');
        assert.equal(api.join[0].headers['x-csrf-token'], 'browser-token');

        await page.fill('#join-name', 'sara');
        await page.evaluate(() => {
            const form = document.getElementById('join-form');
            form.requestSubmit();
            form.requestSubmit();
        });
        await page.waitForFunction(() => (
            document.getElementById('ok')?.textContent === 'ok'
            && document.getElementById('loading')?.textContent === 'idle'
        ));
        assert.equal(api.join.length, 2);
        assert.equal(api.join[1].name, 'sara');
        assert.equal(api.join[1].headers['x-csrf-token'], 'browser-token');
        assert.equal(await page.locator('#error').textContent(), '');
        assert.equal(await page.locator('#field-errors .field-error').count(), 0);
        await wait(150);
        assert.equal(api.join.length, 2);

        // Fragment contract: header/content-type checks, safe sanitization, timeout/redirect/network mapping.
        const httpChecks = await page.evaluate(async () => {
            const { createHttpClient } = await import(location.origin + '/src/http.js');
            const client = createHttpClient();
            const fragment = await client.get('/api/fragment', { responseType: 'html' });
            const host = document.createElement('div');
            host.id = 'sanitized-host';
            host.append(fragment);
            document.body.append(host);
            let noFragmentCode = '';
            try {
                await client.get('/api/no-fragment', { responseType: 'html' });
            } catch (error) {
                noFragmentCode = error.code;
            }
            let redirectCode = '';
            try {
                await client.get('/api/redirect');
            } catch (error) {
                redirectCode = error.code;
            }
            const timeoutClient = createHttpClient({ timeout: 35 });
            let timeoutCode = '';
            let timeoutMessage = '';
            try {
                await timeoutClient.get('/api/slow');
            } catch (error) {
                timeoutCode = error.code;
                timeoutMessage = error.message;
            }
            let networkCode = '';
            try {
                await client.get('/api/network-error');
            } catch (error) {
                networkCode = error.code;
            }
            const svgLink = host.querySelector('.bad-svg a');
            return {
                fragmentSafe: host.querySelector('.fragment-safe') !== null,
                safeText: host.querySelector('.safe')?.textContent ?? '',
                safeLinkHref: host.querySelector('.safe-link')?.getAttribute('href') ?? null,
                templateSafeText: host.querySelector('template')?.content.querySelector('.inside-template')?.textContent ?? '',
                scriptCount: host.querySelectorAll('script').length,
                iframeCount: host.querySelectorAll('iframe').length,
                noscriptCount: host.querySelectorAll('noscript').length,
                metaCount: host.querySelectorAll('meta').length,
                baseCount: host.querySelectorAll('base').length,
                templateScripts: host.querySelector('template')?.content.querySelectorAll('script').length ?? -1,
                badLinkHref: host.querySelector('.bad-link')?.getAttribute('href') ?? null,
                badImageOnerror: host.querySelector('.bad-image')?.getAttribute('onerror') ?? null,
                badImageSrc: host.querySelector('.bad-image')?.getAttribute('src') ?? null,
                badDataSrc: host.querySelector('.bad-data')?.getAttribute('src') ?? null,
                badHandlerOnclick: host.querySelector('.bad-handler')?.getAttribute('onclick') ?? null,
                badFormAction: host.querySelector('.bad-form')?.getAttribute('action') ?? null,
                badSvgOnload: host.querySelector('.bad-svg')?.getAttribute('onload') ?? null,
                svgLinkHref: svgLink?.getAttribute('xlink:href') ?? svgLink?.getAttributeNS('http://www.w3.org/1999/xlink', 'href') ?? null,
                badStyle: host.querySelector('.bad-style')?.getAttribute('style') ?? null,
                trackingPing: host.querySelector('.tracking-link')?.getAttribute('ping') ?? null,
                animationChildren: host.querySelector('.animated-svg a')?.children.length ?? -1,
                animationLink: host.querySelector('.animated-svg a')?.getAttribute('href') ?? null,
                xss: window.__xss ?? null,
                noFragmentCode,
                redirectCode,
                timeoutCode,
                timeoutMessage,
                networkCode,
            };
        });
        assert.equal(httpChecks.fragmentSafe, true);
        assert.equal(httpChecks.safeText, 'متن سالم');
        assert.equal(httpChecks.safeLinkHref, '/teams/next');
        assert.equal(httpChecks.templateSafeText, 'ok');
        assert.equal(httpChecks.scriptCount, 0);
        assert.equal(httpChecks.iframeCount, 0);
        assert.equal(httpChecks.noscriptCount, 0);
        assert.equal(httpChecks.metaCount, 0);
        assert.equal(httpChecks.baseCount, 0);
        assert.equal(httpChecks.templateScripts, 0);
        assert.equal(httpChecks.badLinkHref, null);
        assert.equal(httpChecks.badImageOnerror, null);
        assert.equal(httpChecks.badImageSrc, 'x');
        assert.equal(httpChecks.badDataSrc, null);
        assert.equal(httpChecks.badHandlerOnclick, null);
        assert.equal(httpChecks.badFormAction, null);
        assert.equal(httpChecks.badSvgOnload, null);
        assert.equal(httpChecks.svgLinkHref, null);
        assert.equal(httpChecks.badStyle, null);
        assert.equal(httpChecks.trackingPing, null);
        assert.equal(httpChecks.animationChildren, 0);
        assert.equal(httpChecks.animationLink, '/teams/next');
        assert.equal(httpChecks.xss, null);
        assert.equal(httpChecks.noFragmentCode, 'invalid_response');
        assert.equal(httpChecks.redirectCode, 'redirect');
        assert.equal(httpChecks.timeoutCode, 'timeout');
        assert.ok(httpChecks.timeoutMessage.includes('زمان پاسخ'));
        assert.equal(httpChecks.networkCode, 'network_error');

        // Fragment replacement swaps only its target container; the rest of the page is untouched.
        await page.evaluate(() => {
            const host = document.createElement('div');
            host.id = 'fragment-loader';
            host.setAttribute('x-data', 'fragmentLoader');
            host.innerHTML = '<p id="outer-marker">outer</p><div id="fragment-target" x-ref="host"><span class="old-content">old</span></div>';
            document.body.append(host);
        });
        await page.waitForFunction(() => typeof window.__Alpine.$data(document.getElementById('fragment-loader'))?.load === 'function');
        const fragmentReplacement = await page.evaluate(async () => {
            const component = window.__Alpine.$data(document.getElementById('fragment-loader'));
            const urlBefore = location.href;
            await component.load('/api/fragment');
            const target = document.getElementById('fragment-target');
            return {
                text: target.querySelector('.safe')?.textContent ?? '',
                oldStillPresent: target.querySelector('.old-content') !== null,
                scriptCount: target.querySelectorAll('script').length,
                outerMarker: document.getElementById('outer-marker')?.textContent ?? '',
                legacyStillPresent: document.getElementById('legacy-form') !== null,
                sanitizedHostStillPresent: document.getElementById('sanitized-host') !== null,
                urlUnchanged: location.href === urlBefore,
                storedData: window.__Alpine.$data(document.getElementById('fragment-loader')).data,
                xss: window.__xss ?? null,
            };
        });
        assert.equal(fragmentReplacement.text, 'متن سالم');
        assert.equal(fragmentReplacement.oldStillPresent, false);
        assert.equal(fragmentReplacement.scriptCount, 0);
        assert.equal(fragmentReplacement.outerMarker, 'outer');
        assert.equal(fragmentReplacement.legacyStillPresent, true);
        assert.equal(fragmentReplacement.sanitizedHostStillPresent, true);
        assert.equal(fragmentReplacement.urlUnchanged, true);
        assert.equal(fragmentReplacement.storedData, null);
        assert.equal(fragmentReplacement.xss, null);

        // Removing an Alpine component destroys it: pending requests, timers, and history listeners stop.
        await page.evaluate(() => {
            const fixture = document.createElement('section');
            fixture.id = 'destroy-fixture';
            fixture.setAttribute('x-data', 'foundationTest');
            fixture.innerHTML = '<span id="destroy-title" x-text="data && data.title ? data.title : \'\'"></span><span id="destroy-loading" x-text="loading ? \'loading\' : \'idle\'"></span>';
            document.getElementById('fixtures').append(fixture);
        });
        await page.waitForFunction(() => {
            const element = document.getElementById('destroy-fixture');
            return element && window.__Alpine.$data(element)?.query === 'first';
        });
        await page.evaluate(() => {
            const element = document.getElementById('destroy-fixture');
            const component = window.__Alpine.$data(element);
            window.__destroyedComponent = component;
            window.__destroyedDataBefore = JSON.stringify(component.data);
            component.scheduleSearch('slow-destroy', { immediate: true });
            component.scheduleSearch('should-not-run', { delay: 70 });
        });
        await waitFor(() => api.search.includes('slow-destroy'), 'The destroy-test request never started.');
        await page.waitForFunction(() => document.getElementById('destroy-loading')?.textContent === 'loading');
        await page.evaluate(() => {
            document.getElementById('destroy-fixture').remove();
            document.getElementById('search-fixture').remove();
        });
        await page.waitForFunction(() => window.__destroyedComponent.loading === false);
        const searchCountAfterDestroy = api.search.length;
        await wait(300);
        assert.equal(api.search.length, searchCountAfterDestroy);
        assert.equal(api.search.includes('should-not-run'), false);
        assert.equal(await page.evaluate(() => JSON.stringify(window.__destroyedComponent.data)), await page.evaluate(() => window.__destroyedDataBefore));

        const historyLengthBeforeDetachedBack = await page.evaluate(() => history.length);
        await page.evaluate(() => history.back());
        await wait(100);
        assert.equal(api.search.length, searchCountAfterDestroy);
        assert.equal(await page.evaluate(() => history.length), historyLengthBeforeDetachedBack);

        // With the enhancement loaded but unbound, legacy native form submission is untouched.
        const legacyPage = await context.newPage();
        const legacyErrors = [];
        legacyPage.on('pageerror', error => legacyErrors.push(error.message));
        await legacyPage.goto('http://async.test/');
        await legacyPage.evaluate(async () => {
            await import(location.origin + '/src/async-interactions.js');
            const Alpine = (await import(location.origin + '/vendor/alpine.js')).default;
            window.__Alpine = Alpine;
            Alpine.start();
        });
        await legacyPage.fill('#legacy-name', 'with-js');
        await legacyPage.click('#legacy-submit');
        await legacyPage.locator('#native-result').waitFor();
        assert.equal(await legacyPage.locator('#native-result').textContent(), 'native-submitted');
        const legacyRequest = api.legacy.at(-1);
        assert.equal(legacyRequest.headers['x-requested-with'], undefined);
        assert.equal(legacyRequest.headers['x-csrf-token'], undefined);
        assert.equal(legacyRequest.headers['x-async-fragment'], undefined);
        assert.deepEqual(legacyErrors, []);
        await legacyPage.close();

        assert.deepEqual(pageErrors, []);
    } finally {
        await context.close();
    }
}

export async function runAsyncFoundationChecks(browser) {
    await runHttpFoundationChecks();
    await runInteractionNodeChecks();
    if (browser) {
        await runBrowserFoundationChecks(browser);
    }
}

const isDirectRun = process.argv[1] && fileURLToPath(import.meta.url) === resolve(process.argv[1]);
if (isDirectRun) {
    let browser;
    try {
        const { chromium } = await import('@playwright/test');
        browser = await chromium.launch();
        await runAsyncFoundationChecks(browser);
        console.log('Async Fetch/Alpine foundation checks passed');
    } finally {
        if (browser) {
            await browser.close();
        }
    }
}
