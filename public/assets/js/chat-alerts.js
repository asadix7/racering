/* Shared chat alerts: reuse the existing private Reverb connection. */
(function () {
    const node = document.getElementById('atorit-header-config');
    if (!node) return;
    const cfg = JSON.parse(node.textContent);
    if (!cfg.authenticated) return;
    let timer, pending = false, again = false;
    function refresh() {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            if (pending) { again = true; return; }
            pending = true;
            try {
                const response = await fetch('/api/chat/list', {headers: {'Accept': 'application/json'}});
                if (!response.ok) return;
                const data = await response.json();
                if (!Array.isArray(data.result)) return;
                const count = data.result.reduce((sum, item) => sum + (Number(item.unreadCount) || 0), 0);
                document.querySelectorAll('[data-chat-unread]').forEach(badge => {
                    badge.textContent = count > 99 ? '+99' : String(count);
                    badge.hidden = !count;
                });
            } catch (_) {} finally {
                pending = false;
                if (again) { again = false; refresh(); }
            }
        }, 300);
    }
    function alertMessage(data) {
        refresh();
        const message = data && data.message && data.message.result && data.message.result.message;
        if (!message || String(message.from) === 'User_' + cfg.userId || document.hidden) return;
        // The dedicated chat page already renders and sounds incoming messages.
        if (document.querySelector('.chat-main')) return;
        const panel = document.getElementById('panel-chat-messages-view');
        if (panel && panel.getClientRects().length) return;
        let toast = document.getElementById('atorit-chat-alert');
        if (!toast) {
            toast = document.createElement('a');
            toast.id = 'atorit-chat-alert';
            toast.href = '/chats';
            toast.setAttribute('role', 'status');
            toast.style.cssText = 'position:fixed;bottom:90px;right:16px;z-index:9999;background:#1f2937;color:white;padding:12px 18px;border-radius:10px;direction:rtl';
            document.body.appendChild(toast);
        }
        toast.textContent = 'پیام جدید دریافت شد — مشاهده گفتگوها';
        clearTimeout(alertMessage.timer);
        alertMessage.timer = setTimeout(() => toast.remove(), 6000);
    }
    refresh();
    window.addEventListener('focus', refresh);
    window.addEventListener('online', refresh);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    const realtime = window.atoritRealtime && window.atoritRealtime.get();
    if (realtime) {
        const channel = realtime.subscribe('private-iChat.' + cfg.userId);
        channel.bind('newMessage', alertMessage);
        channel.bind('pusher:subscription_succeeded', refresh);
    }
    // Recover counts after reading a message or missing an event.
    setInterval(() => { if (!document.hidden && navigator.onLine) refresh(); }, 60000);
})();
