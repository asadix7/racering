// Generic public share control; no writes to the app or third-party requests.
export function registerShareControl(Alpine, { navigator: browser = globalThis.navigator } = {}) {
    Alpine.data('atoritShare', () => {
        let alive = false;
        let payload = null;
        return {
            ready:false, canShare:false, busy:false, notice:'', error:'',
            init() {
                alive = true;
                try {
                    const url = new URL(this.$el.dataset.shareUrl);
                    if (!['https:','http:'].includes(url.protocol) || url.username || url.password) return;
                    payload = { title:this.$el.dataset.shareTitle || 'آتوریت', url:url.href };
                    this.ready = true;
                    // Gallery examples may copy their sample link, but never open the native share sheet.
                    this.canShare = this.$el.dataset.sharePreview !== '1' && typeof browser?.share === 'function'
                        && (typeof browser.canShare !== 'function' || browser.canShare(payload));
                } catch { this.ready = false; this.canShare = false; }
            },
            selectLink() {
                const input = this.$refs.url;
                input?.focus();
                input?.select();
            },
            async copyLink() {
                if (!alive || !this.ready || this.busy) return;
                this.busy = true;
                this.notice = ''; this.error = '';
                try {
                    if (typeof browser?.clipboard?.writeText !== 'function') throw new Error('Clipboard unavailable');
                    await browser.clipboard.writeText(payload.url);
                    if (alive) this.notice = 'لینک کپی شد.';
                } catch {
                    if (alive) {
                        this.selectLink();
                        this.error = 'کپی خودکار ممکن نیست؛ لینک انتخاب شده را کپی کنید.';
                    }
                } finally { if (alive) this.busy = false; }
            },
            async shareNative() {
                if (!alive || !this.ready || !this.canShare || this.busy) return;
                this.busy = true;
                this.notice = ''; this.error = '';
                try {
                    // Called directly from the click to retain transient user activation.
                    await browser.share(payload);
                    if (alive) this.notice = 'عملیات اشتراک‌گذاری انجام شد.';
                } catch (error) {
                    if (alive && error?.name !== 'AbortError') this.error = 'اشتراک‌گذاری ممکن نیست؛ می‌توانید لینک را کپی کنید.';
                } finally { if (alive) this.busy = false; }
            },
            destroy() { alive = false; payload = null; },
        };
    });
}
