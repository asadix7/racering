export function registerDataComponents(Alpine) {
    Alpine.data('atoritWizard', () => ({
        active: 0,
        count: 0,
        init() { this.count = Number(this.$root.dataset.stepCount); },
        go(index) {
            if (index < 0 || index >= this.count) return;
            this.active = index;
            this.$nextTick(() => this.$root.querySelector('[data-wizard-panel="' + index + '"] h3')?.focus());
        },
        next() {
            const panel = this.$root.querySelector('[data-wizard-panel="' + this.active + '"]');
            if (!panel) return;
            const invalid = [...panel.querySelectorAll('input,select,textarea')].find(input => input.willValidate && !input.validity.valid);
            if (invalid) { invalid.reportValidity(); return; }
            this.go(this.active + 1);
        },
        revealInvalid(event) {
            const panel = event.target.closest('[data-wizard-panel]');
            if (!panel) return;
            const index = Number(panel.dataset.wizardPanel);
            if (index === this.active) return;
            event.preventDefault();
            this.active = index;
            this.$nextTick(() => event.target.focus());
        },
    }));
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
