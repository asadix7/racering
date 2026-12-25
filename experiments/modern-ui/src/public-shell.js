// The existing public site treats an absent site_theme as dark.
export function publicShell() {
    return {
        theme: 'dark',
        init() {
            this.theme = document.body.dataset.theme === 'light' ? 'light' : 'dark';
        },
        toggleTheme() {
            this.theme = this.theme === 'light' ? 'dark' : 'light';
            document.body.dataset.theme = this.theme;
            try { localStorage.setItem('site_theme', this.theme); } catch { /* Optional persistence. */ }
        },
    };
}
