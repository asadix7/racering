// Reusable native Fetch layer for the isolated modern UI. Same-origin only.
const DEFAULT_TIMEOUT = 15000;
const DEFAULT_FRAGMENT_HEADER = 'X-Async-Fragment';
const METHODS = new Set(['GET', 'POST', 'PATCH', 'DELETE']);

export const HTTP_MESSAGES = Object.freeze({
    network: 'ارتباط با سرور برقرار نشد. اتصال خود را بررسی کنید.',
    timeout: 'زمان پاسخ سرور به پایان رسید. دوباره تلاش کنید.',
    redirect: 'نشست شما منقضی شده است؛ صفحه را دوباره بارگذاری کنید.',
    invalid: 'پاسخ سرور معتبر نبود. دوباره تلاش کنید.',
    invalidUrl: 'نشانی درخواست با همین دامنه سازگار نیست.',
    csrf: 'نشست شما منقضی شده است؛ صفحه را دوباره بارگذاری کنید و تلاش کنید.',
    validation: 'اطلاعات واردشده نامعتبر است.',
    unexpected: 'خطای غیرمنتظره‌ای رخ داد. دوباره تلاش کنید.',
    401: 'نشست شما منقضی شده است؛ دوباره وارد شوید.',
    403: 'شما اجازه انجام این عملیات را ندارید.',
    404: 'مورد درخواستی یافت نشد یا دسترسی به آن مجاز نیست.',
    419: 'نشست شما منقضی شده است؛ صفحه را دوباره بارگذاری کنید و تلاش کنید.',
    429: 'تعداد درخواست‌ها بیش از حد مجاز است؛ کمی بعد دوباره تلاش کنید.',
    500: 'خطای داخلی سرور رخ داد. لطفاً بعداً دوباره تلاش کنید.',
});

export class HttpError extends Error {
    constructor(message, { status = 0, code = 'http_error', errors = {}, data = null, response = null, cause = null } = {}) {
        super(message, cause ? { cause } : undefined);
        this.name = 'HttpError';
        this.status = status;
        this.code = code;
        this.errors = errors;
        this.data = data;
        this.response = response;
    }

    get isValidationError() {
        return this.status === 422;
    }

    get isAuthError() {
        return this.status === 401 || this.status === 419 || this.code === 'redirect';
    }
}

export function createAbortError(message = 'درخواست لغو شد.') {
    if (typeof DOMException === 'function') {
        return new DOMException(message, 'AbortError');
    }
    const error = new Error(message);
    error.name = 'AbortError';

    return error;
}

export function isAbortError(error) {
    return error?.name === 'AbortError' || error?.code === 20;
}

export function normalizeValidationErrors(errors) {
    const normalized = {};
    if (!errors || typeof errors !== 'object' || Array.isArray(errors)) {
        return normalized;
    }
    for (const [field, messages] of Object.entries(errors)) {
        const list = (Array.isArray(messages) ? messages : [messages])
            .filter(message => typeof message === 'string' && message.trim() !== '');
        if (list.length) {
            normalized[field] = list;
        }
    }

    return normalized;
}

function firstValidationMessage(errors) {
    for (const messages of Object.values(errors)) {
        if (messages.length) {
            return messages[0];
        }
    }

    return '';
}

function statusMessage(status) {
    if (HTTP_MESSAGES[status]) {
        return HTTP_MESSAGES[status];
    }
    if (status >= 500) {
        return HTTP_MESSAGES[500];
    }
    if (status === 400 || status === 405 || status === 408 || status === 409 || status === 415) {
        return HTTP_MESSAGES.invalid;
    }

    return `درخواست ناموفق بود (کد ${status}).`;
}

function isJsonContentType(value) {
    const type = String(value ?? '').toLowerCase();

    return type.includes('application/json') || type.includes('+json');
}

function isHtmlContentType(value) {
    return String(value ?? '').toLowerCase().includes('text/html');
}

function readCsrfToken({ document, csrfToken }) {
    if (typeof csrfToken === 'function') {
        const token = csrfToken();
        return typeof token === 'string' ? token.trim() : '';
    }
    const meta = document?.querySelector?.('meta[name="csrf-token"]');
    const content = meta?.getAttribute?.('content') ?? meta?.content ?? '';

    return typeof content === 'string' ? content.trim() : '';
}

