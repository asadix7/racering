// Shared enhancement for confirmation forms and bounded roster selection.
// Delegated listeners survive fragment replacement; no custom network requests.
export function rosterState(starters,reserves,starterLimit,reserveLimit) {
    const s = new Set(starters), r = new Set(reserves);
    return {valid:s.size===starterLimit && r.size<=reserveLimit && ![...s].some(id=>r.has(id)), starters:s.size,reserves:r.size};
}
export function mountConfirmForms(root=document) {
    const inputs=(form,name)=>Array.from(form.querySelectorAll('input[name="'+name+'[]"]'));
    function update(form) {
        if (!form.matches('[data-roster-selection]')) return true;
        const starters=inputs(form,'starters'), reserves=inputs(form,'reserves');
        const s=starters.filter(el=>el.checked).map(el=>el.value), r=reserves.filter(el=>el.checked).map(el=>el.value);
        const sl=Number(form.dataset.starterLimit), rl=Number(form.dataset.reserveLimit);
        const state=rosterState(s,r,sl,rl);
        for(const [controls,other,count,limit] of [[starters,r,s.length,sl],[reserves,s,r.length,rl]]) {
            for(const el of controls) el.disabled=!el.checked && (other.includes(el.value)||count>=limit);
        }
        const label=form.querySelector('[data-roster-count]');
        if(label) label.textContent='اصلی: '+state.starters+' از '+sl+' | ذخیره: '+state.reserves+' از '+rl;
        const trigger=form.querySelector('[data-confirm-trigger]');
        if(trigger) trigger.disabled=!state.valid;
        return state.valid;
    }
    function init(scope) {for(const form of scope.querySelectorAll('[data-roster-selection]')) update(form);}
    root.addEventListener('change',event=>{
        const el=event.target;
        const form=el.closest?.('[data-roster-selection]');
        if(!form) return;
        if(el.checked && ['starters[]','reserves[]'].includes(el.name)) {
            const other=el.name==='starters[]'?'reserves':'starters';
            for(const input of inputs(form,other)) if(input.value===el.value) input.checked=false;
        }
        update(form);
    });
    root.addEventListener('click',event=>{
        const trigger=event.target.closest?.('[data-confirm-open]');
        if(!trigger || trigger.disabled) return;
        delete trigger.dataset.uiKitOpen;
        const form=trigger.closest('form'),dialog=root.getElementById(trigger.dataset.confirmOpen);
        if(!form || !(dialog instanceof HTMLDialogElement) || !form.contains(dialog) || dialog.open) return;
        const consent=dialog.querySelector('[data-confirm-consent]');
        if(!consent) return;
        consent.disabled=true;
        if(!update(form)||!form.reportValidity()) return;
        const summary=dialog.querySelector('[data-confirm-roster-summary]');
        if(summary) summary.textContent='بازیکنان اصلی: '+inputs(form,'starters').filter(el=>el.checked).map(el=>el.closest('label').textContent.trim()).join('، ')+' | ذخیره: '+inputs(form,'reserves').filter(el=>el.checked).map(el=>el.closest('label').textContent.trim()).join('، ');
        const source=dialog.querySelector('[data-confirm-source]');
        if(source) source.textContent='منبع پرداخت: '+(form.querySelector('select[name="source"]')?.selectedOptions[0]?.textContent.trim()||'رایگان');
        const awards=dialog.querySelector('[data-confirm-awards]');
        if(awards) awards.textContent=Array.from(form.querySelectorAll('fieldset')).map(field=>field.querySelector('legend')?.textContent.trim()+' — '+field.querySelector('select')?.selectedOptions[0]?.textContent.trim()+'؛ '+Array.from(field.querySelectorAll('input[type="number"]')).filter(el=>Number(el.value)>0).map(el=>(el.closest('.ui-field')?.querySelector('label')?.textContent.trim()||'سهم')+': '+el.value).join('، ')).join(' | ');
        consent.checked=false;
        consent.disabled=false;
        dialog.addEventListener('close',()=>{consent.disabled=true;consent.checked=false;},{once:true});
        // Existing UI kit owns focus trap, open/close motion and opener restoration.
        trigger.dataset.uiKitOpen=dialog.id;
    },true);
    root.addEventListener('submit',event=>{
        const form=event.target,dialog=form.querySelector?.('dialog[data-ui-kit-dialog]');
        if(!dialog || !form.querySelector('[data-confirm-trigger]')) return;
        if(!dialog.open || !dialog.querySelector('[data-confirm-consent]')?.checked) {
            event.preventDefault();
            form.querySelector('[data-confirm-trigger]')?.click();
        }
    },true);
    init(root);
    root.addEventListener('atorit:navigation:after',()=>init(root));
}
