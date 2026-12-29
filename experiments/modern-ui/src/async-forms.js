import { HttpError, HTTP_MESSAGES } from './http.js';

let errorSequence = 0;
const canonicalName = name => name.replace(/\[([^\]]*)\]/g, '.$1').replace(/\.$/, '');
const sameField = (name, key) => {
    const field = canonicalName(name);
    return field === key || (name.endsWith('[]') && key.startsWith(field + '.'));
};

export function mountAsyncForms(root, { client, refresh, eligible, clearPrivate, busy }) {
    let pending = false;
    let disposed = false;
    const toast = document.createElement('div');
    toast.className = 'ui-async-toast';
    toast.setAttribute('role','status');
    toast.setAttribute('aria-live','polite');
    toast.hidden = true;
    root.append(toast);
    let timer;
    function announce(message, tone = 'success') {
        clearTimeout(timer);
        toast.dataset.tone = tone;
        toast.textContent = message;
        toast.hidden = false;
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) toast.animate?.([{opacity:0,transform:'translateY(8px)'},{opacity:1,transform:'none'}],{duration:200,easing:'ease-out'});
        timer = setTimeout(() => { toast.hidden = true; }, 6500);
    }
    function clearErrors(form) {
        for (const node of root.querySelectorAll('[data-async-form-error]')) if (node.dataset.formErrorOwner === form.dataset.asyncErrorOwner) node.remove();
        for (const control of Array.from(form.elements)) {
            const id = control.dataset?.asyncErrorId;
            if (!id) continue;
            const ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(x=>x && x!==id);
            if (ids.length) control.setAttribute('aria-describedby',ids.join(' ')); else control.removeAttribute('aria-describedby');
            if (control.dataset.asyncPreviousInvalid === undefined) control.removeAttribute('aria-invalid');
            else control.setAttribute('aria-invalid',control.dataset.asyncPreviousInvalid);
            delete control.dataset.asyncPreviousInvalid;
            delete control.dataset.asyncErrorId;
        }
    }
    function renderErrors(form, error, submitter) {
        const owner = form.dataset.asyncErrorOwner ||= String(++errorSequence);
        const dialog = submitter?.closest('dialog[open]') || form.closest('dialog[open]');
        const summary = document.createElement('div');
        summary.className = 'ui-alert ui-async-form-summary';
        summary.dataset.tone = 'error';
        summary.dataset.asyncFormError = '';
        summary.dataset.formErrorOwner = owner;
        summary.setAttribute('role','alert');
        summary.tabIndex = -1;
        summary.textContent = error.message || HTTP_MESSAGES.unexpected;
        const list = document.createElement('ul');
        let first;
        for (const [key,messages] of Object.entries(error.errors || {})) {
            for (const message of messages) {
                const li = document.createElement('li');
                li.textContent = message;
                list.append(li);
            }
            const control = Array.from(form.elements).find(el=>el.name && el.type!=='hidden' && sameField(el.name,key));
            if (!control || control.dataset.asyncErrorId) continue;
            const id = 'async-field-error-'+(++errorSequence);
            const node = document.createElement('span');
            node.id = id;
            node.className = 'ui-error';
            node.dataset.asyncFormError = '';
            node.dataset.formErrorOwner = owner;
            node.textContent = messages[0];
            const previous = control.getAttribute('aria-invalid');
            if (previous !== null) control.dataset.asyncPreviousInvalid = previous;
            control.dataset.asyncErrorId = id;
            control.setAttribute('aria-invalid','true');
            control.setAttribute('aria-describedby', [control.getAttribute('aria-describedby'),id].filter(Boolean).join(' '));
            (control.closest('.ui-field') || control.parentElement).append(node);
            first ||= control;
        }
        if (list.children.length) {
            if (form.hasAttribute('data-team-identity-form')) summary.textContent = 'لطفاً موارد زیر را اصلاح کنید.';
            summary.append(list);
        }
        (dialog?.querySelector('.ui-kit-dialog-body') || form).prepend(summary);
        // Notify optional form navigation before trying to focus a hidden field.
        form.dispatchEvent(new CustomEvent('atorit:form-errors', {detail:{first}, bubbles:false}));
        if (first && (!dialog || dialog.contains(first))) first.focus(); else summary.focus();
    }
    async function submit(event) {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !form.matches('[data-async-form]') || !root.contains(form) || form.method.toLowerCase() !== 'post') return;
        const submitter = event.submitter;
        const target = new URL(submitter?.hasAttribute('formaction') ? submitter.formAction : form.action,location.href);
        const browsingTarget = submitter?.hasAttribute('formtarget') ? submitter.formTarget : form.target;
        if (target.origin !== location.origin || (submitter?.hasAttribute('formmethod') && submitter.formMethod.toLowerCase() !== 'post') || (browsingTarget && browsingTarget !== '_self')) return;
        event.preventDefault();
        if (pending || busy() || form.dataset.asyncOutcomeUnknown === 'true') return;
        const data = new FormData(form, submitter || undefined);
        clearErrors(form);
        pending = true;
        root.dataset.asyncMutationPending = 'true';
        root.dispatchEvent(new CustomEvent('atorit:mutation:before',{bubbles:true}));
        form.setAttribute('aria-busy','true');
        // Preserve file/text input and FormData; block all enabled submit controls, including image submitters.
        const controls = Array.from(new Set([...form.elements, ...(submitter ? [submitter] : [])])).filter(el=>!el.disabled && (el.type==='submit' || el.type==='button' || el.type==='image'));
        controls.forEach(el=>{el.disabled=true;});
        let committed = false;
        try {
            const result = await client.post(target.href,data,{headers:{'X-Async-Form':'1'}});
            committed = true;
            if (disposed) return;
            if (typeof result?.notice !== 'string' || typeof result?.url !== 'string') throw new HttpError(HTTP_MESSAGES.invalid,{code:'invalid_response'});
            const destination = new URL(result.url,location.href);
            const hash = destination.hash;
            destination.hash = '';
            if (!eligible(destination)) throw new HttpError(HTTP_MESSAGES.invalid,{code:'invalid_response'});
            // Do not POST again if the subsequent read fails.
            form.dataset.asyncOutcomeUnknown = 'true';
            const dialog = submitter?.closest('dialog[open]') || form.closest('dialog[open]');
            dialog?.close();
            const updated = await refresh(destination);
            if (disposed) return;
            if (updated && hash) {
                const id = hash.slice(1);
                document.getElementById(id)?.scrollIntoView({block:'start'});
            }
            announce(updated ? result.notice : result.notice+' — برای مشاهده وضعیت جدید، صفحه را بازخوانی کنید.', updated ? 'success':'warning');
        } catch (error) {
            if (disposed) return;
            const normalized = error instanceof HttpError ? error : new HttpError(HTTP_MESSAGES.unexpected);
            if (normalized.isAuthError || [403,404].includes(normalized.status)) {
                clearPrivate();
                announce(normalized.message,'error');
            } else if (normalized.isValidationError && !committed) {
                renderErrors(form,normalized,submitter);
            } else {
                // Transport failures may occur after a successful write. Never auto-retry.
                form.dataset.asyncOutcomeUnknown = 'true';
                renderErrors(form,new HttpError('نتیجه عملیات قطعی نیست. پیش از ارسال مجدد، صفحه را بازخوانی کنید.'),submitter);
                announce('وضعیت عملیات را با بازخوانی بررسی کنید.','warning');
            }
        } finally {
            pending = false;
            delete root.dataset.asyncMutationPending;
            root.dispatchEvent(new CustomEvent('atorit:mutation:after',{bubbles:true}));
            form.removeAttribute('aria-busy');
            if (form.dataset.asyncOutcomeUnknown !== 'true') controls.forEach(el=>{el.disabled=false;});
        }
    }
    root.addEventListener('submit',submit);
    return { destroy() { disposed=true; clearTimeout(timer); root.removeEventListener('submit',submit); toast.remove(); } };
}
