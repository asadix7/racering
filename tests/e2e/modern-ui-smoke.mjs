import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { resolve, sep, extname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const root = fileURLToPath(new URL('../../experiments/modern-ui/dist/', import.meta.url));
const server = createServer(async (req, res) => {
    const pathname = new URL(req.url, 'http://localhost').pathname;
    const file = resolve(root, '.' + (pathname === '/' ? '/index.html' : pathname));
    if (!file.startsWith(resolve(root) + sep)) {
        res.writeHead(404).end();
        return;
    }
    try {
        const type = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css' }[extname(file)];
        if (!type) { res.writeHead(404).end(); return; }
        res.writeHead(200, { 'content-type': type }).end(await readFile(file));
    } catch {
        res.writeHead(404).end();
    }
});
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
let browser;
try {
    browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('http://127.0.0.1:' + server.address().port);
    assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
    const button = page.getByRole('button');
    await button.waitFor();
    await page.waitForFunction(() => document.querySelector('button').getAttribute('aria-expanded') === 'false');
    assert.notEqual(await button.evaluate(element => getComputedStyle(element).backgroundColor), 'rgba(0, 0, 0, 0)');
    const details = page.locator('p[x-show]');
    assert.equal(await details.isVisible(), false);
    await button.click();
    await details.waitFor({ state: 'visible' });
    assert.equal(await button.getAttribute('aria-expanded'), 'true');
    await button.click();
    await details.waitFor({ state: 'hidden' });
    assert.deepEqual(errors, []);
    // Exercise the real compiled admin enhancement without a production route.
    await page.evaluate(() => {
        document.body.classList.add('modern-shell');
        document.body.dataset.theme = 'light';
        const shell = document.createElement('div');
        shell.className = 'ui-admin-shell';
        shell.setAttribute('x-data', 'adminShell');
        shell.innerHTML = '<header class="ui-admin-header"><button type="button" @click="toggleTheme()" :aria-pressed="theme === \'dark\'">تغییر تم</button></header>'
            + '<div class="ui-admin-grid"><aside class="ui-admin-sidebar"><details class="ui-admin-menu" data-admin-menu open><summary>منوی مدیریت</summary><nav>ناوبری</nav></details></aside><div class="ui-admin-content">محتوا</div></div>';
        document.body.replaceChildren(shell);
    });
    const theme = page.getByRole('button', { name: 'تغییر تم' });
    await page.waitForFunction(() => document.querySelector('[data-admin-menu]')?.open === false);
    await page.getByText('منوی مدیریت', { exact: true }).click();
    assert.equal(await page.locator('[data-admin-menu]').evaluate(node => node.open), true);
    await theme.click();
    await page.waitForFunction(() => document.body.dataset.theme === 'dark');
    assert.equal(await theme.getAttribute('aria-pressed'), 'true');
    assert.equal(await page.evaluate(() => localStorage.getItem('atorit.modern-admin.theme')), 'dark');
    await page.setViewportSize({ width: 1280, height: 900 });
    assert.ok(await page.locator('.ui-admin-sidebar').evaluate(node => getComputedStyle(node).position === 'sticky'));
    await page.setViewportSize({ width: 320, height: 800 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1));
    await theme.click();
    await page.waitForFunction(() => document.body.dataset.theme === 'light');
    assert.deepEqual(errors, []);
    console.log('Modern RTL page, prefixed CSS, admin theme and responsive disclosure passed');
} finally {
    if (browser) await browser.close();
    await new Promise(resolve => server.close(resolve));
}
