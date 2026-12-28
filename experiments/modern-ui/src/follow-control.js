import { createHttpClient, HTTP_MESSAGES, HttpError } from './http.js';

// Each endpoint has a single in-flight mutation across mounted controls.
export function registerFollowControl(Alpine, { client = null } = {}) {
    const groups = new Map();
    const format = new Intl.NumberFormat('fa-IR');
    Alpine.data('atoritFollow', () => {
        let group = null;
        let attached = false;
        let preview = false;
        let endpoint = '';
        let control = null;
        return {
            ready: false, following: false, count: 0, pending: false,
            unavailable: false, error: '', notice: '',
            get formattedCount() { return format.format(this.count); },
            init() {
                const data = this.$el.dataset;
                this.following = data.followInitial === '1';
                const count = Number(data.followCount);
                this.count = Number.isSafeInteger(count) && count >= 0 ? count : 0;
                preview = data.followPreview === '1';
                if (!preview && !data.followEndpoint) return;
                try {
                    const url = new URL(data.followEndpoint || location.href, location.href);
                    if (url.origin !== location.origin || url.username || url.password || !['https:', 'http:'].includes(url.protocol)) return;
                    endpoint = url.href;
                } catch { return; }
                const key = preview ? Symbol('gallery-follow') : endpoint;
                group = groups.get(key);
                if (!group) {
                    group = {key, controls:new Set(), pending:false, state:null};
                    groups.set(key, group);
                }
                attached = true;
                control = this;
                group.controls.add(control);
                if (group.state) this.applyState(group.state);
                this.pending = group.pending;
                this.ready = true;
            },
            applyState(state) {
                this.following = state.following;
                this.count = state.count;
            },
            async change() {
                if (!attached || !this.ready || this.unavailable || !group || group.pending) return;
                const current = group;
                const desired = !this.following;
                current.pending = true;
                for (const item of current.controls) {
                    item.pending = true;
                    item.error = '';
                    item.notice = '';
                }
                let changed = false;
                try {
                    const result = preview
                        ? {following:desired,count:Math.max(0,this.count+(desired?1:-1))}
                        : await (client ?? createHttpClient()).post(endpoint,{following:desired});
                    if (result?.following !== desired || !Number.isSafeInteger(result.count) || result.count < 0) {
                        throw new HttpError(HTTP_MESSAGES.invalid,{code:'invalid_response'});
                    }
                    current.state = {following:result.following,count:result.count};
                    for (const item of current.controls) {
                        item.applyState(current.state);
                        item.notice = desired ? 'تیم به دنبال‌شده‌ها اضافه شد.' : 'دنبال کردن لغو شد.';
                    }
                    changed = !preview;
                } catch (error) {
                    for (const item of current.controls) {
                        item.error = error instanceof HttpError ? error.message : HTTP_MESSAGES.unexpected;
                        if ([401,403,404,419].includes(error?.status) || error?.code === 'redirect') item.unavailable = true;
                    }
                } finally {
                    current.pending = false;
                    for (const item of current.controls) item.pending = false;
                    if (!current.controls.size) groups.delete(current.key);
                    // Notify after pending state is cleared, including Alpine DOM bindings.
                    if (!preview) Alpine.nextTick(() => {
                        if (changed) document.dispatchEvent(new CustomEvent('atorit:follow:changed',{detail:{endpoint,...current.state}}));
                        // A failed concurrent mutation must also unblock a queued read.
                        document.dispatchEvent(new CustomEvent('atorit:follow:settled'));
                    });
                }
            },
            destroy() {
                attached = false;
                if (!group) return;
                group.controls.delete(control);
                if (!group.pending && !group.controls.size) groups.delete(group.key);
                group = null;
                control = null;
            },
        };
    });
}
