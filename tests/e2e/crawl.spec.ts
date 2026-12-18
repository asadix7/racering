import { expect, test } from '@playwright/test';
import fs from 'node:fs';
import { as, Role } from './helpers';
import { CRAWL, featureOf } from './urls';
import { classify } from './crawl-policy.mjs';

const known = JSON.parse(fs.readFileSync('/e2e/crawl-known.json', 'utf8')).entries as Record<string, string[]>;
const base = process.env.BASE_URL!;
const origin = new URL(base).origin;
const normalize = (text: string) => text
    .split(base).join('')
    .replace(/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/g, '{uuid}')
    .replace(/([?&](?:id|v|t|_)=)[\w.-]+/g, '$1{v}')
    .replace(/\b\d{10,13}\b/g, '{time}')
    .replace(/\s+/g, ' ')
    .slice(0, 220);

type Finding = { role: string; path: string; feature: string; event: string; severity: string };
const reportPath = '/run-dir/crawl-report.json';

test('@INF-07 console and network crawl', async ({ browser }, testInfo) => {
    test.setTimeout(15 * 60_000);
    const findings: Finding[] = [];
    const visited: string[] = [];
    const writeReport = () => {
        const counts = Object.fromEntries(['blocking', 'known', 'warning', 'report'].map(level => [level, findings.filter(f => f.severity === level).length]));
        const unresolved = new Set(findings.filter(f => f.severity === 'known').map(f => f.role + ' ' + f.path + '\n' + f.event));
        const resolvedCandidates = Object.entries(known).flatMap(([key, events]) => visited.includes(key) ? events.filter(event => !unresolved.has(key + '\n' + event)).map(event => ({ key, event })) : []);
        fs.writeFileSync(reportPath, JSON.stringify({ visited: visited.length, expected: Object.values(CRAWL).flat().length, counts, findings, resolvedCandidates }, null, 2) + '\n');
    };
    try {
        for (const [role, paths] of Object.entries(CRAWL)) {
            const { context, page } = await as(browser, role as Role);
            let found = new Set<string>();
            let listening = false;
            const add = (line: string) => { if (listening) found.add(normalize(line)); };
            page.on('pageerror', error => add('exception: ' + error.message.split('\n')[0]));
            page.on('console', message => {
                if (message.type() === 'error' && !message.text().startsWith('Failed to load resource')) add('console: ' + message.text().split('\n')[0]);
            });
            page.on('response', response => {
                if (new URL(response.url()).origin === origin && response.status() >= 400) add('http ' + response.status() + ': ' + response.url());
            });
            page.on('request', request => {
                const url = new URL(request.url());
                if (/^https?:$/.test(url.protocol) && url.origin !== origin) add('external: ' + url.host + url.pathname);
            });
            page.on('requestfailed', request => {
                const url = new URL(request.url());
                const error = request.failure()?.errorText ?? 'unknown';
                // Navigating away cancels in-flight requests; outside requests are intentionally blocked.
                if (url.origin === origin && error !== 'net::ERR_ABORTED') add('request failed: ' + request.url() + ' (' + error + ')');
            });
            page.on('dialog', dialog => {
                add('dialog: ' + dialog.message());
                dialog.dismiss().catch(() => {});
            });
            try {
                for (const path of paths) {
                    await page.setViewportSize({ width: 1440, height: 900 });
                    found = new Set();
                    listening = true;
                    try {
                        const response = await page.goto(path, { waitUntil: 'load' });
                        if (!response) add('navigation failed: no response');
                        const final = new URL(page.url()).pathname;
                        if (final !== new URL(path, base).pathname) add('redirected to ' + final);
                        if (response && response.status() < 400) {
                            if (await page.evaluate(() => document.documentElement.dir) !== 'rtl') add('html dir is not rtl');
                            await page.setViewportSize({ width: 390, height: 844 });
                            await page.evaluate(() => new Promise<void>(resolve => requestAnimationFrame(() => requestAnimationFrame(() => resolve()))));
                            const overflow = await page.evaluate(() => {
                                window.scrollTo(-100000, 0);
                                const left = Math.abs(window.scrollX);
                                window.scrollTo(100000, 0);
                                const right = Math.abs(window.scrollX);
                                window.scrollTo(0, 0);
                                return Math.max(left, right) > 1;
                            });
                            if (overflow) add('page scrolls sideways at 390px');
                        }
                        // Retain a bounded observation window for asynchronous requests.
                        await page.waitForLoadState('networkidle', { timeout: 5000 }).catch(() => {});
                    } catch (error) {
                        add('navigation failed: ' + (error as Error).message.split('\n')[0]);
                    } finally {
                        listening = false;
                        const key = role + ' ' + path;
                        visited.push(key);
                        for (const event of [...found].sort()) findings.push({ role, path, feature: featureOf(path), event, severity: classify(key, event, known, base) });
                        writeReport();
                    }
                }
            } finally {
                await context.close();
            }
        }
    } finally {
        writeReport();
        await testInfo.attach('crawl-report', { path: reportPath, contentType: 'application/json' });
    }
    expect(visited.length, 'All role/page combinations must be visited').toBe(Object.values(CRAWL).flat().length);
    const blocking = findings.filter(f => f.severity === 'blocking');
    expect(blocking.map(f => f.role + ' ' + f.path + ': ' + f.event), 'New blocking browser findings; see crawl-report.json').toEqual([]);
});
