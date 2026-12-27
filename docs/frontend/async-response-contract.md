# Async Fetch and Alpine response contract (Issue #63, Phase 1)

This document defines the reusable browser foundation for future async team interactions. Phase 1 adds no team endpoint, database change, WebSocket change, or visual redesign.

## Scope

- Native Fetch and the existing Alpine.js bundle only; no new dependencies, no jQuery, no Livewire/Inertia.
- `experiments/modern-ui/src/http.js` owns HTTP, CSRF, response validation, Persian error mapping, fragment sanitization, and request cancellation/deduplication.
- `experiments/modern-ui/src/async-interactions.js` owns Alpine state, debounced search, URL-backed state, History API/popstate, form submission, teardown, and targeted fragment replacement.
- `experiments/modern-ui/src/app.js` registers the shared Alpine component as `asyncInteraction`. The factory is inert until a component opts in; legacy pages and native forms are not intercepted globally.

## Request rules

- Requests are same-origin only and use `credentials: 'same-origin'`, `cache: 'no-store'`, and `redirect: 'manual'`.
- Unsafe methods (`POST`, `PATCH`, `DELETE`) require the existing Blade `<meta name="csrf-token">` value and send it as `X-CSRF-TOKEN`. A missing token fails locally with a 419 session message before sending.
- JSON bodies use `application/json`; strings, `FormData`, `URLSearchParams`, `Blob`, and buffers are sent without forcing a JSON content type.
- Every request has a timeout (15 seconds by default), accepts a caller `AbortSignal`, and can be cancelled through the request tracker.
- Same-origin redirects are treated as an expired session/HTML login response, never followed into JSON handling.

## Response rules

| Kind | Server contract | Client behavior |
| --- | --- | --- |
| JSON success | `Content-Type: application/json` (or `+json`), any `2xx`; `204`/`205` allowed | Parsed value returned; empty `204` returns `null` |
| Validation error | `422` JSON with `{ "message": "...", "errors": { "field": ["..."] } }` | `HttpError` with `code: 'validation_error'`, normalized string-array `errors`, first message exposed |
| Other errors | Any non-2xx status or HTML error page | Fixed Persian message from `HTTP_MESSAGES` for 401/403/404/419/429/500; server error bodies are not exposed for those statuses |
| Network/timeout/redirect | Fetch rejection, timeout, or redirect | Persian `HttpError` with `code` `network_error`, `timeout`, or `redirect` |
| HTML fragment | Only when the request had `Accept: text/html` and `X-Async-Fragment: 1`; response must be `text/html` and carry the same `X-Async-Fragment: 1` header | Parsed into an inert template, sanitized, and returned as a `DocumentFragment` |

A full HTML page (for example a login redirect page) must never be returned as a fragment. Both the `X-Async-Fragment` request/response header and `text/html` content type are enforced, so an HTML shell cannot be mistaken for JSON or a partial update.

Validation remains authoritative on the server: authorization, ownership, rate limits, and field validation must still run in Laravel controllers/Form Requests. The browser only renders outcomes.

### HTML fragment safety

`sanitizeFragmentHtml` (called by the HTTP client) removes before insertion:

- `script`, `noscript`, iframe/frame/frameset, object/embed/applet, base, meta, link, and style elements, including inside `<template>` content;
- all `on*` event handler attributes, `srcdoc`, `srcset`/`imagesrcset`, and unsafe inline `style` values;
- URL attributes whose scheme is not relative, `http(s)`, `mailto`, or `tel` (blocking `javascript:`, `data:`, `vbscript:`, etc.).

Only fragments returned by trusted same-origin endpoints should be requested. Sanitization is defense in depth, not a substitute for escaping server output or excluding private data from the HTML.

## Client API

```js
import { createHttpClient, HttpError, HTTP_MESSAGES } from './http.js';

const client = createHttpClient(); // uses window.fetch, meta CSRF, and same-origin defaults
const result = await client.get('/teams', { query: { q: 'example' } }); // default: JSON
await client.post('/teams', { name: 'example' });
await client.patch('/teams/1', { name: 'updated' });
await client.delete('/teams/1');

const fragment = await client.get('/teams/1/fragment', { responseType: 'html' });
container.replaceChildren(fragment); // sanitized DocumentFragment
```

Options for `request`/`get`/`post`/`patch`/`delete`: `query`, `headers`, `signal`, `timeout`, `responseType` (`json`, `html`, `text`). `createHttpClient({ fetch, document, origin, csrfToken, timeout, fragmentRequestHeader, fragmentResponseHeader })` allows isolated tests/modules to inject dependencies. Errors are `HttpError` instances with `status`, `code`, `errors`, `data`, `response`, `isValidationError`, and `isAuthError`.

## Alpine interaction component

`createAsyncInteraction(options)` returns a standard Alpine data object with reactive state `loading`, `error`, `errors`, `data`, `query`, `lastUrl`.

