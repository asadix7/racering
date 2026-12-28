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
    const disconnected = () => status('اتصال بلادرنگ قطع است؛ به‌روزرسانی دستی در دسترس است.');
    const stateChanged = state => { if (state.current !== 'connected') disconnected(); };
    function subscribe(name, event, scope) {
        const channel = client.subscribe(name);
        const onEvent = data => { if (data?.refresh === true) schedule(scope); };
        const onSubscribed = () => {
            status('متصل؛ اطلاعات به‌صورت خودکار تازه می‌شود.');
            schedule(scope);
        };
        subscriptions.push({ name, channel, onEvent, onSubscribed, event });
        channel.bind(event, onEvent);
        channel.bind('pusher:subscription_succeeded', onSubscribed);
        channel.bind('pusher:subscription_error', disconnected);
        if (channel.subscribed) onSubscribed();
    }
    disconnected();
    if (client && /^[0-9A-HJKMNP-TV-Z]{26}$/i.test(teamId ?? '')) {
        try {
            client.connection.bind('state_change', stateChanged);
            subscribe('teams.public.' + teamId, 'teams.public.updated', 'snapshot');
            if (/^[1-9][0-9]*$/.test(userId ?? '')) {
                subscribe('private-App.Models.User.' + userId, 'teams.updated', 'header');
            }
        } catch {
            disconnected();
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
            for (const { name, channel, onEvent, onSubscribed, event } of subscriptions) {
                channel.unbind(event, onEvent);
                channel.unbind('pusher:subscription_succeeded', onSubscribed);
                channel.unbind('pusher:subscription_error', disconnected);
                // The header owns a subscription to the same private inbox.
                if (!sharedConnection || !name.startsWith('private-')) client.unsubscribe(name);
            }
            if (!sharedConnection) client?.disconnect?.();
        },
    };
}
