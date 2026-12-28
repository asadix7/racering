import {mountPublicNavigation} from './public-navigation.js';
// The existing public site treats an absent site_theme as dark.
export function publicShell(Alpine) {
    let navigation;
    return {
        theme: 'dark',
        panel: '', arena:false, navigationLoading:false, navigationError:'', failedUrl:'',
        togglePanel(name) { this.panel = this.panel === name ? '' : name; },
        closePanel(name) { if (this.panel === name) this.panel = ''; },
        init() {
            this.theme = document.body.dataset.theme === 'light' ? 'light' : 'dark';
            this.arena=this.$root.dataset.publicBackdrop==='arena';
            if(this.$root.hasAttribute('data-public-navigation')&&Alpine)navigation=mountPublicNavigation(this.$root,this,Alpine);
        },
        retryNavigation(){navigation?.retry();},
        destroy(){navigation?.destroy();},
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