- `init()` / `destroy()`: registers and removes `popstate`; teardown cancels timers, aborts in-flight requests, and ignores late responses.
- `runRequest(key, task, { mode, store })`: `mode: 'replace'` (default) aborts the previous request for the same key; `mode: 'dedupe'` reuses the in-flight request. Stale or cancelled responses resolve to `undefined` and never update state. `store: false` returns the result to the caller without placing it in reactive `data` (use for DOM fragments).
- `cancel(key)` / `cancelAll()`: abort one or all tracked requests.
- `scheduleSearch(term, { immediate, push, delay, key, syncUrl })`: debounces input, updates the `query` URL parameter (`replaceState` by default, `pushState` with `push: true`), and runs the configured search handler.
- `handlePopState()`: restores `query` from the URL and reruns the handler without creating another history entry; `onPopState` can mark `detail.handled = true` to take over custom URL state.
- `submitForm(form, { key, mode, responseType, url, method })`: reads native `FormData`, supports GET query encoding, and defaults to duplicate suppression (`mode: 'dedupe'`). It does not alter native form markup or behavior when not called.
- `getQueryParam`, `setQueryParam`, `setQueryParams`: URL-backed state helpers.
- `http()`, `clearError()`, `setError()`, `fieldError(name)`: shared HTTP/error helpers.

`options` supports `client`, `fetch`, `document`, `window`, `history`, `origin`, `csrfToken`, `timeout`, `debounceMs` (default 250), `queryParam` (default `q`), `searchKey` (default `search`), `search({ query, signal, key, context })`, `onInit`, `onSuccess`, `onError(result, context)`, `onPopState(detail)`, and `onDestroy`.

A future module registers its own handler-backed component while reusing the foundation:

```js
Alpine.data('teamSearch', () => createAsyncInteraction({
    debounceMs: 250,
    search: async function ({ query, signal }) {
        return this.http().get('/teams/1/search', { query: { q: query }, signal });
    },
}));
```

```blade
<section x-data="teamSearch">
    <input type="search" x-model="query" x-on:input="scheduleSearch($event.target.value)" aria-label="جستجو">
    <p x-show="loading" role="status">در حال بارگذاری…</p>
    <p x-show="error" x-text="error" role="alert"></p>
    <ul>
        <template x-for="message in (errors.name ?? [])" :key="message">
            <li x-text="message"></li>
        </template>
    </ul>
    <div x-text="data && data.name ? data.name : ''"></div>
</section>
```

Targeted HTML replacement uses `store: false` so the DOM fragment is not wrapped in Alpine reactivity:

```js
async loadResults(query) {
    const fragment = await this.runRequest(
        'results',
        signal => this.http().get('/teams/1/results', { query: { q: query }, signal, responseType: 'html' }),
        { mode: 'replace', store: false },
    );
    if (fragment) {
        this.$refs.results.replaceChildren(fragment);
    }
}
```

If a request is destroyed or superseded, `fragment` is `undefined`, so no late replacement occurs. Only the referenced container changes; the page is not rebuilt.

## Forms, no-JavaScript, and legacy isolation

- Keep a real `action`, `method`, CSRF field, and submit button on every form. Without JavaScript, forms submit natively and server validation/redirects still work.
- To enhance a form, opt in with `x-on:submit.prevent="submitForm($el, { key: '...', mode: 'dedupe' })"` and render `loading`/`error`/`errors` near it. Do not use `preventDefault` without an accessible error/loading state and a server fallback.
- Components should only attach to their own root. Never add global submit/document interceptors that capture legacy pages.
- This foundation is not a global form router. Future modules should opt in on their own root and still add explicit server endpoints, authorization/validation, tests, and Blade markup.

## Phase 2: public team directory

`GET /teams` (`teams.public.index`) remains a full semantic page for normal requests and no-JavaScript form submission. A successful request with `X-Async-Fragment: 1` renders only `resources/views/modern/teams/public/partials/results.blade.php`, returns `text/html`, and echoes `X-Async-Fragment: 1`. Both responses share the same visibility query, filter validation, sorting, pagination, field selection, and `Cache-Control: private, no-store`. Invalid filters keep the existing 404 behavior.

`experiments/modern-ui/src/team-directory.js` registers the opt-in `teamDirectory` Alpine component used only on the directory root:

- Initializes `query`, `game`, and normalized `page` from server data/URL state; team cards keep their ordinary same-origin links.
- Debounces `q` typing (250 ms by default); native form submission, game changes, and clearing apply immediately, reset to page 1 when filters change, cancel pending debounce timers, and reuse an identical pending request.
- Keeps filters/pagination in the URL through `history.pushState`/`replaceState`, handles `popstate` without pushing another entry, and intercepts only plain left-click pagination links inside the results container.
- Requests the same-origin directory route with `responseType: 'html'`, ignores aborted/stale responses, replaces only `[data-directory-results]` with the sanitized fragment, focuses the results region after pagination, and aborts requests/listeners/timers on Alpine `destroy()`.
- Preserves the GET form and clear-all link for no-JavaScript use. Loading/error alerts are hidden by `x-cloak` when JavaScript is unavailable, and the server remains authoritative for visibility and filter validation.

