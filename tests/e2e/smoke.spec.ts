import { expect, test } from '@playwright/test';
import { as, noMatchReminder } from './helpers';
import { PAGES } from './pages';

const VIEWPORTS = {
    desktop: { width: 1440, height: 900 },
    mobile: { width: 390, height: 844 },
};

// Fast checks use a representative subset; full page contracts remain in nightly.
const ESSENTIAL = new Set(['home', 'login', 'register', 'tournaments', 'tournament-paid-member', 'dashboard', 'wallet', 'chats', 'admin-dashboard']);
for (const [device, viewport] of Object.entries(VIEWPORTS)) {
    for (const [name, path, role, features] of PAGES) {
        const scope = ESSENTIAL.has(name) ? '@smoke' : '@page-contract';
        test(scope + ' ' + features.replace(/(\S+)/g, '@$1') + ' ' + name + ' ' + device, async ({ browser }, testInfo) => {
            const { context, page } = await as(browser, role);
            try {
                if (name !== 'dashboard') await noMatchReminder(context);
                await page.setViewportSize(viewport);
                const response = await page.goto(path);
                expect(response?.status(), 'GET ' + path).toBe(200);
                expect(new URL(page.url()).pathname, 'was redirected').toBe(new URL(path, process.env.BASE_URL).pathname);
                await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
                await expect(page.locator('body')).toBeVisible();
                // Keep a failure screenshot even though this test owns its context.
            } catch (error) {
                await testInfo.attach('failure', { body: await page.screenshot().catch(() => Buffer.alloc(0)), contentType: 'image/png' });
                throw error;
            } finally {
                await context.close();
            }
        });
    }
}

// Lightweight theme and asset-loading regression checks for the extracted homepage CSS.
for (const [device, viewport] of Object.entries(VIEWPORTS)) {
    for (const theme of ['dark', 'light']) {
        test(`@smoke @PUB-01 external home styles ${device} ${theme}`, async ({ browser }) => {
            const { context, page } = await as(browser, 'guest');
            try {
                await context.addInitScript(value => localStorage.setItem('site_theme', value), theme);
                await page.setViewportSize(viewport);
                const response = await page.goto('/');
                expect(response?.status()).toBe(200);
                const required = ['helmet-base', 'helmet-components', 'helmet-overrides', 'header-overrides', 'home', 'home-blog'];
                for (const name of required) {
                    const link = page.locator(`link[data-atorit-style="${name}"]`);
                    await expect(link).toHaveCount(1);
                    await expect(link).toHaveAttribute('href', new RegExp('/assets/css/frontend/' + name + '\\.min\\.css\\?id='));
                }
                for (const name of ['header-behavior', 'global-behavior', 'home-behavior', 'home-sliders', 'home-best-players', 'home-community', 'public-search']) {
                    const script = page.locator(`script[data-atorit-script="${name}"]`);
                    await expect(script).toHaveCount(1);
                    await expect(script).toHaveAttribute('src', new RegExp('/assets/js/frontend/' + name + '\\.min\\.js\\?id='));
                }
                await expect(page.locator('script[data-atorit-script="competition-rating"]')).toHaveCount(0);
                await expect(page.locator('script[data-atorit-script="match-reminders"]')).toHaveCount(0);
                const loaded = await page.locator('link[data-atorit-style]').evaluateAll(links => links.every(link => {
                    const sheet = (link as HTMLLinkElement).sheet;
                    return !!sheet && sheet.cssRules.length > 0;
                }));
                expect(loaded).toBe(true);
                expect(await page.locator('body').evaluate(body => body.classList.contains('light-mode'))).toBe(theme === 'light');
                await expect(page.locator('.features-section')).toBeVisible();
            } finally {
                await context.close();
            }
        });
    }
}

// Public team pages use the real server-rendered glass shell, not only gallery fixtures.
for (const theme of ['light','dark']) {
    for (const width of [320,375,768,1280,1440]) {
        test(`@page-contract @PUB-09 team public glass ${theme} ${width}`, async ({browser},testInfo) => {
            const {context,page}=await as(browser,'guest');
            try {
                await context.addInitScript(value=>localStorage.setItem('site_theme',value),theme);
                await page.setViewportSize({width,height:900});
                for(const path of ['/teams','/teams/rankings','/teams/compare']) {
                    const response=await page.goto(path);
                    expect(response?.status(),path).toBe(200);
                    await expect(page.locator('body')).toHaveClass(/modern-glass/);
                    await expect(page.locator('body')).toHaveClass(/modern-public/);
                    await expect(page.locator('body')).toHaveAttribute('data-theme',theme);
                    await page.evaluate(()=>document.fonts.ready);
                    expect(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),path).toBe(true);
                    if(path.endsWith('/compare')) await expect(page.locator('[role="combobox"]')).toHaveCount(2);
                    await testInfo.attach(path.replaceAll('/','-')+'-'+theme+'-'+width,{body:await page.screenshot({fullPage:true}),contentType:'image/png'});
                }
            } finally { await context.close(); }
        });
    }
}

