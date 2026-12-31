import {createHttpClient,createRequestTracker,isAbortError} from './http.js';
export function teamEditor() {
    const client=createHttpClient(), tracker=createRequestTracker(), timers={}, serial={username:0,membership:0};
    let form, reviewListener, errorListener;
    const previews = {avatar: null, cover: null};
    return {
        gameCardsReady:false, gameSelectError:false, selectedGame:'', gameLabel:'', gameCover:'', review:{}, avatarFile:'', coverFile:'',
        username:'', base:'', membershipUrl:'',
        checks:{username:{state:'',message:''},membership:{state:'',message:''}},
        init() {
            this.username=this.$el.elements.namedItem('username')?.value || '';
            this.base=this.$el.dataset.publicBase || '/teams';
            form=this.$el;
            if (!form.dataset.editorTeam) {
                this.selectedGame=form.elements.namedItem('game_id')?.value || '';
                reviewListener=()=>this.refreshReview();
                form.addEventListener('input',reviewListener);
                form.addEventListener('change',reviewListener);
                form.addEventListener('atorit:media-changed',reviewListener);
                errorListener=()=>{this.gameSelectError=form.elements.namedItem('game_id')?.getAttribute('aria-invalid')==='true';};
                form.addEventListener('atorit:form-errors',errorListener);
                errorListener();
                this.$nextTick(()=>{this.refreshReview();this.gameCardsReady=Boolean(form.querySelector('[data-game-choice]'));});
            }
        },
        chooseGame(id) {
            const select=form.elements.namedItem('game_id');
            if (!select || !Array.from(select.options).some(option=>option.value===id)) return;
            select.value=id;
            this.gameSelectError=false;
            select.dispatchEvent(new Event('change',{bubbles:true}));
            this.refreshReview();
            if(this.membershipUrl) {
                const dialog=form.querySelector('#create-membership-conflict');
                if(dialog && !dialog.open && typeof dialog.showModal==='function') dialog.showModal();
            }
        },
        refreshReview() {
            const select=form.elements.namedItem('game_id');
            this.selectedGame=select?.value || '';
            this.gameLabel=this.selectedGame ? select?.selectedOptions[0]?.textContent.trim() || '' : '';
            this.gameCover=select?.selectedOptions[0]?.dataset.gameCover || '';
            this.membershipUrl=select?.selectedOptions[0]?.dataset.membershipUrl || '';
            this.review=Object.fromEntries(['name','tagline','region','description'].map(name=>[name,form.elements.namedItem(name)?.value || '']));
            for(const name of ['avatar','cover']) {
                const file=form.elements.namedItem(name)?.files?.[0] || null;
                if((previews[name]?.file || null)===file) continue;
                if(previews[name]?.url) URL.revokeObjectURL(previews[name].url);
                previews[name]=file ? {file,url:['image/jpeg','image/png','image/webp'].includes(file.type)?URL.createObjectURL(file):''} : null;
                this[name+'File']=previews[name]?.url || '';
            }
        },
        get reviewAvatar() { return this.avatarFile; },
        get reviewCover() { return this.coverFile || this.gameCover; },
        get publicAddress() { return this.base+'/'+(this.username.trim() || '…'); },
        schedule(kind) {
            clearTimeout(timers[kind]); tracker.abort(kind);
            const id=++serial[kind];
            this.checks[kind]={state:'',message:''};
            this.$nextTick(()=>{
                if(id!==serial[kind])return;
                // Alpine's $el can be the input that triggered this check, not the editor form.
                const preflightUrl=form?.dataset.preflightUrl;
                if(!preflightUrl)return;
                const data={check:kind,team:form.dataset.editorTeam || null};
                if(kind==='username') data.username=this.username.trim();
                else {
                    data.game_id=form.elements.namedItem('game_id')?.value || null;
                    if(!data.game_id)return;
                }
                this.checks[kind]={state:'loading',message:'در حال بررسی…'};
                timers[kind]=setTimeout(async()=>{
                    try {
                        const result=await tracker.run(kind,signal=>client.post(preflightUrl,data,{signal}));
                        if(id!==serial[kind])return;
                        this.checks[kind]={state:result?.ok===true?'success':'warning',message:result?.ok===true?result.message:'بررسی اولیه ممکن نشد.'};
                    }catch(error){
                        if(id!==serial[kind]||isAbortError(error))return;
                        const message=error.isValidationError?Object.values(error.errors || {}).flat()[0]:null;
                        this.checks[kind]={state:message?'error':'warning',message:message||'بررسی اولیه در دسترس نیست؛ اعتبارسنجی هنگام ثبت انجام می‌شود.'};
                    }
                },350);
            });
        },
        destroy(){if(reviewListener){form?.removeEventListener('input',reviewListener);form?.removeEventListener('change',reviewListener);form?.removeEventListener('atorit:media-changed',reviewListener);form?.removeEventListener('atorit:form-errors',errorListener);for(const item of Object.values(previews)){if(item?.url)URL.revokeObjectURL(item.url);}}for(const key of Object.keys(serial)){serial[key]++;clearTimeout(timers[key]);}tracker.abortAll();},
    };
}
