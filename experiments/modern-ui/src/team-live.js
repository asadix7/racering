// One existing Pusher client per page. Events are invalidation hints, never data.
export function mountTeamLive(root, { client = window.atoritRealtime?.get(), request = window.fetch.bind(window), delay = 400, patch = (container, fragment) => container.replaceChildren(fragment), blocked = () => false, sanitize } = {}) {
    const user = root.dataset.userId;
    if (!/^\d+$/.test(user ?? '')) return;
    const content = root.querySelector('[data-team-content]');
    const status = root.querySelector('[data-team-status]');
    const manual = root.querySelector('[data-team-refresh]');
    if (!content || !status || !manual) return;
    const index = new URL(root.dataset.indexUrl, window.location.href);
    if (index.origin !== window.location.origin) return;
    const name = 'private-App.Models.User.' + user;
    let channel, timer, busy = false, pending = false, stopped = false, online = false, controller, revision = 0;
    const indicator = root.querySelector('[data-team-connection]');
    const setStatus = (text, state) => {
        status.textContent = text;
        if (indicator) {
            indicator.dataset.teamConnection = state;
            indicator.setAttribute('title', text);
            indicator.setAttribute('aria-label', text);
        }
    };
    const schedule = () => {
        if (stopped) return;
        pending = true;
        revision++;
        if (busy || timer || blocked() || document.visibilityState === 'hidden') return;
        timer = setTimeout(refresh, delay);
    };
    async function refresh() {
        timer = null;
        if (stopped || busy || !pending || blocked() || document.visibilityState === 'hidden') return;
        const startedAt = revision;
        pending = false;
        busy = true;
        manual.setAttribute('aria-busy','true');
        controller = new AbortController();
        setStatus('در حال به‌روزرسانی', 'checking');
        const timeout = setTimeout(() => controller?.abort(), 10000);
        try {
            const url = new URL(window.location.href);
            const options = { credentials: 'same-origin', cache: 'no-store', redirect: 'manual',
                headers: { 'X-Team-Fragment': '1', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal };
            let response = await request(url.href, options);
            if (stopped) return;
            if (response.status === 404 && url.searchParams.has('team')) {
                // Membership lost: immediately remove stale private detail and retrieve only own lists.
                content.replaceChildren();
                url.searchParams.delete('team');
                url.searchParams.delete('members_page');
                response = await request(url.href, options);
                if (stopped) return;
                if (response.ok && response.headers.get('X-Team-Fragment') === '1') {
                    window.history.replaceState(null, '', url.href);
                    manual.href = url.href;
                }
            }
            if (response.status === 401 || response.status === 403 || response.status === 419 || response.status === 404 || response.type === 'opaqueredirect' || response.redirected) {
                content.replaceChildren();
                setStatus('دسترسی پایان یافته؛ صفحه را دوباره باز کنید.', 'error');
                destroy();
                return;
            }
            if (!response.ok || response.headers.get('X-Team-Fragment') !== '1') throw new Error('Invalid refresh response');
            const html = await response.text();
            if (stopped) return;
            // Only the authenticated, same-origin Blade fragment; never execute response scripts.
            if (startedAt !== revision || blocked() || document.visibilityState === 'hidden') { pending = true; return; }
            const template = document.createElement('template');
            template.innerHTML = html;
            template.content.querySelectorAll('script').forEach(node => node.remove());
            const fragment = sanitize ? sanitize(html) : template.content;
            const focused = document.activeElement;
            const focusHref = focused instanceof HTMLAnchorElement && content.contains(focused) ? focused.href : null;
            patch(content, fragment);
            if (focusHref) {
                const equivalent = [...content.querySelectorAll('a[href]')].find(link => link.href === focusHref);
                (equivalent ?? manual).focus({ preventScroll: true });
            }
            setStatus(online ? 'متصل؛ اطلاعات به‌روز است' : 'اطلاعات به‌روز است؛ اتصال بلادرنگ برقرار نیست', online ? 'online' : 'offline');
        } catch {
            if (!stopped) setStatus('به‌روزرسانی ناموفق؛ دوباره تلاش کنید.', 'error');
        } finally {
            clearTimeout(timeout);
            controller = null;
            busy = false;
            manual.removeAttribute('aria-busy');
            if (pending && !stopped) schedule();
        }
    }
    const onEvent = data => { if (data?.refresh === true) schedule(); };
    const onSubscribed = () => { online = true; setStatus('متصل', 'online'); schedule(); };
    const onDisconnected = () => { online = false; setStatus('اتصال بلادرنگ قطع است؛ به‌روزرسانی دستی در دسترس است.', 'offline'); };
    const onState = state => { if (state.current !== 'connected') onDisconnected(); };
    const onManual = event => { event.preventDefault(); schedule(); };
    const onVisible = () => { if (document.visibilityState === 'visible') schedule(); };
    const onIdle = () => { if (pending && !blocked()) schedule(); };
    const resumeAfterFocus = () => queueMicrotask(onIdle);
    const onPageShow = event => { if (event.persisted) window.location.reload(); };
    function destroy(event) {
        if (stopped) return;
        stopped = true;
        manual.removeAttribute('aria-busy');
        clearTimeout(timer);
        controller?.abort();
        channel?.unbind('teams.updated', onEvent);
        channel?.unbind('pusher:subscription_succeeded', onSubscribed);
        channel?.unbind('pusher:subscription_error', onDisconnected);
        client?.connection?.unbind('state_change', onState);
        if (channel) client.unsubscribe(name);
        manual.removeEventListener('click', onManual);
        document.removeEventListener('visibilitychange', onVisible);
        document.removeEventListener('atorit:mutation:after', onIdle);
        document.removeEventListener('close', onIdle, true);
        document.removeEventListener('toggle', onIdle, true);
        document.removeEventListener('focusout', resumeAfterFocus);
        window.removeEventListener('online', schedule);
        window.removeEventListener('pagehide', destroy);
        // Retain the restoration listener only for an actual pagehide.
        if (event?.type !== 'pagehide') window.removeEventListener('pageshow', onPageShow);
    }
    manual.addEventListener('click', onManual);
    document.addEventListener('visibilitychange', onVisible);
    document.addEventListener('atorit:mutation:after', onIdle);
    document.addEventListener('close', onIdle, true);
    document.addEventListener('toggle', onIdle, true);
    document.addEventListener('focusout', resumeAfterFocus);
    window.addEventListener('online', schedule);
    window.addEventListener('pagehide', destroy);
    window.addEventListener('pageshow', onPageShow);
    onDisconnected();
    try {
        if (client) {
            channel = client.subscribe(name);
            channel.bind('teams.updated', onEvent);
            channel.bind('pusher:subscription_succeeded', onSubscribed);
            channel.bind('pusher:subscription_error', onDisconnected);
            client.connection.bind('state_change', onState);
            if (channel.subscribed) onSubscribed();
        }
    } catch { onDisconnected(); }
    return destroy;
}