for (const width of [320,1440]) {
    test(`@page-contract @PUB-09 compact topbar member ${width}`, async ({browser},testInfo) => {
        const {context,page}=await as(browser,'member');
        try {
            await context.addInitScript(()=>localStorage.setItem('site_theme','dark'));
            await page.setViewportSize({width,height:900});
            // Test the existing endpoint contract without changing real notification state.
            await context.route('**/dashboard/notifications/menu',route=>route.fulfill({json:{
                ok:true,unreadCount:2,unreadPersonalCount:1,unreadAnnouncementCount:1,
                personal:[{id:'one',title:'اعلان نمونه',markedAsRead:false,createdAt:{friendly:'امروز'},url:'javascript:alert(1)'}],
                announcements:[{id:'two',title:'اطلاعیه نمونه',markedAsRead:false,createdAt:{friendly:'امروز'}}]
            }}));
            expect((await page.goto('/teams'))?.status()).toBe(200);
            const header=page.locator('.ui-public-topbar');
            await expect(header).toBeVisible();
            if (width === 1440) {
                await expect(header).toHaveCSS('position', 'sticky');
                await expect(header).toHaveCSS('top', '0px');
            }
            await header.getByRole('button',{name:'حالت روشن',exact:true}).click();
            await expect(page.locator('body')).toHaveAttribute('data-theme','light');
            await header.getByRole('button',{name:'حالت تاریک',exact:true}).click();
            await expect(page.locator('body')).toHaveAttribute('data-theme','dark');
            const account=header.getByRole('button',{name:'حساب کاربری',exact:true});
            await account.click();
            await expect(header.locator('.ui-account-menu')).toBeVisible();
            await account.press('Escape');
            await expect(account).toBeFocused();
            await expect(header.locator('.ui-account-menu')).toBeHidden();
            const bell=header.getByRole('button',{name:'اعلان‌ها',exact:true});
            await bell.click();
            await expect(header.getByText('اعلان نمونه',{exact:true})).toBeVisible();
            await expect(header.locator('.ui-notification-item').first()).toHaveAttribute('href','/dashboard/notifications');
            await header.getByRole('button',{name:/اطلاعیه‌ها/}).click();
            await expect(header.getByText('اطلاعیه نمونه',{exact:true})).toBeVisible();
            expect(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1)).toBe(true);
            await testInfo.attach('topbar-notifications-'+width,{body:await page.screenshot(),contentType:'image/png'});
            await bell.press('Escape');
            await expect(header.locator('.ui-notification-menu')).toBeHidden();
        } finally {await context.close();}
    });
}

// Verify public page navigation preserves the actual document and shared header.
test('@page-contract @PUB-09 public teams navigation and delayed loading', async ({browser}) => {
    const {context,page}=await as(browser,'guest');
    try {
        await page.goto('/teams');
        await page.evaluate(()=>{ document.body.dataset.navigationProbe='original'; });
        await page.route('**/teams/rankings*',async route=>{
            if(route.request().headers()['x-public-page']==='1') await new Promise(resolve=>setTimeout(resolve,450));
            await route.continue();
        });
        await page.locator('.ui-discovery-navigation').getByRole('link',{name:'رتبه‌بندی'}).click();
        await expect(page.locator('[data-loading-mode="global"]')).toBeVisible();
        await expect(page).toHaveURL(/\/teams\/rankings/);
        await expect(page.locator('[data-loading-mode="global"]')).toBeHidden();
        await expect(page.locator('body')).toHaveAttribute('data-navigation-probe','original');
        await expect(page.locator('[data-public-page]')).toHaveCount(1);
        await expect(page.getByRole('heading',{name:'رتبه‌بندی تیم‌ها',exact:true})).toBeVisible();
        await expect(page.locator('.ui-public-backdrop')).toBeHidden();
        await page.goBack();
        await expect(page.locator('.ui-discovery-header')).toBeVisible();
        await expect(page.locator('body')).toHaveAttribute('data-navigation-probe','original');
        await expect(page.locator('.ui-public-shell')).toHaveAttribute('data-public-backdrop','arena');
        await expect(page.locator('.ui-public-backdrop')).toBeVisible();
        await expect(page.locator('.ui-public-backdrop-photo')).toHaveCSS('background-image',/tournaments-hero-(trophy|light)\.png/);
        await page.locator('.ui-discovery-navigation').getByRole('link',{name:'مقایسه',exact:true}).click();
        await expect(page.locator('#compare-first')).toBeVisible();
        await expect(page.getByRole('heading',{name:'مقایسه رودررو',exact:true})).toBeVisible();
        await expect(page.locator('body')).toHaveAttribute('data-navigation-probe','original');
    } finally {await context.close();}
});

