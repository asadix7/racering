/* Atorit service worker: Web Push only (no caching). */
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });

self.addEventListener('push', function (event) {
    var data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data ? event.data.text() : '' }; }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clients) {
            // An open, visible site tab already shows in-page alerts (sound/badge).
            var visible = clients.some(function (c) { return c.visibilityState === 'visible'; });
            if (visible) { return; }
            return self.registration.showNotification(data.title || 'اتوریت', {
                body: data.body || '',
                icon: '/assets/img/notification-icon.png',
                badge: '/assets/img/notification-icon.png',
                tag: data.tag || undefined,
                renotify: !!data.tag,
                dir: 'rtl',
                lang: 'fa',
                data: { url: data.url || '/' }
            });
        })
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var url = (event.notification.data && event.notification.data.url) || '/';
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clients) {
            for (var i = 0; i < clients.length; i++) {
                if ('focus' in clients[i]) {
                    clients[i].navigate(url).catch(function () {});
                    return clients[i].focus();
                }
            }
            return self.clients.openWindow(url);
        })
    );
});
