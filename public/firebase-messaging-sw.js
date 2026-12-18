// Fallback SW if the Laravel route is not hit (static file served first).
// Prefer push handling on /sw.js for the customer PWA; this file remains for admin FCM scope.

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(clients.claim());
});

self.addEventListener('push', (event) => {
    if (!event.data) return;

    let payload;
    try {
        payload = event.data.json();
    } catch (e) {
        payload = { notification: { title: 'New Notification', body: event.data.text() } };
    }

    const notificationTitle = payload.notification?.title || payload.data?.title || 'New Notification';
    const notificationBody = payload.notification?.body || payload.data?.body || '';
    const notificationOptions = {
        body: notificationBody,
        icon: '/images/default/firebase-logo.png',
        badge: '/images/default/firebase-logo.png',
        silent: false,
        vibrate: [200, 100, 200],
        renotify: true,
        timestamp: Date.now(),
        requireInteraction: true,
        tag: 'push-' + Date.now(),
        data: {
            url: payload.data?.url || '/online',
            topicName: payload.data?.topicName || payload.data?.topicname
        }
    };

    event.waitUntil(
        self.registration.showNotification(notificationTitle, notificationOptions)
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SHOW_NOTIFICATION' && event.data.title) {
        const options = event.data.options || {};
        if (typeof options.silent === 'undefined') options.silent = false;
        if (typeof options.requireInteraction === 'undefined') options.requireInteraction = true;
        self.registration.showNotification(event.data.title, options).catch(() => {});
    }
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const urlToOpen = event.notification.data?.url || '/online';
    const fullUrl = new URL(urlToOpen, self.location.origin).href;

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (let i = 0; i < clientList.length; i++) {
                const client = clientList[i];
                if (new URL(client.url).origin === self.location.origin) {
                    return client.focus().then(() => {
                        client.postMessage({ type: 'NAVIGATE', url: urlToOpen });
                        return client;
                    }).catch(() => clients.openWindow(fullUrl));
                }
            }
            return clients.openWindow(fullUrl);
        })
    );
});
