// Scoped native dialogs; no HTML injection, global selectors or form interception.
// Native showModal provides focus trapping and inert background; restore opener on close.
export function mountUiKit(root = document) {
    const openers = new WeakMap();
    const bound = new WeakSet();
    const closing = new WeakSet();
    function closeDialog(dialog) {
        if (!dialog.open || closing.has(dialog)) return;
        if (!dialog.closest('.modern-glass') || matchMedia('(prefers-reduced-motion: reduce)').matches || !dialog.animate) {
            dialog.close();
            return;
        }
        closing.add(dialog);
        // Keep native modal focus/inertness until the exit completes.
        const animation = dialog.animate([{opacity:1},{opacity:0}], {duration:160,easing:'ease-in',fill:'forwards'});
        const finish = () => {
            closing.delete(dialog);
            if (dialog.open) dialog.close();
            animation.cancel();
        };
        animation.finished.then(finish, finish);
    }
    // Native details provide a no-JS fallback. Close on outside interaction
    // without intercepting links, forms, or the existing navigation router.
    root.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;
        for (const menu of root.querySelectorAll('.modern-shell [data-ui-action-menu][open]')) {
            if (!menu.contains(event.target)) menu.open = false;
        }
        const action = event.target.closest('[data-ui-action-menu-panel] a, [data-ui-action-menu-panel] button, .ui-kit-action-menu-panel a, .ui-kit-action-menu-panel button');
        const menu = action?.closest('[data-ui-action-menu]');
        if (menu && action.hasAttribute('data-ui-kit-open')) {
            // Dialog openers keep their native focus restoration target visible.
            menu.open = true;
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
            if (!(dialog instanceof HTMLDialogElement) || !dialog.matches('[data-ui-kit-dialog]') || !dialog.closest('.modern-shell') || dialog.open || opener.matches(':disabled,[aria-disabled="true"]')) return;
            event.preventDefault();
            openers.set(dialog, opener);
            if (!bound.has(dialog)) {
                bound.add(dialog);
                dialog.addEventListener('cancel', event => {
                    if (!dialog.closest('.modern-glass') || event.defaultPrevented) return;
                    event.preventDefault();
                    closeDialog(dialog);
                });
                dialog.addEventListener('close', () => {
                    const previous = openers.get(dialog);
                    if (previous?.isConnected) previous.focus();
                    openers.delete(dialog);
                });
            }
            dialog.showModal();
            return;
        }
        const close = event.target.closest('[data-ui-kit-close]');
        const dialog = close?.closest('dialog[data-ui-kit-dialog]');
        if (dialog instanceof HTMLDialogElement && dialog.open) {
            event.preventDefault();
            closeDialog(dialog);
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
