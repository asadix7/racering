// The existing public site treats an absent site_theme as dark.
export function publicShell() {
    return {
        theme: 'dark',
        panel: '',
        togglePanel(name) { this.panel = this.panel === name ? '' : name; },
        closePanel(name) { if (this.panel === name) this.panel = ''; },
        init() {
            this.theme = document.body.dataset.theme === 'light' ? 'light' : 'dark';
        },
        toggleTheme() {
            this.setTheme(this.theme === 'light' ? 'dark' : 'light');
        },
        setTheme(value) {
            if (!['light','dark'].includes(value)) return;
            this.theme = value;
            document.body.dataset.theme = this.theme;
            try { localStorage.setItem('site_theme', this.theme); } catch { /* Optional persistence. */ }
        },
    };
}
