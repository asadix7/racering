import { createAsyncInteraction } from './async-interactions.js';
export function createTeamPicker(options={}) {
    const shared=createAsyncInteraction(options);
    let timer, generation=0;
    return {
        ...shared, ready:false, waiting:false, open:false, active:-1, term:'', selected:'', selectedLabel:'', results:[], items:[],
        init(){
            shared.init.call(this);
            const d=this.$root.dataset;
            this.items=JSON.parse(d.pickerItems||'[]');
            this.selected=d.pickerValue||'';
            this.selectedLabel=d.pickerLabel||this.selected;
            this.term=this.selectedLabel;
            this.ready=true;
        },
        destroy(){clearTimeout(timer); generation++; shared.destroy.call(this);},
        handlePopState(){this.close();},
        close(){this.waiting=false;this.open=false; this.active=-1; generation++; clearTimeout(timer); this.cancel('team-picker');},
        search(){
            this.waiting=false;this.open=true; this.active=-1; clearTimeout(timer); this.cancel('team-picker');
            const seq=++generation;
            if(this.term!==this.selectedLabel && this.selected){this.selected='';this.selectedLabel='';this.$dispatch('atorit:team-selected',{value:'',label:'',gameId:''});}
            const input=this.$root.querySelector('[role="combobox"]');
            input?.setCustomValidity(this.selected||!input?.required?'':'یک تیم را از فهرست انتخاب کنید.');
            const q=this.term.trim(), endpoint=this.$root.dataset.pickerEndpoint, game=this.$root.dataset.pickerGame;
            this.error=''; this.results=[];
            if(!endpoint){
                this.results=this.items.filter(item=>(item.label+' '+item.value+' '+item.game).toLocaleLowerCase().includes(q.toLocaleLowerCase())).slice(0,12);
                return;
            }
            if(q.length<2)return;
            this.waiting=true;
            timer=setTimeout(async()=>{
                this.waiting=false;
                const data=await this.runRequest('team-picker',signal=>this.http().get(endpoint,{query:{q,game},signal}),{mode:'replace',store:false});
                if(seq!==generation||!this.open)return;
                this.results=Array.isArray(data?.items)?data.items.filter(item=>typeof item.value==='string'&&typeof item.label==='string').slice(0,12):[];
            },250);
        },
        restore(item){
            this.close();this.clearError();this.results=[];
            this.selected=String(item.value||'');this.selectedLabel=String(item.label||this.selected);this.term=this.selectedLabel;
            this.$root.dataset.pickerGame=String(item.game||'');
            const input=this.$root.querySelector('[role="combobox"]');
            input?.setCustomValidity('');
        },
        setGame(game){this.close();this.$root.dataset.pickerGame=String(game||'');this.results=[];this.clearError();},
        move(delta){if(!this.open)this.search(); if(this.results.length)this.active=this.active<0?(delta>0?0:this.results.length-1):(this.active+delta+this.results.length)%this.results.length;},
        chooseActive(event){if(this.open){event.preventDefault();if(this.active>=0)this.choose(this.results[this.active]);}},
        choose(item){
            if(!item)return;
            this.selected=item.value;this.selectedLabel=item.label;this.term=item.label;
            this.$root.querySelector('[role="combobox"]')?.setCustomValidity('');
            this.close();
            this.$dispatch('atorit:team-selected',{value:item.value,label:item.label,game:item.game,gameId:item.gameId||''});
        },
    };
}
export function registerTeamPicker(Alpine){Alpine.data('atoritTeamPicker',()=>createTeamPicker());}