function buildUrl(url, query, origin) {
    if (url == null || (typeof url === 'string' && /^(?:undefined|null)?$/i.test(url.trim()))) {
        throw new HttpError(HTTP_MESSAGES.invalidUrl, { code: 'invalid_url' });
    }
    const base = origin || (typeof globalThis.location !== 'undefined' ? globalThis.location.origin : '');
    let target;
    try {
        target = new URL(String(url), base || undefined);
    } catch {
        throw new HttpError(HTTP_MESSAGES.invalidUrl, { code: 'invalid_url' });
    }
    if (!base || !['http:', 'https:'].includes(target.protocol) || target.username || target.password || target.origin !== new URL(base).origin) {
        throw new HttpError(HTTP_MESSAGES.invalidUrl, { code: 'invalid_url' });
    }
    if (query instanceof URLSearchParams) {
        const keys = new Set();
        for (const [key] of query.entries()) {
            keys.add(key);
        }
        for (const key of keys) {
            target.searchParams.delete(key);
        }
        for (const [key, value] of query.entries()) {
            target.searchParams.append(key, value);
        }
    } else if (query && typeof query === 'object') {
        for (const [key, value] of Object.entries(query)) {
            if (value === undefined || value === null) {
                continue;
            }
            if (Array.isArray(value)) {
                target.searchParams.delete(key);
                for (const item of value) {
                    target.searchParams.append(key, String(item));
                }
            } else {
                target.searchParams.set(key, String(value));
            }
        }
    }

    return target.href;
}

function isRawBody(value) {
    return typeof value === 'string'
        || value instanceof URLSearchParams
        || (typeof FormData !== 'undefined' && value instanceof FormData)
        || (typeof Blob !== 'undefined' && value instanceof Blob)
        || (typeof ArrayBuffer !== 'undefined' && value instanceof ArrayBuffer)
        || (typeof ArrayBuffer !== 'undefined' && ArrayBuffer.isView(value));
}

function isSameOriginResponse(response, target, origin) {
    const expected = new URL(origin || target).origin;
    if (response.type === 'opaque' || response.type === 'opaqueredirect') {
        return false;
    }
    try {
        return new URL(response.url || target).origin === expected;
    } catch {
        return false;
    }
}

async function readErrorPayload(response, contentType) {
    if (!isJsonContentType(contentType)) {
        return null;
    }
    try {
        const text = await response.text();
        return text.trim() ? JSON.parse(text) : null;
    } catch {
        return null;
    }
}

function errorFromResponse(response, payload, url) {
    const status = response.status;
    const data = payload && typeof payload === 'object' ? payload : null;
    const exposesMessage = status === 400 || status === 405 || status === 408 || status === 409 || status === 415;
    const errors = status === 422 ? normalizeValidationErrors(data?.errors) : {};
    const bodyMessage = typeof data?.message === 'string' ? data.message.trim() : '';
    let message = statusMessage(status);
    if (status === 422) {
        message = firstValidationMessage(errors) || bodyMessage || HTTP_MESSAGES.validation;
    } else if (exposesMessage) {
        message = bodyMessage || message;
    }

    return new HttpError(message, {
        status,
        code: status === 422 ? 'validation_error' : 'http_error',
        errors,
        data: status === 422 || exposesMessage ? data : null,
        response,
    });
}

const BLOCKED_TAGS = new Set([
    'script', 'noscript', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
    'base', 'meta', 'link', 'style', 'animate', 'animatemotion', 'animatetransform', 'set', 'discard',
]);
const URL_ATTRIBUTES = new Set([
    'href', 'xlink:href', 'src', 'action', 'formaction', 'poster', 'cite', 'background', 'ping',
]);
const SAFE_SCHEMES = new Set(['http', 'https', 'mailto', 'tel']);

function isSafeUrl(value) {
    const compact = String(value ?? '').replace(/[\u0000-\u0020\u007f]+/g, '').toLowerCase();
    if (compact === '' || compact.startsWith('#') || compact.startsWith('/')
        || compact.startsWith('./') || compact.startsWith('../') || compact.startsWith('?')) {
        return true;
    }
    const scheme = compact.match(/^([a-z][a-z0-9+.-]*):/);

    return scheme === null || SAFE_SCHEMES.has(scheme[1]);
}

