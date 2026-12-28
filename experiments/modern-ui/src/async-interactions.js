import {
    HTTP_MESSAGES,
    HttpError,
    createHttpClient,
    createRequestTracker,
    isAbortError,
} from './http.js';

const DEFAULT_KEY = 'default';

function ownWindow(config) {
    return config.window ?? globalThis.window;
}

function ownHistory(config, windowObject) {
    return config.history ?? windowObject?.history;
}

function formQuery(formData) {
    const query = new URLSearchParams();
    for (const [name, value] of formData.entries()) {
        if (typeof value === 'string') {
            query.append(name, value);
        }
    }

    return query;
}

export function createAsyncInteraction(options = {}) {
    const config = {
        debounceMs: 250,
        queryParam: 'q',
        searchKey: 'search',
        ...options,
    };
    const tracker = createRequestTracker();
    const state = {
        destroyed: false,
        initialized: false,
        client: null,
        pending: new Map(),
        sequence: 0,
        searchTimer: null,
        popStateHandler: null,
    };

    const clientInstance = () => {
        if (config.client) {
            return config.client;
        }
        if (!state.client) {
            state.client = createHttpClient({
                fetch: config.fetch,
                document: config.document ?? globalThis.document,
                origin: config.origin ?? ownWindow(config)?.location?.origin ?? '',
                csrfToken: config.csrfToken,
                timeout: config.timeout,
                fragmentRequestHeader: config.fragmentRequestHeader,
                fragmentResponseHeader: config.fragmentResponseHeader,
                fragmentHeaderValue: config.fragmentHeaderValue,
            });
        }

        return state.client;
    };

    const searchHandler = component => {
        if (typeof config.search === 'function') {
            return config.search;
        }
        if (typeof component.searchRequest === 'function') {
            return component.searchRequest;
        }

        return null;
    };

    const component = {
        loading: false,
        error: '',
        errors: {},
        data: null,
        query: '',
        lastUrl: '',

        init() {
            if (state.initialized) {
                return;
            }
            state.initialized = true;
            this.query = this.getQueryParam(config.queryParam, '');
            const windowObject = ownWindow(config);
            this.lastUrl = windowObject?.location?.href ?? '';
            if (config.listenHistory !== false && windowObject?.addEventListener) {
                state.popStateHandler = event => this.handlePopState(event);
                windowObject.addEventListener('popstate', state.popStateHandler);
            }
            if (typeof config.onInit === 'function') {
                config.onInit.call(this);
            }
        },

        destroy() {
            if (state.destroyed) {
                return;
            }
            state.destroyed = true;
            this.cancelSearch();
            const windowObject = ownWindow(config);
            if (state.popStateHandler && windowObject?.removeEventListener) {
                windowObject.removeEventListener('popstate', state.popStateHandler);
            }
            state.popStateHandler = null;
            state.pending.clear();
            tracker.abortAll();
            this.loading = false;
            if (typeof config.onDestroy === 'function') {
                config.onDestroy.call(this);
            }
        },

        http() {
            return clientInstance();
        },

        setData(value) {
            this.data = value;
        },

        cancelSearch() {
            if (state.searchTimer !== null) {
                clearTimeout(state.searchTimer);
                state.searchTimer = null;
            }
        },

        clearError() {
            this.error = '';
            this.errors = {};
        },

        setError(message = HTTP_MESSAGES.unexpected) {
            this.error = typeof message === 'string' && message ? message : HTTP_MESSAGES.unexpected;
        },

        fieldError(name) {
            const messages = this.errors?.[name];

            return Array.isArray(messages) && messages.length ? messages[0] : '';
        },

        async runRequest(key, task, { mode = 'replace', store = true } = {}) {
            if (state.destroyed || typeof task !== 'function') {
                return undefined;
            }
            const requestKey = String(key ?? DEFAULT_KEY);
            if (mode === 'dedupe' && state.pending.has(requestKey) && tracker.isActive(requestKey)) {
                try {
                    return await tracker.run(requestKey, task, { mode: 'dedupe' });
                } catch {
                    return undefined;
                }
            }
            const token = ++state.sequence;
            state.pending.set(requestKey, token);
            this.loading = true;
            this.clearError();
            try {
                const result = await tracker.run(
                    requestKey,
                    (signal, context) => task.call(this, signal, context),
                    { mode: mode === 'dedupe' ? 'dedupe' : 'replace' },
                );
                if (state.destroyed || state.pending.get(requestKey) !== token) {
                    return undefined;
                }
                if (store) {
                    this.data = result;
                }
                if (typeof config.onSuccess === 'function') {
                    config.onSuccess.call(this, result, { key: requestKey });
                }

                return result;
            } catch (error) {
                if (state.destroyed || isAbortError(error) || state.pending.get(requestKey) !== token) {
                    return undefined;
                }
                const normalized = error instanceof HttpError ? error : new HttpError(HTTP_MESSAGES.unexpected, { cause: error });
                this.error = normalized.message || HTTP_MESSAGES.unexpected;
                this.errors = normalized.errors ?? {};
                if (typeof config.onError === 'function') {
                    config.onError.call(this, normalized, { key: requestKey });
                }

                return undefined;
            } finally {
                if (state.pending.get(requestKey) === token) {
                    state.pending.delete(requestKey);
                }
                this.loading = state.pending.size > 0;
            }
        },

        cancel(key) {
            if (key === undefined || key === null) {
                return this.cancelAll();
            }
            const requestKey = String(key);
            state.pending.delete(requestKey);
            tracker.abort(requestKey);
            this.loading = state.pending.size > 0;

            return true;
        },

        cancelAll() {
            state.pending.clear();
            tracker.abortAll();
            this.loading = false;
        },

        getQueryParam(name = config.queryParam, fallback = '') {
            const windowObject = ownWindow(config);
            if (!name || !windowObject?.location) {
                return fallback;
            }
            try {
                const value = new URL(windowObject.location.href).searchParams.get(name);

                return value ?? fallback;
            } catch {
                return fallback;
            }
        },

        setQueryParams(values = {}, { push = false } = {}) {
            const windowObject = ownWindow(config);
            if (!windowObject?.location) {
                return false;
            }
            let url;
            try {
                url = new URL(windowObject.location.href);
            } catch {
                return false;
            }
            for (const [name, value] of Object.entries(values)) {
                if (value === undefined || value === null || value === '') {
                    url.searchParams.delete(name);
                } else if (Array.isArray(value)) {
                    url.searchParams.delete(name);
                    for (const item of value) {
                        url.searchParams.append(name, String(item));
                    }
                } else {
                    url.searchParams.set(name, String(value));
                }
            }
            if (url.href === windowObject.location.href) {
                return false;
            }
            const history = ownHistory(config, windowObject);
            const method = push ? 'pushState' : 'replaceState';
            if (typeof history?.[method] !== 'function') {
                return false;
            }
            history[method].call(history, history.state ?? null, '', url.href);
            this.lastUrl = url.href;

            return true;
        },

        setQueryParam(name, value, { push = false } = {}) {
            if (!name) {
                return false;
            }

            return this.setQueryParams({ [name]: value }, { push });
        },

        commitSearch({ push = false, syncUrl = true, key = config.searchKey, query } = {}) {
            if (state.destroyed) {
                return undefined;
            }
            if (query !== undefined) {
                this.query = String(query ?? '');
            }
            if (syncUrl && config.queryParam) {
                this.setQueryParam(config.queryParam, this.query.trim() || null, { push });
            }
            const handler = searchHandler(this);
            if (!handler) {
                return undefined;
            }

            return this.runRequest(
                key,
                (signal, context) => handler.call(this, { query: this.query, signal, context, key }),
                { mode: 'replace' },
            );
        },

        scheduleSearch(term, { immediate = false, push = false, delay = config.debounceMs, key = config.searchKey, syncUrl = true } = {}) {
            if (state.destroyed) {
                return undefined;
            }
            this.query = term === undefined || term === null ? '' : String(term);
            if (state.searchTimer !== null) {
                clearTimeout(state.searchTimer);
                state.searchTimer = null;
            }
            if (immediate) {
                return this.commitSearch({ push, syncUrl, key });
            }
            const wait = Math.max(0, Number(delay) || 0);
            state.searchTimer = setTimeout(() => {
                state.searchTimer = null;
                if (state.destroyed) {
                    return;
                }
                this.commitSearch({ push, syncUrl, key });
            }, wait);

            return undefined;
        },

        handlePopState(event = null) {
            if (state.destroyed) {
                return undefined;
            }
            this.query = this.getQueryParam(config.queryParam, '');
            const detail = { query: this.query, event, handled: false };
            this.lastUrl = ownWindow(config)?.location?.href ?? this.lastUrl;
            if (typeof config.onPopState === 'function') {
                config.onPopState.call(this, detail);
            }
            if (detail.handled) {
                return undefined;
            }

            return this.commitSearch({ push: false, syncUrl: false });
        },

        submitForm(form, { key = 'form', mode = 'dedupe', responseType = 'json', url, method } = {}) {
            if (state.destroyed || !form || typeof FormData === 'undefined') {
                return Promise.resolve(undefined);
            }
            const requestMethod = String(method ?? form.method ?? 'POST').toUpperCase();
            const target = url ?? (form.getAttribute?.('action') || form.action || ownWindow(config)?.location?.href);
            const formData = new FormData(form);
            if (requestMethod === 'GET') {
                return this.runRequest(
                    key,
                    signal => clientInstance().request(target, {
                        method: 'GET',
                        query: formQuery(formData),
                        responseType,
                        signal,
                    }),
                    { mode },
                );
            }

            return this.runRequest(
                key,
                signal => clientInstance().request(target, {
                    method: requestMethod,
                    body: formData,
                    responseType,
                    signal,
                }),
                { mode },
            );
        },
    };

    return component;
}

export function registerAsyncInteraction(Alpine, options = {}) {
    Alpine.data('asyncInteraction', () => createAsyncInteraction(options));
}
