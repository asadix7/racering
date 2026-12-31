import { createHttpClient, HTTP_MESSAGES, HttpError } from './http.js';

// Explicit user-follow intent on the existing endpoint supports private approval.
// On an uncertain response reload authoritative state instead of repeating a mutation.
export function createPlayerFollow({client = null, document = globalThis.document} = {}) {
    let root, endpoint, userId;
    return {
        state:'idle', ready:false, pending:false, uncertain:false, notice:'', error:'',
        get label() {
            if(this.pending) return 'در حال ثبت…';
            if(this.state==='following') return 'لغو دنبال کردن';
            if(this.state==='requested') return 'لغو درخواست دنبال کردن';
            return 'دنبال کردن';
        },
        init() {
            root=this.$el;
            const data=root.dataset;
            endpoint=data.playerFollowEndpoint;
            userId=data.playerFollowId;
            this.state=['idle','following','requested'].includes(data.playerFollowState)?data.playerFollowState:'idle';
            this.ready=/^[1-9][0-9]*$/.test(data.playerFollowId||'') && typeof endpoint==='string' && /^(https?:\/\/|\/(?!\/))/.test(endpoint);
        },
        async change() {
            if(!this.ready||this.pending||this.uncertain) return;
            this.pending=true; this.error=''; this.notice='';
            // Set the DOM marker synchronously before a live fragment can replace this row.
            root.dataset.publicMutation='true';
            try {
                const result=await (client??createHttpClient()).post(endpoint,{
                    type:'User', id:userId, desired_user_follow:this.state==='idle',
                });
                if(result?.ok===false) {
                    this.error=typeof result.msg==='string'?result.msg:HTTP_MESSAGES.unexpected;
                    return;
                }
                const states={followed:'following',unfollow:'idle',requested:'requested',unrequested:'idle'};
                if(result?.ok!==true||!Object.hasOwn(states,result.status)) throw new HttpError(HTTP_MESSAGES.invalid,{code:'invalid_response'});
                this.state=states[result.status];
                this.notice=({following:'دنبال شد.',requested:'درخواست ارسال شد.',idle:'لغو شد.'})[this.state];
            } catch(error) {
                this.uncertain=true;
                this.error=(error instanceof HttpError?(error.status===405?HTTP_MESSAGES.invalid:error.message):HTTP_MESSAGES.unexpected)+' برای بررسی وضعیت، صفحه را تازه‌سازی کنید.';
            } finally {
                this.pending=false;
                delete root.dataset.publicMutation;
                document?.dispatchEvent(new CustomEvent('atorit:player-follow:settled'));
            }
        },
    };
}

export function registerPlayerFollow(Alpine) {
    Alpine.data('atoritPlayerFollow',()=>createPlayerFollow());
}