function collectElements(root, collected = []) {
    for (const element of root.querySelectorAll('*')) {
        collected.push(element);
        if (element.localName === 'template' && element.content) {
            collectElements(element.content, collected);
        }
    }

    return collected;
}

export function sanitizeFragmentHtml(html, document = globalThis.document) {
    if (!document?.createElement) {
        throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_response' });
    }
    const template = document.createElement('template');
    template.innerHTML = String(html ?? '');
    for (const element of collectElements(template.content)) {
        if (BLOCKED_TAGS.has(element.localName.toLowerCase())) {
            element.remove();
            continue;
        }
        for (const attribute of [...element.attributes]) {
            const name = attribute.name.toLowerCase();
            if (name.startsWith('on') || name === 'srcdoc' || name === 'srcset' || name === 'imagesrcset' || name === 'ping') {
                element.removeAttributeNode(attribute);
            } else if (URL_ATTRIBUTES.has(name) && !isSafeUrl(attribute.value)) {
                element.removeAttributeNode(attribute);
            } else if (name === 'style' && /expression\s*\(|javascript:/i.test(attribute.value)) {
                element.removeAttributeNode(attribute);
            }
        }
    }

    return template.content;
}

export function createHttpClient({
    fetch: fetchImpl = globalThis.fetch?.bind(globalThis),
    document = globalThis.document,
    origin = (typeof globalThis.location !== 'undefined' ? globalThis.location.origin : ''),
    csrfToken,
    timeout = DEFAULT_TIMEOUT,
    fragmentRequestHeader = DEFAULT_FRAGMENT_HEADER,
    fragmentResponseHeader = DEFAULT_FRAGMENT_HEADER,
    fragmentHeaderValue = '1',
} = {}) {
    if (typeof fetchImpl !== 'function') {
        throw new Error('Fetch API is required for the modern HTTP layer.');
    }

    async function request(url, options = {}) {
        const method = String(options.method ?? 'GET').toUpperCase();
        if (!METHODS.has(method)) {
            throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_request' });
        }
        const responseType = options.responseType ?? 'json';
        if (!['json', 'html', 'text'].includes(responseType)) {
            throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_request' });
        }
        if (method === 'GET' && options.body !== undefined && options.body !== null) {
            throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_request' });
        }
        const target = buildUrl(url, options.query, origin);
        const headers = new Headers(options.headers ?? {});
        headers.set('X-Requested-With', 'XMLHttpRequest');
        if (!headers.has('Accept')) {
            headers.set('Accept', responseType === 'html' ? 'text/html' : responseType === 'text' ? 'text/plain' : 'application/json');
        }
        if (responseType === 'html') {
            headers.set(fragmentRequestHeader, fragmentHeaderValue);
        }
        if (method !== 'GET') {
            const token = readCsrfToken({ document, csrfToken });
            if (!token) {
                throw new HttpError(HTTP_MESSAGES.csrf, { status: 419, code: 'csrf_missing' });
            }
            headers.set('X-CSRF-TOKEN', token);
        }
        let body;
        if (options.body !== undefined && options.body !== null) {
            if (isRawBody(options.body)) {
                body = options.body;
            } else {
                if (!headers.has('Content-Type')) {
                    headers.set('Content-Type', 'application/json');
                }
                body = JSON.stringify(options.body);
            }
        }
        const controller = new AbortController();
        let timedOut = false;
        const timeoutMs = options.timeout ?? timeout;
        const externalSignal = options.signal;
        const onExternalAbort = () => controller.abort(externalSignal.reason);
        if (externalSignal) {
            if (externalSignal.aborted) {
                controller.abort(externalSignal.reason);
            } else {
                externalSignal.addEventListener('abort', onExternalAbort, { once: true });
            }
        }
        const timer = Number.isFinite(timeoutMs) && timeoutMs > 0
            ? setTimeout(() => {
                timedOut = true;
                controller.abort();
            }, timeoutMs)
            : null;
        try {
            if (controller.signal.aborted) {
                throw createAbortError();
            }
            let response;
            try {
                response = await fetchImpl(target, {
                    method,
                    body,
                    headers,
                    credentials: 'same-origin',
                    cache: 'no-store',
                    redirect: 'manual',
                    signal: controller.signal,
                });
            } catch (error) {
                if (controller.signal.aborted || isAbortError(error)) {
                    throw error;
                }
                throw new HttpError(HTTP_MESSAGES.network, { status: 0, code: 'network_error', cause: error });
            }
            if (response.type === 'opaqueredirect' || response.redirected
                || (response.status >= 300 && response.status < 400)) {
                throw new HttpError(HTTP_MESSAGES.redirect, { status: 0, code: 'redirect', response });
            }
            if (!isSameOriginResponse(response, target, origin)) {
                throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_response', response });
            }
            const contentType = response.headers.get('content-type') ?? '';
            if (!response.ok) {
                const payload = await readErrorPayload(response, contentType);
                throw errorFromResponse(response, payload, target);
            }
            if (responseType === 'html') {
                if (!isHtmlContentType(contentType)
                    || response.headers.get(fragmentResponseHeader) !== fragmentHeaderValue) {
                    throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_response', response });
                }
                const html = await response.text();
                return sanitizeFragmentHtml(html, document);
            }
            if (responseType === 'text') {
                return await response.text();
            }
            if (response.status === 204 || response.status === 205) {
                return null;
            }
            if (!isJsonContentType(contentType)) {
                throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_response', response });
            }
            const text = await response.text();
            if (!text.trim()) {
                return null;
            }
            try {
                return JSON.parse(text);
            } catch (error) {
                throw new HttpError(HTTP_MESSAGES.invalid, { code: 'invalid_response', response, cause: error });
            }
        } catch (error) {
            if (timedOut) {
                throw new HttpError(HTTP_MESSAGES.timeout, { status: 0, code: 'timeout', cause: error });
            }
            if (externalSignal?.aborted || controller.signal.aborted || isAbortError(error)) {
                throw createAbortError();
            }
            throw error;
        } finally {
            if (timer !== null) {
                clearTimeout(timer);
            }
            externalSignal?.removeEventListener?.('abort', onExternalAbort);
        }
    }

    const get = (url, options = {}) => request(url, { ...options, method: 'GET' });
    const post = (url, body, options = {}) => request(url, { ...options, method: 'POST', body });
    const patch = (url, body, options = {}) => request(url, { ...options, method: 'PATCH', body });
    const remove = (url, options = {}) => request(url, { ...options, method: 'DELETE' });

    return {
        request,
        get,
        post,
        patch,
        delete: remove,
        sanitizeFragment: html => sanitizeFragmentHtml(html, document),
    };
}

export function createRequestTracker() {
    const entries = new Map();
    let sequence = 0;

    async function run(key, task, { mode = 'replace', signal } = {}) {
        const existing = entries.get(key);
        if (existing && mode === 'dedupe') {
            return existing.promise;
        }
        if (existing) {
            entries.delete(key);
            existing.controller.abort();
        }
        const id = ++sequence;
        const controller = new AbortController();
        const onExternalAbort = () => controller.abort(signal.reason);
        if (signal) {
            if (signal.aborted) {
                controller.abort(signal.reason);
            } else {
                signal.addEventListener('abort', onExternalAbort, { once: true });
            }
        }
        const entry = { id, controller, promise: null };
        const isCurrent = () => entries.get(key) === entry;
        entry.promise = (async () => {
            try {
                const value = await task(controller.signal, { id, isCurrent });
                if (!isCurrent()) {
                    throw createAbortError('پاسخ قدیمی نادیده گرفته شد.');
                }

                return value;
            } catch (error) {
                if (!isCurrent() || isAbortError(error) && controller.signal.aborted) {
                    throw createAbortError();
                }
                throw error;
            } finally {
                signal?.removeEventListener?.('abort', onExternalAbort);
                if (entries.get(key) === entry) {
                    entries.delete(key);
                }
            }
        })();
        entries.set(key, entry);

        return entry.promise;
    }

    function abort(key) {
        const entry = entries.get(key);
        if (!entry) {
            return false;
        }
        entries.delete(key);
        entry.controller.abort();

        return true;
    }

    function abortAll() {
        for (const entry of entries.values()) {
            entry.controller.abort();
        }
        entries.clear();
    }

    return {
        run,
        abort,
        abortAll,
        isActive: key => entries.has(key),
    };
}
