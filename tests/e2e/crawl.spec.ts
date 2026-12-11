import { expect, test } from '@playwright/test';
import fs from 'node:fs';
import { as, Role } from './helpers';
import { CRAWL, featureOf } from './urls';

// Records what is wrong on every page, per role, and compares it with tests/__snapshots__/console.json.
const SNAPSHOT = '/snapshots/console.json';

const normalize = (text: string) => text
    .split(process.env.BASE_URL!).join('')
    .replace(/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/g, '{uuid}')
    .replace(/([?&](?:id|v|t|_)=)[\w.-]+/g, '$1{v}')
    .replace(/\b\d{10,13}\b/g, '{time}')
    .replace(/\s+/g, ' ')
    .slice(0, 220);

test('@INF-07 console and network crawl', async ({ browser }, testInfo) => {
    test.setTimeout(15 * 60_000);
    const results: Record<string, string[]> = {};

    for (const [role, paths] of Object.entries(CRAWL)) {
        const { context, page } = await as(browser, role as Role);
        let found = new Set<string>();
        const own = new URL(process.env.BASE_URL!).host;
        // Messages are only collected while a page is open, not while moving to the next one.
        let listening = false;
        // Pusher is an outside service with random URLs and retry timing, so it cannot be compared between runs.
        const add = (line: string) => listening && !/pusher/i.test(line) && found.add(normalize(line));

        page.on('pageerror', error => add(`exception: ${error.message.split('\n')[0]}`));
        // "Failed to load resource" repeats what the response and request handlers already record.
        page.on('console', message => {
            if (message.type() === 'error' && !message.text().startsWith('Failed to load resource')) add(`console: ${message.text().split('\n')[0]}`);
        });
        page.on('response', response => {
            if (response.status() >= 400) add(`http ${response.status()}: ${response.url()}`);
        });
        page.on('request', request => {
            const url = new URL(request.url());
            if (/^https?:$/.test(url.protocol) && url.host !== own) add(`external: ${url.host}${url.pathname}`);
        });
        page.on('dialog', dialog => {
            add(`dialog: ${dialog.message()}`);
            dialog.dismiss().catch(() => {});
        });

        for (const path of paths) {
            await page.setViewportSize({ width: 1440, height: 900 });
            found = new Set();
            listening = true;
            try {
                const response = await page.goto(path, { waitUntil: 'load' });
                await page.waitForLoadState('networkidle', { timeout: 5000 }).catch(() => {});
                const final = new URL(page.url()).pathname;
                if (final !== new URL(path, process.env.BASE_URL).pathname) add(`redirected to ${final}`);
                if (response && response.status() < 400) {
                    if (await page.evaluate(() => document.documentElement.dir) !== 'rtl') add('html dir is not rtl');
                    await page.setViewportSize({ width: 390, height: 844 });
                    await page.waitForTimeout(300);
                    // What the user can actually scroll to: html/body may hide sideways overflow.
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
            } catch (error) {
                add(`navigation failed: ${(error as Error).message.split('\n')[0]}`);
            }
            listening = false;
            results[`${role} ${path}`] = [...found].sort();
        }
        await context.close();
    }

    const previous = fs.existsSync(SNAPSHOT) ? JSON.parse(fs.readFileSync(SNAPSHOT, 'utf8')).data : null;
    const keys = new Set([...Object.keys(results), ...Object.keys(previous ?? {})]);
    const changed = [...keys].filter(key => JSON.stringify(previous?.[key]) !== JSON.stringify(results[key]));
    const text = (features: string[]) => JSON.stringify({ features, data: results }, null, 2) + '\n';
    const all = [...new Set(Object.keys(results).map(key => featureOf(key.split(' ')[1])))].sort();

    if (!previous || testInfo.config.updateSnapshots === 'all' || testInfo.config.updateSnapshots === 'changed') {
        fs.writeFileSync(SNAPSHOT, text(all));
        fs.rmSync(`${SNAPSHOT}.new`, { force: true });
        return;
    }
    if (!changed.length) {
        fs.rmSync(`${SNAPSHOT}.new`, { force: true });
        return;
    }
    fs.writeFileSync(`${SNAPSHOT}.new`, text([...new Set(changed.map(key => featureOf(key.split(' ')[1])))].sort()));
    const lines = changed.flatMap(key => {
        const before = new Set<string>(previous[key] ?? []);
        const after = new Set<string>(results[key] ?? []);
        return [
            ...[...after].filter(item => !before.has(item)).map(item => `+ ${key}: ${item}`),
            ...[...before].filter(item => !after.has(item)).map(item => `- ${key}: ${item}`),
        ];
    });
    expect(lines, 'Snapshot "console" changed (accept with bin/impact accept console)').toEqual([]);
});
