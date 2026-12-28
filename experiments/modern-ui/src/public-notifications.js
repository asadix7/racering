import { createAsyncInteraction } from './async-interactions.js';

export function publicNotifications(options = {}) {
    const shared = createAsyncInteraction({...options,listenHistory:false});
    let opened = false, channel, client, timer, visible, refresh, connected, stopped=false, dirty=false;
    const schedule = component => { dirty=true; clearTimeout(timer); if(!stopped&&!document.hidden)timer=setTimeout(()=>{if(component.writing||component.loading){schedule(component);return;}dirty=false;component.load();},400); };
    return {
        ...shared, tab:'personal', unread:0, writing:false,
        items:{personal:[],announcements:[]}, counts:{personal:0,announcements:0},
        init(){
            shared.init.call(this); this.unread=Number(this.$root.dataset.unread)||0;
            const id=this.$root.dataset.userId;
            refresh=()=>schedule(this);
            visible=()=>{if(!document.hidden)refresh();};
            document.addEventListener('visibilitychange',visible);
            try {
                client=window.atoritRealtime?.get();
                if(client&&/^[1-9][0-9]*$/.test(id)){
                    channel=client.subscribe('private-App.Models.User.'+id);
                    channel.bind('notifications.changed',refresh);
                    channel.bind('pusher:subscription_succeeded',refresh);
                    if(channel.subscribed)refresh();
                }
            }catch{/* Opening the menu still fetches authoritative data. */}
        },
        destroy(){
            stopped=true;clearTimeout(timer);document.removeEventListener('visibilitychange',visible);
            channel?.unbind('notifications.changed',refresh);
            channel?.unbind('pusher:subscription_succeeded',refresh);
            shared.destroy.call(this);
        },
        loadOnOpen(){if(opened)return;opened=true;if(!this.writing)return this.load();},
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
            }finally{this.writing=false;if(dirty)schedule(this);}
        },
    };
}
