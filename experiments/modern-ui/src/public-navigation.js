import {createHttpClient,createRequestTracker,HttpError,HTTP_MESSAGES,isAbortError} from './http.js';

// Public page fragments are distinct from pagination and private dashboard fragments.
export function mountPublicNavigation(root, shell, Alpine) {
    const content=root.querySelector('[data-public-content]');
    const tracker=createRequestTracker();
    const client=createHttpClient({fragmentRequestHeader:'X-Public-Page',fragmentResponseHeader:'X-Public-Page'});
    let currentPath=location.pathname, serial=0, timer=null, stopped=false, busy=false;
    const eligible=url=>url.origin===location.origin && /^https?:$/.test(url.protocol) && !url.username && !url.password && !url.hash && /^\/teams(?:\/(?!search$)[a-zA-Z0-9_-]+)?$/.test(url.pathname);
    async function navigate(url,{push=true}={}) {
        if(stopped||!eligible(url))return;
        const id=++serial;
        busy=true;
        shell.panel='';
        shell.navigationError='';
        shell.failedUrl=url.href;
        clearTimeout(timer);
        timer=setTimeout(()=>{if(id===serial)shell.navigationLoading=true;},150);
        content.setAttribute('aria-busy','true');
        let replacing=false;
        try {
            const fragment=await tracker.run('public-page',signal=>client.get(url.href,{responseType:'html',signal}));
            if(stopped||id!==serial)return;
            const children=[...fragment.children];
            const next=children[0];
            if(children.length!==1||!next?.matches('[data-public-page]')||!next.dataset.title||!next.querySelector('h1'))throw new HttpError(HTTP_MESSAGES.invalid,{code:'invalid_response'});
            const page=document.importNode(next,true);
            if(content.querySelector('dialog[open],[data-follow-pending="true"],[data-public-mutation="true"]')) {
                if(!push)location.assign(url.href);
                else shell.navigationError='ابتدا عملیات باز را تکمیل کنید.';
                return;
            }
            if(push&&location.href!==url.href)history.pushState(history.state,'',url.href);
            replacing=true;
            Alpine.mutateDom(()=>{
                for(const node of content.children)Alpine.destroyTree(node);
                content.replaceChildren(page);
                Alpine.initTree(page);
            });
            currentPath=url.pathname;
            shell.arena=page.dataset.backdrop==='arena';
            if(shell.arena)root.dataset.publicBackdrop='arena';else delete root.dataset.publicBackdrop;
            document.title=next.dataset.title;
            document.querySelector('link[rel="canonical"]')?.remove();
            if(next.dataset.canonical) {
                const canonical=new URL(next.dataset.canonical,location.href);
                if(canonical.origin===location.origin && /^https?:$/.test(canonical.protocol)) {
                    const link=document.createElement('link');link.rel='canonical';link.href=canonical.href;document.head.append(link);
                }
            }
            root.querySelector('main')?.focus({preventScroll:true});
            window.scrollTo(0,0);
            if(!matchMedia('(prefers-reduced-motion: reduce)').matches)page.animate?.([{opacity:.7},{opacity:1}],{duration:160,easing:'ease-out'});
        }catch(error){
            if(stopped||id!==serial||isAbortError(error))return;
            if(replacing||!push||['redirect','invalid_response'].includes(error?.code)||[401,403,404,419].includes(error?.status)){location.assign(url.href);return;}
            shell.navigationError=error instanceof HttpError?error.message:HTTP_MESSAGES.unexpected;
        }finally{
            if(id===serial&&!stopped){busy=false;clearTimeout(timer);shell.navigationLoading=false;content.removeAttribute('aria-busy');}
        }
    }
    function click(event) {
        if(event.defaultPrevented||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
        const link=event.target.closest?.('a[href]');
        if(!link||link.hasAttribute('download')||link.hasAttribute('data-public-native')||(link.target&&link.target!=='_self'))return;
        const url=new URL(link.href,location.href);
        if(!eligible(url))return;
        if(url.pathname===currentPath && !link.hasAttribute('data-public-refresh')){if(busy){++serial;tracker.abort('public-page');clearTimeout(timer);busy=false;shell.navigationLoading=false;content.removeAttribute('aria-busy');}return;}
        if(content.querySelector('dialog[open],[data-follow-pending="true"],[data-public-mutation="true"]')){event.preventDefault();shell.navigationError='ابتدا عملیات باز را تکمیل کنید.';shell.failedUrl=url.href;return;}
        event.preventDefault();navigate(url);
    }
    function pop(event) {
        const url=new URL(location.href);
        if(url.pathname===currentPath){
            if(busy){++serial;tracker.abort('public-page');clearTimeout(timer);busy=false;shell.navigationLoading=false;content.removeAttribute('aria-busy');}
            return; // Local page controllers own query-only history.
        }
        event.stopImmediatePropagation();
        if(eligible(url))navigate(url,{push:false});else location.reload();
    }
    root.addEventListener('click',click);
    window.addEventListener('popstate',pop,true);
    return {retry:()=>{if(shell.failedUrl)navigate(new URL(shell.failedUrl));},destroy(){stopped=true;++serial;clearTimeout(timer);tracker.abortAll();root.removeEventListener('click',click);window.removeEventListener('popstate',pop,true);}};
}