test('@page-contract @PUB-09 shared public footer layout', async ({browser}) => {
    const {context,page}=await as(browser,'guest');
    try {
        for (const width of [320,1440]) {
            await page.setViewportSize({width,height:900});
            await page.goto('/teams');
            const footer=page.locator('.ui-public-footer');
            await expect(footer.locator('.ui-public-footer-contact > div')).toHaveCount(3);
            await expect(footer.locator('.ui-public-trust a')).toHaveCount(2);
            expect(await footer.locator('.ui-public-trust a').first().evaluate(el=>Math.abs(el.clientWidth-el.clientHeight)<2)).toBe(true);
            expect(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1)).toBe(true);
        }
    } finally {await context.close();}
});


// Personal balances use native navigation, including the existing gift-history filter.
for (const width of [320,1440]) {
    test(`@page-contract @PUB-09 personal wallet links ${width}`, async ({browser}) => {
        const {context,page}=await as(browser,'member');
        try {
            await page.setViewportSize({width,height:900});
            for (const theme of ['light','dark']) {
                expect((await page.goto('/teams'))?.status()).toBe(200);
                await page.locator('.ui-public-topbar').getByRole('button',{name:theme==='light'?'حالت روشن':'حالت تاریک',exact:true}).click();
                await expect(page.locator('body')).toHaveAttribute('data-theme',theme);
                if(width===320) await page.getByRole('button',{name:'پنل کاربری',exact:true}).click();
                const summary=page.locator(width===320?'#public-account-drawer .ui-public-account-summary':'.ui-public-sidebar .ui-public-account-summary');
                const cash=summary.locator('[data-wallet-link="cash"]');
                const gift=summary.locator('[data-wallet-link="gift"]');
                await expect(cash).toBeVisible();
                await expect(gift).toBeVisible();
                await expect(cash).toHaveAttribute('href',/\/dashboard\/wallet$/);
                await expect(gift).toHaveAttribute('href',/\/dashboard\/payments\/walletTransactions\?gift=1$/);
                await gift.focus();
                await expect(gift).toBeFocused();
                await gift.press('Enter');
                await expect(page).toHaveURL(/\/dashboard\/payments\/walletTransactions\?gift=1$/);
                await expect(page.locator('[data-gift="1"]')).toHaveClass(/is-active/);
            }
            await page.goto('/teams');
            if(width===320) await page.getByRole('button',{name:'پنل کاربری',exact:true}).click();
            const summary=page.locator(width===320?'#public-account-drawer .ui-public-account-summary':'.ui-public-sidebar .ui-public-account-summary');
            await summary.locator('[data-wallet-link="cash"]').click();
            await expect(page).toHaveURL(/\/dashboard\/wallet$/);
        } finally {await context.close();}
    });
}


