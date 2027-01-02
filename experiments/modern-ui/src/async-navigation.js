import { createInvalidationQueue, mountPanelInvalidation } from './live-invalidation.js';
import { patchReadOnlyChildren } from './fragment-patch.js';
import { mountAsyncForms } from './async-forms.js';
import { createHttpClient, createRequestTracker, HttpError, isAbortError, HTTP_MESSAGES } from './http.js';

const THEME_KEY = 'atorit_team_panel_theme';
const validTheme = value => value === 'light' || value === 'dark';
const escapePattern = value => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

export function compileNavigationPaths(values, origin = location.origin) {
    return values.map(value => new URL(value, origin)).filter(url => url.origin === origin)
        .map(url => new RegExp('^' + url.pathname.split('__segment__').map(escapePattern).join('[A-Za-z0-9_-]+') + '$'));
}

export function registerAsyncNavigation(Alpine) {
    Alpine.data('atoritAsyncNavigation', () => {
        const tracker = createRequestTracker();
        let root, content, loading, errorBox, message, retry, native, paths, current, failed, client, persistTheme, theme;
        let filterTimer, filterInput, filterChange, accessLost;
        let serial = 0, destroyed = false, pop, click, submit, retryClick, forms, stopInvalidation, followChanged, followSettled, resumeFollowRefresh, followQueue;
        const eligible = target => ['http:', 'https:'].includes(target.protocol) && !target.username && !target.password && target.origin === location.origin && paths.some(pattern => pattern.test(target.pathname)) && !target.hash;
        const notify = (name, detail = {}) => root.dispatchEvent(new CustomEvent('atorit:navigation:'+name, {bubbles:true,detail}));
        const withTheme = target => {
            if (persistTheme) target.searchParams.set('theme', theme);
            return target;
        };
        function syncTheme() {
            if (!persistTheme) return;
            document.body.dataset.theme = theme;
            try { localStorage.setItem(THEME_KEY, theme); if (root.classList.contains('ui-team-panel')) localStorage.setItem('site_theme', theme); } catch {}
            const toggle = root.querySelector('[data-async-theme-toggle]');
            if (toggle) {
                const alternate = theme === 'dark' ? 'light' : 'dark';
                const url = new URL(location.href);
                url.searchParams.set('theme', alternate);
                toggle.href = url.href;
                toggle.textContent = alternate === 'light' ? 'حالت روشن' : 'حالت تاریک';
            }
            for (const choice of root.querySelectorAll('a[data-async-theme-choice]')) {
                const value = choice.dataset.asyncThemeChoice;
                if (!validTheme(value)) continue;
                const url = new URL(location.href);
                url.searchParams.set('theme', value);
                choice.href = url.href;
                if (value === theme) choice.setAttribute('aria-current','true');
                else choice.removeAttribute('aria-current');
            }
            for (const link of root.querySelectorAll('a[href]:not([data-async-native])')) {
                if (link.getAttribute('href')?.startsWith('#')) continue;
                const url = new URL(link.href, location.href);
                // Preserve theme for native same-page anchors as well as intercepted GET links.
                const candidate = new URL(url.href);
                candidate.hash = '';
                if (eligible(candidate) || (link.hasAttribute('data-team-cross-shell') && candidate.origin === location.origin)) link.href = withTheme(url).href;
            }
            for (const field of root.querySelectorAll('form input[name="theme"]')) field.value = theme;
        }
        function syncHeader(fragment) {
            if (!persistTheme) return;
            const active = fragment?.dataset.activePath ? new URL(fragment.dataset.activePath,location.href).pathname : '';
            const matchesActive = link => {
                let aliases = [];
                try { aliases = JSON.parse(link.dataset.asyncActivePaths || '[]'); } catch {}
                return [link.href, ...(Array.isArray(aliases) ? aliases : [])].some(href => new URL(href,location.href).pathname === active);
            };
            for (const link of root.querySelectorAll('[data-async-primary-nav] a[href], [data-async-secondary-nav] a[href]')) {
                if (matchesActive(link)) link.setAttribute('aria-current','page');
                else link.removeAttribute('aria-current');
            }
            const primary = [...root.querySelectorAll('[data-async-primary-nav] a[href]')];
            const activeIndex = primary.findIndex(matchesActive);
            const grouped = root.querySelector('[data-team-primary-nav]');
            const groupedPath = activeIndex >= 0 ? new URL(primary[activeIndex].href,location.href).pathname : '';
            for (const link of root.querySelectorAll('[data-async-dashboard-nav] a[data-dashboard-route]')) {
                const route = link.dataset.dashboardRoute;
                const exact = new URL(link.href,location.href).pathname === active;
                const current = grouped
                    ? exact || (new URL(link.href,location.href).pathname === groupedPath && !active.endsWith('/teams/followed'))
                    : exact || (route === 'dashboard.teams.index' && activeIndex >= 0 && activeIndex !== 1 && !active.endsWith('/teams/followed'));
                if (current) link.setAttribute('aria-current','page');
                else link.removeAttribute('aria-current');
            }
        }
        const showError = (error, target) => {
            failed = target;
            message.textContent = error instanceof HttpError ? error.message : HTTP_MESSAGES.unexpected;
            native.href = target.href;
            errorBox.hidden = false;
        };
        const mayLeave = () => root.dataset.asyncMutationPending !== 'true' && (!content.querySelector('dialog[open][data-ui-kit-dirty="true"]') || window.confirm('تغییرات ذخیره نشده‌اند. از ادامه مطمئن هستید؟'));
        function clearPrivate() {
            ++serial; tracker.abort('navigation');
            loading.hidden=true;content.removeAttribute('aria-busy');
            notify('before');
            for(const dialog of content.querySelectorAll('dialog[open]')) dialog.close();
            Alpine.mutateDom(()=>{for(const child of content.children) Alpine.destroyTree(child);content.replaceChildren();});
            notify('after');
        }
        async function navigate(target, { push = true, preserveScroll = false, background = false } = {}) {
            clearTimeout(filterTimer);
            target = withTheme(target);
            const id = ++serial;
            errorBox.hidden = true;
            failed = null;
            if (!background) { loading.hidden = false; content.setAttribute('aria-busy', 'true'); }
            notify('before',{background});
            try {
                const fragment = await tracker.run('navigation', signal => client.get(target.href, { responseType:'html', signal }));
                if (destroyed || id !== serial) return;
                const nodes = [...fragment.children];
                if (nodes.length !== 1 || !nodes[0].matches('[data-async-fragment]')) throw new HttpError(HTTP_MESSAGES.invalid, {code:'invalid_response'});
                const next = nodes[0];
                if (!validTheme(next.dataset.theme) || !next.dataset.title) throw new HttpError(HTTP_MESSAGES.invalid, {code:'invalid_response'});
                if (background && (document.visibilityState==='hidden' || root.querySelector('dialog[open], [data-follow-pending="true"]') || root.dataset.asyncMutationPending==='true' || root.dataset.asyncDirty==='true')) return 'deferred';
                const focusedFilter = document.activeElement?.matches('form[data-dashboard-filter] input[type="search"]') ? document.activeElement : null;
                const restoreFilter = focusedFilter && new URL(location.href).pathname === target.pathname
                    && target.searchParams.get(focusedFilter.name) === focusedFilter.value
                    && new URL(location.href).searchParams.get('team') === target.searchParams.get('team');
                for (const dialog of content.querySelectorAll('dialog[open]')) dialog.close();
                // A theme toggle during a request must also win in the committed URL.
                withTheme(target);
                // Commit history before initializing page controllers that read location.
                if (push && location.href !== target.href) history.pushState(history.state, '', target.href);
                else if (!push && !background && location.href !== target.href) history.replaceState(history.state,'',target.href);
                current = background ? location.href : target.href;
                if (!root.hasAttribute('data-async-preserve-host-theme')) document.body.dataset.theme = persistTheme ? theme : next.dataset.theme;
                if (preserveScroll) {
                    const fragment = document.createDocumentFragment();
                    fragment.append(next);
                    patchReadOnlyChildren(content,fragment,Alpine);
                } else Alpine.mutateDom(() => {
                    for (const child of content.children) Alpine.destroyTree(child);
                    content.replaceChildren(next);
                    Alpine.initTree(next);
                });
                document.title = next.dataset.title;
                syncHeader(next);
                syncTheme();
                if (restoreFilter) {
                    const replacement = [...content.querySelectorAll('form[data-dashboard-filter] input[type="search"]')].find(field => field.name === focusedFilter.name);
                    replacement?.focus({preventScroll:true});
                } else if (!preserveScroll) next.focus({preventScroll:true});
                if (!preserveScroll && !matchMedia('(prefers-reduced-motion: reduce)').matches && next.animate) next.animate([{opacity:.55,transform:'translateY(4px)'},{opacity:1,transform:'none'}],{duration:180,easing:'ease-out'});
                notify('after',{replaced:true,background});
                return true;
            } catch (error) {
                if (destroyed || id !== serial || isAbortError(error)) return;
                if (error instanceof HttpError && (error.isAuthError || [403,404].includes(error.status))) {
                    for (const dialog of content.querySelectorAll('dialog[open]')) dialog.close();
                    Alpine.mutateDom(() => {
                        for (const child of content.children) Alpine.destroyTree(child);
                        content.replaceChildren();
                    });
                }
                if (!push && !background) { location.assign(target.href); return; }
                if (!background || error instanceof HttpError && (error.isAuthError || [403,404].includes(error.status))) showError(error,target);
                notify('after',{background});
            } finally {
                if (!destroyed && id === serial) {
                    loading.hidden = true;
                    content.removeAttribute('aria-busy');
                    notify('idle');
                    followQueue?.resume();
                }
            }
        }
        return {
            init() {
                root = this.$el;
                content = root.querySelector('[data-async-content]');
                loading = root.querySelector('[data-async-loading]');
                errorBox = root.querySelector('[data-async-error]');
                message = root.querySelector('[data-async-message]');
                retry = root.querySelector('[data-async-retry]');
                native = errorBox?.querySelector('[data-async-native]');
                if (!content || !loading || !errorBox || !message || !retry || !native) return;
                try { paths = compileNavigationPaths(JSON.parse(root.dataset.asyncPaths)); } catch { return; }
                client = createHttpClient();
                persistTheme = root.hasAttribute('data-async-persist-theme');
                if (persistTheme) {
                    const explicit = new URL(location.href).searchParams.get('theme');
                    let saved;
                    try { saved = (root.classList.contains('ui-team-panel') ? localStorage.getItem('site_theme') : null) || localStorage.getItem(THEME_KEY); } catch {}
                    theme = validTheme(explicit) ? explicit : validTheme(saved) ? saved : document.body.dataset.theme === 'dark' ? 'dark' : 'light';
                    const url = withTheme(new URL(location.href));
                    if (url.href !== location.href) history.replaceState(history.state,'',url.href);
                    syncTheme();
                }
                current = location.href;
                click = event => {
                    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !(event.target instanceof Element)) return;
                    const link = event.target.closest('a[href]');
                    if (!link || !root.contains(link) || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
                    if (persistTheme && validTheme(link.dataset.asyncThemeChoice)) {
                        event.preventDefault();
                        theme = link.dataset.asyncThemeChoice;
                        history.replaceState(history.state,'',withTheme(new URL(location.href)).href);
                        current = location.href;
                        syncTheme();
                        return;
                    }
                    if (persistTheme && link.hasAttribute('data-async-theme-toggle')) {
                        event.preventDefault();
                        theme = theme === 'dark' ? 'light' : 'dark';
                        history.replaceState(history.state,'',withTheme(new URL(location.href)).href);
                        current = location.href;
                        syncTheme();
                        return;
                    }
                    if (link.hasAttribute('data-async-native') || link.hasAttribute('data-team-refresh')) return;
                    if (!persistTheme && !content.contains(link)) return;
                    const target = new URL(link.href,location.href);
                    if (link.hasAttribute('data-team-cross-shell') && target.origin === location.origin) {
                        if (!mayLeave()) { event.preventDefault(); return; }
                        link.href = withTheme(target).href;
                        return; // Public pages use a separate shell and fragment protocol.
                    }
                    if (!eligible(target)) return;
                    if (!mayLeave()) { event.preventDefault(); return; }
                    withTheme(target);
                    event.preventDefault();
                    const drawer = link.closest('#team-account-drawer[open]');
                    if (drawer instanceof HTMLDialogElement) drawer.close();
                    if (target.href === location.href && target.href === current && !tracker.isActive('navigation') && content.firstElementChild && errorBox.hidden) return;
                    navigate(target);
                };
                submit = event => {
                    const form = event.target;
                    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !content.contains(form) || form.method.toLowerCase() !== 'get' || (form.target && form.target !== '_self')) return;
                    const target = new URL(form.action,location.href);
                    if (!eligible(target)) return;
                    if (!mayLeave()) { event.preventDefault(); return; }
                    const data = new FormData(form, event.submitter || undefined);
                    target.search = new URLSearchParams(data).toString();
                    event.preventDefault();
                    navigate(target);
                };
                pop = () => {
                    if (!mayLeave()) {
                        history.pushState(history.state,'',current);
                        return;
                    }
                    const target = new URL(location.href);
                    const previous = new URL(current);
                    const sameDocument = target.pathname === previous.pathname && target.search === previous.search;
                    if (sameDocument && target.hash !== previous.hash && content.firstElementChild && errorBox.hidden) {
                        current = target.href;
                        if (tracker.isActive('navigation')) {
                            ++serial;
                            tracker.abort('navigation');
                            loading.hidden = true;
                            content.removeAttribute('aria-busy');
                            notify('after');
                            notify('idle');
                        }
                        return;
                    }
                    if (eligible(target)) navigate(target,{push:false});
                    else if (!sameDocument) location.reload();
                    else {
                        // Same-document hash traversal must not leave the committed URL stale.
                        current = target.href;
                        if (tracker.isActive('navigation')) {
                            ++serial;
                            tracker.abort('navigation');
                            loading.hidden = true;
                            content.removeAttribute('aria-busy');
                            notify('after');
                            notify('idle');
                        }
                    }
                };
                retryClick = () => { if (failed && root.dataset.asyncMutationPending !== 'true') navigate(failed); };
                const scheduleFilter = (event, delay) => {
                    const field = event.target;
                    const form = field.closest?.('form[data-dashboard-filter]');
                    if (!form || !content.contains(form) || event.isComposing) return;
                    clearTimeout(filterTimer);
                    // Discard a pending response before a newer search can be replaced by it.
                    if (tracker.isActive('navigation')) {
                        ++serial;
                        tracker.abort('navigation');
                        loading.hidden = true;
                        content.removeAttribute('aria-busy');
                    }
                    filterTimer = setTimeout(() => {
                        if (form.isConnected && root.dataset.asyncMutationPending !== 'true') form.requestSubmit();
                    }, delay);
                };
                filterInput = event => { if (event.target.matches?.('input[type="search"], input[name="q"], input[name="member_q"]')) scheduleFilter(event,500); };
                filterChange = event => { if (event.target.matches?.('select')) scheduleFilter(event,0); };
                root.addEventListener('input',filterInput);
                root.addEventListener('compositionend',filterInput);
                root.addEventListener('change',filterChange);
                root.addEventListener('click',click);
                root.addEventListener('submit',submit);
                retry.addEventListener('click',retryClick);
                window.addEventListener('popstate',pop);
                const followedPage = () => Boolean(content.querySelector('[data-followed-teams]'));
                followQueue = createInvalidationQueue({
                    delay: 120,
                    blocked: () => tracker.isActive('navigation') || document.visibilityState === 'hidden'
                        || Boolean(root.querySelector('dialog[open], [data-follow-pending="true"]'))
                        || root.dataset.asyncMutationPending === 'true' || root.dataset.asyncDirty === 'true',
                    refresh: () => {
                        if (!followedPage()) return;
                        const target = new URL(location.href);
                        target.hash = '';
                        return navigate(target,{push:false,preserveScroll:true,background:true});
                    },
                });
                followChanged = () => { if (followedPage()) followQueue.invalidate(); };
                resumeFollowRefresh = () => followQueue.resume();
                followSettled = resumeFollowRefresh;
                document.addEventListener('atorit:follow:changed',followChanged);
                document.addEventListener('atorit:follow:settled',followSettled);
                document.addEventListener('visibilitychange',resumeFollowRefresh);
                root.addEventListener('close',resumeFollowRefresh,true);
                root.addEventListener('atorit:mutation:after',resumeFollowRefresh);
                root.addEventListener('atorit:navigation:idle',resumeFollowRefresh);
                stopInvalidation = mountPanelInvalidation(root,{busy:()=>tracker.isActive('navigation') || Boolean(root.querySelector('[data-follow-pending="true"]')) || root.dataset.asyncMutationPending==='true',refresh:()=>{const url=new URL(location.href);url.hash='';return navigate(url,{push:false,preserveScroll:true,background:true});}});
                accessLost = () => { clearPrivate();showError(new HttpError(HTTP_MESSAGES[403],{status:403}),new URL(current)); };
                root.addEventListener('atorit:dialog:access-lost',accessLost);
                forms = mountAsyncForms(root, {client, eligible, busy:()=>tracker.isActive('navigation'), refresh:target=>navigate(target,{preserveScroll:target.pathname===new URL(current).pathname && target.searchParams.get('team')===new URL(current).searchParams.get('team')}), clearPrivate});
            },
            destroy() {
                destroyed = true;
                clearTimeout(filterTimer);
                root.removeEventListener('input',filterInput);
                root.removeEventListener('compositionend',filterInput);
                root.removeEventListener('change',filterChange);
                tracker.abortAll();
                forms?.destroy();
                if(accessLost) root.removeEventListener('atorit:dialog:access-lost',accessLost);
                stopInvalidation?.();
                if (click) root.removeEventListener('click',click);
                if (submit) root.removeEventListener('submit',submit);
                if (retryClick) retry.removeEventListener('click',retryClick);
                if (pop) window.removeEventListener('popstate',pop);
                followQueue?.destroy();
                if (followChanged) document.removeEventListener('atorit:follow:changed',followChanged);
                if (followSettled) document.removeEventListener('atorit:follow:settled',followSettled);
                if (resumeFollowRefresh) {
                    document.removeEventListener('visibilitychange',resumeFollowRefresh);
                    root.removeEventListener('close',resumeFollowRefresh,true);
                    root.removeEventListener('atorit:mutation:after',resumeFollowRefresh);
                    root.removeEventListener('atorit:navigation:idle',resumeFollowRefresh);
                }
            },
        };
    });
}
