export function registerDataComponents(Alpine) {
    Alpine.data('atoritWizard', () => {
        let form, submit, onErrors, onEdit, onBranch, invalidPending = false, focusFrame = 0, focusGeneration = 0;
        const branchDisabled = new Map();
        return {
            active: 0, count: 0, completed: [], optional: [], skipped: [], excluded: [],
            get available() { return Array.from({length:this.count},(_,i)=>i).filter(i=>!this.excluded.includes(i)); },
            get position() { return this.available.indexOf(this.active)+1; },
            get last() { return this.available.at(-1); },
            get previous() { return this.available[this.position-2]; },
            get busy() { return form?.getAttribute('aria-busy')==='true' || form?.dataset.asyncOutcomeUnknown==='true'; },
            init() {
                this.count = Math.max(0, Number.parseInt(this.$root.dataset.stepCount,10) || 0);
                this.active = Math.max(0, Math.min(this.count - 1, Number(this.$root.dataset.initialStep) || 0));
                try {
                    this.optional = JSON.parse(this.$root.dataset.optionalSteps || '[]')
                        .filter(index => Number.isInteger(index) && index >= 0 && index < this.count - 1);
                } catch { this.optional = []; }
                form = this.$root.closest('form');
                submit = event => {
                    if (event.defaultPrevented) return;
                    if (this.busy) { event.preventDefault(); return; }
                    if (this.active === this.last) return;
                    event.preventDefault();
                    this.next();
                };
                onErrors = event => this.revealServerErrors(event.detail?.first);
                onEdit = event => {
                    const panel = event.target.closest?.('[data-wizard-panel]');
                    if (!panel || !this.$root.contains(panel)) return;
                    const index=Number(panel.dataset.wizardPanel);
                    this.completed=this.completed.filter(step=>step<index);
                    this.skipped=this.skipped.filter(step=>step<index);
                };
                onBranch = event => {
                    if (event.target!==this.$root || !Array.isArray(event.detail?.excluded)) return;
                    this.setExcluded(event.detail.excluded);
                };
                for (const name of ['input','change','atorit:media-changed']) this.$root.addEventListener(name,onEdit);
                this.$root.addEventListener('atorit:wizard:branch',onBranch);
                try { this.setExcluded(JSON.parse(this.$root.dataset.excludedSteps || '[]')); } catch {}
                form?.addEventListener('submit', submit, true);
                form?.addEventListener('atorit:form-errors', onErrors);
                this.$nextTick(() => this.revealServerErrors());
            },
            panel(index) {
                return this.$root.querySelector('[data-wizard-panel="' + index + '"]');
            },
            setExcluded(indices) {
                if (this.busy || !Array.isArray(indices)) return;
                // Only consumers explicitly declaring conditional steps can exclude them. The final step is always reachable.
                let allowed=[];
                try { allowed=JSON.parse(this.$root.dataset.conditionalSteps || '[]'); } catch {}
                if (!Array.isArray(allowed)) return;
                const next=[...new Set(indices.filter(i=>Number.isInteger(i)&&i>=0&&i<this.count-1&&allowed.includes(i)))].sort((a,b)=>a-b);
                if (next.join(',')===this.excluded.join(',')) return;
                for (const [control,disabled] of branchDisabled) control.disabled=disabled;
                branchDisabled.clear();
                this.excluded=next;
                for (const index of next) for (const control of this.panel(index)?.querySelectorAll('input,select,textarea,button') || []) {
                    branchDisabled.set(control,control.disabled); control.disabled=true;
                }
                this.completed=[]; this.skipped=[];
                if (next.includes(this.active)) this.show(this.available.find(i=>i>this.active) ?? this.last);
            },
            go(index) {
                if (this.busy || !this.available.includes(index) || index===this.active) return;
                if (index>this.active) { if(index===this.available[this.position]) this.next(); return; }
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
            next(skip = false) {
                if (this.busy || this.active === this.last) return;
                if (skip && !this.optional.includes(this.active)) return;
                const panel = this.panel(this.active);
                if (!panel) return;
                const invalid = [...panel.querySelectorAll('input,select,textarea')].find(input => input.willValidate && !input.validity.valid);
                if (invalid) { invalid.reportValidity(); return; }
                // Optional skip never bypasses invalid entered values or removes existing input.
                if (skip) {
                    this.skipped=[...new Set([...this.skipped,this.active])];
                    this.completed=this.completed.filter(i=>i!==this.active);
                } else {
                    this.completed=[...new Set([...this.completed,this.active])];
                    this.skipped=this.skipped.filter(i=>i!==this.active);
                }
                this.show(this.available[this.position]);
            },
            revealInvalid(event) {
                const panel = event.target.closest('[data-wizard-panel]');
                if (!panel || !this.$root.contains(panel)) return;
                const index = Number(panel.dataset.wizardPanel);
                if (invalidPending) { event.preventDefault(); return; }
                invalidPending = true;
                this.completed = this.completed.filter(step => step < index);
                this.skipped = this.skipped.filter(step => step < index);
                if (index !== this.active) {
                    event.preventDefault();
                    this.show(index,event.target);
                }
                this.$nextTick(() => { invalidPending = false; });
            },
            revealServerErrors(first = null) {
                const input = first && this.$root.contains(first) && !first.disabled && first.type!=='hidden' ? first : [...this.$root.querySelectorAll('[data-wizard-panel] [aria-invalid="true"]')].find(el => !el.disabled && el.type !== 'hidden');
                const panel = input?.closest('[data-wizard-panel]');
                if (!panel) return;
                const index = Number(panel.dataset.wizardPanel);
                this.completed = this.completed.filter(step => step < index);
                this.skipped = this.skipped.filter(step => step < index);
                this.show(index,input);
            },
            destroy() {
                focusGeneration++;
                cancelAnimationFrame(focusFrame);
                form?.removeEventListener('submit',submit,true);
                form?.removeEventListener('atorit:form-errors',onErrors);
                for (const name of ['input','change','atorit:media-changed']) this.$root.removeEventListener(name,onEdit);
                this.$root.removeEventListener('atorit:wizard:branch',onBranch);
                for(const [control,disabled] of branchDisabled) control.disabled=disabled;
                branchDisabled.clear();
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
