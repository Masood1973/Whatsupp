const CACHE_NAME = 'leafchat-v6';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cache) => {
                    if (cache !== CACHE_NAME) {
                        return caches.delete(cache);
                    }
                })
            );
        }).then(() => clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    event.respondWith(
        fetch(event.request).catch(() => caches.match(event.request))
    );
});

self.addEventListener('sync', (event) => {
    if (event.tag === 'leafchat-sync') {
        event.waitUntil(Promise.resolve());
    }
});

self.addEventListener('periodicsync', (event) => {
    if (event.tag === 'leafchat-periodic-sync') {
        event.waitUntil(
            fetch('/check_unread_count.php').catch(() => {})
        );
    }
});

self.addEventListener('push', (event) => {
    const data = event.data ? event.data.json() : {};
    const title = data.title || 'CalyxChat';
    const options = {
        body: data.body || 'You have a new message or call on CalyxChat',
        icon: '/leafchat_logo.png',
        badge: '/leafchat_logo.png',
        vibrate:,
        data: { url: data.url || '/index.php' }
    };
    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/index.php';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(windowClients => {
            for (let client of windowClients) {
                if ('focus' in client) {
                    client.navigate(targetUrl);
                    return client.focus();
                }
            }
            if (clients.openWindow) return clients.openWindow(targetUrl);
        })
    );
});
