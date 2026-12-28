import {createHttpClient,createRequestTracker,isAbortError} from './http.js';
export function teamEditor() {
    const client=createHttpClient(), tracker=createRequestTracker(), timers={}, serial={username:0,membership:0};
    return {
        mode:'self', username:'', base:'',
        checks:{username:{state:'',message:''},membership:{state:'',message:''}},
        init() {
            this.mode=this.$el.dataset.memberMode==='other'?'other':'self';
            this.username=this.$el.elements.namedItem('username')?.value || '';
            this.base=this.$el.dataset.publicBase || '/teams';
        },
        get publicAddress() { return this.base+'/'+(this.username.trim() || '…'); },
        schedule(kind) {
            clearTimeout(timers[kind]); tracker.abort(kind);
            const id=++serial[kind];
            this.checks[kind]={state:'',message:''};
            this.$nextTick(()=>{
                if(id!==serial[kind])return;
                const form=this.$el;
                const data={check:kind,team:form.dataset.editorTeam || null};
                if(kind==='username') data.username=this.username.trim();
                else {
                    data.game_id=form.elements.namedItem('game_id')?.value || null;
                    data.first_member_username=this.mode==='other'?(form.elements.namedItem('first_member_username')?.value || '').trim():'';
                    if(!data.game_id||(this.mode==='other'&&!data.first_member_username))return;
                }
                this.checks[kind]={state:'loading',message:'در حال بررسی…'};
                timers[kind]=setTimeout(async()=>{
                    try {
                        const result=await tracker.run(kind,signal=>client.post(form.dataset.preflightUrl,data,{signal}));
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
        destroy(){for(const key of Object.keys(serial)){serial[key]++;clearTimeout(timers[key]);}tracker.abortAll();},
    };
}
