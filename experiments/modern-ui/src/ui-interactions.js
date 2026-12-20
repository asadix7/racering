// Progressive enhancement: preserve native form semantics and submitter name/value.
export function mountUiInteractions(root = document) {
    const countdowns = [...root.querySelectorAll('[data-ui-countdown]')];
    const tick = () => {
        for (const node of countdowns) {
            const time = node.querySelector('time');
            const deadline = Date.parse(node.dataset.uiCountdown);
            if (!time || !Number.isFinite(deadline)) continue;
            const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            time.textContent = remaining === 0 ? 'پایان مهلت — وضعیت را بازخوانی کنید' :
                String(Math.floor(remaining / 60)).padStart(2, '0') + ':' + String(remaining % 60).padStart(2, '0');
        }
    };
    if (countdowns.length) { tick(); setInterval(tick, 1000); }
    root.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || !form.closest('.modern-shell') || event.defaultPrevented) return;
        if (form.dataset.uiSubmitting === 'true') { event.preventDefault(); return; }
        // Do not disable submitter: accept/reject use its name and value.
        form.dataset.uiSubmitting = 'true';
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        root.querySelectorAll('form[data-ui-submitting]').forEach(form => {
            delete form.dataset.uiSubmitting; form.removeAttribute('aria-busy');
        });
    });
}
