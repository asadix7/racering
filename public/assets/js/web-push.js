/* Browser Web Push opt-in. Config comes from window.__WEBPUSH (set in global-scripts). */
(function () {
    var node = document.getElementById('atorit-header-config');
    var cfg = node ? JSON.parse(node.textContent).webPush : null;
    if (cfg) window.__WEBPUSH = cfg;
    if (!cfg || !cfg.key) { return; }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) { return; }

    var DISMISS_KEY = 'webpush_optin_dismissed_at';

    function urlBase64ToUint8Array(b64) {
        var pad = '='.repeat((4 - b64.length % 4) % 4);
        var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        var out = new Uint8Array(raw.length);
        for (var i = 0; i < raw.length; i++) { out[i] = raw.charCodeAt(i); }
        return out;
    }

    function send(url, payload) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
            body: JSON.stringify(payload)
        });
    }

    function sync(reg) {
        return reg.pushManager.getSubscription().then(function (sub) {
            return sub || reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(cfg.key)
            });
        }).then(function (sub) {
            var j = sub.toJSON();
            return send(cfg.subscribeUrl, {
                endpoint: j.endpoint,
                keys: j.keys,
                contentEncoding: (PushManager.supportedContentEncodings || ['aes128gcm'])[0]
            }).then(function (response) {
                if (!response.ok) throw new Error('Push subscription registration failed: ' + response.status);
            });
        });
    }

    function register() {
        return navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(function () {
            return navigator.serviceWorker.ready;
        });
    }

    function enable() {
        return Notification.requestPermission().then(function (perm) {
            if (perm !== 'granted') { return false; }
            return register().then(sync).then(function () { return true; });
        });
    }

    function dismissedRecently() {
        try {
            var t = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
            return t && (Date.now() - t) < 7 * 24 * 3600 * 1000;
        } catch (e) { return false; }
    }

    function showPrompt() {
        // never on top of an open popup: try again once it is closed
        if (document.querySelector('.support-modal-overlay.show, .dash-modal-overlay.show')) {
            setTimeout(showPrompt, 3000);
            return;
        }

        var css = document.createElement('style');
        css.textContent =
            '.wp-optin{position:fixed;bottom:16px;right:16px;left:16px;max-width:360px;margin-inline-start:auto;z-index:99999;' +
            'background:#1f2937;color:#fff;border-radius:12px;padding:14px 16px;box-shadow:0 8px 24px rgba(0,0,0,.35);' +
            'direction:rtl;text-align:right;font-size:14px;line-height:1.7}' +
            '.wp-optin__btns{display:flex;gap:8px;margin-top:10px}' +
            '.wp-optin__btn{flex:1;border:0;border-radius:8px;padding:8px 10px;cursor:pointer;font-family:inherit;font-size:13px}' +
            '.wp-optin__btn--yes{background:#22c55e;color:#fff}' +
            '.wp-optin__btn--no{background:rgba(255,255,255,.12);color:#fff}';
        document.head.appendChild(css);

        var box = document.createElement('div');
        box.className = 'wp-optin';
        box.innerHTML = '<div>برای دریافت پیام‌های چت و اعلانات حتی وقتی سایت بسته است، اعلان مرورگر را فعال کنید.</div>' +
            '<div class="wp-optin__btns"><button type="button" class="wp-optin__btn wp-optin__btn--yes">فعال‌سازی</button>' +
            '<button type="button" class="wp-optin__btn wp-optin__btn--no">بعداً</button></div>';
        document.body.appendChild(box);

        box.querySelector('.wp-optin__btn--yes').addEventListener('click', function () {
            box.remove();
            enable().then(function (ok) {
                if (ok && typeof showDashToast === 'function') { showDashToast('success', 'اعلان مرورگر فعال شد'); }
            }).catch(function (error) { console.warn('Web Push registration:', error.message); });
        });
        box.querySelector('.wp-optin__btn--no').addEventListener('click', function () {
            try { localStorage.setItem(DISMISS_KEY, String(Date.now())); } catch (e) {}
            box.remove();
        });
    }

    function init() {
        if (Notification.permission === 'granted') {
            register().then(sync).catch(function (error) { console.warn('Web Push registration:', error.message); });
        } else if (Notification.permission === 'default' && !dismissedRecently()) {
            setTimeout(showPrompt, 4000);
        }
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
