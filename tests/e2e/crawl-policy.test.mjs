import test from 'node:test';
import assert from 'node:assert/strict';
import { severity, classify } from './crawl-policy.mjs';

test('external requests and optional missing images do not block', () => {
    assert.equal(severity('external: example.com/logo.png'), 'report');
    assert.equal(severity('http 404: /uploads/assets/logo.png'), 'warning');
    assert.equal(severity('http 404: /assets/img/default.jpg&s=200'), 'warning');
});
test('server, application, auth and essential asset failures block', () => {
    for (const event of ['http 500: /logo.png', 'http 404: /assets/js/app.js', 'http 404: /assets/css/app.css', 'http 404: /dashboard', 'http 401: /api/chat/list', 'http 403: /admin', 'exception: broken', 'navigation failed: timeout', 'html dir is not rtl', 'page scrolls sideways at 390px', 'redirected to /login', 'request failed: /app.js', 'dialog: error']) {
        assert.equal(severity(event), 'blocking', event);
    }
});
test('exceptions are exact, scoped to page and role, and never global', () => {
    const known = { 'member /dashboard': ['http 500: /api/old'] };
    assert.equal(classify('member /dashboard', 'http 500: /api/old', known), 'known');
    assert.equal(classify('guest /dashboard', 'http 500: /api/old', known), 'blocking');
    assert.equal(classify('member /dashboard', 'http 500: /api/new', known), 'blocking');
    assert.equal(classify('member /dashboard', 'external: example.com', known), 'report');
});

test('isolated external websocket transport failures warn without a vendor exception', () => {
    const failure = host => "console: WebSocket connection to 'wss://" + host + "/app/?protocol=7' failed: Error in connection establishment: net::ERR_NAME_NOT_RESOLVED";
    assert.equal(classify('member /dashboard', failure('external.example'), {}, 'http://web:8000'), 'warning');
    assert.equal(classify('member /dashboard', failure('web'), {}, 'http://web:8000'), 'blocking');
    assert.equal(severity('exception: external.example socket broke'), 'blocking');
    assert.equal(severity("console: WebSocket connection to 'wss://external.example/app' failed: Error during WebSocket handshake: Unexpected response code: 403"), 'blocking');
});
test('only admin mobile overflow is diagnostic; public pages remain strict', () => {
    const event = 'page scrolls sideways at 390px';
    assert.equal(classify('god /admin/users', event, {}), 'warning');
    assert.equal(classify('staff /admin/home', event, {}), 'warning');
    assert.equal(classify('member /dashboard', event, {}), 'blocking');
    assert.equal(classify('guest /admin/home', event, {}), 'blocking');
    assert.equal(classify('god /admin-other', event, {}), 'blocking');
    assert.equal(classify('god /admin/home', 'http 500: /admin/home', {}), 'blocking');
});
