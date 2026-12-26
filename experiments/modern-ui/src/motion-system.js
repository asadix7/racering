export function registerMotionSystem(Alpine) {
    Alpine.data('atoritTabs', () => {
        let observer;
        return {
            active: 0,
            init() {
                this.$nextTick(() => {
                    const list = this.$refs.tabs;
                    if (!list) return;
                    this.measure();
                    if (typeof ResizeObserver !== 'undefined') {
                        observer = new ResizeObserver(() => this.measure());
                        observer.observe(list);
                        for (const tab of list.querySelectorAll('[role="tab"]')) observer.observe(tab);
                    }
                });
            },
            destroy() { observer?.disconnect(); },
            measure() {
                const list = this.$refs.tabs;
                const tab = list?.querySelectorAll('[role="tab"]')[this.active];
                if (!tab || list.dataset.variant !== 'segmented') return;
                // offsetLeft is physical, so RTL and unequal widths are handled by layout.
                list.style.setProperty('--motion-tab-x', tab.offsetLeft + 'px');
                list.style.setProperty('--motion-tab-width', tab.offsetWidth + 'px');
                list.dataset.motionReady = 'true';
            },
            select(index, focus = false) {
                const tab = this.$refs.tabs.querySelectorAll('[role="tab"]')[index];
                if (!tab) return;
                this.active = index;
                this.$nextTick(() => {
                    this.measure();
                    if (focus) tab.focus();
                });
            },
            move(event, index) {
                const count = this.$refs.tabs.querySelectorAll('[role="tab"]').length;
                if (!count) return;
                const rtl = getComputedStyle(this.$refs.tabs).direction === 'rtl';
                let next;
                if (event.key === 'Home') next = 0;
                else if (event.key === 'End') next = count - 1;
                else if (event.key === 'ArrowRight') next = (index + (rtl ? -1 : 1) + count) % count;
                else if (event.key === 'ArrowLeft') next = (index + (rtl ? 1 : -1) + count) % count;
                else return;
                event.preventDefault();
                this.select(next, true);
            },
        };
    });
}
