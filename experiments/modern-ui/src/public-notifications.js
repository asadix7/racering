import { createAsyncInteraction } from './async-interactions.js';

export function publicNotifications(options = {}) {
    const shared = createAsyncInteraction({...options,listenHistory:false});
    let opened = false;
    return {
        ...shared, tab:'personal', unread:0, writing:false,
        items:{personal:[],announcements:[]}, counts:{personal:0,announcements:0},
        init(){shared.init.call(this); this.unread=Number(this.$root.dataset.unread)||0;},
        loadOnOpen(){if(opened)return;opened=true;return this.load();},
        resetOpen(){opened=false;},
        safeLink(value){
            const fallback=this.$root.dataset.inboxUrl;
            if(typeof value!=='string'||!value)return fallback;
            try {const url=new URL(value,window.location.href);return url.origin===window.location.origin && /^https?:$/.test(url.protocol) && !url.username && !url.password ? url.href : fallback;}catch{return fallback;}
        },
        async load(){
            const result=await this.runRequest('menu',signal=>this.http().get(this.$root.dataset.menuUrl,{signal}),{store:false});
            if(!result)return;
            if(result.ok!==true){this.setError();return;}
            for(const key of ['personal','announcements'])this.items[key]=Array.isArray(result[key])?result[key].filter(item=>item&&typeof item.id==='string'&&typeof item.title==='string').slice(0,12):[];
            this.unread=Math.max(0,Number(result.unreadCount)||0);
            this.counts={personal:Number(result.unreadPersonalCount)||0,announcements:Number(result.unreadAnnouncementCount)||0};
        },
        async markAll(){
            if(this.writing||this.loading||!this.unread)return;
            this.writing=true;
            try{
                const result=await this.runRequest('read-all',signal=>this.http().post(this.$root.dataset.readUrl,{}, {signal}),{mode:'dedupe',store:false});
                if(result?.ok===true)await this.load();
                else if(result)this.setError();
            }finally{this.writing=false;}
        },
    };
}
