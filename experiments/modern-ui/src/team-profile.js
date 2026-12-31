import { createAsyncInteraction } from './async-interactions.js';
import { mountProfileLive } from './team-profile-live.js';
import { createDynamicTabs } from './dynamic-tabs.js';

// Progressive enhancement only. Links and POST forms remain fully functional without JS.
export function createTeamProfile(options = {}) {
    let live, pageHide, pageShow, followChanged, playerSettled, navigation = 0;
    const interaction = createAsyncInteraction({
        ...options,
        onError(error, context) {
            options.onError?.call(this, error, context);
            if (['live','tab'].includes(context.key) && (error.status === 404 || error.code === 'redirect')) {
                windowObject.location.reload();
            }
        },
    });
    const windowObject = options.window ?? globalThis.window;
    const pageKeys = {posts:'posts_page',members:'members_page',honors:'honors_page',history:'results_page',competitions:'competitions_page'};
    const validSections = new Set(Object.keys(pageKeys));
    const tabs = createDynamicTabs({window:windowObject, keys:['overview','membership-terms','members','posts','honors','history','competitions'], pageKeys});
    return {
        ...interaction,
        ...tabs,
        notice: '',
        joined: false,
        joining: false,
        membershipLink: '',
        membershipLabel: '',
        profileUrl: '',
        liveStatus: '',
        liveState: 'disconnected',
        _ended: false,
        init() {
            interaction.init.call(this);
            this.profileUrl = this.$root?.dataset?.profileUrl ?? '';
            tabs.initTabs.call(this);
            const { publicTeamId, userId } = this.$root?.dataset ?? {};
            if (!publicTeamId) return;
            live = mountProfileLive({
                client: options.realtimeClient ?? windowObject.atoritRealtime?.get(),
                sharedConnection: Boolean(this.$root?.closest?.('[data-public-navigation]')),
                teamId: publicTeamId,
                userId,
                refresh: scope => { this.invalidateTabs(); return this.fetchLive(scope); },
                busy: () => this.loading || this.tabLoading || this.joining || Boolean(this.$root?.querySelector?.('dialog[open], [data-follow-pending="true"], [data-public-mutation="true"]')),
                status: (message, state) => { this.liveStatus = message; this.liveState = state; },
            });
            followChanged = () => { navigation += 1; this.invalidateTabs(); live?.schedule('header'); };
            windowObject.document?.addEventListener('atorit:follow:changed', followChanged);
            playerSettled = () => { navigation += 1; this.invalidateTabs(); };
            windowObject.document?.addEventListener('atorit:player-follow:settled', playerSettled);
            pageHide = () => {
                live?.destroy();
                this.cancelAll();
            };
            pageShow = event => { if (event.persisted) windowObject.location.reload(); };
            windowObject.addEventListener('pagehide', pageHide);
            windowObject.addEventListener('pageshow', pageShow);
        },
        destroy() {
            this._ended = true;
            tabs.destroyTabs.call(this);
            live?.destroy();
            if (followChanged) windowObject.document?.removeEventListener('atorit:follow:changed', followChanged);
            if (playerSettled) windowObject.document?.removeEventListener('atorit:player-follow:settled', playerSettled);
            if (pageHide) windowObject.removeEventListener('pagehide', pageHide);
            if (pageShow) windowObject.removeEventListener('pageshow', pageShow);
            interaction.destroy.call(this);
        },
        refreshLive() {
            if (live) live.schedule();
            else windowObject.location.reload();
        },
        async fetchLive(scope) {
            const url = new URL(windowObject.location.href);
            const version = navigation;
            url.searchParams.set('section', scope);
            if (this.$refs.tabPanel) url.searchParams.set('tab',this.activeTab);
            const fragment = await this.runRequest('live',
                signal => this.http().get(url.href, { responseType: 'html', signal }),
                { store: false });
            if (this._ended) return;
            if (version !== navigation || this.$root?.querySelector?.('dialog[open], [data-follow-pending="true"], [data-public-mutation="true"]')) {
                live?.schedule(scope);
                return;
            }
            if (!fragment) return;
            if (scope === 'header') {
                this.$refs.header?.replaceChildren(fragment);
            } else {
                const sections = ['header', ...(this.$refs.tabPanel ? [this.activeTab] : Object.keys(pageKeys).filter(section => this.$refs[section]))];
                const nodes = sections.map(section => fragment.querySelector('[data-profile-fragment="' + section + '"]'));
                if (nodes.some(node => !node)) {
                    this.setError();
                    return;
                }
                sections.forEach((section, index) => {
                    const target = section === 'header' ? this.$refs.header : (this.$refs.tabPanel || this.$refs[section]);
                    target?.replaceChildren(...nodes[index].childNodes);
                });
                if (this.$refs.tabPanel) { this.invalidateTabs(); this.displayedTab=this.activeTab; this.tabError=''; }
            }
            // Once the server no longer offers the form, a prior local join receipt
            // must not suppress a form that may reappear after later rejection.
            const identity = this.$refs.header?.querySelector('[data-profile-name]');
            const name = identity?.dataset.profileName;
            if (name) {
                // The freshly rendered hero already contains the escaped heading and its bdi.
                // Preserve the server-rendered heading structure instead of replacing its children.
                if (windowObject.document) windowObject.document.title = name;
            }
            const form = this.$refs.header?.querySelector('form');
            const transferReceipt = this.membershipLink && new URL(this.membershipLink, windowObject.location.href).pathname.endsWith('/teams/transfer');
            if (!form || !transferReceipt || identity?.dataset.profileMembershipMode !== 'open') this.joined = false;
        },
        async fetchPanel(section, url, { push = false, focus = false } = {}) {
            if (this._ended || !validSections.has(section) || !this.profileUrl) return;
            let target;
            try {
                target = new URL(url, windowObject.location.href);
                const canonical = new URL(this.profileUrl, windowObject.location.href);
                if (target.origin !== canonical.origin || target.pathname !== canonical.pathname) return;
            } catch {
                return;
            }
            navigation += 1;
            const requestUrl = new URL(target);
            requestUrl.searchParams.set('section', section);
            const fragment = await this.runRequest(
                section,
                signal => this.http().get(requestUrl.href, { responseType: 'html', signal }),
                { mode: 'replace', store: false },
            );
            if (!fragment || this._ended) return;
            const panel = this.$refs?.[section];
            if (!panel) return;
            panel.replaceChildren(fragment);
            if (push) {
                const pageKey = pageKeys[section];
                const current = new URL(windowObject.location.href);
                if (target.searchParams.has(pageKey)) {
                    current.searchParams.set(pageKey, target.searchParams.get(pageKey));
                } else {
                    current.searchParams.delete(pageKey);
                }
                windowObject.history.pushState(windowObject.history.state, '', current.href);
            }
            if (focus) panel.focus({ preventScroll: true });
        },
        paginate(event, section) {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey
                || event.shiftKey || event.altKey || !validSections.has(section)) return;
            const anchor = event.target?.closest?.('a[href]');
            if (!anchor || !anchor.closest('.ui-pagination') || !this.$refs?.[section]?.contains(anchor)
                || (anchor.target && anchor.target !== '_self') || anchor.hasAttribute('download')) return;
            let url;
            try {
                url = new URL(anchor.href, windowObject.location.href);
                const expected = new URL(this.profileUrl, windowObject.location.href);
                if (url.origin !== expected.origin || url.pathname !== expected.pathname) return;
            } catch {
                return;
            }
            // Links rendered before another panel paginated may contain stale sibling
            // page parameters. Carry the current URL and update only this section.
            const pageKey = pageKeys[section];
            const current = new URL(windowObject.location.href);
            if (url.searchParams.has(pageKey)) {
                current.searchParams.set(pageKey, url.searchParams.get(pageKey));
            } else {
                current.searchParams.delete(pageKey);
            }
            event.preventDefault();
            return this.fetchPanel(section, current.href, { push: true, focus: true });
        },
        handlePopState() {
            if (this._ended) return;
            if (this.$refs.tabPanel) { this.restoreTab(); return; }
            for (const section of validSections) if (this.$refs[section]) this.fetchPanel(section,windowObject.location.href);
        },
        onTabNavigation() { navigation += 1; },
        async join(form) {
            if (this._ended || this.joined || this.loading || this.joining) return;
            this.joining=true;
            try {
            this.notice = '';
            const result = await this.runRequest(
                'join',
                signal => this.http().post(form.action, new FormData(form), { signal }),
                { mode: 'dedupe', store: false },
            );
            if (this._ended || !result || typeof result.notice !== 'string'
                || typeof result.url !== 'string' || typeof result.label !== 'string') return;
            let link;
            try {
                link = new URL(result.url, windowObject.location.href);
                if (link.origin !== windowObject.location.origin) return;
            } catch {
                return;
            }
            this.notice = result.notice;
            this.membershipLink = link.href;
            this.membershipLabel = result.label;
            form.closest?.('dialog[open]')?.close();
            this.joined = true;
            this.$nextTick?.(() => this.$refs.header?.querySelector?.('a[x-show="joined"]')?.focus());
            } finally { this.joining=false; }
        },
    };
}

export function registerTeamProfile(Alpine) {
    Alpine.data('teamProfile', () => createTeamProfile());
}