// H.7.5a-3a: the real authenticated team shell must retain one router and one topbar.
for (const width of [320,375,1199,1200,1440]) {
    test(`@page-contract @PUB-09 shared team dashboard shell ${width}`, async ({browser},testInfo) => {
        const {context,page}=await as(browser,'member');
        try {
            await context.addInitScript(()=>localStorage.setItem('site_theme','dark'));
            await page.setViewportSize({width,height:900});
            await context.route('**/dashboard/notifications/menu',route=>route.fulfill({json:{
                ok:true,unreadCount:1,unreadPersonalCount:1,unreadAnnouncementCount:0,
                personal:[{id:'one',title:'اعلان نمونه',markedAsRead:false,createdAt:{friendly:'امروز'},url:'/dashboard/notifications'}],announcements:[]
            }}));
            expect((await page.goto('/dashboard/teams?theme=dark'))?.status()).toBe(200);
            const header=page.locator('.ui-public-topbar');
            await expect(header).toHaveCount(1);
            await expect(header).toBeVisible();
            await expect(page.locator('.ui-team-site-header')).toHaveCSS('position','sticky');
            await expect(page.locator('[data-public-navigation]')).toHaveCount(0);
            await header.getByRole('link',{name:'حالت روشن',exact:true}).click();
            await expect(page.locator('body')).toHaveAttribute('data-theme','light');
            expect(await page.evaluate(()=>localStorage.getItem('site_theme'))).toBe('light');
            await header.getByRole('link',{name:'حالت تاریک',exact:true}).click();
            await expect(page.locator('body')).toHaveAttribute('data-theme','dark');
            const bell=header.getByRole('button',{name:'اعلان‌ها',exact:true});
            await bell.click();
            await expect(header.getByText('اعلان نمونه',{exact:true})).toBeVisible();
            await bell.press('Escape');
            await expect(header.locator('.ui-notification-menu')).toBeHidden();
            const account=header.getByRole('button',{name:'حساب کاربری',exact:true});
            await account.click();
            await expect(header.locator('.ui-account-menu')).toBeVisible();
            await account.press('Escape');
            await expect(header.locator('.ui-account-menu')).toBeHidden();
            await page.evaluate(()=>{document.body.dataset.navigationProbe='original';});
            const drawer=page.locator('#team-account-drawer');
            if(width<1200) {
                await expect(page.locator('.ui-team-global-menu')).toBeHidden();
                await page.getByRole('button',{name:'پنل کاربری',exact:true}).click();
                await expect(drawer).toBeVisible();
                await drawer.locator('[data-dashboard-route="dashboard.teams.membership.index"]').click();
                await expect(drawer).toBeHidden();
            } else {
                await expect(page.locator('.ui-team-global-menu')).toBeVisible();
                await page.locator('.ui-team-global-menu [data-dashboard-route="dashboard.teams.membership.index"]').click();
            }
            await expect(page).toHaveURL(/\/dashboard\/teams\/membership/);
            await expect(page.locator('body')).toHaveAttribute('data-navigation-probe','original');
            await expect(header).toHaveCount(1);
            await page.goBack();
            await expect(page).toHaveURL(/\/dashboard\/teams\?theme=dark/);
            await expect(page.locator('body')).toHaveAttribute('data-navigation-probe','original');
            await expect(page.locator('[data-async-content]')).toBeVisible();
            expect(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1)).toBe(true);
            await testInfo.attach('team-shell-'+width,{body:await page.screenshot(),contentType:'image/png'});
        } finally {await context.close();}
    });
}


// The shared rail must use the same account components and visual tokens on both surfaces.
for (const width of [375,1440]) {
    for (const theme of ['light','dark']) {
        test(`@page-contract @PUB-09 team account sidebar parity ${width} ${theme}`, async ({browser},testInfo) => {
            const {context,page}=await as(browser,'member');
            try {
                await context.addInitScript(value=>localStorage.setItem('site_theme',value),theme);
                await page.setViewportSize({width,height:900});
                const styles = async (selector:string) => page.locator(selector).evaluate(el=>{
                    const css=getComputedStyle(el);
                    return [css.padding,css.borderRadius,css.backgroundColor,css.borderColor];
                });
                const reference = width<1200?'#public-account-drawer':'.ui-public-sidebar';
                expect((await page.goto('/teams'))?.status()).toBe(200);
                if(width<1200) await page.getByRole('button',{name:'پنل کاربری',exact:true}).click();
                await expect(page.locator(reference+' .ui-public-account-summary')).toBeVisible();
                const referenceStyle=await styles(reference+' .ui-public-account-summary');
                const referencePro=await styles(reference+' .ui-sidebar-pro');
                expect((await page.goto('/dashboard/teams/content?theme='+theme))?.status()).toBe(200);
                await expect(page.getByRole('heading',{name:'مدیریت محتوای تیم',exact:true})).toBeVisible();
                await expect(page.getByText('انتخاب تیم',{exact:true})).toBeVisible();
                const rail=width<1200?'#team-account-drawer':'.ui-team-global-menu';
                if(width<1200) await page.getByRole('button',{name:'پنل کاربری',exact:true}).click();
                await expect(page.locator(rail+' .ui-public-account-summary')).toBeVisible();
                expect(await styles(rail+' .ui-public-account-summary')).toEqual(referenceStyle);
                expect(await styles(rail+' .ui-sidebar-pro')).toEqual(referencePro);
                await expect(page.locator(rail+' [data-wallet-link="cash"]')).toHaveAttribute('href',/\\/dashboard\\/wallet$/);
                await expect(page.locator(rail+' [data-wallet-link="gift"]')).toHaveAttribute('href',/gift=1$/);
                await expect(page.locator(rail+' .ui-sidebar-logout')).toBeVisible();
                expect(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1)).toBe(true);
                await testInfo.attach('team-sidebar-parity-'+width+'-'+theme,{body:await page.screenshot(),contentType:'image/png'});
            } finally {await context.close();}
        });
    }
}


