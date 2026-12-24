// Admin-only progressive enhancement. Native disclosures remain usable without JS.
const storageKey = 'atorit.modern-admin.theme';

export function adminShell() {
    return {
        theme: 'light',
        menuOpen: true,
        media: null,
        mediaListener: null,
        init() {
            const initial = document.body.dataset.theme === 'dark' ? 'dark' : 'light';
            let saved;
            try { saved = localStorage.getItem(storageKey); } catch { /* Storage may be unavailable. */ }
            this.theme = saved === 'light' || saved === 'dark' ? saved : initial;
            this.applyTheme();

            this.media = matchMedia('(min-width: 900px)');
            this.setMenu(this.media.matches);
            this.mediaListener = event => this.setMenu(event.matches);
            this.media.addEventListener('change', this.mediaListener);
        },
        destroy() {
            this.media?.removeEventListener('change', this.mediaListener);
        },
        setMenu(open) {
            const menu = this.$root.querySelector('[data-admin-menu]');
            if (!menu) return;
            menu.open = open;
            this.menuOpen = open;
        },
        syncMenu(event) {
            this.menuOpen = event.currentTarget.open;
        },
        toggleMenu() {
            this.setMenu(!this.$root.querySelector('[data-admin-menu]')?.open);
        },
        applyTheme() {
            document.body.dataset.theme = this.theme;
        },
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            this.applyTheme();
            try { localStorage.setItem(storageKey, this.theme); } catch { /* Theme still works for this page. */ }
        },
    };
}
