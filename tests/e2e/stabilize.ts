import { BrowserContext, Page } from '@playwright/test';

// Everything here changes only what the browser shows during screenshots; the app is not modified.

const FROZEN_NOW = Date.parse('2026-06-01T12:00:00+03:30');

const CSS = `
*, *::before, *::after { animation: none !important; transition: none !important; caret-color: transparent !important; scroll-behavior: auto !important; }
[data-aos] { opacity: 1 !important; transform: none !important; }
/* frosted-glass layers render differently from run to run in a headless browser */
*, *::before, *::after { backdrop-filter: none !important; -webkit-backdrop-filter: none !important; will-change: auto !important; }
.preloader, #preloader, #global-loader { display: none !important; }
`;

export async function freeze(context: BrowserContext) {
    await context.addInitScript((now: number) => {
        // fixed clock (Playwright's own clock would bypass the timer rule below)
        const RealDate = Date;
        window.Date = new Proxy(RealDate, {
            construct: (target, args) => Reflect.construct(target, args.length ? args : [now]),
            apply: () => new RealDate(now).toString(),
            get: (target, property) => (property === 'now' ? () => now : Reflect.get(target, property)),
        });
        // fixed random numbers
        let seed = 42;
        Math.random = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
        // no carousels, countdowns or rotating banners: long timers never fire
        for (const name of ['setTimeout', 'setInterval'] as const) {
            const original = window[name].bind(window) as any;
            (window as any)[name] = (fn: any, delay?: number, ...args: any[]) =>
                (delay ?? 0) >= 1000 ? 0 : original(fn, delay, ...args);
        }
    }, FROZEN_NOW);
}

export async function settle(page: Page) {
    await page.waitForLoadState('load');
    await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => {});
    await page.addStyleTag({ content: CSS });
    // load lazy images and let scroll-triggered content appear
    await page.evaluate(async () => {
        document.querySelectorAll('img[loading=lazy]').forEach(img => img.setAttribute('loading', 'eager'));
        const pause = () => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        for (let y = 0; y < document.documentElement.scrollHeight; y += window.innerHeight) {
            window.scrollTo(0, y);
            await pause();
        }
        window.scrollTo(0, 0);
    });
    // A throwaway full-page capture makes everything "visible" once, so lazy content loads before the real one.
    await page.screenshot({ fullPage: true });
    await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => {});
    await page.waitForFunction(() => [...document.images].every(img => img.complete), undefined, { timeout: 15_000 }).catch(() => {});
    await page.evaluate(async () => {
        await document.fonts.ready;
        await Promise.all([...document.images].map(img => img.decode().catch(() => {})));
    });
    await neutralizeTimes(page);
    // Tab strips smooth-scroll to the active tab and may be caught half way; put them all at their start.
    await page.evaluate(() => {
        for (const el of document.querySelectorAll<HTMLElement>('body *')) {
            if (el.scrollWidth > el.clientWidth && el.scrollLeft !== 0) el.scrollTo({ left: 0, behavior: 'instant' });
        }
    });
}

/** The server prints "11 months ago" and today's date from its own clock; replace them with fixed text. */
async function neutralizeTimes(page: Page) {
    await page.evaluate(() => {
        const digit = '[0-9۰-۹]';
        const relative = new RegExp(`(?:${digit}+|یک|چند)\\s*(?:ثانیه|دقیقه|ساعت|روز|هفته|ماه|سال)\\s*(?:پیش|قبل|بعد|دیگر|مانده)`, 'g');
        const english = /\b(?:\d+|an?)\s+(?:second|minute|hour|day|week|month|year)s?\s+(?:ago|from now)\b/g;
        const jalali = new RegExp(`(?:۱۴|14)${digit}{2}[/-]${digit}{1,2}[/-]${digit}{1,2}(?:\\s+${digit}{1,2}:${digit}{2}(?::${digit}{2})?)?`, 'g');
        const clock = new RegExp(`${digit}{1,2}:${digit}{2}(?::${digit}{2})?`, 'g');
        // "19 آذر ، 1405", "پنج شنبه 11 دی 1404": today's date appears in this form on several pages
        const months = 'فروردین|اردیبهشت|خرداد|تیر|مرداد|شهریور|مهر|آبان|آذر|دی|بهمن|اسفند';
        const weekday = '(?:(?:یک|دو|سه|چهار|پنج)[\\s\u200c]?شنبه|شنبه|جمعه)';
        const named = new RegExp(`(?:${weekday}\\s*[،,]?\\s*)?${digit}{1,2}\\s+(?:${months})(?![\\u0600-\\u06FF])(?:\\s*[،,]?\\s*(?:۱۴|14)${digit}{2})?`, 'g');
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            const text = node.nodeValue ?? '';
            const next = text.replace(relative, 'مدتی پیش').replace(english, 'some time ago').replace(jalali, '۱۴۰۰/۰۱/۰۱').replace(named, '۱ فروردین ۱۴۰۰').replace(clock, '۰۰:۰۰');
            if (next !== text) node.nodeValue = next;
        }
    });
}

// Regions that depend on the real time, random order or outside services.
export const MASKS = ['video', 'iframe', 'canvas', '.captcha', '#captcha-img', '[data-countdown]', '.countdown'];
