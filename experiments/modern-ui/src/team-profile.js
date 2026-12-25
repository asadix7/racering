import { createAsyncInteraction } from './async-interactions.js';

// Progressive enhancement only. Links and POST forms remain fully functional without JS.
export function createTeamProfile(options = {}) {
    const interaction = createAsyncInteraction(options);
    const windowObject = options.window ?? globalThis.window;
    const validSections = new Set(['posts', 'members']);
    return {
        ...interaction,
        notice: '',
        joined: false,
        membershipLink: '',
        membershipLabel: '',
        profileUrl: '',
        _ended: false,
        init() {
            interaction.init.call(this);
            this.profileUrl = this.$root?.dataset?.profileUrl ?? '';
        },
        destroy() {
            this._ended = true;
            interaction.destroy.call(this);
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
                windowObject.history.pushState(windowObject.history.state, '', target.href);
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
            const pageKey = section === 'posts' ? 'posts_page' : 'members_page';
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
            this.fetchPanel('posts', windowObject.location.href);
            this.fetchPanel('members', windowObject.location.href);
        },
        async join(form) {
            if (this._ended || this.joined || this.loading) return;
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
            this.joined = true;
        },
    };
}

export function registerTeamProfile(Alpine) {
    Alpine.data('teamProfile', () => createTeamProfile());
}
