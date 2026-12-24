// Admin-only progressive enhancement. Native disclosures remain usable without JS.
const storageKey = 'atorit.modern-admin.theme';

export function adminShell() {
    return {
        theme: 'light',
        init() {
            const initial = document.body.dataset.theme === 'dark' ? 'dark' : 'light';
            let saved;
            try { saved = localStorage.getItem(storageKey); } catch { /* Storage may be unavailable. */ }
            this.theme = saved === 'light' || saved === 'dark' ? saved : initial;
            this.applyTheme();

            const menu = this.$root.querySelector('[data-admin-menu]');
            if (menu && matchMedia('(max-width: 899px)').matches) menu.open = false;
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
