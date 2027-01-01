import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { readFile, mkdir } from 'node:fs/promises';
import { resolve, sep, extname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const root = fileURLToPath(new URL('../../public/', import.meta.url));
const gallery = fileURLToPath(new URL('../../build/ci/modern-gallery/', import.meta.url));

// Strip only the URL authority, never a path segment such as /build-modern.
// The rendered Blade document is the source of truth for asset filenames.
function localAssetUrls(html) {
    return html.replace(/(["'])https?:\/\/[^/\s"'<>]+(?=\/(?:build-modern|assets)\/)/g, '$1');
}

assert.equal(
    localAssetUrls('<link href="http://localhost:8000/build-modern/assets/app.css"><script src="https://localhost/build-modern/assets/app.js"></script><link href="http://localhost/assets/vendor/font.css">'),
    '<link href="/build-modern/assets/app.css"><script src="/build-modern/assets/app.js"></script><link href="/assets/vendor/font.css">'
);
const manifest = JSON.parse(await readFile(resolve(root, 'build-modern/manifest.json'), 'utf8'));
const entry = manifest['src/app.js'];
assert.ok(entry?.file && entry.css?.length, 'Missing Vite entry or stylesheet');
const assetPaths = [entry.file, ...entry.css].map(file => '/build-modern/' + file);
for (const theme of ['light', 'dark']) {
    const html = localAssetUrls(await readFile(resolve(gallery, theme+'.html'), 'utf8'));
    for (const pathname of assetPaths) {
        assert.ok(html.includes('"' + pathname + '"'), 'Missing rendered asset URL: ' + pathname + ' in ' + theme);
        await readFile(resolve(root, '.' + pathname));
    }
}

let posted = [];
const server = createServer(async (req, res) => {
    let pathname;
    try { pathname = decodeURIComponent(new URL(req.url, 'http://localhost').pathname); }
    catch { res.writeHead(400).end(); return; }
    if (pathname === '/gallery-submit' && req.method === 'POST') {
        let body = '';
        for await (const chunk of req) body += chunk;
        posted.push(new URLSearchParams(body));
        res.writeHead(200, {'content-type':'text/html; charset=utf-8'}).end('<p>Submitted</p>');
        return;
    }
    try {
        // Explicit test-only source modules for exercising real async error handling.
        if (['/test-source/async-forms.js','/test-source/http.js'].includes(pathname)) {
            const source = fileURLToPath(new URL('../../experiments/modern-ui/src/'+pathname.split('/').pop(), import.meta.url));
            res.writeHead(200, {'content-type':'text/javascript; charset=utf-8'}).end(await readFile(source));
            return;
        }
        if (['/light','/dark'].includes(pathname)) {
            const html = localAssetUrls(await readFile(resolve(gallery, pathname.slice(1)+'.html'), 'utf8'));
            res.writeHead(200, {'content-type':'text/html; charset=utf-8'}).end(html);
            return;
        }
        const file = resolve(root, '.' + pathname);
        if (!file.startsWith(resolve(root)+sep)) { res.writeHead(404).end(); return; }
        const type = {'.css':'text/css','.js':'text/javascript','.woff2':'font/woff2','.woff':'font/woff','.ttf':'font/ttf','.svg':'image/svg+xml','.png':'image/png','.jpg':'image/jpeg','.jpeg':'image/jpeg','.webp':'image/webp'}[extname(file)];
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
        for (const width of [320,375,768,1280,1440]) {
            const page = await browser.newPage({ viewport:{ width, height:900 } });
            const errors = [], failedAssets = [], loadedAssets = new Set();
            page.on('pageerror', e => errors.push(e.message));
            page.on('response', response => {
                const pathname = new URL(response.url()).pathname;
                if (assetPaths.includes(pathname) && response.ok()) loadedAssets.add(pathname);
                if (response.status() >= 400 && ['stylesheet','script','font'].includes(response.request().resourceType())) {
                    failedAssets.push(response.status() + ' ' + response.url());
                }
            });
            page.on('requestfailed', request => {
                if (['stylesheet','script','font'].includes(request.resourceType())) {
                    failedAssets.push(request.url() + ' ' + request.failure()?.errorText);
                }
            });
            await page.goto(origin+'/'+theme);
            await page.locator('.ui-button').first().waitFor();
            assert.deepEqual(failedAssets, [], 'Gallery asset load failed: ' + theme + ' ' + width);
            for (const pathname of assetPaths) assert.ok(loadedAssets.has(pathname), 'Asset not loaded: ' + pathname);
            assert.equal(await page.locator('.ui-button').first().evaluate(el => getComputedStyle(el).minHeight), '44px',
                'Compiled component styles not applied: ' + theme + ' ' + width);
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
                overflowing:[...document.querySelectorAll('body *')].filter(el=> {
                    if (el.closest('.ui-table-scroll,[hidden],dialog:not([open])')) return false;
                    const r=el.getBoundingClientRect();
                    return r.width>0 && (r.left < -1 || r.right > document.documentElement.clientWidth+1);
                }).slice(0,12).map(el=>({tag:el.tagName,cls:el.getAttribute('class'),id:el.id,left:Math.round(el.getBoundingClientRect().left),right:Math.round(el.getBoundingClientRect().right)})),
            }));
            assert.ok(geometry.scroll <= geometry.width + 1, JSON.stringify({theme,width,geometry}));
            if (width === 320) assert.ok(geometry.table > geometry.tableBox);
            // Tab strips can scroll internally, but their wrappers must never
            // expand the implicit grid track or escape the interaction card.
            const tabBounds = await page.locator('#interactions .ui-kit-tab-panels').evaluateAll(nodes => nodes.map(node => {
                const card = node.closest('.ui-card').getBoundingClientRect();
                const wrapper = node.getBoundingClientRect();
                const strip = node.querySelector('[role="tablist"]');
                const bounds = strip.getBoundingClientRect();
                return { variant:strip.dataset.variant, contained:wrapper.left >= card.left-1 && wrapper.right <= card.right+1 && bounds.left >= wrapper.left-1 && bounds.right <= wrapper.right+1, scroll:strip.scrollWidth, client:strip.clientWidth };
            }));
            assert.equal(tabBounds.length,4);
            for (const bound of tabBounds) assert.ok(bound.contained, JSON.stringify({theme,width,bound}));
            assert.ok(await page.locator('body').evaluate(el => el.classList.contains('modern-glass')));
            assert.equal(geometry.surface, theme==='dark'?'rgba(24, 25, 28, 0.76)':'rgba(247, 248, 250, 0.8)');
            assert.equal(await page.locator('.ui-card').first().evaluate(el => getComputedStyle(el).borderRadius), '22px');
            assert.equal(await page.locator('.ui-button[data-variant="primary"]').first().evaluate(el => getComputedStyle(el).backgroundColor), theme==='dark'?'rgb(255, 102, 136)':'rgb(206, 0, 53)');
            const samples = page.locator('.gallery-glass-sample');
            assert.equal(await samples.count(),3);
            assert.equal(await samples.first().evaluate(el => getComputedStyle(el).backgroundColor),theme==='dark'?'rgba(255, 255, 255, 0.15)':'rgba(255, 255, 255, 0.3)');
            assert.equal(await samples.first().evaluate(el => getComputedStyle(el).opacity),'1');
            assert.ok(await samples.first().evaluate(el => getComputedStyle(el).backdropFilter.includes('blur(24px)')));
            await page.emulateMedia({ reducedMotion: 'reduce' });
            // The shared reduced-motion rule uses a negligible 0.01ms duration.
            const reducedDurations = await page.locator('.ui-button').first().evaluate(el =>
                getComputedStyle(el).transitionDuration.split(',').map(value => {
                    const duration = value.trim();
                    return parseFloat(duration) * (duration.endsWith('ms') ? 1 : 1000);
                }));
            assert.ok(reducedDurations.length && reducedDurations.every(ms => Number.isFinite(ms) && ms >= 0 && ms <= 0.011),
                JSON.stringify({theme,width,reducedDurations}));
            assert.equal(await page.locator('.ui-kit-skeleton > span:not(.ui-sr-only)').first().evaluate(el => getComputedStyle(el).animationName),'none');
            await page.emulateMedia({ reducedMotion: 'no-preference' });
            await page.locator('#kit [data-icon-rendered="true"] svg').first().waitFor();
            const followPreview = page.getByTestId('follow-preview');
            const followButton = followPreview.getByRole('button');
            await followButton.click();
            assert.equal(await followButton.getAttribute('aria-pressed'),'true');
            assert.equal(await followPreview.locator('[data-follow-count-text]').textContent(),'۱۲۱');
            await followButton.click();
            assert.equal(await followButton.getAttribute('aria-pressed'),'false');
            assert.equal(await followPreview.locator('[data-follow-count-text]').textContent(),'۱۲۰');
            assert.equal(await page.getByTestId('follow-preview-active').getByRole('button').getAttribute('aria-pressed'),'true');
            assert.ok(await page.getByTestId('follow-preview-disabled').getByRole('button').isDisabled());
            assert.equal(await page.getByTestId('follow-preview-guest').getByRole('link').count(),1);
            const shareOpener = page.locator('#gallery-share [data-ui-kit-open]');
            await shareOpener.click();
            const shareDialog = page.locator('#gallery-share-dialog');
            await shareDialog.waitFor({state:'visible'});
            assert.equal(await shareDialog.locator('input[readonly]').inputValue(),'https://example.com/teams/sample');
            await page.evaluate(() => {
                Object.defineProperty(navigator,'clipboard',{configurable:true,value:{writeText:async text=>{window.__shareCopied=text;}}});
            });
            await shareDialog.getByRole('button',{name:'کپی لینک',exact:true}).click();
            await shareDialog.getByText('لینک کپی شد.',{exact:true}).waitFor();
            assert.equal(await page.evaluate(()=>window.__shareCopied),'https://example.com/teams/sample');
            await page.evaluate(() => {
                Object.defineProperty(navigator,'clipboard',{configurable:true,value:{writeText:async()=>{throw new Error('denied');}}});
            });
            await shareDialog.getByRole('button',{name:'کپی لینک',exact:true}).click();
            await shareDialog.getByRole('alert').waitFor();
            assert.ok(await shareDialog.locator('input[readonly]').evaluate(el=>document.activeElement===el && el.selectionEnd===el.value.length));
            await page.keyboard.press('Escape');
            await shareDialog.waitFor({state:'hidden'});
            assert.ok(await shareOpener.evaluate(el=>document.activeElement===el));
            const opener = page.getByRole('button',{name:'عضویت نمونه',exact:true});
            await opener.click();
            const dialog = page.getByRole('dialog',{name:'عضویت نمونه'});
            await dialog.waitFor({state:'visible'});
            assert.equal(await dialog.evaluate(el => el.matches(':modal')),true);
            assert.equal(await dialog.evaluate(el => getComputedStyle(el).animationName),'atorit-sheet-in');
            assert.equal(await dialog.locator('[aria-current="step"]').count(),1);
            await page.keyboard.press('Tab');
            assert.ok(await dialog.evaluate(el => el.contains(document.activeElement)));
            await page.screenshot({path:resolve(gallery,theme+'-'+width+'-sheet.png')});
            await page.keyboard.press('Escape');
            await dialog.waitFor({state:'hidden'});
            assert.ok(await opener.evaluate(el => document.activeElement===el));
            // Pending user dismissal is guarded for Escape, close controls and external forms.
            await opener.click();
            await dialog.waitFor({state:'visible'});
            await dialog.evaluate(el => { el.dataset.uiKitPending='true'; });
            await page.keyboard.press('Escape');
            assert.equal(await dialog.evaluate(el=>el.open),true);
            await dialog.getByRole('button',{name:'بستن',exact:true}).click();
            assert.equal(await dialog.evaluate(el=>el.open),true);
            await dialog.locator('[data-ui-kit-close-status]').waitFor({state:'visible'});
            await dialog.evaluate(el=>{ delete el.dataset.uiKitPending; });
            await page.keyboard.press('Escape');
            await dialog.waitFor({state:'hidden'});
            assert.ok(await opener.evaluate(el=>document.activeElement===el));

            await opener.click();
            await dialog.waitFor({state:'visible'});
            await dialog.evaluate(el=>{
                const form=document.createElement('form');
                form.id='gallery-external-pending-form';
                form.setAttribute('aria-busy','true');
                el.after(form);
                const button=document.createElement('button');
                button.type='submit'; button.setAttribute('form',form.id); button.textContent='external';
                el.append(button);
            });
            await page.keyboard.press('Escape');
            assert.equal(await dialog.evaluate(el=>el.open),true);
            await dialog.evaluate(el=>{
                document.getElementById('gallery-external-pending-form').remove();
                el.querySelector('[form="gallery-external-pending-form"]').remove();
                el.dataset.uiKitDirty='true';
            });
            page.once('dialog',prompt=>prompt.dismiss());
            await page.keyboard.press('Escape');
            assert.equal(await dialog.evaluate(el=>el.open),true);
            page.once('dialog',prompt=>prompt.accept());
            await page.keyboard.press('Escape');
            await dialog.waitFor({state:'hidden'});
            await dialog.evaluate(el=>{delete el.dataset.uiKitDirty;});
            await opener.click();
            await dialog.waitFor({state:'visible'});
            await dialog.evaluate(el=>{el.dataset.uiKitPending='true';el.close();delete el.dataset.uiKitPending;});
            await dialog.waitFor({state:'hidden'});

            const drawerOpener = page.getByRole('button',{name:'جزئیات نمونه',exact:true});
            await drawerOpener.click();
            const drawer = page.getByRole('dialog',{name:'جزئیات نمونه'});
            await drawer.waitFor({state:'visible'});
            await drawer.getByRole('button',{name:'بستن'}).click();
            await drawer.waitFor({state:'hidden'});
            assert.ok(await drawerOpener.evaluate(el => document.activeElement===el));
            await page.keyboard.press('Tab');
            assert.ok(await page.evaluate(() => document.activeElement.matches(':focus-visible')));
            const tabs = page.locator('#demo-segmented-tab-0');
            await tabs.click();
            await tabs.press('ArrowLeft');
            assert.equal(await page.locator('#demo-segmented-tab-1').getAttribute('aria-selected'),'true');
            await page.locator('#demo-segmented-panel-1').waitFor({state:'visible'});
            assert.equal(await page.locator('#demo-segmented-panel-1').isVisible(),true);
            await page.locator('#demo-segmented-panel-0').waitFor({state:'hidden'});
            assert.equal(await page.locator('#demo-segmented-panel-0').isVisible(),false);
            assert.equal(await page.locator('#demo-segmented-tab-1').evaluate(el => el.parentElement.dataset.motionReady),'true');
            await page.locator('#demo-segmented-tab-1').press('Home');
            assert.equal(await tabs.getAttribute('aria-selected'),'true');
            const modalButton = page.getByRole('button',{name:'مودال بزرگ',exact:true});
            await modalButton.click();
            const largeModal = page.getByRole('dialog',{name:'مودال بزرگ'});
            await largeModal.waitFor({state:'visible'});
            assert.equal(await largeModal.getAttribute('data-size'),'lg');
            await page.keyboard.press('Escape');
            await largeModal.waitFor({state:'hidden'});
            assert.ok(await modalButton.evaluate(el => document.activeElement===el));
            const popover = page.getByRole('button',{name:'عملیات نمونه',exact:true});
            await popover.click();
            await page.locator('#demo-actions').waitFor({state:'visible'});
            assert.equal(await page.locator('#demo-actions').isVisible(),true);
            await page.keyboard.press('Escape');
            await page.locator('#demo-actions').waitFor({state:'hidden'});
            assert.equal(await page.locator('#demo-actions').isVisible(),false);
            const disclosure = page.locator('#interactions details').filter({has:page.locator('summary').filter({hasText:'اطلاعات بیشتر'})});
            await disclosure.locator('summary').click();
            assert.equal(await disclosure.evaluate(el => el.open),true);
            await disclosure.locator('summary').click();
            assert.equal(await disclosure.evaluate(el => el.open),false);
            const wizard = page.locator('.ui-kit-wizard');
            const nextStep = wizard.getByRole('button',{name:'مرحله بعد',exact:true});
            assert.equal(await wizard.getAttribute('data-wizard-appearance'),'polished');
            assert.equal(await wizard.locator('[data-wizard-footer]').count(),1);
            assert.ok(await wizard.evaluate(el=>el.scrollWidth<=el.clientWidth+1),'Wizard must fit viewport');
            assert.equal(await wizard.locator('[aria-current="step"]').count(),1);
            await nextStep.click();
            assert.equal(await page.locator('#demo-wizard-step-0').isVisible(),true);
            assert.equal(await page.locator('#demo-wizard-title').evaluate(el=>el.validity.valueMissing),true);
            await page.locator('#demo-wizard-title').fill('آزمایش');
            assert.equal(await page.locator('#demo-wizard-title').evaluate(el=>el.validity.valid),true);
            await nextStep.click();
            await page.locator('#demo-wizard-step-1').waitFor({state:'visible'});
            assert.equal(await page.locator('#demo-wizard-step-1').isVisible(),true);
            assert.equal(await wizard.locator('[aria-current="step"]').textContent().then(s=>s.trim().includes('تأیید')),true);
            await page.locator('#demo-switch').check();
            assert.equal(await page.locator('#demo-switch').isChecked(),true);
            await page.locator('#demo-file').setInputFiles({name:'sample.png',mimeType:'image/png',buffer:Buffer.from('sample')});
            assert.equal(await page.locator('.ui-kit-upload').filter({has:page.locator('#demo-file')}).locator('[aria-live]').textContent(),'sample.png');
            await wizard.getByRole('button',{name:'مرحله قبل',exact:true}).click();
            await page.locator('#demo-wizard-step-0').waitFor({state:'visible'});
            assert.equal(await page.locator('#demo-wizard-title').inputValue(),'آزمایش');
            await nextStep.click();
            await page.locator('#demo-wizard-step-1').waitFor({state:'visible'});
            assert.equal(await page.locator('#demo-switch').isChecked(),true);
            assert.equal(await page.locator('#demo-file').evaluate(el=>el.files[0]?.name),'sample.png');
            await wizard.getByRole('button',{name:'عبور از مرحله',exact:true}).click();
            await page.locator('#demo-wizard-step-2').waitFor({state:'visible'});
            assert.equal(await wizard.locator('[aria-current="step"]').count(),1);
            assert.equal(await page.locator('#gallery-wizard-form').evaluate(form=>new FormData(form).get('demo_title')),'آزمایش');
            await page.locator('#demo-wizard-title').evaluate(el=>{el.setAttribute('aria-invalid','true');el.form.dispatchEvent(new CustomEvent('atorit:form-errors'));});
            await page.locator('#demo-wizard-step-0').waitFor({state:'visible'});
            await page.waitForFunction(()=>document.activeElement === document.getElementById('demo-wizard-title'));
            assert.equal(await page.locator('#demo-wizard-title').evaluate(el=>document.activeElement===el),true);
            await page.locator('#demo-wizard-title').evaluate(el=>el.removeAttribute('aria-invalid'));
            await nextStep.click();
            await page.locator('#demo-wizard-step-1').waitFor({state:'visible'});
            await nextStep.click();
            await page.locator('#demo-wizard-step-2').waitFor({state:'visible'});
            // A branch excludes only declared steps and removes their values from submission.
            await wizard.evaluate(el=>el.dispatchEvent(new CustomEvent('atorit:wizard:branch',{detail:{excluded:[1,2,99]}})));
            assert.equal(await page.locator('#demo-file').isDisabled(),true);
            assert.equal(await page.locator('#gallery-wizard-form').evaluate(form=>new FormData(form).has('demo_file')),false);
            await wizard.getByRole('button',{name:'مرحله قبل',exact:true}).click();
            await page.locator('#demo-wizard-step-0').waitFor({state:'visible'});
            await nextStep.click();
            await page.locator('#demo-wizard-step-2').waitFor({state:'visible'});
            await wizard.evaluate(el=>el.dispatchEvent(new CustomEvent('atorit:wizard:branch',{detail:{excluded:[]}})));
            assert.equal(await page.locator('#demo-file').isDisabled(),false);
            assert.equal(await page.locator('#demo-file').evaluate(el=>el.files[0]?.name),'sample.png');
            await wizard.getByRole('button',{name:'مرحله قبل',exact:true}).click();
            await page.locator('#demo-wizard-step-1').waitFor({state:'visible'});
            await page.locator('#gallery-wizard-form').evaluate(form=>form.setAttribute('aria-busy','true'));
            await nextStep.click();
            assert.equal(await page.locator('#demo-wizard-step-1').isVisible(),true);
            await page.locator('#gallery-wizard-form').evaluate(form=>form.removeAttribute('aria-busy'));
            await nextStep.click();
            await page.locator('#demo-wizard-step-2').waitFor({state:'visible'});
            await wizard.screenshot({path:resolve(gallery,theme+'-'+width+'-wizard.png')});
            await wizard.getByRole('button',{name:'پایان نمونه',exact:true}).click();
            await page.locator('.ui-kit-toast').waitFor({state:'visible'});
            await page.getByRole('button',{name:'بستن اعلان'}).click();
            await page.locator('.ui-kit-toast').waitFor({state:'hidden'});
            for (const id of ['demo-line-chart','demo-bar-chart']) {
                await page.locator('#'+id+' canvas').waitFor({state:'visible'});
                assert.ok(await page.locator('#'+id+' canvas').evaluate(el => el.width > 0 && el.height > 0));
                assert.equal(await page.locator('#'+id+' tbody tr').count(),3);
            }
            const grouped = page.locator('#gallery-grouped-menu');
            assert.equal(await grouped.locator('a[aria-current="page"]').count(),1);
            const financeGroup = grouped.locator('details').filter({hasText:'مالی نمونه'});
            assert.equal(await financeGroup.evaluate(el=>el.open),false);
            await financeGroup.locator('summary').click();
            assert.equal(await financeGroup.evaluate(el=>el.open),true);
            await financeGroup.locator('summary').click();
            assert.equal(await page.locator('#gallery-journal article').count(),1);
            const publicSamples = page.locator('#public-compositions');
            const editor=publicSamples.locator('[data-image-editor]').filter({has:page.locator('#gallery-cover')});
            const png=await page.evaluate(()=>{const c=document.createElement('canvas');c.width=1000;c.height=600;const ctx=c.getContext('2d');ctx.fillStyle='#c90036';ctx.fillRect(0,0,1000,600);return c.toDataURL('image/png').split(',')[1];});
            await page.locator('#gallery-cover').setInputFiles({name:'cover.png',mimeType:'image/png',buffer:Buffer.from(png,'base64')});
            await editor.locator('.ui-image-preview img').waitFor({state:'visible'});
            await editor.getByRole('button',{name:'تنظیم برش',exact:true}).click();
            await editor.locator('#gallery-cover-crop-y').fill('80');
            await editor.getByRole('button',{name:'اعمال برش',exact:true}).click();
            await page.waitForFunction(()=>{const el=document.querySelector('#gallery-cover');return el.files.length===1 && el.validity.valid && el.getAttribute('aria-busy')==='false';});
            const dimensions=await page.locator('#gallery-cover').evaluate(async el=>{const b=await createImageBitmap(el.files[0]);const result=[b.width,b.height];b.close();return result;});
            assert.ok(Math.abs(dimensions[0]/dimensions[1]-3)<.02);
            await editor.getByRole('button',{name:'لغو انتخاب',exact:true}).click();
            assert.equal(await page.locator('#gallery-cover').evaluate(el=>el.files.length),0);
            await page.locator('#gallery-cover').setInputFiles({name:'bad.png',mimeType:'image/png',buffer:Buffer.from('invalid')});
            await editor.getByRole('alert').waitFor({state:'visible'});
            assert.equal(await page.locator('#gallery-cover').evaluate(el=>el.validity.valid),false);
            // Reopen the picker after a rejected file; picking the same filename must work.
            const pickerPromise=page.waitForEvent('filechooser');
            await editor.locator('.ui-image-choose').click();
            const retryFilePicker=await pickerPromise;
            await retryFilePicker.setFiles({name:'bad.png',mimeType:'image/png',buffer:Buffer.from(png,'base64')});
            await page.waitForFunction(()=>{const el=document.querySelector('#gallery-cover');return el.files.length===1 && el.validity.valid && el.getAttribute('aria-busy')==='false';});
            await editor.getByRole('button',{name:'لغو انتخاب',exact:true}).click();
            assert.equal(await page.locator('#gallery-cover').evaluate(el=>el.files.length),0);
            if(width===375) {
                const result=await page.evaluate(async()=>{
                    const {mountAsyncForms}=await import('/test-source/async-forms.js');
                    const {HttpError}=await import('/test-source/http.js');
                    const root=document.createElement('div');
                    root.innerHTML='<form method="post" action="/gallery-submit" data-async-form data-clear-field-errors><div class="ui-field"><input name="username" value="old"></div><div class="ui-field"><input name="name" value="old-name"></div><button type="submit">Submit</button></form>';
                    document.body.append(root);
                    let rejectRequest;
                    const mounted=mountAsyncForms(root,{client:{post:()=>new Promise((resolve,reject)=>{rejectRequest=reject;})},busy:()=>false,eligible:()=>true,refresh:async()=>true,clearPrivate:()=>{}});
                    const form=root.querySelector('form'), username=form.elements.namedItem('username'), name=form.elements.namedItem('name');
                    const invalid=()=>new HttpError('old recipient error',{status:422,errors:{username:['old recipient error'],name:['other error']}});
                    const response=()=>new Promise(resolve=>form.addEventListener('atorit:form-errors',resolve,{once:true}));
                    const edit=()=>{username.value='new';username.dispatchEvent(new Event('input',{bubbles:true}));};
                    try {
                        let done=response();form.requestSubmit();rejectRequest(invalid());await done;await Promise.resolve();
                        const before=Boolean(username.dataset.asyncErrorId && name.dataset.asyncErrorId)
                            && root.querySelector('[data-field-summary]').firstChild.textContent==='لطفاً موارد زیر را اصلاح کنید.';
                        edit();
                        const isolated=!username.dataset.asyncErrorId && Boolean(name.dataset.asyncErrorId) && !root.textContent.includes('old recipient error') && root.textContent.includes('other error');
                        done=response();form.requestSubmit();edit();rejectRequest(invalid());await done;await Promise.resolve();
                        const staleIgnored=!username.dataset.asyncErrorId && Boolean(name.dataset.asyncErrorId) && !root.textContent.includes('old recipient error');
                        return {before,isolated,staleIgnored};
                    } finally {mounted.destroy();root.remove();}
                });
                assert.deepEqual(result,{before:true,isolated:true,staleIgnored:true});
            }
            assert.equal(await publicSamples.locator('.ui-discovery-card--arena').count(),3);
            const arenaCard=publicSamples.locator('.ui-discovery-card--arena').first();
            const cover=arenaCard.locator('.ui-kit-cover');
            const strip=arenaCard.locator('.ui-discovery-card-footer');
            assert.ok(await arenaCard.evaluate(el=>{
                const card=el.getBoundingClientRect(), footer=el.querySelector('.ui-discovery-card-footer').getBoundingClientRect();
                const css=getComputedStyle(el);
                return Math.abs(footer.left-card.left-parseFloat(css.borderLeftWidth))<1.5 &&
                    Math.abs(card.right-footer.right-parseFloat(css.borderRightWidth))<1.5;
            }),'Arena card footer must reach both inner edges');
            await arenaCard.hover();
            assert.equal(await arenaCard.evaluate(el=>getComputedStyle(el).transform),'none');
            assert.equal(await cover.evaluate(el=>el.querySelector('img') ? getComputedStyle(el.querySelector('img')).transform : 'none'),'none');
            await strip.hover();
            assert.ok(await cover.evaluate(el=>Math.abs(el.clientWidth/el.clientHeight-16/9)<.04));
            const heart=arenaCard.locator('[data-follow-presentation="heart"] button');
            await heart.click();
            assert.equal(await heart.getAttribute('aria-pressed'),'true');
            assert.equal(await arenaCard.locator('[data-follow-count-text]').textContent(),'۱۳');
            await heart.click();
            assert.equal(await heart.getAttribute('aria-pressed'),'false');
            assert.equal(await publicSamples.locator('[data-button-size="icon"]').evaluate(el=>el.getBoundingClientRect().width),44);
            const picker = page.locator('#gallery-team-first');
            await picker.fill('پارس');
            await page.locator('#gallery-team-first-options [role="option"]').waitFor({state:'visible'});
            assert.equal(await page.locator('#gallery-team-first-options [role="option"]').count(),1);
            await picker.press('ArrowDown');
            await picker.press('Enter');
            assert.equal(await picker.inputValue(),'پارس');
            assert.equal(await publicSamples.locator('input[type="hidden"][name="first"]').inputValue(),'pars');
            await picker.fill('نام ناموجود');
            await page.locator('#gallery-team-first').evaluate(el=>el.dispatchEvent(new Event('input',{bubbles:true})));
            await page.waitForFunction(()=>document.querySelector('#gallery-team-first').closest('.ui-team-picker').querySelector('input[type="hidden"]').value==='');
            await picker.press('Escape');
            assert.equal(await picker.getAttribute('aria-expanded'),'false');
            const context = page.locator('#gallery-team-context [data-team-context-picker]');
            await context.locator('summary').click();
            const contextOptions=context.locator('#gallery-context-picker-options');
            await contextOptions.waitFor({state:'visible'});
            assert.equal(await contextOptions.locator('[aria-current="true"]').count(),1);
            assert.equal(await contextOptions.locator('a[href="#gallery-context-pars"]').count(),1);
            await page.keyboard.press('Escape');
            assert.equal(await context.locator('details').evaluate(el=>el.open),false);
            assert.equal(await context.locator('summary').evaluate(el=>document.activeElement===el),true);
            assert.equal(await page.locator('#gallery-context-aria').getAttribute('data-selected'),'true');
            assert.equal(await page.locator('#gallery-context-pars').getAttribute('data-selected'),'false');
            assert.equal(await page.locator('#gallery-context-pars').getByText('نقش شما:',{exact:false}).count(),0);
            const detailTrigger=page.getByRole('button',{name:'جزئیات تراکنش نمونه',exact:true});
            await detailTrigger.click();
            const detail=page.locator('#gallery-record-detail');
            await detail.waitFor({state:'visible'});
            await detail.getByRole('button',{name:'بستن جزئیات',exact:true}).click();
            await detail.waitFor({state:'hidden'});
            assert.ok(await detailTrigger.evaluate(el=>document.activeElement===el));
            // Exercise the actual shared hero with abstract and high-contrast artwork.
            const cinematic = page.locator('#gallery-cinematic-profile');
            const heroState = await cinematic.evaluate(root => {
                const stage = root.querySelector('.ui-kit-hero-stage');
                const cover = root.querySelector('.ui-kit-hero-cover');
                const heading = root.querySelector('.ui-profile-title');
                const value = root.querySelector('.ui-kit-value');
                const style = getComputedStyle(root);
                const bounds = root.getBoundingClientRect();
                return {
                    background:getComputedStyle(stage).backgroundColor,
                    mask:getComputedStyle(cover).maskImage,
                    composite:getComputedStyle(cover).maskComposite,
                    heading:getComputedStyle(heading).color,
                    value:getComputedStyle(value).color,
                    ink:style.getPropertyValue('--ui-text').trim(),
                    supportsMask:CSS.supports('mask-composite:intersect'),
                    overflow:[heading,...root.querySelectorAll('.ui-kit-stat,.ui-kit-actions')].some(el => {
                        const r=el.getBoundingClientRect();
                        return r.left<bounds.left-1||r.right>bounds.right+1;
                    }),
                    overlay:getComputedStyle(stage,'::after').backgroundImage,
                };
            });
            assert.equal(heroState.background,'rgba(0, 0, 0, 0)');
            assert.equal(heroState.heading,theme==='dark'?'rgb(247, 247, 247)':'rgb(24, 29, 39)');
            assert.equal(heroState.value,heroState.heading);
            assert.equal(heroState.overflow,false,JSON.stringify({theme,width,heroState}));
            if (heroState.supportsMask) {
                assert.ok(heroState.mask.includes('linear-gradient'));
                assert.ok(heroState.composite.includes('intersect'));
                assert.equal(heroState.overlay,'none');
            }
            await cinematic.evaluate(root => {
                const canvas=document.createElement('canvas');
                canvas.width=1200;canvas.height=600;
                const context=canvas.getContext('2d');
                const colors=context.createLinearGradient(0,0,1200,600);
                colors.addColorStop(0,'#ffffff');colors.addColorStop(.45,'#e30039');colors.addColorStop(1,'#101020');
                context.fillStyle=colors;context.fillRect(0,0,1200,600);
                const img=document.createElement('img');img.alt='';img.src=canvas.toDataURL('image/png');
                root.querySelector('.ui-kit-hero-cover').append(img);
                root.querySelector('.ui-kit-hero-stage').dataset.heroArt='image';
            });
            const cinematicImage=cinematic.locator('.ui-kit-hero-cover img');
            await cinematicImage.evaluate(img=>img.decode());
            assert.equal(await cinematicImage.evaluate(img=>getComputedStyle(img).opacity),'1');
            await cinematic.screenshot({path:resolve(gallery,theme+'-'+width+'-cinematic-hero.png')});
            await cinematicImage.evaluate(img=>img.remove());
            await cinematic.locator('.ui-kit-hero-stage').evaluate(stage=>stage.dataset.heroArt='abstract');
            const promo=page.locator('#gallery-pro-promo');
            const upgrade=promo.getByRole('link',{name:'ارتقا به پرو'});
            await upgrade.locator('[data-atorit-icon="rocket"] svg').waitFor({state:'visible'});
            assert.ok(await promo.locator('.ui-sidebar-pro-mark img').evaluate(async img=>{try{await img.decode();return img.naturalWidth>0;}catch{return false;}}));
            assert.equal(await upgrade.evaluate(el=>getComputedStyle(el).color),'rgb(255, 255, 255)');
            assert.ok(await upgrade.evaluate(el=>getComputedStyle(el).backgroundImage.includes('linear-gradient')));
            assert.ok(await upgrade.evaluate(el=>el.getBoundingClientRect().height>=48));
            assert.ok((await upgrade.getAttribute('href')).endsWith('/dashboard/pro'));
            await promo.screenshot({path:resolve(gallery,theme+'-'+width+'-pro-promo.png')});
            const dynamicLoading=page.locator('#gallery-dynamic-loading');
            const dynamicPanel=dynamicLoading.locator('.ui-dynamic-tab-panel');
            const dynamicContent=dynamicPanel.locator('.ui-tab-content');
            const geometryOfTabs=()=>dynamicLoading.evaluate(root=>{
                const strip=root.querySelector('.ui-dynamic-tabs').getBoundingClientRect();
                const panel=root.querySelector('.ui-dynamic-tab-panel').getBoundingClientRect();
                const content=root.querySelector('.ui-tab-content').getBoundingClientRect();
                return {gap:panel.top-strip.bottom,height:panel.height,contentHeight:content.height};
            });
            const beforeLoading=await geometryOfTabs();
            await dynamicLoading.locator('[data-dynamic-tab="members"]').click();
            await page.waitForFunction(()=>document.querySelector('#gallery-dynamic-panel').getAttribute('aria-busy')==='true');
            assert.deepEqual(await geometryOfTabs(),beforeLoading,'Loading must not change panel geometry');
            assert.equal(await dynamicContent.evaluate(el=>el.inert),true);
            assert.equal(await dynamicContent.getAttribute('aria-hidden'),'true');
            assert.equal(await dynamicPanel.locator('.ui-tab-loading').evaluate(el=>getComputedStyle(el).position),'absolute');
            await dynamicLoading.evaluate(el=>el.dispatchEvent(new CustomEvent('gallery:tab-error')));
            await dynamicPanel.getByRole('alert').waitFor({state:'visible'});
            assert.deepEqual(await geometryOfTabs(),beforeLoading,'Error must not insert a new layout row');
            await dynamicPanel.getByRole('button',{name:'تلاش دوباره'}).click();
            await dynamicPanel.locator('.ui-tab-loading').waitFor({state:'visible'});
            await dynamicLoading.evaluate(el=>el.dispatchEvent(new CustomEvent('gallery:tab-ready')));
            await page.waitForFunction(()=>document.querySelector('#gallery-dynamic-panel').getAttribute('aria-busy')==='false');
            assert.deepEqual(await geometryOfTabs(),beforeLoading);
            assert.equal(await dynamicContent.evaluate(el=>el.inert),false);
            await publicSamples.screenshot({path:resolve(gallery,theme+'-'+width+'-public-composition.png')});
            const visibleEntries = page.locator('[data-gallery-entry]:visible');
            const initialEntries = await visibleEntries.count();
            assert.ok(initialEntries > 40);
            await page.locator('#gallery-search').fill('wallet');
            await page.waitForFunction(() => Array.from(document.querySelectorAll('[data-gallery-entry]')).filter(el => el.getClientRects().length > 0).length === 1);
            assert.equal(await visibleEntries.count(),1);
            assert.match(await visibleEntries.first().getAttribute('data-gallery-entry'),/wallet/i);
            await page.locator('[data-gallery-entry]:visible').click();
            assert.ok(page.url().endsWith('#kit'));
            await page.locator('#gallery-search').fill('not-a-component');
            await page.waitForFunction(() => Array.from(document.querySelectorAll('[data-gallery-entry]')).every(el => el.getClientRects().length === 0));
            assert.equal(await visibleEntries.count(),0);
            await page.getByRole('status').filter({hasText:'کامپوننتی پیدا نشد.'}).waitFor({state:'visible'});
            await page.locator('#gallery-search').fill('');
            await page.waitForFunction(expected => Array.from(document.querySelectorAll('[data-gallery-entry]')).filter(el => el.getClientRects().length > 0).length === expected, initialEntries);
            assert.equal(await visibleEntries.count(),initialEntries);
            const usage = page.locator('#buttons .gallery-usage');
            await usage.locator('summary').click();
            assert.ok((await usage.locator('code').first().textContent()).includes('<x-modern.ui.button'));
            assert.equal(await usage.locator('code').first().locator('*').count(),0);
            await usage.locator('summary').click();
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1));
            assert.deepEqual(errors, []);
            assert.deepEqual(failedAssets, [], 'Gallery asset load failed: ' + theme + ' ' + width);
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
    // Real compiled CSS against the authenticated public shell structure.
    // The PHP contract test verifies this structure is emitted by the actual routes.
    for (const theme of ['light','dark']) {
        for (const width of [375,1199,1200,1440]) {
            const page = await browser.newPage({viewport:{width,height:900}});
            try {
                await page.goto(origin+'/'+theme);
                // Keep the compiled styles; use an isolated layout fixture without
                // live account requests or mutation of the gallery's shared tests.
                await page.setContent(`<!doctype html><html dir="rtl" lang="fa"><head>
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    ${entry.css.map(file=>'<link rel="stylesheet" href="'+origin+'/build-modern/'+file+'">').join('')}
                    </head><body class="modern-shell modern-public modern-glass tw:m-0" data-theme="${theme}">
                    <div class="ui-public-shell" data-public-backdrop="arena">
                      <div class="ui-public-backdrop" aria-hidden="true"><div class="ui-public-backdrop-photo"></div><div class="ui-public-backdrop-fade"></div></div>
                      <header class="ui-public-header ui-public-topbar"><button id="topbar-action">منو</button></header>
                      <div class="ui-public-account-layout">
                        <aside class="ui-public-sidebar" data-public-account-sidebar>
                          <div class="ui-public-account-summary"><a href="#account" id="account-action">حساب کاربری</a></div>
                        </aside>
                        <div class="ui-public-sidebar-mobile"><button id="drawer-action">پنل کاربری</button>
                          <dialog id="public-account-drawer" class="ui-kit-dialog" data-presentation="drawer"><button id="drawer-close">بستن</button></dialog>
                        </div>
                        <main class="ui-public-main ui-public-container" id="public-content"><div data-public-content><h1>تیم‌های آتوریت</h1><button id="content-action">جستجو</button></div></main>
                      </div>
                      <footer class="ui-public-footer">آتوریت</footer>
                    </div></body></html>`,{waitUntil:'load'});
                const desktop = width >= 1200;
                const wrapper = page.locator('.ui-public-account-layout');
                const backdrop = page.locator('.ui-public-backdrop');
                assert.equal(await backdrop.evaluate(el=>getComputedStyle(el).pointerEvents),'none');
                const verifyForeground = async (arena) => {
                    const state = await wrapper.evaluate(el=>{
                        const bg = document.querySelector('.ui-public-backdrop');
                        const sidebar = el.querySelector('.ui-public-sidebar');
                        const mobile = el.querySelector('.ui-public-sidebar-mobile');
                        const main = el.querySelector('main');
                        return {layer:getComputedStyle(el).zIndex,position:getComputedStyle(el).position,
                            bg:getComputedStyle(bg).zIndex,background:getComputedStyle(bg).display,
                            sidebar:getComputedStyle(sidebar).display,mobile:getComputedStyle(mobile).display,
                            right:sidebar.getBoundingClientRect().left>=main.getBoundingClientRect().right-1,
                            scroll:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth};
                    });
                    if (arena) {
                        assert.equal(state.position,'relative');
                        assert.ok(Number(state.layer)>Number(state.bg),JSON.stringify({theme,width,state}));
                    } else assert.equal(state.background,'none');
                    assert.equal(state.sidebar==='none',!desktop);
                    assert.equal(state.mobile==='none',desktop);
                    if (desktop) assert.ok(state.right,JSON.stringify({theme,width,state}));
                    assert.ok(state.scroll<=state.viewport+1,JSON.stringify({theme,width,state}));
                    const action = page.locator(desktop?'#account-action':'#drawer-action');
                    // Hit testing with the decorative layer temporarily enabled
                    // detects paint-order regressions even though it is normally inert.
                    await backdrop.evaluate(el=>el.style.pointerEvents='auto');
                    try {
                        assert.ok(await action.evaluate(el=>{
                            const r=el.getBoundingClientRect();
                            return el.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2));
                        }), 'Account rail covered: '+theme+' '+width);
                        await action.click({trial:true});
                    } finally { await backdrop.evaluate(el=>el.style.removeProperty('pointer-events')); }
                    await page.locator('#content-action').click({trial:true});
                    await page.locator('#topbar-action').click({trial:true});
                };
                await verifyForeground(true);
                // Simulate the shell's directory -> profile -> directory backdrop
                // state changes without replacing the persistent account wrapper.
                await page.locator('.ui-public-shell').evaluate(el=>delete el.dataset.publicBackdrop);
                await verifyForeground(false);
                await page.locator('.ui-public-shell').evaluate(el=>el.dataset.publicBackdrop='arena');
                await verifyForeground(true);
                if (!desktop) {
                    const drawer = page.locator('#public-account-drawer');
                    await drawer.evaluate(el=>el.showModal());
                    await page.locator('#drawer-close').click({trial:true});
                    await page.keyboard.press('Escape');
                    assert.equal(await drawer.evaluate(el=>el.open),false);
                }
            } finally { await page.close(); }
        }
    }
    console.log('Blade gallery: 10 RTL/theme/viewport cases plus 8 public sidebar layering cases passed');
} finally { await browser?.close(); await new Promise(resolve => server.close(resolve)); }
