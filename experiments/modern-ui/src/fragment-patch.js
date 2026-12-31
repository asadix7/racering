// Explicitly keyed, read-only islands. The server remains the source of truth.
const selector = '[data-async-key]';
const stateful = 'form, input, textarea, select, dialog, [x-data], [data-async-form], [data-ui-kit-open], [data-ui-countdown], [data-ui-action-menu], details';
const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const safe = node => !node.matches(stateful) && !node.querySelector(stateful) && !node.parentElement?.closest(selector);

function uniqueIslands(root) {
    const map = new Map(), duplicates = new Set();
    for (const node of root.querySelectorAll(selector)) {
        const key = node.dataset.asyncKey;
        if (!key || !safe(node)) continue;
        if (map.has(key)) duplicates.add(key);
        else map.set(key,node);
    }
    for (const key of duplicates) map.delete(key);
    return map;
}

function signature(node) {
    const copy = node.cloneNode(true);
    // Icons are rendered client-side; compare their original semantic identity.
    for (const icon of copy.querySelectorAll('[data-atorit-icon]')) {
        icon.removeAttribute('data-icon-rendered');
        icon.replaceChildren();
    }
    return copy.outerHTML;
}

export function animateUpdate(node, kind = 'changed') {
    if (!node?.animate || reduced()) return;
    const frames = kind === 'new'
        ? [{opacity:0,transform:'translateY(5px)'},{opacity:1,transform:'none'}]
        : [{opacity:.72},{opacity:1}];
    node.animate(frames,{duration:180,easing:'ease-out'});
}

// Reconcile explicitly opted-in read-only islands within an authoritative fragment.
// All unmarked elements are replaced.
export function patchReadOnlyChildren(container, fragment, Alpine) {
    const old = uniqueIslands(container), next = uniqueIslands(fragment);
    const changed = [];
    const retained = new Set();
    const active = document.activeElement;
    const activeKey = active?.closest(selector)?.dataset.asyncKey;
    Alpine.mutateDom(() => {
        for (const [key,node] of next) {
            const previous = old.get(key);
            if (previous && signature(previous) === signature(node)) {
                // Only stateless, explicitly marked elements may survive.
                node.replaceWith(previous);
                retained.add(previous);
            } else changed.push([node,previous?'changed':'new']);
        }
        for (const child of container.children) Alpine.destroyTree(child);
        container.replaceChildren(fragment);
        for (const child of container.children) Alpine.initTree(child);
    });
    for (const [node,kind] of changed) if (node.isConnected) animateUpdate(node,kind);
    if (activeKey && active && document.activeElement!==active) {
        const match = [...container.querySelectorAll(selector)].find(el=>el.dataset.asyncKey===activeKey);
        const target = active.isConnected ? active : match?.matches('a,button') ? match : match?.querySelector('a,button');
        target?.focus({preventScroll:true});
    }
    return {retained:retained.size,changed:changed.length};
}
