import { createHttpClient, createRequestTracker, HttpError, isAbortError, HTTP_MESSAGES } from './http.js';

export function registerAsyncNavigation(Alpine) {
    Alpine.data('atoritAsyncNavigation', () => {
        const tracker = createRequestTracker();
        let root, content, loading, errorBox, message, retry, native, paths, current, failed, client;
        let serial = 0, destroyed = false, pop, click, submit, retryClick;
        const eligible = target => target.origin === location.origin && paths.has(target.pathname) && !target.hash;
        const showError = (error, target) => {
            failed = target;
            message.textContent = error instanceof HttpError ? error.message : HTTP_MESSAGES.unexpected;
            native.href = target.href;
            errorBox.hidden = false;
        };
        async function navigate(target, { push = true } = {}) {
            const id = ++serial;
            errorBox.hidden = true;
            failed = null;
            loading.hidden = false;
            content.setAttribute('aria-busy', 'true');
            try {
                const fragment = await tracker.run('navigation', signal => client.get(target.href, { responseType:'html', signal }));
                if (destroyed || id !== serial) return;
                const nodes = [...fragment.children];
                if (nodes.length !== 1 || !nodes[0].matches('[data-async-fragment]')) throw new HttpError(HTTP_MESSAGES.invalid, {code:'invalid_response'});
                const next = nodes[0];
                if (!['light','dark'].includes(next.dataset.theme) || !next.dataset.title) throw new HttpError(HTTP_MESSAGES.invalid, {code:'invalid_response'});
                // Close native dialogs before removing the old Alpine tree.
                for (const dialog of content.querySelectorAll('dialog[open]')) dialog.close();
                Alpine.mutateDom(() => {
                    for (const child of content.children) Alpine.destroyTree(child);
                    content.replaceChildren(next);
                    document.body.dataset.theme = next.dataset.theme;
                    Alpine.initTree(next);
                });
                document.title = next.dataset.title;
                if (push && location.href !== target.href) history.pushState(history.state, '', target.href);
                current = target.href;
                next.focus({preventScroll:true});
                if (!matchMedia('(prefers-reduced-motion: reduce)').matches && next.animate) next.animate([{opacity:.55,transform:'translateY(4px)'},{opacity:1,transform:'none'}],{duration:180,easing:'ease-out'});
            } catch (error) {
                if (destroyed || id !== serial || isAbortError(error)) return;
                // Never retain private data on access loss or a redirected session.
                if (error instanceof HttpError && (error.isAuthError || [403,404].includes(error.status))) {
                    Alpine.mutateDom(() => {
                        for (const child of content.children) Alpine.destroyTree(child);
                        content.replaceChildren();
                    });
                }
                if (!push) { location.assign(target.href); return; }
                showError(error, target);
            } finally {
                if (!destroyed && id === serial) {
                    loading.hidden = true;
                    content.removeAttribute('aria-busy');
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
                native = root.querySelector('[data-async-native]');
                if (!content || !loading || !errorBox || !message || !retry || !native) return;
                try {
                    paths = new Set(JSON.parse(root.dataset.asyncPaths).map(value => new URL(value,location.href)).filter(url => url.origin === location.origin).map(url => url.pathname));
                } catch { return; }
                client = createHttpClient();
                current = location.href;
                click = event => {
                    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !(event.target instanceof Element)) return;
                    const link = event.target.closest('a[href]');
                    if (!link || !content.contains(link) || link.hasAttribute('download') || (link.target && link.target !== '_self') || link.hasAttribute('data-async-native')) return;
                    const target = new URL(link.href,location.href);
                    if (!eligible(target)) return;
                    event.preventDefault();
                    if (target.href === current && !tracker.isActive('navigation') && content.firstElementChild) return;
                    navigate(target);
                };
                submit = event => {
                    const form = event.target;
                    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !content.contains(form) || form.method.toLowerCase() !== 'get' || (form.target && form.target !== '_self')) return;
                    const target = new URL(form.action,location.href);
                    if (!eligible(target)) return;
                    const data = new FormData(form);
                    target.search = new URLSearchParams(data).toString();
                    event.preventDefault();
                    navigate(target);
                };
                pop = () => {
                    const target = new URL(location.href);
                    if (eligible(target)) navigate(target,{push:false});
                    else if (target.pathname !== new URL(current).pathname || target.search !== new URL(current).search) location.reload();
                    else if (tracker.isActive('navigation')) { ++serial; tracker.abort('navigation'); loading.hidden = true; content.removeAttribute('aria-busy'); }
                };
                retryClick = () => { if (failed) navigate(failed); };
                root.addEventListener('click',click);
                root.addEventListener('submit',submit);
                retry.addEventListener('click',retryClick);
                window.addEventListener('popstate',pop);
            },
            destroy() {
                destroyed = true;
                tracker.abortAll();
                if (click) root.removeEventListener('click',click);
                if (submit) root.removeEventListener('submit',submit);
                if (retryClick) retry.removeEventListener('click',retryClick);
                if (pop) window.removeEventListener('popstate',pop);
            },
        };
    });
}
