import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { readFile, mkdir } from 'node:fs/promises';
import { resolve, sep, extname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const root = fileURLToPath(new URL('../../public/', import.meta.url));
const gallery = fileURLToPath(new URL('../../build/ci/modern-gallery/', import.meta.url));
let posted = [];
const server = createServer(async (req, res) => {
    const pathname = new URL(req.url, 'http://localhost').pathname;
    if (pathname === '/gallery-submit' && req.method === 'POST') {
        let body = '';
        for await (const chunk of req) body += chunk;
        posted.push(new URLSearchParams(body));
        res.writeHead(200, {'content-type':'text/html; charset=utf-8'}).end('<p>Submitted</p>');
        return;
    }
    try {
        if (['/light','/dark'].includes(pathname)) {
            const html = (await readFile(resolve(gallery, pathname.slice(1)+'.html'), 'utf8')).replace(/https?:\/\/[^\s"'<>]+(?=\/(?:build-modern|assets)\/)/g, '');
            res.writeHead(200, {'content-type':'text/html; charset=utf-8'}).end(html);
            return;
        }
        const file = resolve(root, '.' + pathname);
        if (!file.startsWith(resolve(root)+sep)) { res.writeHead(404).end(); return; }
        const type = {'.css':'text/css','.js':'text/javascript','.woff2':'font/woff2','.woff':'font/woff','.ttf':'font/ttf'}[extname(file)];
        if (!type) { res.writeHead(404).end(); return; }
        const body = await readFile(file);
        res.writeHead(200, {'content-type':type}).end(body);
    } catch (error) {
        if (error.code !== 'ENOENT') console.error('Gallery server:', pathname, error);
        if (!res.headersSent) res.writeHead(error.code === 'ENOENT' ? 404 : 500).end();
        else res.destroy(error);
    }
});
await new Promise(resolve => server.listen(0,'127.0.0.1',resolve));
const origin = 'http://127.0.0.1:'+server.address().port;
let browser;
try {
    browser = await chromium.launch();
    await mkdir(gallery, { recursive:true });
    for (const theme of ['light','dark']) {
        for (const width of [320,375,768,1280]) {
            const page = await browser.newPage({ viewport:{ width, height:900 } });
            const errors = [];
            page.on('pageerror', e => errors.push(e.message));
            await page.goto(origin+'/'+theme);
            await page.locator('.ui-button').first().waitFor();
            await page.waitForFunction(() => getComputedStyle(document.querySelector('.ui-button')).minHeight === '44px');
            await page.evaluate(() => document.fonts.ready);
            assert.equal(await page.locator('html').getAttribute('dir'),'rtl');
            assert.equal(await page.locator('body').getAttribute('data-theme'),theme);
            assert.equal(await page.getByTestId('status').textContent(),'فعال');
            assert.equal(await page.locator('#field-name').inputValue(),'');
            assert.equal(await page.locator('#field-name').getAttribute('aria-describedby'),'field-name-hint field-name-error');
            assert.equal(await page.locator('#field-name').getAttribute('aria-invalid'),'true');
            assert.equal(await page.locator('#field-description').inputValue(),'<script>not executable</script>');
            assert.equal(await page.locator('script').filter({hasText:'not executable'}).count(),0);
            assert.equal(await page.getByText('secret',{exact:true}).count(),0);
            assert.equal(await page.locator('#gallery-otp').getAttribute('autocomplete'),'one-time-code');
            await page.waitForFunction(() => /^\d{2}:\d{2}$/.test(document.querySelector('[data-ui-countdown] time').textContent));
            const geometry = await page.evaluate(() => ({
                width:document.documentElement.clientWidth,
                scroll:document.documentElement.scrollWidth,
                table:document.querySelector('.ui-table-scroll').scrollWidth,
                tableBox:document.querySelector('.ui-table-scroll').clientWidth,
                surface:getComputedStyle(document.querySelector('.ui-card')).backgroundColor,
            }));
            assert.ok(geometry.scroll <= geometry.width + 1, JSON.stringify({theme,width,geometry}));
            if (width === 320) assert.ok(geometry.table > geometry.tableBox);
            assert.equal(geometry.surface, theme==='dark'?'rgb(30, 41, 59)':'rgb(255, 255, 255)');
            await page.keyboard.press('Tab');
            assert.ok(await page.evaluate(() => document.activeElement.matches(':focus-visible')));
            assert.deepEqual(errors, []);
            await page.screenshot({path:resolve(gallery,theme+'-'+width+'.png'),fullPage:true});
            if (theme==='light' && width===375) {
                await page.locator('#field-name').fill('نمونه');
                await page.getByLabel('تأیید می‌کنم.').check();
                await page.locator('#gallery-otp').fill('123456');
                await Promise.all([page.waitForURL('**/gallery-submit'),page.getByRole('button',{name:'رد',exact:true}).click()]);
                assert.equal(posted.at(-1).get('accept'),'0');
                assert.equal(posted.at(-1).get('acknowledge'),'1');
            }
            await page.close();
        }
    }
    console.log('Blade gallery: 8 RTL/theme/viewport cases, field semantics, escaping, focus, table overflow and native submitter passed');
} finally { await browser?.close(); await new Promise(resolve => server.close(resolve)); }
