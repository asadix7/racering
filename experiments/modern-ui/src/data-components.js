export function registerDataComponents(Alpine) {
    Alpine.data('atoritWizard', () => {
        let form, submit, onErrors, invalidPending = false, focusFrame = 0, focusGeneration = 0;
        return {
            active: 0, count: 0, completed: [], optional: [],
            init() {
                this.count = Number(this.$root.dataset.stepCount);
                this.active = Math.max(0, Math.min(this.count - 1, Number(this.$root.dataset.initialStep) || 0));
                try {
                    this.optional = JSON.parse(this.$root.dataset.optionalSteps || '[]')
                        .filter(index => Number.isInteger(index) && index >= 0 && index < this.count - 1);
                } catch { this.optional = []; }
                form = this.$root.closest('form');
                submit = event => {
                    if (event.defaultPrevented || this.active === this.count - 1) return;
                    event.preventDefault();
                    this.next();
                };
                onErrors = () => this.revealServerErrors();
                form?.addEventListener('submit', submit, true);
                form?.addEventListener('atorit:form-errors', onErrors);
                this.$nextTick(() => this.revealServerErrors());
            },
            panel(index) {
                return this.$root.querySelector('[data-wizard-panel="' + index + '"]');
            },
            go(index) {
                if (!Number.isInteger(index) || index < 0 || index >= this.count || index === this.active || index > this.active + 1) return;
                if (index > this.active) { this.next(); return; }
                this.show(index);
            },
            show(index, target = null) {
                this.active = index;
                cancelAnimationFrame(focusFrame);
                const generation = ++focusGeneration;
                this.$nextTick(() => {
                    let attempts = 0;
                    const focus = () => {
                        if (generation !== focusGeneration || this.active !== index || !this.$root.isConnected) return;
                        const panel = this.panel(index);
                        if (!panel) return;
                        // Alpine x-show can defer display until after nextTick.
                        if (!panel.getClientRects().length) {
                            if (++attempts < 60) focusFrame = requestAnimationFrame(focus);
                            return;
                        }
                        const candidate = target?.getClientRects().length ? target : target?.closest('[data-image-editor]')?.querySelector('.ui-image-choose');
                        (candidate || panel.querySelector('h3'))?.focus();
                    };
                    focusFrame = requestAnimationFrame(focus);
                });
            },
            next() {
                if (this.active >= this.count - 1) return;
                const panel = this.panel(this.active);
                if (!panel) return;
                const invalid = [...panel.querySelectorAll('input,select,textarea')].find(input => input.willValidate && !input.validity.valid);
                if (invalid) { invalid.reportValidity(); return; }
                if (!this.completed.includes(this.active)) this.completed = [...this.completed,this.active];
                this.show(this.active + 1);
            },
            revealInvalid(event) {
                const panel = event.target.closest('[data-wizard-panel]');
                if (!panel || !this.$root.contains(panel)) return;
                const index = Number(panel.dataset.wizardPanel);
                if (invalidPending) { event.preventDefault(); return; }
                invalidPending = true;
                this.completed = this.completed.filter(step => step < index);
                if (index !== this.active) {
                    event.preventDefault();
                    this.show(index,event.target);
                }
                this.$nextTick(() => { invalidPending = false; });
            },
            revealServerErrors() {
                const input = [...this.$root.querySelectorAll('[data-wizard-panel] [aria-invalid="true"]')].find(el => !el.disabled && el.type !== 'hidden');
                const panel = input?.closest('[data-wizard-panel]');
                if (!panel) return;
                const index = Number(panel.dataset.wizardPanel);
                this.completed = this.completed.filter(step => step < index);
                this.show(index,input);
            },
            destroy() {
                focusGeneration++;
                cancelAnimationFrame(focusFrame);
                form?.removeEventListener('submit',submit,true);
                form?.removeEventListener('atorit:form-errors',onErrors);
            },
        };
    });
    Alpine.data('atoritSeriesChart', () => {
        let chart;
        let disposed = false;
        return {
            ready: false,
            async init() {
                try {
                    const points = JSON.parse(this.$el.dataset.series);
                    const styles = getComputedStyle(this.$el);
                    const color = key => styles.getPropertyValue(key).trim();
                    const type = this.$el.dataset.chartType;
                    const { createAtoritChart } = await import('./atorit-charts.js');
                    if (disposed) return;
                    chart = await createAtoritChart(this.$refs.canvas, {
                        type,
                        data: { labels: points.map(point => point.label), datasets: [{
                            data: points.map(point => Number(point.value)),
                            borderColor: color('--ui-primary'), backgroundColor: color('--ui-primary') + '66',
                            borderWidth: 2, tension: .3, pointRadius: 3, borderRadius: 6,
                        }] },
                        options: {
                            responsive: true, maintainAspectRatio: false,
                            animation: false,
                            plugins: { legend: { display: false }, tooltip: { rtl: true, textDirection: 'rtl' } },
                            scales: { x: { ticks: { color: color('--ui-muted') }, grid: { display: false } },
                                y: { beginAtZero: true, ticks: { color: color('--ui-muted') }, grid: { color: color('--ui-border') + '44' } } },
                        },
                    });
                    if (disposed) { chart?.destroy(); return; }
                    this.ready = Boolean(chart);
                    this.$nextTick(() => chart?.resize());
                } catch {
                    // The server-rendered table remains available if chart loading fails.
                    this.ready = false;
                }
            },
            destroy() { disposed = true; chart?.destroy(); },
        };
    });
}
