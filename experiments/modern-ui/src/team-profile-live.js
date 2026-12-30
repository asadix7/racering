// Profile-only subscriptions. Public and private events are invalidation hints.
export function mountProfileLive({ client, teamId, userId, refresh, busy, status, delay = 400, sharedConnection = false }) {
    const subscriptions = [];
    let stopped = false, timer = null, pending = null, running = false;
    const schedule = (scope = 'snapshot') => {
        if (stopped) return;
        // A public snapshot also includes the visitor's authorized membership card.
        pending = pending === 'snapshot' || scope === 'snapshot' ? 'snapshot' : 'header';
        if (!running && timer === null) timer = setTimeout(flush, delay);
    };
    async function flush() {
        timer = null;
        if (stopped || !pending) return;
        if (busy()) {
            timer = setTimeout(flush, delay);
            return;
        }
        const scope = pending;
        pending = null;
        running = true;
        try {
            await refresh(scope);
        } finally {
            running = false;
            if (pending && !stopped && timer === null) timer = setTimeout(flush, delay);
        }
    }
    const messages = {
        disconnected: 'اتصال بلادرنگ قطع است؛ به‌روزرسانی دستی در دسترس است.',
        connecting: 'در حال برقراری اتصال بلادرنگ…',
        connected: 'متصل؛ اطلاعات به‌صورت خودکار تازه می‌شود.',
        error: 'خطا در اتصال بلادرنگ؛ به‌روزرسانی دستی در دسترس است.',
    };
    const report = state => { if (!stopped) status(messages[state], state); };
    const ready = new Set(), failed = new Set();
    const expected = /^[1-9][0-9]*$/.test(userId ?? '') ? 2 : 1;
    const subscriptionStatus = () => report(failed.size ? 'error' : ready.size === expected ? 'connected' : 'connecting');
    const stateChanged = ({ current }) => {
        if (current !== 'connected') { ready.clear(); failed.clear(); }
        if (current === 'connected' || current === 'connecting' || current === 'initialized') subscriptionStatus();
        else report(current === 'failed' || current === 'unavailable' ? 'error' : 'disconnected');
    };
    function subscribe(name, event, scope) {
        const channel = client.subscribe(name);
        const onEvent = data => { if (data?.refresh === true) schedule(scope); };
        const onSubscribed = () => {
            ready.add(name); failed.delete(name); subscriptionStatus();
            schedule(scope);
        };
        const onError = () => { ready.delete(name); failed.add(name); subscriptionStatus(); };
        subscriptions.push({ name, channel, onEvent, onSubscribed, onError, event });
        channel.bind(event, onEvent);
        channel.bind('pusher:subscription_succeeded', onSubscribed);
        channel.bind('pusher:subscription_error', onError);
        if (channel.subscribed) onSubscribed();
    }
    report('disconnected');
    if (client && /^[0-9A-HJKMNP-TV-Z]{26}$/i.test(teamId ?? '')) {
        try {
            stateChanged({ current: client.connection.state ?? 'connecting' });
            client.connection.bind('state_change', stateChanged);
            subscribe('teams.public.' + teamId, 'teams.public.updated', 'snapshot');
            if (/^[1-9][0-9]*$/.test(userId ?? '')) {
                subscribe('private-App.Models.User.' + userId, 'teams.updated', 'header');
            }
        } catch {
            report('error');
        }
    }
    return {
        schedule,
        destroy() {
            if (stopped) return;
            stopped = true;
            clearTimeout(timer);
            pending = null;
            client?.connection?.unbind('state_change', stateChanged);
            for (const { name, channel, onEvent, onSubscribed, onError, event } of subscriptions) {
                channel.unbind(event, onEvent);
                channel.unbind('pusher:subscription_succeeded', onSubscribed);
                channel.unbind('pusher:subscription_error', onError);
                // The header owns a subscription to the same private inbox.
                if (!sharedConnection || !name.startsWith('private-')) client.unsubscribe(name);
            }
            if (!sharedConnection) client?.disconnect?.();
        },
    };
}