// Team dashboard content is centered like the legacy dashboard; the topbar remains full bleed.
for (const width of [320,768,1199,1200,1440,1550,1920]) {
    test(`@page-contract @PUB-09 contained team dashboard ${width}`, async ({browser}) => {
        const {context,page}=await as(browser,'member');
        try {
            await page.setViewportSize({width,height:900});
            expect((await page.goto('/dashboard/teams/content?theme=dark'))?.status()).toBe(200);
            const geometry=await page.evaluate(()=>{
                const rect=(selector:string)=>document.querySelector(selector)!.getBoundingClientRect();
                const header=rect('.ui-team-site-header'), body=rect('[data-async-content]'),
                    sidebar=rect('.ui-team-global-sidebar'), tabs=rect('.ui-team-panel-header');
                const viewport=document.documentElement.clientWidth;
                return {viewport,headerLeft:header.left,headerRight:header.right,bodyLeft:body.left,bodyRight:body.right,
                    sidebarLeft:sidebar.left,sidebarRight:sidebar.right,sidebarWidth:sidebar.width,
                    tabsLeft:tabs.left,tabsRight:tabs.right,scrollWidth:document.documentElement.scrollWidth};
            });
            expect(Math.abs(geometry.headerLeft)).toBeLessThan(2);
            expect(Math.abs(geometry.headerRight-geometry.viewport)).toBeLessThan(2);
            const right=width>=1200?geometry.sidebarRight:geometry.bodyRight;
            expect(Math.abs(geometry.bodyLeft-(geometry.viewport-right))).toBeLessThan(2);
            expect(Math.abs(geometry.tabsLeft-geometry.bodyLeft)).toBeLessThan(2);
            expect(Math.abs(geometry.tabsRight-geometry.bodyRight)).toBeLessThan(2);
            expect(geometry.scrollWidth).toBeLessThanOrEqual(geometry.viewport+1);
            if(width>=1200) {
                expect(Math.abs(geometry.sidebarWidth-256)).toBeLessThan(2);
                expect(Math.abs(geometry.sidebarLeft-geometry.bodyRight-24)).toBeLessThan(2);
                const container=width>=1550?1500:width>=1400?1320:1140;
                expect(Math.abs(right-geometry.bodyLeft-(container-104))).toBeLessThan(2);
            }
        } finally {await context.close();}
    });
}


test('@page-contract @PUB-09 selected team workspace preserves context', async ({browser}) => {
    const {context,page}=await as(browser,'member');
    try {
        await page.goto('/dashboard/teams?theme=dark');
        const cards=page.locator('a.ui-team-choice');
        // Seeded environments may have no team memberships; the empty overview is valid.
        if(await cards.count()===0) {
            await expect(page.getByText('تیمی در این بخش وجود ندارد.').first()).toBeVisible();
            return;
        }
        const href=await cards.first().getAttribute('href');
        const selected=new URL(href!,page.url()).searchParams.get('team');
        await cards.first().click();
        await expect(page.locator('[data-selected-team]')).toHaveAttribute('data-selected-team',selected!);
        await expect(page.locator('.ui-team-summary-grid')).toHaveCount(0);
        const indicator=page.locator('[data-team-connection]');
        await expect(indicator).toBeVisible();
        await expect(indicator).toHaveAttribute('aria-label',/.+/);
        await expect(page.locator('[data-team-status]')).toHaveClass(/ui-sr-only/);
        const gap=await page.locator('[data-team-management-actions]').evaluate(el=>getComputedStyle(el).rowGap);
        expect(parseFloat(gap)).toBeGreaterThanOrEqual(12);
        await page.locator('[data-team-management-actions]').getByRole('link',{name:'عضویت و اعضای تیم',exact:true}).click();
        await expect(page).toHaveURL(/membership/);
        expect(new URL(page.url()).searchParams.get('team')).toBe(selected);
        await page.getByRole('link',{name:'بازگشت به تیم‌های من',exact:true}).click();
        await expect(page.locator('[data-selected-team]')).toHaveAttribute('data-selected-team',selected!);
        await page.goBack();
        await expect(page).toHaveURL(/membership/);
        await page.goForward();
        await expect(page.locator('[data-selected-team]')).toHaveAttribute('data-selected-team',selected!);
        await page.getByRole('link',{name:'همه تیم‌های من',exact:true}).click();
        await expect(page.locator('.ui-team-summary-grid')).toBeVisible();
        await expect(page.locator('[data-selected-team]')).toHaveCount(0);
    } finally {await context.close();}
});


