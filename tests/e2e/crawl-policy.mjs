// Pure classification policy; also exercised by Node's built-in test runner.
export function severity(event, key = '', base = 'http://web:8000') {
    // Only browser-generated connection failures to a different host are diagnostic.
    // An application exception containing a URL, or a same-host socket failure, still blocks.
    const socket = /^console: WebSocket connection to '(wss?:\/\/[^']+)' failed: Error in connection establishment: net::ERR_(?:NAME_NOT_RESOLVED|CONNECTION_REFUSED|CONNECTION_TIMED_OUT|INTERNET_DISCONNECTED|ADDRESS_UNREACHABLE)$/.exec(event);
    if (socket) {
        try {
            if (new URL(socket[1]).hostname !== new URL(base).hostname) return 'warning';
        } catch { /* malformed URL remains blocking */ }
    }
    // Legacy administration pages are desktop-first; keep mobile findings visible.
    if (event === 'page scrolls sideways at 390px' && /^(?:staff|god) \/admin(?:\/|$)/.test(key)) return 'warning';
    if (event.startsWith('external:')) return 'report';
    if (event.startsWith('http ')) {
        const match = /^http (\d+): (.*)$/.exec(event);
        if (!match) return 'blocking';
        const status = Number(match[1]);
        if (status >= 500) return 'blocking';
        if (status === 404 && /(?:\.(?:png|jpe?g|webp|svg|gif|ico)(?:[?&]|$)|^\/identity-media\/)/i.test(match[2])) return 'warning';
        return 'blocking';
    }
    return 'blocking';
}

export function classify(key, event, known, base) {
    const level = severity(event, key, base);
    return level === 'blocking' && (known[key] ?? []).includes(event) ? 'known' : level;
}
