// Pure classification policy; also exercised by Node's built-in test runner.
export function severity(event) {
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

export function classify(key, event, known) {
    const level = severity(event);
    return level === 'blocking' && (known[key] ?? []).includes(event) ? 'known' : level;
}
