import { createAsyncInteraction } from './async-interactions.js';

const SEARCH_KEY = 'directory';
const FILTER_KEYS = ['fee','admission','capacity','competition','sort'];
export function directoryFilterParams(params) {
    return { 'games[]': [...new Set([...params].filter(([key]) => key === 'games[]' || /^games\[\d+\]$/.test(key)).map(([,v]) => v).filter(Boolean))], ...Object.fromEntries(FILTER_KEYS.map(key => [key, params.get(key) ?? ''])) };
}

export function normalizeDirectoryPage(value) {
    const text = value === undefined || value === null ? '' : String(value);

    return /^[1-9][0-9]{0,18}$/.test(text) ? text : '1';
}

export function createTeamDirectory(options = {}) {
    const windowObject = options.window ?? globalThis.window;
    const requestKey = options.requestKey ?? SEARCH_KEY;
    let followChanged;
    const interaction = createAsyncInteraction({
        ...options,
        queryParam: 'q',
        debounceMs: 500,
        searchKey: requestKey,
        window: windowObject,
    });

    return {
        ...interaction,
        game: '',
        advanced: directoryFilterParams(new URLSearchParams()),
        page: '1',
        directoryUrl: '',
        announcement: '',
        _directoryDestroyed: false,
        _pendingDirectorySignature: null,
        _pendingDirectoryPromise: null,

        init() {
            this._directoryDestroyed = false;
            interaction.init.call(this);
            const dataset = this.$root?.dataset ?? {};
            this.directoryUrl = dataset.directoryUrl ?? '';
            this.game = dataset.game ?? this.getQueryParam('game', '');
            this.page = normalizeDirectoryPage(dataset.page ?? this.getQueryParam('page', '1'));
            this.advanced = directoryFilterParams(new URL(windowObject?.location?.href ?? 'http://localhost').searchParams);
            followChanged = () => {
                // A GET begun before a confirmed write could otherwise replace the new state.
                if (this._directoryDestroyed || !this._pendingDirectoryPromise) return;
                this._pendingDirectorySignature = null;
                this.commitSearch({push:false,syncUrl:false});
            };
            windowObject?.document?.addEventListener('atorit:follow:changed', followChanged);
        },

        destroy() {
            windowObject?.document?.removeEventListener('atorit:follow:changed', followChanged);
            interaction.destroy.call(this);
            this._directoryDestroyed = true;
            this._pendingDirectorySignature = null;
            this._pendingDirectoryPromise = null;
            this.announcement = '';
        },

        scheduleSearch(term, options = {}) {
            if (this._directoryDestroyed) {
                return undefined;
            }
            this.page = '1';
            this.cancel(requestKey);
            this._pendingDirectorySignature = null;
            this._pendingDirectoryPromise = null;
            this.clearError();

            return interaction.scheduleSearch.call(this, term, options);
        },

        readFilters() {
            if (!this.$refs?.filters) return;
            const params = new URLSearchParams(new FormData(this.$refs.filters));
            this.query = params.get('q') ?? '';
            this.game = '';
            this.advanced = directoryFilterParams(params);
        },
        syncFilterControls() {
            const form = this.$refs?.filters;
            if (!form) return;
            const search = form.elements.namedItem('q');
            if (search) search.value = this.query;
            for (const [name,value] of Object.entries(this.advanced)) {
                const select = form.elements.namedItem(name);
                if (!select) continue;
                const next = name === 'games[]' && !value.length && this.game ? [this.game] : value;
                if (select.tomselect) select.tomselect.setValue(next,true);
                else if (select.multiple) for (const option of select.options) option.selected = next.includes(option.value);
                else select.value = next;
            }
        },
        applyFilters(options = {}) {
            if (this._directoryDestroyed) {
                return Promise.resolve(undefined);
            }
            this.cancelSearch();
            this.readFilters();
            this.page = '1';

            return this.commitSearch({
                push: options.push ?? true,
                syncUrl: true,
                focus: options.focus ?? false,
            });
        },

        clearFilters() {
            if (this._directoryDestroyed) {
                return Promise.resolve(undefined);
            }
            this.cancelSearch();
            this.query = '';
            this.game = '';
            this.advanced = directoryFilterParams(new URLSearchParams());
            this.syncFilterControls();
            this.page = '1';
            this.$root?.querySelector?.('input[name="q"]')?.focus?.();

            return this.commitSearch({ push: true, syncUrl: true });
        },

        retry() {
            return this.commitSearch({ push: false, syncUrl: false });
        },

        commitSearch({ push = false, syncUrl = true, query, focus = false } = {}) {
            if (this._directoryDestroyed || !this.directoryUrl) {
                return Promise.resolve(undefined);
            }
            if (query !== undefined && query !== null) {
                this.query = String(query);
            }
            this.announcement = '';
            const term = String(this.query ?? '').trim();
            const page = normalizeDirectoryPage(this.page);
            const game = String(this.game ?? '');
            this.page = page;
            this.game = game;
            if (syncUrl) {
                this.setQueryParams({
                    ...this.advanced,
                    ...Object.fromEntries([...new URL(windowObject.location.href).searchParams.keys()].filter(key => /^games\[\d+\]$/.test(key)).map(key => [key,null])),
                    q: term || null,
                    game: game || null,
                    page: page === '1' ? null : page,
                }, { push });
            }

            const signature = JSON.stringify([term, game, page, this.advanced]);
            if (this._pendingDirectorySignature === signature && this._pendingDirectoryPromise) {
                return this._pendingDirectoryPromise;
            }
            const requestQuery = {};
            for (const [key,value] of Object.entries(this.advanced)) if (value.length) requestQuery[key] = value;
            if (term !== '') {
                requestQuery.q = term;
            }
            if (game !== '') {
                requestQuery.game = game;
            }
            if (page !== '1') {
                requestQuery.page = page;
            }

            let promise;
            promise = this.runRequest(
                requestKey,
                signal => this.http().get(this.directoryUrl, {
                    query: requestQuery,
                    responseType: 'html',
                    signal,
                }),
                { mode: 'replace', store: false },
            ).then(fragment => {
                if (!fragment || this._directoryDestroyed || this._pendingDirectoryPromise !== promise) {
                    return undefined;
                }
                const results = this.$refs?.results;
                if (!results) {
                    return undefined;
                }
                results.replaceChildren(fragment);
                this.announcement = 'نتایج جستجو به‌روزرسانی شد.';
                if (focus && typeof results.focus === 'function') {
                    results.focus({ preventScroll: true });
                }

                return fragment;
            }).finally(() => {
                if (this._pendingDirectoryPromise === promise) {
                    this._pendingDirectorySignature = null;
                    this._pendingDirectoryPromise = null;
                }
            });
            this._pendingDirectorySignature = signature;
            this._pendingDirectoryPromise = promise;

            return promise;
        },

        handlePopState(event = null) {
            if (this._directoryDestroyed) {
                return undefined;
            }
            this.cancelSearch();
            this.query = this.getQueryParam('q', '');
            this.game = this.getQueryParam('game', '');
            this.page = normalizeDirectoryPage(this.getQueryParam('page', '1'));
            this.advanced = directoryFilterParams(new URL(windowObject.location.href).searchParams);
            this.syncFilterControls();
            this.lastUrl = windowObject?.location?.href ?? this.lastUrl;

            return this.commitSearch({ push: false, syncUrl: false });
        },

        handleResultsClick(event) {
            if (!event || event.defaultPrevented || event.button !== 0
                || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return undefined;
            }
            const anchor = event.target?.closest?.('a[href]');
            if (!anchor || !anchor.closest('.ui-pagination')
                || !this.$refs?.results?.contains(anchor)
                || (anchor.target && anchor.target !== '_self')
                || anchor.hasAttribute('download')) {
                return undefined;
            }
            let target;
            let directory;
            try {
                target = new URL(anchor.href, windowObject?.location?.href);
                directory = new URL(this.directoryUrl, windowObject?.location?.href);
            } catch {
                return undefined;
            }
            if (!windowObject?.location?.origin
                || target.origin !== windowObject.location.origin
                || directory.origin !== windowObject.location.origin
                || target.pathname !== directory.pathname) {
                return undefined;
            }
            event.preventDefault();
            this.cancelSearch();
            this.query = target.searchParams.get('q') ?? '';
            this.game = target.searchParams.get('game') ?? '';
            this.page = normalizeDirectoryPage(target.searchParams.get('page') ?? '1');
            this.advanced = directoryFilterParams(target.searchParams);
            this.syncFilterControls();

            return this.commitSearch({ push: true, syncUrl: true, focus: true });
        },
    };
}

export function registerTeamDirectory(Alpine, options = {}) {
    Alpine.data('teamDirectory', () => createTeamDirectory(options));
}
