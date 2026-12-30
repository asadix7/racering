// One mounted panel, native GET fallback, scoped history and short-lived in-memory cache.
export function createDynamicTabs({window:win,keys,pageKeys={},ttl=30000}) {
    const allowed=new Set(keys), cache=new Map();
    let generation=0, ended=false;
    const readTab=url=>{const key=url.searchParams.get('tab')||keys[0];return allowed.has(key)?key:keys[0];};
    const cacheKey=(key,url)=>key+':'+(pageKeys[key]?url.searchParams.get(pageKeys[key])||'1':'1');
    const nativeClick=event=>!event.defaultPrevented&&event.button===0&&!event.ctrlKey&&!event.metaKey&&!event.shiftKey&&!event.altKey;
    const sameProfile=(url,base)=>url.origin===base.origin&&url.pathname===base.pathname;
    return {
        activeTab:keys[0], displayedTab:keys[0], tabLoading:false, tabError:'',
        initTabs() {
            if(!this.$refs.tabPanel)return;
            const initial=this.$root.dataset.activeTab;
            this.activeTab=this.displayedTab=allowed.has(initial)?initial:keys[0];
        },
        destroyTabs(){ended=true;++generation;cache.clear();},
        invalidateTabs(){cache.clear();},
        selectTab(event) {
            if(!nativeClick(event)||!this.$refs.tabPanel)return;
            const link=event.currentTarget;
            if((link.target&&link.target!=='_self')||link.hasAttribute('download'))return;
            const url=new URL(link.href,win.location.href),base=new URL(this.profileUrl,win.location.href);
            if(!sameProfile(url,base)||!allowed.has(link.dataset.dynamicTab))return;
            event.preventDefault();
            if(this.$root?.querySelector?.('[data-public-mutation="true"]'))return;
            // Links are server-rendered fallbacks; use current query so pagination is retained.
            const current=new URL(win.location.href);
            current.searchParams.set('tab',link.dataset.dynamicTab);
            current.searchParams.delete('section');current.hash='';
            return this.loadTab(link.dataset.dynamicTab,current,{push:true});
        },
        paginateTab(event) {
            if(!nativeClick(event)||!pageKeys[this.activeTab])return;
            const link=event.target.closest?.('a[href]');
            if(!link||!link.closest('.ui-pagination')||(link.target&&link.target!=='_self')||link.hasAttribute('download'))return;
            const url=new URL(link.href,win.location.href),base=new URL(this.profileUrl,win.location.href);
            if(!sameProfile(url,base))return;
            event.preventDefault();
            if(this.$root?.querySelector?.('[data-public-mutation="true"]'))return;
            const current=new URL(win.location.href),page=pageKeys[this.activeTab];
            if(url.searchParams.has(page))current.searchParams.set(page,url.searchParams.get(page));else current.searchParams.delete(page);
            current.searchParams.set('tab',this.activeTab);current.searchParams.delete('section');current.hash='';
            return this.loadTab(this.activeTab,current,{push:true,focus:true});
        },
        restoreTab(){const url=new URL(win.location.href);return this.loadTab(readTab(url),url,{force:true});},
        retryTab(){return this.loadTab(this.activeTab,new URL(win.location.href),{force:true});},
        async loadTab(key,url,{push=false,force=false,focus=false}={}) {
            if(ended||!allowed.has(key)||!this.$refs.tabPanel)return;
            const base=new URL(this.profileUrl,win.location.href);
            if(!sameProfile(url,base))return;
            const serial=++generation;
            this.onTabNavigation?.();this.cancel('tab');this.cancel('live');
            this.activeTab=key;this.tabError='';this.tabLoading=true;
            url=new URL(url);url.searchParams.set('tab',key);url.searchParams.delete('section');
            if(push&&url.href!==win.location.href)win.history.pushState(win.history.state,'',url.href);
            const id=cacheKey(key,url), entry=cache.get(id);
            let fragment;
            if(!force&&entry&&Date.now()-entry.at<ttl)fragment=entry.fragment.cloneNode(true);
            else {
                const request=new URL(url);request.searchParams.set('section',key);
                fragment=await this.runRequest('tab',signal=>this.http().get(request.href,{responseType:'html',signal}),{store:false});
                if(fragment&&serial===generation){if(cache.size>=12)cache.delete(cache.keys().next().value);cache.set(id,{at:Date.now(),fragment:fragment.cloneNode(true)});}
            }
            if(ended||serial!==generation)return;
            this.tabLoading=false;
            if(!fragment){this.tabError=this.error||'دریافت محتوا انجام نشد.';return;}
            this.$refs.tabPanel.replaceChildren(fragment);
            this.displayedTab=key;
            if(focus)this.$nextTick?.(()=>this.$refs.tabPanel?.focus({preventScroll:true}));
        },
    };
}