- `tests/Feature/PublicTeamDirectoryAsyncTest.php` covers full/fragment contract, headers/cache, shared visibility/filter/pagination/404 behavior, privacy, and escaping.
- `tests/e2e/team-directory-async-smoke.mjs` (invoked from `tests/e2e/modern-ui-smoke.mjs`) covers Node dedupe behavior plus browser debounce/loading, cookies, sanitization/targeted replacement, pagination/History/popstate/focus, submit cancel/dedupe/clear, stale responses, invalid fragments/500 error/retry, destroy cleanup, and no-JavaScript GET submission.

## Verification

- `tests/e2e/async-foundations-smoke.mjs` runs Node checks for all HTTP methods, CSRF, same-origin rules, JSON/fragment validation, 422/auth/status errors, timeout/abort, supersede/stale/dedupe, debounce, URL/History/popstate, destroy cleanup, store-free fragment result, and form submission behavior.
- It also runs browser checks (loaded from `tests/e2e/modern-ui-smoke.mjs`) for sanitization, real Alpine lifecycle/destroy cleanup, History/back, duplicate form submission, targeted fragment replacement, no-JS native forms, and legacy non-interference.
- `tests/e2e/team-directory-async-smoke.mjs` adds the Phase 2 directory browser checks listed above.
- Local syntax/static checks and exported Node checks can run without installing dependencies; browser/build checks run in the existing `modern-ui-spike` GitHub Actions workflow (Docker/MySQL-dependent suites remain in CI).

## Phase 3: public team profile and membership

- The existing public team profile GET URL renders the full SSR page by default. An explicit `X-Async-Fragment: 1` with `section=posts|members` returns the matching Blade card only, with `text/html`, `X-Async-Fragment: 1`, and `Cache-Control: private, no-store`. Invalid section and inaccessible team remain 404.
- Both fragment sections reuse the public projection, the same visibility predicate, pagination limits, escaped post text, and public member identity fields. No private membership requests, contact numbers, or transfer records are returned.
- `teamProfile` intercepts only pagination links within its own posts/members containers, preserving independent `posts_page` and `members_page` query parameters and other URL state. Browser back/forward refreshes both public panels without a full reload. Native `href` values remain functional with JavaScript disabled.
- The existing public membership POST form continues to submit natively without JavaScript. For an authenticated opt-in request (`Accept: application/json` and `from_public=1`), the same service and policy checks return `{notice, url, label}` as JSON rather than a redirect. The frontend displays the result and a same-origin follow-up link. The existing transfer-consent/OTP path is **not** bypassed; its JSON response links to the existing protected transfer page.
- Existing Laravel validation, session/CSRF checks, permission checks, and error responses remain authoritative. The shared HTTP layer handles JSON errors and sanitized HTML fragments. No new routes, dependencies, migrations, or realtime subscriptions are added.

Tests: `PublicTeamDirectoryAsyncTest` covers the public profile's scoped fragment contract and privacy; `TeamDashboardTest` verifies the join JSON contract and original policies; `team-profile-async-smoke.mjs` exercises the compiled Alpine integration and the shared request tracker.

## Phase 04B: public profile invalidation

- The public profile alone opts in to the existing lazy Pusher client; the directory does not subscribe. The immutable public team identifier scopes `teams.public.{public_id}`. Only visible-profile changes emit `teams.public.updated`, with `{refresh: true}`, after commit; private requests, invitations, OTPs and permission-only changes do not emit this public event.
- Signed-in visitors also listen on their existing authenticated user channel for `teams.updated`; private hints refresh the visitor's header only, while a public hint refreshes one snapshot (header, posts and members). The same public visibility and visitor-specific authorization logic applies to both new fragment sections, with no-store caching. The public channel is not an authorization mechanism for HTTP.
- Bursts are coalesced; refresh waits for active interactions, and a snapshot superseded by navigation is retried rather than overwriting the selected pages. The URL and pagination history are unchanged by refresh. Subscription success (including reconnect) triggers a catch-up read. Manual refresh works without the transport; the native link works without JavaScript. Teardown unbinds subscriptions, disconnects the profile client, and cancels pending requests.
- A hidden team or changed canonical username causes a normal page reload after a 404/redirect from a live read. The existing private dashboard refresh implementation is untouched.
- Operational acceptance remains open: verify an actual after-commit queued publish and browser delivery against the deployed Reverb/worker configuration. No queue driver, dependency, migration, or deployment changes are included.

## UI-00.4 — fragment defense in depth

Fetch and navigation accept only same-origin HTTP(S) URLs without embedded credentials; blob URLs sharing the origin are not valid application routes. Fragment sanitation additionally strips SVG animation/set/discard elements (including mixed-case local names) that can mutate attributes after insertion and link ping attributes that cause ancillary requests. Ordinary SVG icons and links remain supported. Alpine directives are trusted server-authored markup, not an untrusted HTML sandbox; server escaping and authorization remain mandatory. Browser and Node regression checks added; execution pending package checkpoint.
