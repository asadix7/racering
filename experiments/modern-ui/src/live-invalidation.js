// Shared invalidation coordinator. Events carry no trusted application data.
export function createInvalidationQueue({refresh, blocked=()=>false, delay=400}={}) {
    let timer, pending=false, running=false, stopped=false;
    const flush = async () => {
        timer=undefined;
        if(stopped || running || !pending || blocked()) return;
        pending=false; running=true;
        try { const result=await refresh(); if(result==='deferred') pending=true; } catch { /* Refresh errors are handled by the consumer. */ }
        finally { running=false; schedule(); }
    };
    function schedule() {
        if(stopped || running || timer || !pending || blocked()) return;
        timer=setTimeout(flush,delay);
    }
    return {
        invalidate(){pending=true;schedule();},
        resume:schedule,
        destroy(){stopped=true;clearTimeout(timer);},
    };
}
export function mountPanelInvalidation(root,{refresh, busy, client=window.atoritRealtime?.get()}={}) {
    const user=root.dataset.asyncLiveUser;
    if(!/^\d+$/.test(user??'') || !client) return ()=>{};
    const name='private-App.Models.User.'+user;
    // The existing dashboard live consumer owns this channel on its page.
    let channel, destroyed=false, dirty=false, subscribed=false;
    const supported=()=>root.querySelector('[data-async-live-page]') && !root.querySelector('[data-team-live]');
    const blocked=()=>!supported() || !subscribed || busy() || dirty || document.visibilityState==='hidden' || Boolean(root.querySelector('dialog[open]'));
    const queue=createInvalidationQueue({refresh,blocked});
    const invalidate=data=>{if(data?.refresh===true) queue.invalidate();};
    const connected=()=>{subscribed=true;queue.invalidate();};
    const disconnected=()=>{subscribed=false;};
    const onState=state=>{if(state.current!=='connected') disconnected();};
    function unbind() {
        if(!channel) return;
        channel.unbind('teams.updated',invalidate);
        channel.unbind('pusher:subscription_succeeded',connected);
        channel.unbind('pusher:subscription_error',disconnected);
        client.connection?.unbind('state_change',onState);
        client.unsubscribe(name); channel=undefined; subscribed=false;
    }
    function sync() {
        if(destroyed) return;
        if(!supported()) {unbind();return;}
        if(!channel) {
            try {
                channel=client.subscribe(name);
                channel.bind('teams.updated',invalidate);
                channel.bind('pusher:subscription_succeeded',connected);
                channel.bind('pusher:subscription_error',disconnected);
                client.connection?.bind('state_change',onState);
                if(channel.subscribed) connected();
            } catch {unbind();}
        }
        queue.resume();
    }
    const edit=event=>{if(event.target.closest?.('form:not([method="get" i])')) {dirty=true;root.dataset.asyncDirty='true';}};
    const before=event=>{if(!event.detail?.background) unbind();};
    const after=event=>{if(event.detail?.replaced && !event.detail?.background) {dirty=false;delete root.dataset.asyncDirty;}sync();};
    const resume=()=>queue.resume();
    const online=()=>queue.invalidate();
    root.addEventListener('input',edit);
    root.addEventListener('change',edit);
    root.addEventListener('close',resume,true);
    root.addEventListener('atorit:navigation:before',before);
    root.addEventListener('atorit:navigation:after',after);
    root.addEventListener('atorit:mutation:after',resume);
    root.addEventListener('atorit:navigation:idle',resume);
    document.addEventListener('visibilitychange',resume);
    window.addEventListener('online',online);
    sync();
    return ()=>{
        destroyed=true;queue.destroy();unbind();
        root.removeEventListener('input',edit);root.removeEventListener('change',edit);
        root.removeEventListener('close',resume,true);
        root.removeEventListener('atorit:navigation:before',before);
        root.removeEventListener('atorit:navigation:after',after);
        root.removeEventListener('atorit:mutation:after',resume);
        root.removeEventListener('atorit:navigation:idle',resume);
        document.removeEventListener('visibilitychange',resume);
        window.removeEventListener('online',online);
    };
}
