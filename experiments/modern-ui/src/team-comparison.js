import { createAsyncInteraction } from './async-interactions.js';

export function createTeamComparison(options={}) {
    const interaction=createAsyncInteraction(options);
    const win=options.window ?? globalThis.window;
    return {
        ...interaction, endpoint:'', target:'',
        init(){interaction.init.call(this); this.endpoint=this.$root.dataset.comparisonUrl;},
        compare(){
            const url=new URL(this.endpoint,win.location.href);
            const data=new FormData(this.$refs.form);
            for(const key of ['first','second']) url.searchParams.set(key,String(data.get(key)??'').trim());
            return this.load(url,true);
        },
        async load(url,push=false){
            const target=new URL(url,win.location.href),base=new URL(this.endpoint,win.location.href);
            if(target.origin!==base.origin||target.pathname!==base.pathname)return;
            this.target=target.href;
            const fragment=await this.runRequest('comparison',signal=>this.http().get(target.href,{responseType:'html',signal}),{mode:'replace',store:false});
            if(!fragment||this.target!==target.href||!this.$refs?.results)return;
            this.$refs.results.replaceChildren(fragment);
            if(push && target.href!==win.location.href)win.history.pushState(win.history.state,'',target.href);
            this.$refs.results.focus({preventScroll:true});
        },
        retry(){if(this.target)return this.load(this.target);},
        paginate(event){
            if(event.defaultPrevented||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
            const anchor=event.target.closest?.('.ui-pagination a[href]');
            if(!anchor||!this.$refs.results.contains(anchor)||anchor.target||anchor.hasAttribute('download'))return;
            const url=new URL(anchor.href,win.location.href),base=new URL(this.endpoint,win.location.href);
            if(url.origin!==base.origin||url.pathname!==base.pathname)return;
            event.preventDefault();return this.load(url,true);
        },
        handlePopState(){
            const url=new URL(win.location.href);
            for(const key of ['first','second'])this.$refs.form.elements.namedItem(key).value=url.searchParams.get(key)??'';
            return this.load(url);
        },
    };
}
export function registerTeamComparison(Alpine){Alpine.data('teamComparison',()=>createTeamComparison());}
