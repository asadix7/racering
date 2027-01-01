import { createHttpClient, HttpError, HTTP_MESSAGES, isAbortError } from './http.js';

// Opt-in snapshots are in memory only; hidden and password fields are excluded.
const fields='input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="image"]),textarea,select';
const snapshot=dialog=>Array.from(dialog.querySelectorAll(fields)).filter(el=>!el.readOnly && el.type!=='password').map(el=>[el,el.type==='file'?Array.from(el.files||[]):['checkbox','radio'].includes(el.type)?el.checked:el.multiple?Array.from(el.selectedOptions,o=>o.value).join('\u0000'):el.value]);
const changed=(a,b)=>a.length!==b.length || a.some(([el,value],i)=>{
    const [next,v]=b[i]||[];
    return el!==next || (Array.isArray(value)?!Array.isArray(v)||value.length!==v.length||value.some((file,j)=>file!==v[j]):value!==v);
});
const key='atoritDialog';
export function mountDialogLifecycle(root,{requestClose,isPending}) {
    const snapshots=new WeakMap(), reads=new WeakMap(), owned=new Map();
    let active, restoring=false, closingEntry=null;
    const win=root.defaultView||window;
    const state=()=>win.history.state && typeof win.history.state==='object'?{...win.history.state}:{};
    const same=entry=>entry?.url===win.location.href;
    const emit=(el,name)=>el.dispatchEvent(new CustomEvent(name,{bubbles:true}));
    function resetDirty(dialog){
        if(!dialog.hasAttribute('data-ui-kit-track-dirty')) return;
        snapshots.set(dialog,snapshot(dialog));delete dialog.dataset.uiKitDirty;
    }
    function edit(event){
        const dialog=event.target.closest?.('dialog[open][data-ui-kit-track-dirty]');
        if(!dialog||!snapshots.has(dialog)) return;
        if(changed(snapshots.get(dialog),snapshot(dialog))) dialog.dataset.uiKitDirty='true';
        else delete dialog.dataset.uiKitDirty;
    }
    for(const name of ['input','change','atorit:media-changed']) root.addEventListener(name,edit);
    root.addEventListener('atorit:dialog:reset-dirty',event=>{if(event.target.matches?.('dialog[data-ui-kit-dialog]')) resetDirty(event.target);});
    function stopRead(dialog){
        reads.get(dialog)?.abort();reads.delete(dialog);
        if(dialog.hasAttribute('data-ui-kit-content-url')) dialog.removeAttribute('aria-busy');
    }
    function clearContent(dialog){
        const body=dialog.querySelector('.ui-kit-dialog-body');
        if(!body||!dialog.hasAttribute('data-ui-kit-content-url')) return;
        const clear=()=>{for(const child of body.children) win.Alpine?.destroyTree?.(child);body.replaceChildren();};
        if(win.Alpine?.mutateDom) win.Alpine.mutateDom(clear);else clear();
    }
    async function load(dialog){
        if(!dialog.open||isPending(dialog)||!dialog.hasAttribute('data-ui-kit-content-url')) return;
        const body=dialog.querySelector('.ui-kit-dialog-body'),status=dialog.querySelector('[data-ui-kit-content-status]'),retry=dialog.querySelector('[data-ui-kit-content-retry]');
        if(!body||!status||!retry) return;
        stopRead(dialog);clearContent(dialog);
        const controller=new AbortController();reads.set(dialog,controller);
        const current=()=>dialog.isConnected&&dialog.open&&reads.get(dialog)===controller;
        status.hidden=false;status.textContent='در حال بارگذاری…';retry.hidden=true;dialog.setAttribute('aria-busy','true');
        try{
            const url=new URL(dialog.dataset.uiKitContentUrl,win.location.href);
            if(url.origin!==win.location.origin||url.username||url.password||url.hash) throw new HttpError(HTTP_MESSAGES.invalid,{code:'invalid_url'});
            const fragment=await createHttpClient().get(url.href,{responseType:'html',signal:controller.signal});
            if(!current()) return;
            const nodes=[...fragment.children];
            if(nodes.length!==1||!nodes[0].matches('[data-ui-kit-fragment]')) throw new HttpError(HTTP_MESSAGES.invalid,{code:'invalid_response'});
            const insert=()=>{body.replaceChildren(nodes[0]);win.Alpine?.initTree?.(nodes[0]);};
            if(win.Alpine?.mutateDom) win.Alpine.mutateDom(insert);else insert();
            resetDirty(dialog);status.hidden=true;emit(dialog,'atorit:dialog:loaded');
        }catch(error){
            if(!current()||isAbortError(error)) return;
            if(error instanceof HttpError&&(error.isAuthError||[403,404].includes(error.status))){
                clearContent(dialog);dialog.close();emit(dialog,'atorit:dialog:access-lost');return;
            }
            status.textContent=error instanceof HttpError?error.message:HTTP_MESSAGES.unexpected;retry.hidden=false;
        }finally{
            if(reads.get(dialog)===controller){reads.delete(dialog);dialog.removeAttribute('aria-busy');}
        }
    }
    root.addEventListener('click',event=>{
        const retry=event.target.closest?.('[data-ui-kit-content-retry]');
        const dialog=retry?.closest('dialog[open][data-ui-kit-dialog]');
        if(dialog){event.preventDefault();load(dialog);}
    });
    function removeMarker(){const next=state();delete next[key];win.history.replaceState(next,'',win.location.href);}
    // Same-URL entries, owned only by this document. Never reopen a URL-supplied ID.
    win.addEventListener('popstate',event=>{
        const entry=event.state?.[key];
        if(closingEntry){
            const previous=closingEntry;closingEntry=null;
            if(same(previous)&&!entry){event.stopImmediatePropagation();return;}
        }
        if(active&&same(active.entry)&&entry?.token!==active.entry.token){
            event.stopImmediatePropagation();
            const previous=active;
            if(!requestClose(previous.dialog,undefined,{immediate:true,fromHistory:true})){
                win.history.pushState({...state(),[key]:previous.entry},'',previous.entry.url);
            }
            return;
        }
        if(entry&&same(entry)){
            const record=owned.get(entry.token);
            if(!record||!record.dialog.isConnected||!record.opener.isConnected){removeMarker();return;}
            event.stopImmediatePropagation();
            if(record.dialog.open) return;
            restoring=true;
            try{record.opener.click();}finally{restoring=false;}
            if(!record.dialog.open) removeMarker();
        }
    },true);
    return {
        opened(dialog,opener){
            resetDirty(dialog);
            if(dialog.hasAttribute('data-ui-kit-history')){
                const entry=restoring?state()[key]:{token:win.crypto?.randomUUID?.()||String(Date.now())+Math.random(),url:win.location.href};
                if(entry){
                    for(const [id,record] of owned) if(!record.dialog.isConnected||record.entry.url!==entry.url) owned.delete(id);
                    while(owned.size>=32) owned.delete(owned.keys().next().value);
                    active={entry,dialog,opener};owned.set(entry.token,active);
                    if(!restoring) win.history.pushState({...state(),[key]:entry},'',entry.url);
                }
            }
            if(dialog.hasAttribute('data-ui-kit-content-url')) load(dialog);
        },
        userClosing(dialog,fromHistory){
            if(active?.dialog!==dialog) return;
            const entry=active.entry;active=undefined;
            if(!fromHistory&&same(entry)&&state()[key]?.token===entry.token){closingEntry=entry;win.history.back();}
        },
        closed(dialog){
            stopRead(dialog);clearContent(dialog);snapshots.delete(dialog);
            if(dialog.hasAttribute('data-ui-kit-track-dirty')) delete dialog.dataset.uiKitDirty;
            if(active?.dialog===dialog){
                const entry=active.entry;active=undefined;owned.delete(entry.token);
                if(state()[key]?.token===entry.token) removeMarker();
            }
        }
    };
}