// Shared component regression: the actual super-admin gallery, not a parallel fixture.
for (const theme of ['light','dark']) {
    for (const width of [375,1440]) {
        test('@page-contract shared polish gallery '+theme+' '+width, async ({browser}) => {
            const {context,page}=await as(browser,'god');
            try {
                await page.setViewportSize({width,height:900});
                await page.goto('/admin/ui-kit?theme='+theme+'#interactions');
                const menu=page.locator('[data-ui-action-menu]').filter({has:page.locator('#gallery-polish-actions')});
                const summary=menu.locator('summary');
                await summary.focus();
                await page.keyboard.press('Enter');
                await expect(menu).toHaveAttribute('open','');
                const opener=menu.getByRole('button',{name:'تنظیمات نمونه'});
                await opener.click();
                const dialog=page.locator('#gallery-responsive-dialog');
                await expect(dialog).toBeVisible();
                await expect(dialog).toHaveAttribute('data-presentation','responsive');
                await page.locator('#gallery-responsive-input').fill('متن آزمایشی');
                const bounds=await dialog.boundingBox();
                expect(bounds).not.toBeNull();
                if(width<640) expect(Math.abs(bounds!.y+bounds!.height-900)).toBeLessThan(4);
                else expect(Math.abs(bounds!.y+bounds!.height/2-450)).toBeLessThan(4);
                await dialog.getByRole('button',{name:'بستن نمونه',exact:true}).click();
                await expect(dialog).not.toBeVisible();
                await expect(opener).toBeFocused();
                await page.keyboard.press('Escape');
                await expect(menu).not.toHaveAttribute('open','');
                await expect(summary).toBeFocused();
                await summary.click();
                await page.locator('#interactions > .ui-section-heading').click();
                await expect(menu).not.toHaveAttribute('open','');
                const help=page.getByRole('button',{name:'راهنمای نمونه',exact:true});
                await help.focus();
                await expect(page.locator('#demo-hint')).toBeVisible();
                await page.keyboard.press('Escape');
                await expect(page.locator('#demo-hint')).not.toBeVisible();
                await help.click();
                await expect(page.locator('#demo-hint')).toBeVisible();
                expect(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1)).toBe(true);
            } finally {await context.close();}
        });
    }
}


test('@page-contract team workspace section navigation preserves selected team', async ({browser}) => {
    const {context,page}=await as(browser,'member');
    try {
        await noMatchReminder(context);
        await page.goto('/dashboard/teams?theme=dark');
        const cards=page.locator('a.ui-team-choice');
        if(await cards.count()===0) return;
        await cards.first().click();
        const team=new URL(page.url()).searchParams.get('team');
        const tabs=page.getByRole('navigation',{name:'بخش‌های تیم منتخب'});
        await tabs.getByRole('link',{name:'اعضا',exact:true}).click();
        await expect(page.locator('#team-roster')).toBeVisible();
        expect(new URL(page.url()).searchParams.get('team')).toBe(team);
        await tabs.getByRole('link',{name:'عملکرد',exact:true}).click();
        await expect(page.locator('#team-sporting')).toBeVisible();
        await page.goBack();
        await expect(page.locator('#team-roster')).toBeVisible();
        await page.goForward();
        await expect(page.locator('#team-sporting')).toBeVisible();
        await tabs.getByRole('link',{name:'نمای کلی',exact:true}).click();
        await expect(page.locator('[data-team-management-actions]')).toBeVisible();
    } finally {await context.close();}
});
