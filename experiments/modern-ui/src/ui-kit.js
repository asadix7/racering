// Scoped native dialogs; no HTML injection, global selectors or form interception.
// Native showModal provides focus trapping and inert background; restore opener on close.
import { mountDialogLifecycle } from './dialog-lifecycle.js';

export function mountUiKit(root = document) {
    const openers = new WeakMap();
    const bound = new WeakSet();
    const closing = new WeakMap();
    const lifecycle = mountDialogLifecycle(root, { requestClose, isPending });
    // Existing async controllers expose these markers on the region/form.
    // The form may live outside the dialog (footer submit button with form="…").
    function isPending(dialog) {
        if (dialog.closest('[data-async-mutation-pending="true"],[data-public-mutation="true"],[data-ui-kit-pending="true"]')
            || dialog.querySelector('[aria-busy="true"][data-async-form],form[aria-busy="true"],[data-ui-kit-pending="true"]')) return true;
        if (dialog.closest('form[aria-busy="true"]')) return true;
        return Array.from(dialog.querySelectorAll('button,input')).some(control =>
            control.form?.getAttribute('aria-busy') === 'true');
    }
    function announceBlocked(dialog) {
        const status = dialog.querySelector('[data-ui-kit-close-status]');
        if (status) {
            status.hidden = false;
            status.textContent = 'عملیات در حال ثبت است؛ تا مشخص شدن نتیجه، پنجره را نبندید.';
        }
    }
    function clearStatus(dialog) {
        const status = dialog.querySelector('[data-ui-kit-close-status]');
        if (status) { status.hidden = true; status.textContent = ''; }
    }
    function requestClose(dialog, returnValue, { immediate = false, fromHistory = false } = {}) {
        if (!dialog.open || closing.has(dialog)) return false;
        if (isPending(dialog)) { announceBlocked(dialog); return false; }
        clearStatus(dialog);
        // Consumers opt in explicitly; do not infer dirty state from payment/consent fields.
        if (dialog.dataset.uiKitDirty === 'true' && !window.confirm('تغییرات ذخیره نشده‌اند. از بستن پنجره مطمئن هستید؟')) return false;
        const close = () => {
            lifecycle.userClosing(dialog, fromHistory);
            returnValue === undefined ? dialog.close() : dialog.close(returnValue);
        };
        if (immediate || !dialog.closest('.modern-glass') || matchMedia('(prefers-reduced-motion: reduce)').matches || !dialog.animate) {
            close();
            return true;
        }
        // Keep native focus/inertness until exit finishes. Recheck if a submission starts during exit.
        const animation = dialog.animate([{opacity:1},{opacity:0}], {duration:160,easing:'ease-in',fill:'forwards'});
        closing.set(dialog, animation);
        const finish = () => {
            if (closing.get(dialog) !== animation) return;
            closing.delete(dialog);
            animation.cancel();
            if (!dialog.open) return;
            if (isPending(dialog)) { announceBlocked(dialog); return; }
            close();
        };
        animation.finished.then(finish, finish);
        return true;
    }
    // Native details provide a no-JS fallback. Close on outside interaction
    // without intercepting links, forms, or the existing navigation router.
    root.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;
        for (const menu of root.querySelectorAll('.modern-shell [data-ui-action-menu][open]')) {
            if (!menu.contains(event.target) && !event.target.closest('dialog[open]')) menu.open = false;
        }
    });
    root.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !(event.target instanceof Element)) return;
        const menu = event.target.closest('[data-ui-action-menu][open]');
        if (!menu || event.target.closest('dialog[open]')) return;
        event.preventDefault();
        menu.open = false;
        menu.querySelector('summary')?.focus();
    });
    root.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;
        const opener = event.target.closest('[data-ui-kit-open]');
        if (opener && opener.closest('.modern-shell')) {
            const dialog = root.getElementById(opener.dataset.uiKitOpen);
            if (!(dialog instanceof HTMLDialogElement) || !dialog.matches('[data-ui-kit-dialog]') || !dialog.closest('.modern-shell') || dialog.open || closing.has(dialog) || opener.matches(':disabled,[aria-disabled="true"]')) return;
            event.preventDefault();
            // The UI kit owns a single modal at a time; unrelated native dialogs are not intercepted.
            if (root.querySelector('dialog[data-ui-kit-dialog][open]')) return;
            clearStatus(dialog);
            openers.set(dialog, opener);
            if (!bound.has(dialog)) {
                bound.add(dialog);
                dialog.addEventListener('cancel', event => {
                    if (event.defaultPrevented) return;
                    event.preventDefault();
                    requestClose(dialog);
                });
                // A native method="dialog" submit is a dismissal, not a server mutation.
                dialog.addEventListener('submit', event => {
                    if (event.defaultPrevented || !(event.target instanceof HTMLFormElement)) return;
                    const method = event.submitter?.getAttribute('formmethod') || event.target.getAttribute('method');
                    if (method?.toLowerCase() !== 'dialog') return;
                    event.preventDefault();
                    requestClose(dialog, event.submitter?.value);
                });
                dialog.addEventListener('close', () => {
                    // Programmatic success/security closes deliberately bypass the user guard.
                    const animation = closing.get(dialog);
                    closing.delete(dialog);
                    animation?.cancel();
                    if (dialog.open) return;
                    clearStatus(dialog);
                    lifecycle.closed(dialog);
                    const previous = openers.get(dialog);
                    openers.delete(dialog);
                    if (previous?.isConnected && !previous.matches(':disabled,[aria-disabled="true"]') &&
                        !root.querySelector('dialog[open]')) {
                        const menu = previous.closest('[data-ui-action-menu]');
                        (menu && !menu.open ? menu.querySelector('summary') : previous)?.focus({preventScroll:true});
                    }
                });
            }
            dialog.showModal();
            lifecycle.opened(dialog, opener);
            return;
        }
        const close = event.target.closest('[data-ui-kit-close]');
        const dialog = close?.closest('dialog[data-ui-kit-dialog]');
        if (dialog instanceof HTMLDialogElement && dialog.open) {
            event.preventDefault();
            requestClose(dialog);
        }
    });
    let pending = false;
    let icons;
    const renderIcons = async () => {
        pending = false;
        const nodes = [...root.querySelectorAll('.modern-shell [data-atorit-icon]:not([data-icon-rendered])')];
        if (!nodes.length) return;
        try {
            icons ??= import('./atorit-icons.js').catch(error => { icons = undefined; throw error; });
            const library = await icons;
            const names = {'arrow-left':'ArrowLeft','arrow-right':'ArrowRight','check':'Check','chevron-down':'ChevronDown','chevron-left':'ChevronLeft','chevron-right':'ChevronRight','circle-alert':'CircleAlert','clock':'Clock','credit-card':'CreditCard','crown':'Crown','gamepad-2':'Gamepad2','medal':'Medal','search':'Search','shield':'Shield','trophy':'Trophy','users':'Users','wallet':'Wallet','x':'X','sun':'Sun','moon':'Moon','bell':'Bell','menu':'Menu','plus':'Plus','layout-dashboard':'LayoutDashboard','life-buoy':'LifeBuoy','settings':'Settings','log-out':'LogOut','heart':'Heart','map-pin':'MapPin','phone':'Phone','mail':'Mail','image-plus':'ImagePlus','rocket':'Rocket','cloud':'Cloud','cloud-off':'CloudOff','refresh-cw':'RefreshCw'};
            for (const node of nodes) {
                if (!node.isConnected || node.dataset.iconRendered) continue;
                const shape = library[names[node.dataset.atoritIcon]];
                if (!Array.isArray(shape)) continue;
                const svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
                for (const [k,v] of Object.entries({viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':'2','stroke-linecap':'round','stroke-linejoin':'round','aria-hidden':'true',focusable:'false'})) svg.setAttribute(k,v);
                for (const [tag,attrs] of shape) {
                    const el = document.createElementNS('http://www.w3.org/2000/svg',tag);
                    for (const [key,value] of Object.entries(attrs)) if (key !== 'key') el.setAttribute(key,value);
                    svg.append(el);
                }
                node.replaceChildren(svg);
                node.dataset.iconRendered = 'true';
            }
        } catch (error) { console.error('Atorit icon loading failed', error); }
    };
    const schedule = () => { if (!pending) { pending = true; queueMicrotask(renderIcons); } };
    schedule();
    new MutationObserver(records => {
        if (records.some(record => [...record.addedNodes].some(node => node instanceof Element && (node.matches('[data-atorit-icon]') || node.querySelector('[data-atorit-icon]'))))) schedule();
    }).observe(root.body, { childList:true, subtree:true });
}
